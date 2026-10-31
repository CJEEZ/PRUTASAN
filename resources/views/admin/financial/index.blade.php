@extends('layouts.admin')

@section('page_title', 'Financial & Revenue')
@section('page_subtitle', 'Business Analytics & Revenue Reports')

@section('content')
@php
    $platformRevenue = max(0, $totalRevenue - $sellerCommissions);
@endphp

<div class="space-y-5 sm:space-y-6">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-600 px-5 py-6 text-white shadow-lg sm:px-7 sm:py-7">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full border-[24px] border-white/5"></div>
        <div class="absolute -bottom-20 right-24 h-44 w-44 rounded-full bg-white/5"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-100">Admin overview</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Financial performance</h2>
                <p class="mt-2 max-w-xl text-sm text-emerald-50/90">A clear view of revenue, orders, and recent business activity.</p>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-2 text-xs font-semibold text-white backdrop-blur">
                <i class="far fa-calendar-alt"></i>
                <span>Year to date · {{ now()->format('Y') }}</span>
            </div>
        </div>
    </section>

    <section aria-label="Revenue summary" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4 sm:gap-4">
        <article class="group min-w-0 rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">Total revenue</p>
                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">₱{{ number_format($totalRevenue, 2) }}</p>
                    <p class="mt-2 text-xs text-slate-500">Across all orders</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><i class="fas fa-coins"></i></span>
            </div>
        </article>

        <article class="group min-w-0 rounded-2xl border border-blue-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">Revenue this month</p>
                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">₱{{ number_format($monthlyRevenue, 2) }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ now()->format('F Y') }}</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><i class="fas fa-calendar-day"></i></span>
            </div>
        </article>

        <article class="group min-w-0 rounded-2xl border border-violet-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">Total orders</p>
                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ number_format($totalOrders) }}</p>
                    <p class="mt-2 text-xs text-slate-500">All order statuses</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><i class="fas fa-receipt"></i></span>
            </div>
        </article>

        <article class="group min-w-0 rounded-2xl border border-amber-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">Average order value</p>
                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">₱{{ number_format($avgOrderValue, 2) }}</p>
                    <p class="mt-2 text-xs text-slate-500">Average per order</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fas fa-chart-line"></i></span>
            </div>
        </article>
    </section>

    <section aria-label="Revenue charts" class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-5">
        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 xl:col-span-3">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Monthly revenue</h3>
                    <p class="mt-1 text-xs text-slate-500">Revenue earned each month in {{ now()->format('Y') }}</p>
                </div>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">12-month view</span>
            </div>
            <div class="relative h-64 w-full sm:h-72">
                <canvas id="revenueChart" class="block h-full w-full"></canvas>
            </div>
        </article>

        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 xl:col-span-2">
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-900">Revenue distribution</h3>
                <p class="mt-1 text-xs text-slate-500">Estimated platform and seller share</p>
            </div>
            <div class="relative mx-auto h-64 w-full max-w-md sm:h-72">
                <canvas id="distributionChart" class="block h-full w-full"></canvas>
            </div>
            <p class="mt-3 text-center text-[11px] leading-5 text-slate-400">Seller commission is estimated at 10% of total revenue.</p>
        </article>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div>
                <h3 class="text-base font-bold text-slate-900">Recent transactions</h3>
                <p class="mt-1 text-xs text-slate-500">The latest 10 orders across your store</p>
            </div>
            <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-emerald-200 px-4 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-50">
                View all orders <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px]">
                <thead>
                    <tr class="bg-slate-50/80">
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Order</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Customer</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500">Amount</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Date</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentOrders as $order)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">
                            <a class="text-emerald-700 hover:text-emerald-800" href="{{ route('admin.orders.show', $order->id) }}">#{{ $order->order_number }}</a>
                        </td>
                        <td class="px-5 py-4 text-sm text-slate-700">{{ $order->user->name ?? 'N/A' }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-bold text-slate-900">₱{{ number_format($order->total, 2) }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">{{ $order->created_at->format('M d, Y · H:i') }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @php
                                $statusClass = match($order->status) {
                                    'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/10',
                                    'shipped' => 'bg-blue-50 text-blue-700 ring-blue-600/10',
                                    default => 'bg-slate-100 text-slate-600 ring-slate-500/10',
                                };
                            @endphp
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ ucfirst($order->status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center">
                            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400"><i class="fas fa-receipt"></i></span>
                            <p class="mt-3 text-sm font-semibold text-slate-700">No transactions yet</p>
                            <p class="mt-1 text-xs text-slate-500">Orders will appear here as soon as customers place them.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        const revenueGradient = revenueCtx.getContext('2d').createLinearGradient(0, 0, 0, 300);
        revenueGradient.addColorStop(0, 'rgba(16, 185, 129, 0.22)');
        revenueGradient.addColorStop(1, 'rgba(16, 185, 129, 0.01)');

        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: @json($monthlyRevenueLabels),
                datasets: [{
                    label: 'Revenue',
                    data: @json($monthlyRevenueData),
                    borderColor: '#10B981',
                    backgroundColor: revenueGradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#10B981',
                    pointBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: context => ' ₱' + Number(context.raw || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', maxRotation: 0, autoSkip: true }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.16)', drawBorder: false },
                        ticks: {
                            color: '#64748b',
                            maxTicksLimit: 5,
                            callback: value => '₱' + Number(value).toLocaleString('en-PH', { notation: 'compact', maximumFractionDigits: 1 })
                        }
                    }
                }
            }
        });
    }

    const distributionCtx = document.getElementById('distributionChart');
    if (distributionCtx) {
        const revenueDistribution = [{{ $platformRevenue }}, {{ $sellerCommissions }}];
        const revenueDistributionTotal = revenueDistribution.reduce((sum, value) => sum + value, 0);

        new Chart(distributionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Platform share', 'Seller commission'],
                datasets: [{
                    data: revenueDistribution,
                    backgroundColor: ['#059669', '#f59e0b'],
                    borderColor: '#fff',
                    borderWidth: 4,
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 18,
                            color: '#475569',
                            generateLabels(chart) {
                                const dataset = chart.data.datasets[0];
                                const total = dataset.data.reduce((sum, value) => sum + value, 0);

                                return chart.data.labels.map((label, index) => ({
                                    text: `${label}: ${total > 0 ? ((dataset.data[index] / total) * 100).toFixed(0) : 0}%`,
                                    fillStyle: dataset.backgroundColor[index],
                                    strokeStyle: dataset.borderColor,
                                    lineWidth: dataset.borderWidth,
                                    hidden: !chart.getDataVisibility(index),
                                    index,
                                }));
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const amount = Number(context.raw || 0);
                                const percentage = revenueDistributionTotal > 0 ? ((amount / revenueDistributionTotal) * 100).toFixed(1) : '0.0';
                                return `${context.label}: ₱${amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
</script>
@endsection
