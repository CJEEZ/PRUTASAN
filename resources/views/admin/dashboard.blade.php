@extends('layouts.admin')

@section('page_title', 'Dashboard Overview')
@section('page_subtitle', 'System Statistics & Key Metrics')

@section('content')
<!-- Stats Grid -->
<div class="mb-4 grid grid-cols-1 gap-3 sm:mb-6 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
    <div class="stat-card rounded-2xl border border-blue-100 bg-white p-4 shadow-sm transition-shadow hover:shadow-md sm:p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-xs font-medium sm:text-sm">Total Orders</p>
                <p class="mt-1 text-lg font-bold text-gray-900 sm:text-2xl">{{ $totalOrders }}</p>
                <p class="mt-0.5 text-[10px] sm:text-xs {{ $analytics['orders_change']['class'] }}">
                    {{ number_format($analytics['current_month_orders']) }} this month · {{ $analytics['orders_change']['text'] }}
                </p>
            </div>
            <div class="rounded-xl bg-blue-50 p-2.5 sm:p-3">
                <i class="fas fa-shopping-cart text-lg text-blue-600 sm:text-xl"></i>
            </div>
        </div>
    </div>

    <div class="stat-card rounded-2xl border border-green-100 bg-white p-4 shadow-sm transition-shadow hover:shadow-md sm:p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-xs font-medium sm:text-sm">Total Order Value</p>
                <p class="mt-1 text-lg font-bold text-gray-900 sm:text-2xl">₱{{ number_format($totalRevenue, 0) }}</p>
                <p class="mt-0.5 text-[10px] sm:text-xs {{ $analytics['order_value_change']['class'] }}">
                    ₱{{ number_format($analytics['current_month_order_value'], 2) }} this month · {{ $analytics['order_value_change']['text'] }}
                </p>
            </div>
            <div class="rounded-xl bg-green-50 p-2.5 sm:p-3">
                <i class="fas fa-coins text-lg text-green-600 sm:text-xl"></i>
            </div>
        </div>
    </div>

    <div class="stat-card rounded-2xl border border-yellow-100 bg-white p-4 shadow-sm transition-shadow hover:shadow-md sm:p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-xs font-medium sm:text-sm">Pending Orders</p>
                <p class="mt-1 text-lg font-bold text-yellow-600 sm:text-2xl">{{ $pendingOrders }}</p>
                <p class="mt-0.5 text-[10px] text-yellow-600 sm:text-xs"><i class="fas fa-clock mr-1"></i>Need Attention</p>
            </div>
            <div class="rounded-xl bg-yellow-50 p-2.5 sm:p-3">
                <i class="fas fa-hourglass-half text-lg text-yellow-600 sm:text-xl"></i>
            </div>
        </div>
    </div>

    <div class="stat-card rounded-2xl border border-purple-100 bg-white p-4 shadow-sm transition-shadow hover:shadow-md sm:p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-xs font-medium sm:text-sm">Total Customers</p>
                <p class="mt-1 text-lg font-bold text-gray-900 sm:text-2xl">{{ $totalCustomers }}</p>
                <p class="mt-0.5 text-[10px] sm:text-xs {{ $analytics['customers_change']['class'] }}">
                    {{ number_format($analytics['current_month_customers']) }} new this month · {{ $analytics['customers_change']['text'] }}
                </p>
            </div>
            <div class="rounded-xl bg-purple-50 p-2.5 sm:p-3">
                <i class="fas fa-users text-lg text-purple-600 sm:text-xl"></i>
            </div>
        </div>
    </div>
