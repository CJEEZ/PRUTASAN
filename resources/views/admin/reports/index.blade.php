@extends('layouts.admin')

@section('page_title', 'Admin Reports')
@section('page_subtitle', 'Date-filtered exports and operational summaries')

@section('content')
<div class="w-full min-w-0 space-y-5 sm:space-y-6">
    @if(session('error'))
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 xl:items-end">
            <div>
                <label for="report-start-date" class="mb-1 block text-sm font-semibold text-slate-700">From</label>
                <input id="report-start-date" type="date" name="start_date" required max="{{ now()->format('Y-m-d') }}"
                       value="{{ $filters['start_date'] }}"
                       class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                @error('start_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="report-end-date" class="mb-1 block text-sm font-semibold text-slate-700">To</label>
                <input id="report-end-date" type="date" name="end_date" required max="{{ now()->format('Y-m-d') }}"
                       value="{{ $filters['end_date'] }}"
                       class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                @error('end_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800">
                <i class="fas fa-filter" aria-hidden="true"></i>
                Apply date range
            </button>
        </form>
        <p class="mt-3 text-xs text-slate-500">The selected dates apply to each record’s creation date, except rider commissions, which use the earned date. PDFs include up to 1,000 records; CSV exports include all matching records.</p>
    </section>

    <section aria-label="Admin report summary" class="grid grid-cols-2 gap-3 lg:grid-cols-4 sm:gap-4">
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Orders</p>
            <p class="mt-2 text-xl font-bold text-slate-900">{{ number_format($summary['orders']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Gross value ₱{{ number_format($summary['order_value'], 2) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Products added</p>
            <p class="mt-2 text-xl font-bold text-slate-900">{{ number_format($summary['products']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($summary['stock_units']) }} current units in these listings</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">User accounts added</p>
            <p class="mt-2 text-xl font-bold text-slate-900">{{ number_format($summary['users']) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Rider commissions earned</p>
            <p class="mt-2 text-xl font-bold text-slate-900">₱{{ number_format($summary['commissions'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($summary['commission_count']) }} commission records</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Seller withdrawals</p>
            <p class="mt-2 text-xl font-bold text-slate-900">₱{{ number_format($summary['withdrawals'], 2) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Platform commission withdrawals</p>
            <p class="mt-2 text-xl font-bold text-slate-900">₱{{ number_format($summary['admin_withdrawals'], 2) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Inquiries</p>
            <p class="mt-2 text-xl font-bold text-slate-900">{{ number_format($summary['inquiries']) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Rider applications</p>
            <p class="mt-2 text-xl font-bold text-slate-900">{{ number_format($summary['driver_applications']) }}</p>
        </article>
    </section>

    @foreach(collect($reports)->groupBy('group', true) as $group => $groupReports)
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4">
                <h2 class="text-base font-bold text-slate-900">{{ $group }}</h2>
                <p class="mt-1 text-xs text-slate-500">Download a spreadsheet-ready CSV for {{ $filters['start_date'] }} to {{ $filters['end_date'] }}.</p>
            </div>
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach($groupReports as $dataset => $report)
                    <article class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 p-4">
                        <div>
                            <h3 class="font-semibold text-slate-900">{{ $report['label'] }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $report['description'] }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('admin.reports.pdf', ['dataset' => $dataset, 'start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]) }}"
                               class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50">
                                <i class="fas fa-file-pdf" aria-hidden="true"></i>
                                Download PDF
                            </a>
                            <a href="{{ route('admin.reports.export', ['dataset' => $dataset, 'start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]) }}"
                               class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i class="fas fa-file-csv" aria-hidden="true"></i>
                                Download CSV
                            </a>
                        </div>
                        <div class="flex flex-wrap gap-x-4 gap-y-1 border-t border-slate-100 pt-3">
                            @foreach($report['manage'] as $manageLink)
                                <a href="{{ route($manageLink['route']) }}@if(!empty($manageLink['fragment']))#{{ $manageLink['fragment'] }}@endif"
                                   class="text-xs font-semibold text-blue-700 underline decoration-blue-300 underline-offset-2 hover:text-blue-900">
                                    {{ $manageLink['label'] }} in admin
                                </a>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="flex flex-col gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="font-semibold text-blue-950">Detailed seller sales</h2>
            <p class="mt-1 text-sm text-blue-800">Use the existing itemized report for product-level sales, taxes, and seller commissions.</p>
        </div>
        <a href="{{ route('admin.financial.sales-report', ['start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]) }}"
           class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-800">
            <i class="fas fa-chart-line" aria-hidden="true"></i>
            Open sales report
        </a>
    </section>
</div>
@endsection
