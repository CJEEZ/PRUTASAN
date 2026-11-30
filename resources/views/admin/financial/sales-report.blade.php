@extends('layouts.admin')

@section('page_title', 'Sales Report')
@section('page_subtitle', 'Itemized seller sales, tax, and commission')

@section('content')
<div class="w-full min-w-0 space-y-5 sm:space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('admin.financial.sales-report') }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:items-end">
            <div>
                <label for="sales-report-start-date" class="mb-1 block text-sm font-semibold text-slate-700">From</label>
                <input id="sales-report-start-date" type="date" name="start_date" required max="{{ now()->format('Y-m-d') }}"
                       value="{{ $filters['start_date'] }}"
                       class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                @error('start_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="sales-report-end-date" class="mb-1 block text-sm font-semibold text-slate-700">To</label>
                <input id="sales-report-end-date" type="date" name="end_date" required max="{{ now()->format('Y-m-d') }}"
                       value="{{ $filters['end_date'] }}"
                       class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                @error('end_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="sales-report-seller" class="mb-1 block text-sm font-semibold text-slate-700">Seller</label>
                <select id="sales-report-seller" name="seller_id"
                        class="min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    <option value="">All sellers</option>
                    @foreach($sellers as $seller)
                        <option value="{{ $seller->id }}" @selected($filters['seller_id'] === $seller->id)>
                            {{ $seller->name }}
                        </option>
                    @endforeach
                </select>
                @error('seller_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800">
                <i class="fas fa-filter" aria-hidden="true"></i>
                Apply filters
            </button>
        </form>

        <form method="GET" action="{{ route('admin.financial.sales-report.export') }}" class="mt-4 flex justify-end border-t border-slate-100 pt-4">
            <input type="hidden" name="start_date" value="{{ $filters['start_date'] }}">
            <input type="hidden" name="end_date" value="{{ $filters['end_date'] }}">
            @if($filters['seller_id'] !== null)
                <input type="hidden" name="seller_id" value="{{ $filters['seller_id'] }}">
            @endif
            <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50">
                <i class="fas fa-download" aria-hidden="true"></i>
                Download CSV
            </button>
        </form>
    </section>

    <section aria-label="Sales report totals" class="grid grid-cols-2 gap-3 lg:grid-cols-5 sm:gap-4">
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Orders</p>
            <p class="mt-2 text-xl font-bold text-slate-900">{{ number_format($summary['order_count']) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Product sales</p>
            <p class="mt-2 text-xl font-bold text-slate-900">₱{{ number_format($summary['subtotal'], 2) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Product tax</p>
            <p class="mt-2 text-xl font-bold text-slate-900">₱{{ number_format($summary['tax_total'], 2) }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Seller commission</p>
            <p class="mt-2 text-xl font-bold text-slate-900">₱{{ number_format($summary['commission_total'], 2) }}</p>
        </article>
        <article class="col-span-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm lg:col-span-1">
            <p class="text-xs font-medium text-emerald-800">Seller net</p>
            <p class="mt-2 text-xl font-bold text-emerald-950">₱{{ number_format($summary['seller_net'], 2) }}</p>
        </article>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Itemized sales</h2>
                <p class="mt-1 text-xs text-slate-500">{{ number_format($summary['item_count']) }} product lines in the selected range</p>
            </div>
            <span class="text-xs text-slate-500">{{ $filters['start_date'] }} to {{ $filters['end_date'] }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Seller</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Qty</th>
                        <th class="px-4 py-3">Subtotal</th>
                        <th class="px-4 py-3">Tax</th>
                        <th class="px-4 py-3">Commission</th>
                        <th class="px-4 py-3">Seller net</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        @php
                            $subtotalCents = (int) round((float) $item->subtotal * 100);
                            $taxCents = (int) round((float) ($item->tax_amount ?? 0) * 100);
                            $commissionCents = (int) round((float) ($item->commission_amount ?? 0) * 100);
                        @endphp
                        <tr class="text-slate-700">
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900">{{ $item->order?->order_number ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $item->order?->created_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d') ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $item->product?->seller?->name ?? 'Unknown seller' }}</td>
                            <td class="px-4 py-3">{{ $item->product?->name ?? 'Product unavailable' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $item->quantity }} {{ $item->product?->unit }}</td>
                            <td class="whitespace-nowrap px-4 py-3">₱{{ number_format($subtotalCents / 100, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">₱{{ number_format($taxCents / 100, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">₱{{ number_format($commissionCents / 100, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-emerald-800">₱{{ number_format(($subtotalCents - $taxCents - $commissionCents) / 100, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                {{ ucfirst(str_replace('_', ' ', $item->order?->status ?? '-')) }}
                                <span class="block text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $item->order?->payment_status ?? '-')) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-10 text-center text-sm text-slate-500">No sales matched the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 sm:px-5">
                {{ $items->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
