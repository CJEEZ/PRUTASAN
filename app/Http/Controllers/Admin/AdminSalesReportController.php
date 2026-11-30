<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SalesReportCsv;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSalesReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $itemsQuery = app(SalesReportCsv::class)->query(
            $filters['start'],
            $filters['end'],
            $filters['seller_id'],
            true
        );

        $summaryQuery = clone $itemsQuery;
        $summaryQuery->setEagerLoads([])->reorder();
        $summary = $summaryQuery->selectRaw(
            'COUNT(DISTINCT order_id) as order_count, COUNT(*) as item_count, '
            .'COALESCE(SUM(subtotal), 0) as subtotal, '
            .'COALESCE(SUM(tax_amount), 0) as tax_total, '
            .'COALESCE(SUM(commission_amount), 0) as commission_total'
        )->first();

        $summary = [
            'order_count' => (int) $summary->order_count,
            'item_count' => (int) $summary->item_count,
            'subtotal' => (float) $summary->subtotal,
            'tax_total' => (float) $summary->tax_total,
            'commission_total' => (float) $summary->commission_total,
            'seller_net' => max(
                0,
                (float) $summary->subtotal
                    - (float) $summary->tax_total
                    - (float) $summary->commission_total
            ),
        ];

        $items = $itemsQuery->paginate(25)->withQueryString();
        $sellers = User::query()
            ->where('role', 'seller')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.financial.sales-report', compact('filters', 'items', 'sellers', 'summary'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $items = app(SalesReportCsv::class)->query(
            $filters['start'],
            $filters['end'],
            $filters['seller_id'],
            true
        );

        $filename = \sprintf(
            'admin-sales-%s-to-%s.csv',
            $filters['start_date'],
            $filters['end_date']
        );

        return app(SalesReportCsv::class)->download($items, $filename, true);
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
            'seller_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(
                    static fn (QueryBuilder $query) => $query->where('role', 'seller')
                ),
            ],
        ]);

        return [
            'start_date' => $filters['start_date'],
            'end_date' => $filters['end_date'],
            'start' => Carbon::createFromFormat('Y-m-d', $filters['start_date'])->startOfDay(),
            'end' => Carbon::createFromFormat('Y-m-d', $filters['end_date'])->endOfDay(),
            'seller_id' => isset($filters['seller_id']) ? (int) $filters['seller_id'] : null,
        ];
    }
}
