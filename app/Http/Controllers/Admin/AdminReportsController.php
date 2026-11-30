<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminCommissionWithdrawal;
use App\Models\DriverApplication;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\AdminReportCsv;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportsController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $orders = Order::query()->whereBetween('created_at', [$filters['start'], $filters['end']]);
        $products = Product::query()->whereBetween('created_at', [$filters['start'], $filters['end']]);
        $users = User::query()->withTrashed()->whereBetween('created_at', [$filters['start'], $filters['end']]);
        $commissions = Shipment::query()
            ->whereNotNull('driver_commission_amount')
            ->whereBetween('driver_commission_earned_at', [$filters['start'], $filters['end']]);
        $withdrawals = Withdrawal::query()->whereBetween('created_at', [$filters['start'], $filters['end']]);
        $adminWithdrawals = AdminCommissionWithdrawal::query()
            ->whereBetween('created_at', [$filters['start'], $filters['end']]);
        $inquiries = Inquiry::query()->whereBetween('created_at', [$filters['start'], $filters['end']]);
        $driverApplications = DriverApplication::query()
            ->whereBetween('created_at', [$filters['start'], $filters['end']]);

        $summary = [
            'orders' => (clone $orders)->count(),
            'order_value' => (float) (clone $orders)->sum('total'),
            'products' => (clone $products)->count(),
            'stock_units' => (int) (clone $products)->sum('stock'),
            'users' => (clone $users)->count(),
            'commissions' => (float) (clone $commissions)->sum('driver_commission_amount'),
            'commission_count' => (clone $commissions)->count(),
            'withdrawals' => (float) (clone $withdrawals)->sum('amount'),
            'admin_withdrawals' => (float) (clone $adminWithdrawals)->sum('amount'),
            'inquiries' => (clone $inquiries)->count(),
            'driver_applications' => (clone $driverApplications)->count(),
        ];

        return view('admin.reports.index', [
            'filters' => $filters,
            'summary' => $summary,
            'reports' => AdminReportCsv::reports(),
        ]);
    }

    public function export(Request $request, string $dataset): StreamedResponse
    {
        abort_unless(array_key_exists($dataset, AdminReportCsv::reports()), 404);

        $filters = $this->validatedFilters($request);

        return app(AdminReportCsv::class)->download(
            $dataset,
            $filters['start'],
            $filters['end'],
            $filters['start_date'],
            $filters['end_date']
        );
    }

    public function print(Request $request, string $dataset): Response
    {
        return $this->exportPdf($request, $dataset);
    }

    public function exportPdf(Request $request, string $dataset): Response
    {
        abort_unless(array_key_exists($dataset, AdminReportCsv::reports()), 404);

        $filters = $this->validatedFilters($request);
        $reportCsv = app(AdminReportCsv::class);
        $records = $reportCsv->queryFor($dataset, $filters['start'], $filters['end'])
            ->limit(1001)
            ->get();

        if ($records->count() > 1000) {
            return redirect()
                ->route('admin.reports.index', [
                    'start_date' => $filters['start_date'],
                    'end_date' => $filters['end_date'],
                ])
                ->with('error', 'PDF exports are limited to 1,000 records. Narrow the date range or download the full CSV.');
        }

        $rows = $records
            ->map(fn (Model $record): array => $reportCsv->rowFor($dataset, $record))
            ->all();

        return Pdf::loadView('admin.reports.pdf', [
            'report' => AdminReportCsv::reports()[$dataset],
            'rows' => $rows,
            'startDate' => $filters['start_date'],
            'endDate' => $filters['end_date'],
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'landscape')
            ->download(sprintf('admin-%s-%s-to-%s.pdf', $dataset, $filters['start_date'], $filters['end_date']));
    }

    private function validatedFilters(Request $request): array
    {
        $request->merge([
            'start_date' => $request->query('start_date', today()->startOfMonth()->format('Y-m-d')),
            'end_date' => $request->query('end_date', today()->format('Y-m-d')),
        ]);

        $filters = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:today'],
        ]);

        return [
            'start_date' => $filters['start_date'],
            'end_date' => $filters['end_date'],
            'start' => Carbon::createFromFormat('Y-m-d', $filters['start_date'])->startOfDay(),
            'end' => Carbon::createFromFormat('Y-m-d', $filters['end_date'])->endOfDay(),
        ];
    }
}
