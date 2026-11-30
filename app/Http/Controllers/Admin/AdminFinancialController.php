<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminCommissionWithdrawal;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\CommissionRate;
use App\Services\PlatformCommissionBalance;
use App\Services\SellerWithdrawalBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminFinancialController extends Controller
{
    public function bankCards(): View
    {
        $adminPaymentMethods = PaymentMethod::query()
            ->where('user_id', Auth::id())
            ->whereNull('deleted_at')
            ->orderByDesc('is_default')
            ->get();

        return view('admin.financial.bank-cards', compact('adminPaymentMethods'));
    }

    public function index(): View
    {
        $totalRevenue = Order::sum('total');
        $monthlyRevenue = Order::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total');

        $totalOrders = Order::count();
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        $sellerCommissionRate = app(CommissionRate::class)->percentage();
        $sellerCommissions = (float) OrderItem::sum('commission_amount');
        $taxCollected = (float) Order::sum('tax_amount');
        $sellerProductTax = (float) OrderItem::sum('tax_amount');
        $sellerPayouts = max(0, (float) OrderItem::sum('subtotal') - $sellerProductTax - $sellerCommissions);
        $platformRevenue = max(0, $totalRevenue - $taxCollected - $sellerPayouts);

        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%m', created_at) AS INTEGER)",
            'pgsql' => 'CAST(EXTRACT(MONTH FROM created_at) AS INTEGER)',
            default => 'MONTH(created_at)',
        };

        $revenueByMonth = Order::query()
            ->selectRaw($monthExpression . ' as month, SUM(total) as revenue')
            ->whereYear('created_at', now()->year)
            ->groupBy('month')
            ->pluck('revenue', 'month');

        $monthlyRevenueLabels = collect(range(1, 12))
            ->map(fn (int $month): string => \Carbon\Carbon::create(now()->year, $month, 1)->format('M'))
            ->all();
        $monthlyRevenueData = collect(range(1, 12))
            ->map(fn (int $month): float => (float) ($revenueByMonth[$month] ?? 0))
            ->all();

        $recentOrders = Order::with('user')
            ->latest()
            ->take(10)
            ->get();
        $withdrawalRequests = Withdrawal::with('seller')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(25);
        $commissionBalance = app(PlatformCommissionBalance::class);
        $eligibleCommissionCents = $commissionBalance->eligibleCommissionInCents();
        $withdrawnCommissionCents = $commissionBalance->withdrawnInCents();
        $availableCommissionCents = max(0, $eligibleCommissionCents - $withdrawnCommissionCents);
        $adminPayoutMethods = PaymentMethod::query()
            ->where('user_id', Auth::id())
            ->availableForSellerWithdrawal()
            ->orderByDesc('is_default')
            ->get();
        $adminCommissionWithdrawals = AdminCommissionWithdrawal::with('admin')
            ->latest('created_at')
            ->paginate(10, ['*'], 'admin_commission_page');
        $driverCommissionRecords = Shipment::with(['order', 'driver', 'commissionPaidBy'])
            ->whereIn('status', ['delivered', 'completed'])
            ->whereNotNull('driver_commission_amount')
            ->orderByRaw('CASE WHEN driver_commission_paid_at IS NULL THEN 0 ELSE 1 END')
            ->latest('driver_commission_earned_at')
            ->paginate(25, ['*'], 'driver_commission_page');
        $pendingDriverCommission = Shipment::query()
            ->whereIn('status', ['delivered', 'completed'])
            ->whereNotNull('driver_commission_amount')
            ->whereNull('driver_commission_paid_at')
            ->sum('driver_commission_amount');

        return view('admin.financial.index', compact(
            'totalRevenue',
            'monthlyRevenue',
            'totalOrders',
            'avgOrderValue',
            'sellerCommissions',
            'sellerCommissionRate',
            'sellerPayouts',
            'taxCollected',
            'platformRevenue',
            'monthlyRevenueLabels',
            'monthlyRevenueData',
            'recentOrders',
            'withdrawalRequests',
            'eligibleCommissionCents',
            'withdrawnCommissionCents',
            'availableCommissionCents',
            'adminPayoutMethods',
            'adminCommissionWithdrawals',
            'driverCommissionRecords',
            'pendingDriverCommission'
        ));
    }

    public function payDriverCommission(Request $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($validated, $shipment): void {
            $lockedShipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);

            if (
                ! in_array($lockedShipment->status, ['delivered', 'completed'], true)
                || $lockedShipment->driver_commission_amount === null
                || $lockedShipment->driver_commission_earned_at === null
            ) {
                throw ValidationException::withMessages([
                    'commission' => 'Only completed deliveries with a calculated rider commission can be paid.',
                ]);
            }

            if ($lockedShipment->driver_commission_paid_at !== null) {
                throw ValidationException::withMessages([
                    'commission' => 'This rider commission has already been marked as paid.',
                ]);
            }

            $lockedShipment->update([
                'driver_commission_paid_at' => now(),
                'driver_commission_paid_by' => Auth::id(),
                'driver_commission_payment_reference' => $validated['reference'] ?? null,
            ]);
        });

        return redirect()
            ->to(route('admin.financial.index') . '#driver-commissions')
            ->with('success', 'Rider commission marked as paid.');
    }

    public function storeCommissionWithdrawal(Request $request, PlatformCommissionBalance $commissionBalance): RedirectResponse
    {
        $adminId = (int) Auth::id();
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_method_id' => [
                'required',
                'integer',
                Rule::exists('payment_methods', 'id')->where(fn ($query) => $query->where('user_id', $adminId)),
            ],
        ]);
        $amountInCents = (int) round((float) $validated['amount'] * 100);

        DB::transaction(function () use ($adminId, $amountInCents, $validated, $commissionBalance): void {
            User::where('role', 'admin')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $paymentMethod = PaymentMethod::query()
                ->where('user_id', $adminId)
                ->availableForSellerWithdrawal()
                ->lockForUpdate()
                ->find($validated['payment_method_id']);

            if (! $paymentMethod) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'Select one of your saved bank or GCash payout accounts with complete details.',
                ]);
            }

            if ($amountInCents > $commissionBalance->availableInCents()) {
                throw ValidationException::withMessages([
                    'amount' => 'The withdrawal amount exceeds the available platform commission.',
                ]);
            }

            $isBankAccount = $paymentMethod->type === 'bank';
            $accountNumber = $isBankAccount
                ? $paymentMethod->account_number
                : $paymentMethod->payout_account_number;

            AdminCommissionWithdrawal::create([
                'admin_id' => $adminId,
                'payment_method_id' => $paymentMethod->id,
                'amount' => $validated['amount'],
                'bank_name' => $isBankAccount ? $paymentMethod->bank_name : 'GCash',
                'account_name' => $isBankAccount ? $paymentMethod->account_name : $paymentMethod->card_holder_name,
                'account_number' => $accountNumber,
                'status' => 'pending',
            ]);
        });

        return redirect()
            ->to(route('admin.financial.index') . '#admin-commission')
            ->with('success', 'Admin withdrawal request submitted to your saved payout account.');
    }

    public function reviewCommissionWithdrawal(Request $request, AdminCommissionWithdrawal $adminCommissionWithdrawal): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['paid', 'rejected'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $adminCommissionWithdrawal): void {
            User::where('role', 'admin')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $lockedWithdrawal = AdminCommissionWithdrawal::whereKey($adminCommissionWithdrawal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedWithdrawal->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending admin withdrawal requests can be reviewed.',
                ]);
            }

            if ($validated['status'] === 'paid' && ! app(PlatformCommissionBalance::class)->commitmentsAreCovered()) {
                throw ValidationException::withMessages([
                    'status' => 'The available platform commission no longer covers pending and paid withdrawals.',
                ]);
            }

            $lockedWithdrawal->update([
                'status' => $validated['status'],
                'reference' => $validated['reference'] ?? null,
                'admin_note' => $validated['admin_note'] ?? null,
                'processed_at' => now(),
            ]);
        });

        return redirect()
            ->to(route('admin.financial.index') . '#admin-commission')
            ->with('success', 'Admin withdrawal request marked as ' . $validated['status'] . '.');
    }

    public function updateWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:paid,rejected'],
            'reference' => ['nullable', 'string', 'max:120'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $withdrawal): void {
            User::whereKey($withdrawal->seller_id)->lockForUpdate()->firstOrFail();
            $lockedWithdrawal = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($lockedWithdrawal->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending withdrawal requests can be reviewed.',
                ]);
            }

            if ($validated['status'] === 'paid' && ! app(SellerWithdrawalBalance::class)->commitmentsAreCovered($lockedWithdrawal->seller_id)) {
                throw ValidationException::withMessages([
                    'status' => 'The seller no longer has enough eligible balance to cover all pending and paid withdrawals.',
                ]);
            }

            $lockedWithdrawal->update([
                'status' => $validated['status'],
                'reference' => $validated['reference'] ?? null,
                'admin_note' => $validated['admin_note'] ?? null,
                'admin_id' => Auth::id(),
                'processed_at' => now(),
            ]);
        });

        return back()->with('success', 'Withdrawal request marked as ' . $validated['status'] . '.');
    }

    public function revenue(): View
    {
        // Revenue by period
        $revenueByMonth = Order::selectRaw('MONTH(created_at) as month, SUM(total) as revenue')
            ->whereYear('created_at', now()->year)
            ->groupBy('month')
            ->get();

        return view('admin.financial.revenue', compact('revenueByMonth'));
    }

    public function commissions(): View
    {
        $sellers = User::where('role', 'seller')
            ->with(['orders' => function ($q) {
                $q->sum('total');
            }])
            ->paginate(15);

        return view('admin.financial.commissions', compact('sellers'));
    }
}
