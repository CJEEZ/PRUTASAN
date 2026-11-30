<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Inquiry;
use App\Models\Withdrawal;
use App\Services\PlatformCommissionBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $now = now();
        $currentMonthStart = $now->copy()->startOfMonth();
        $previousMonthStart = $currentMonthStart->copy()->subMonthNoOverflow();
        $currentPeriodEnd = $now->copy()->endOfDay();
        $previousMonthEnd = $previousMonthStart->copy()
            ->day(min($now->day, $previousMonthStart->daysInMonth))
            ->endOfDay();
        $trendStart = $currentMonthStart->copy()->subMonthsNoOverflow(5);
        $trendEnd = $now->copy()->endOfMonth();
        $analytics = [
            'current_month_orders' => 0,
            'previous_month_orders' => 0,
            'current_month_order_value' => 0.0,
            'previous_month_order_value' => 0.0,
            'current_month_customers' => 0,
            'previous_month_customers' => 0,
            'orders_change' => $this->percentageChange(0, 0),
            'order_value_change' => $this->percentageChange(0, 0),
            'customers_change' => $this->percentageChange(0, 0),
            'monthly_labels' => [],
            'monthly_order_values' => [],
            'monthly_order_counts' => [],
            'top_products' => collect(),
        ];

        // Guard against missing tables (e.g., fresh setup)
        if (!Schema::hasTable('orders') || !Schema::hasTable('products') || !Schema::hasTable('users')) {
            $totalOrders = 0;
            $totalRevenue = 0.00;
            $pendingOrders = 0;
            $completedOrders = 0;
            $totalCustomers = 0;
            $totalProducts = 0;

            $ordersByStatus = [
                'pending' => 0,
                'confirmed' => 0,
                'shipped' => 0,
                'delivered' => 0,
                'cancelled' => 0,
                'return_requested' => 0,
            ];

            $recentOrders = collect();
            $communicationInquiries = collect();
            $communicationStats = [
                'unread' => 0,
                'announcements' => 0,
                'pending' => 0,
            ];
        } else {
            // Efficient aggregates using DB queries
            $totalOrders = Order::count();
            $totalRevenue = (float) Order::sum('total');
            $pendingOrders = Order::where('status', 'pending')->count();
            $completedOrders = Order::where('status', 'delivered')->count();
            $totalCustomers = User::where('role', '!=', 'admin')->count();
            $totalProducts = Product::count();

            $ordersByMonth = Order::query()
                ->whereBetween('created_at', [$trendStart, $trendEnd])
                ->get(['created_at', 'total'])
                ->groupBy(fn (Order $order): string => $order->created_at->format('Y-m'));

            $monthlySeries = collect(range(0, 5))->map(function (int $offset) use ($currentMonthStart, $ordersByMonth): array {
                $month = $currentMonthStart->copy()->subMonthsNoOverflow(5 - $offset);
                $monthOrders = $ordersByMonth->get($month->format('Y-m'), collect());

                return [
                    'label' => $month->format('M Y'),
                    'key' => $month->format('Y-m'),
                    'count' => $monthOrders->count(),
                    'order_value' => (float) $monthOrders->sum('total'),
                ];
            });
            $currentMonthOrders = $ordersByMonth
                ->get($currentMonthStart->format('Y-m'), collect())
                ->filter(fn (Order $order): bool => $order->created_at->lte($currentPeriodEnd));
            $previousMonthOrders = $ordersByMonth
                ->get($previousMonthStart->format('Y-m'), collect())
                ->filter(fn (Order $order): bool => $order->created_at->between($previousMonthStart, $previousMonthEnd, true));
            $currentMonthOrderCount = $currentMonthOrders->count();
            $previousMonthOrderCount = $previousMonthOrders->count();
            $currentMonthOrderValue = (float) $currentMonthOrders->sum('total');
            $previousMonthOrderValue = (float) $previousMonthOrders->sum('total');
            $currentCustomers = User::query()
                ->where('role', 'customer')
                ->whereBetween('created_at', [$currentMonthStart, $currentPeriodEnd])
                ->count();
            $previousCustomers = User::query()
                ->where('role', 'customer')
                ->whereBetween('created_at', [$previousMonthStart, $previousMonthEnd])
                ->count();

            $analytics = [
                'current_month_orders' => $currentMonthOrderCount,
                'previous_month_orders' => $previousMonthOrderCount,
                'current_month_order_value' => $currentMonthOrderValue,
                'previous_month_order_value' => $previousMonthOrderValue,
                'current_month_customers' => $currentCustomers,
                'previous_month_customers' => $previousCustomers,
                'orders_change' => $this->percentageChange($currentMonthOrderCount, $previousMonthOrderCount),
                'order_value_change' => $this->percentageChange($currentMonthOrderValue, $previousMonthOrderValue),
                'customers_change' => $this->percentageChange($currentCustomers, $previousCustomers),
                'monthly_labels' => $monthlySeries->pluck('label')->all(),
                'monthly_order_values' => $monthlySeries->pluck('order_value')->all(),
                'monthly_order_counts' => $monthlySeries->pluck('count')->all(),
                'top_products' => Schema::hasTable('order_items')
                    ? OrderItem::query()
                        ->join('orders', 'orders.id', '=', 'order_items.order_id')
                        ->join('products', 'products.id', '=', 'order_items.product_id')
                        ->whereBetween('orders.created_at', [$currentMonthStart, $now->copy()->endOfMonth()])
                        ->whereNotIn('orders.status', ['cancelled', 'return_requested'])
                        ->select('products.name as product_name', 'products.unit')
                        ->selectRaw('SUM(order_items.quantity) as quantity_sold, SUM(order_items.subtotal) as sales_total')
                        ->groupBy('order_items.product_id', 'products.name', 'products.unit')
                        ->orderByDesc('quantity_sold')
                        ->limit(5)
                        ->get()
                    : collect(),
            ];

            // Order status breakdown via grouping
            $statusCounts = Order::select('status', \DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray();

            $ordersByStatus = [
                'pending' => $statusCounts['pending'] ?? 0,
                'confirmed' => $statusCounts['confirmed'] ?? 0,
                'shipped' => $statusCounts['shipped'] ?? 0,
                'delivered' => $statusCounts['delivered'] ?? 0,
                'cancelled' => $statusCounts['cancelled'] ?? 0,
                'return_requested' => $statusCounts['return_requested'] ?? 0,
            ];

            // Recent orders with relationships
            $recentOrders = Order::with(['user', 'items'])->latest()->take(10)->get();

            $communicationInquiries = Inquiry::latest()->take(5)->get();
            $communicationStats = [
                'unread' => Inquiry::where('is_read', false)->count(),
                'announcements' => Inquiry::where('category', 'announcement')->count(),
                'pending' => Inquiry::where('status', 'new')->count(),
            ];
        }

        $pendingWithdrawals = Schema::hasTable('withdrawals')
            ? Withdrawal::where('status', 'pending')->count()
            : 0;
        $availableAdminCommissionInCents = Schema::hasTable('order_items')
            && Schema::hasTable('orders')
            && Schema::hasTable('admin_commission_withdrawals')
                ? app(PlatformCommissionBalance::class)->availableInCents()
                : 0;

        return view('admin.dashboard', compact(
            'totalOrders',
            'totalRevenue',
            'pendingOrders',
            'completedOrders',
            'totalCustomers',
            'totalProducts',
            'ordersByStatus',
            'recentOrders',
            'communicationInquiries',
            'communicationStats',
            'pendingWithdrawals',
            'availableAdminCommissionInCents',
            'analytics'
        ));
    }

    private function percentageChange(int|float $current, int|float $previous): array
    {
        if ($previous == 0) {
            return [
                'text' => $current > 0 ? 'New vs same period last month' : 'No change vs same period last month',
                'class' => $current > 0 ? 'text-emerald-700' : 'text-slate-500',
            ];
        }

        $change = (($current - $previous) / $previous) * 100;

        return [
            'text' => sprintf('%s%.1f%% vs same period last month', $change > 0 ? '+' : '', $change),
            'class' => $change > 0 ? 'text-emerald-700' : ($change < 0 ? 'text-rose-700' : 'text-slate-500'),
        ];
    }

    public function profile(): View
    {
        $user = Auth::user();

        $platformStats = [
            'customers' => User::where('role', '!=', 'admin')->count(),
            'sellers' => User::where('role', 'seller')->count(),
            'orders' => Order::count(),
            'revenue' => (float) Order::sum('total'),
            'messages' => Inquiry::count(),
            'pending_sellers' => User::where('role', 'seller')->where(function ($query) {
                $query->where('is_approved', false)->orWhereNull('is_approved');
            })->count(),
        ];

        return view('admin.profile', compact('user', 'platformStats'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:1024'],
        ]);

        $user->fill($request->only('name', 'email'));

        if ($request->hasFile('profile_photo')) {
            $file = $request->file('profile_photo');
            $filename = 'admin_profile_' . $user->id . '_' . Str::random(12) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('profile_photos', $filename, 'public');

            if ($path) {
                if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
                    Storage::disk('public')->delete($user->profile_photo_path);
                }

                $user->profile_photo_path = $path;
            }
        }

        $user->save();

        return redirect()->route('admin.profile')->with('success', 'Profile updated successfully!');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('admin.profile')->with('success', 'Password updated successfully!');
    }
}