</div>

        <!-- Additional Stats -->
        <div class="mb-6 grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3">
            <!-- Completed Orders -->
            <div class="rounded-lg bg-white p-3 shadow sm:p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Completed Orders</p>
                        <p class="mt-1 text-lg font-bold text-gray-900 sm:text-xl">{{ $completedOrders }}</p>
                    </div>
                    <div class="rounded-lg bg-green-100 p-2">
                        <svg class="h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- New Customers -->
            <div class="rounded-lg bg-white p-3 shadow sm:p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">New Customers This Month</p>
                        <p class="mt-1 text-lg font-bold text-gray-900 sm:text-xl">{{ number_format($analytics['current_month_customers']) }}</p>
                    </div>
                    <div class="rounded-lg bg-indigo-100 p-2">
                        <svg class="h-5 w-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.856-1.487M15 10a3 3 0 11-6 0 3 3 0 016 0zM6 20H1v-2a6 6 0 016-6v0"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Order Status Summary -->
            <div class="col-span-2 rounded-lg bg-white p-3 shadow sm:p-4 md:col-span-1">
                <p class="mb-3 text-xs font-medium text-gray-500">Order Status Breakdown</p>
                <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-[10px] sm:text-xs">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Pending:</span>
                        <span class="font-semibold text-yellow-600">{{ $ordersByStatus['pending'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Confirmed:</span>
                        <span class="font-semibold text-blue-600">{{ $ordersByStatus['confirmed'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Shipped:</span>
                        <span class="font-semibold text-purple-600">{{ $ordersByStatus['shipped'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Delivered:</span>
                        <span class="font-semibold text-green-600">{{ $ordersByStatus['delivered'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Cancelled:</span>
                        <span class="font-semibold text-red-600">{{ $ordersByStatus['cancelled'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Return Requested:</span>
                        <span class="font-semibold text-orange-600">{{ $ordersByStatus['return_requested'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        <section class="mb-6 space-y-4" aria-labelledby="admin-analytics-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Live from order records</p>
                    <h2 id="admin-analytics-title" class="mt-1 text-xl font-bold text-slate-900">Sales analytics</h2>
                    <p class="mt-1 text-sm text-slate-600">Monthly order value and volume for the last six months.</p>
                </div>
                <a href="{{ route('admin.reports.index') }}" class="text-sm font-semibold text-emerald-700 underline underline-offset-2 hover:text-emerald-900">
                    Open detailed reports
                </a>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="font-semibold text-slate-900">Monthly order value</h3>
                    <p class="mt-1 text-xs text-slate-500">Gross value of orders by the date they were placed.</p>
                    <div class="mt-4 h-64">
                        <canvas id="adminMonthlyOrderValue" role="img" aria-label="Monthly order value chart"></canvas>
                    </div>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="font-semibold text-slate-900">Monthly orders</h3>
                    <p class="mt-1 text-xs text-slate-500">Number of orders placed each month.</p>
                    <div class="mt-4 h-64">
                        <canvas id="adminMonthlyOrders" role="img" aria-label="Monthly order count chart"></canvas>
                    </div>
                </article>
            </div>

            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-slate-900">Top products this month</h3>
                        <p class="mt-1 text-xs text-slate-500">Ranked by quantity in non-cancelled orders.</p>
                    </div>
                    <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-emerald-700 underline underline-offset-2">Manage products</a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[480px] text-left text-sm">
                        <thead class="border-b border-slate-100 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="py-2 pr-4">Product</th>
                                <th class="px-4 py-2 text-right">Quantity sold</th>
                                <th class="py-2 pl-4 text-right">Item sales</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($analytics['top_products'] as $product)
                                <tr>
                                    <td class="py-3 pr-4 font-medium text-slate-900">{{ $product->product_name }} <span class="font-normal text-slate-500">{{ $product->unit }}</span></td>
                                    <td class="px-4 py-3 text-right text-slate-700">{{ number_format((int) $product->quantity_sold) }}</td>
                                    <td class="py-3 pl-4 text-right font-semibold text-slate-900">₱{{ number_format((float) $product->sales_total, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-5 text-center text-sm text-slate-500">No product sales this month yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>

        <!-- Recent Orders Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">Recent Orders</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order #</th>
                            <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                            <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                            <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                            <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($recentOrders as $order)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-3 sm:px-6 py-4 whitespace-normal sm:whitespace-nowrap text-sm font-semibold text-gray-900">
                                    {{ $order->order_number }}
                                </td>
                                <td class="px-3 sm:px-6 py-4 whitespace-normal sm:whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ optional($order->user)->name ?? 'Unknown Customer' }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ optional($order->user)->email ?? 'No email available' }}
                                    </div>
                                </td>
                                <td class="px-3 sm:px-6 py-4 whitespace-normal sm:whitespace-nowrap text-sm text-gray-600">
                                    {{ $order->items->count() }} item(s)
                                </td>
                                <td class="px-3 sm:px-6 py-4 whitespace-normal sm:whitespace-nowrap text-sm text-gray-600">
                                    {{ $order->created_at->copy()->setTimezone('Asia/Manila')->format('M d, Y') }}
                                </td>
                                <td class="px-3 sm:px-6 py-4 whitespace-normal sm:whitespace-nowrap text-sm font-semibold text-orange-600">
                                    ₱{{ number_format($order->total, 2) }}
                                </td>
                                <td class="px-3 sm:px-6 py-4 whitespace-normal sm:whitespace-nowrap">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                                        @if($order->status === 'pending') bg-yellow-100 text-yellow-800
                                        @elseif($order->status === 'confirmed') bg-blue-100 text-blue-800
                                        @elseif($order->status === 'shipped') bg-purple-100 text-purple-800
                                        @elseif($order->status === 'delivered') bg-green-100 text-green-800
                                        @else bg-red-100 text-red-800 @endif">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                </td>
                                <td class="px-3 sm:px-6 py-4 whitespace-normal sm:whitespace-nowrap text-sm">
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="text-orange-600 hover:text-orange-700 font-medium">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                                    No orders yet
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Management Links -->
        <div class="mt-6 grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-lg bg-white p-4 shadow transition hover:shadow-lg">
                <h3 class="mb-1 text-base font-bold text-gray-900">Product Management</h3>
                <p class="mb-3 text-xs text-gray-600">Add, edit, or remove products from your catalog</p>
                <a href="{{ route('admin.products.index') }}" class="text-orange-600 hover:text-orange-700 font-medium">
                    Manage Products →
                </a>
            </div>

            <div class="rounded-lg bg-white p-4 shadow transition hover:shadow-lg">
                <h3 class="mb-1 text-base font-bold text-gray-900">Order Management</h3>
                <p class="mb-3 text-xs text-gray-600">View and update order statuses</p>
                <a href="{{ route('admin.orders.index') }}" class="text-orange-600 hover:text-orange-700 font-medium">
                    Manage Orders →
                </a>
            </div>

            <div class="rounded-lg bg-white p-4 shadow transition hover:shadow-lg">
                <div class="mb-1 flex items-center justify-between gap-3">
                    <h3 class="text-base font-bold text-gray-900">Seller Withdrawals</h3>
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                        {{ number_format($pendingWithdrawals) }} pending
                    </span>
                </div>
                <p class="mb-3 text-xs text-gray-600">Review seller payout requests and record completed transfers.</p>
                <a href="{{ route('admin.financial.index') }}#withdrawals" class="text-orange-600 hover:text-orange-700 font-medium">
                    Review Withdrawals →
                </a>
            </div>

            <div class="rounded-lg bg-white p-4 shadow transition hover:shadow-lg">
                <div class="mb-1 flex items-center justify-between gap-3">
                    <h3 class="text-base font-bold text-gray-900">Your Platform Commission</h3>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                        ₱{{ number_format($availableAdminCommissionInCents / 100, 2) }}
                    </span>
                </div>
                <p class="mb-3 text-xs text-gray-600">Available from paid, delivered or completed orders.</p>
                <a href="{{ route('admin.financial.index') }}#admin-commission" class="text-orange-600 hover:text-orange-700 font-medium">
                    Record Your Payout →
                </a>
            </div>

            <div class="rounded-lg bg-white p-4 shadow transition hover:shadow-lg">
                <h3 class="mb-1 text-base font-bold text-gray-900">Customer Inquiries</h3>
                <p class="mb-3 text-xs text-gray-600">View customer messages and communication</p>
                <a href="{{ route('admin.inquiries.index') }}" class="text-orange-600 hover:text-orange-700 font-medium">
                    View Inquiries →
                </a>
            </div>


        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const monthLabels = @json($analytics['monthly_labels']);
        const orderValues = @json($analytics['monthly_order_values']);
        const orderCounts = @json($analytics['monthly_order_counts']);
        const valueCanvas = document.getElementById('adminMonthlyOrderValue');
        const orderCanvas = document.getElementById('adminMonthlyOrders');

        if (typeof Chart === 'undefined') return;

        if (valueCanvas) {
            new Chart(valueCanvas, {
                type: 'line',
                data: {
                    labels: monthLabels,
                    datasets: [{
                        label: 'Order value',
                        data: orderValues,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.12)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 3,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: context => ' ₱' + Number(context.raw || 0).toLocaleString('en-PH', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2,
                                }),
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: value => '₱' + Number(value).toLocaleString('en-PH', { notation: 'compact' }),
                            },
                        },
                    },
                },
            });
        }

        if (orderCanvas) {
            new Chart(orderCanvas, {
                type: 'bar',
                data: {
                    labels: monthLabels,
                    datasets: [{
                        label: 'Orders',
                        data: orderCounts,
                        backgroundColor: '#3b82f6',
                        borderRadius: 5,
                        maxBarThickness: 42,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                        },
                    },
                },
            });
        }
    });
</script>
@endsection
