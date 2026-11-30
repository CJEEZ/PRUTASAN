@extends('layouts.app')

@section('hideHeader')@endsection
@section('content')
<div class="flex w-full flex-col gap-6 p-3 sm:p-4 lg:flex-row lg:gap-6 lg:p-6" style="min-height:70vh;">
    <aside class="hidden w-full shrink-0 rounded bg-white p-4 shadow lg:block lg:w-64">
        @include('seller._sidebar')
    </aside>

    <div class="flex-1">
        @include('seller._mobile_nav')

        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ asset('ORNOSFARM_LOGOS.png') }}" alt="Ornos Farm" class="h-10 w-auto object-contain sm:h-12 lg:h-16">
                <div>
                    <h1 class="text-xl font-bold sm:text-2xl">Seller Dashboard</h1>
                    <p class="text-xs text-gray-600 sm:text-sm">Overview of sales and product inventory.</p>
                </div>
            </div>
        </div>

        <!-- Wallet / Balance Overview -->
        <div class="mb-6 rounded bg-white p-4 shadow sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="text-sm text-gray-500">Available to withdraw</div>
                    <div class="text-2xl font-semibold sm:text-3xl">₱{{ number_format($withdrawableBalance, 2) }}</div>
                </div>
                <div class="flex flex-col gap-2 sm:gap-3">
                    <div class="text-xs text-gray-500 sm:text-sm">My Payout Account<br>
                        @if($payoutPaymentMethods->isNotEmpty())
                            <span class="font-medium text-gray-800">
                                @php
                                    $defaultPayment = $payoutPaymentMethods->firstWhere('is_default', true) ?? $payoutPaymentMethods->first();
                                @endphp
                                @if($defaultPayment->type === 'card')
                                    GCash •••• {{ substr($defaultPayment->payout_account_number, -4) }}
                                @else
                                    {{ $defaultPayment->bank_name }} •••• {{ substr($defaultPayment->account_number, -4) }}
                                @endif
                            </span>
                        @else
                            <a href="{{ route('seller.bank_accounts') }}" class="font-medium text-emerald-700 underline">Add a payout account</a>
                        @endif
                    </div>
                </div>
            </div>

            @include('seller._withdrawal-form')

            <div class="mt-6">
                <h3 class="mb-3 text-sm font-semibold text-gray-700">Withdrawal Requests</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-gray-500">
                            <tr>
                                <th class="py-2">Date</th>
                                <th class="py-2">Amount</th>
                                <th class="py-2">Destination</th>
                                <th class="py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($withdrawalRequests as $withdrawal)
                            <tr class="border-t">
                                <td class="py-2">{{ $withdrawal->created_at->format('Y-m-d') }}</td>
                                <td class="py-2">₱{{ number_format($withdrawal->amount, 2) }}</td>
                                <td class="py-2">{{ $withdrawal->bank_name }} •••• {{ substr($withdrawal->account_number, -4) }}</td>
                                <td class="py-2">
                                    <span class="font-semibold {{ $withdrawal->status === 'paid' ? 'text-emerald-700' : ($withdrawal->status === 'rejected' ? 'text-red-700' : 'text-amber-700') }}">
                                        {{ ucfirst($withdrawal->status) }}
                                    </span>
                                    @if($withdrawal->admin_note)
                                        <p class="mt-1 max-w-xs text-xs text-gray-500">{{ $withdrawal->admin_note }}</p>
                                    @endif
                                    @if($withdrawal->reference)
                                        <p class="mt-1 text-xs text-gray-500">Ref: {{ $withdrawal->reference }}</p>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-gray-500">No withdrawal requests yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                <h3 class="mb-3 text-sm font-semibold text-gray-700">Recent Transactions</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-gray-500">
                            <tr>
                                <th class="py-2">Date</th>
                                <th class="py-2">Type / Description</th>
                                <th class="py-2">Amount</th>
                                <th class="py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                            <tr class="border-t">
                                <td class="py-2">{{ $order->created_at->copy()->setTimezone('Asia/Manila')->format('Y-m-d') }}</td>
                                <td class="py-2">Income from Order #{{ $order->order_number ?? $order->id }}</td>
                                <td class="py-2 text-green-600">+ ₱{{ number_format($order->total, 2) }}</td>
                                <td class="py-2">Completed</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-gray-500">No transactions yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="seller-summary flex gap-2 overflow-x-auto pb-1 md:grid md:grid-cols-3 md:overflow-visible mb-6">
            <div class="min-w-[130px] shrink-0 rounded-lg bg-white p-3 shadow md:min-w-0">
                <div class="text-xs text-gray-500">Total Sales</div>
                <div class="mt-1 text-lg font-semibold">₱{{ number_format($totalSales, 2) }}</div>
            </div>
            <div class="min-w-[130px] shrink-0 rounded-lg bg-white p-3 shadow md:min-w-0">
                <div class="text-xs text-gray-500">Total Orders</div>
                <div class="mt-1 text-lg font-semibold">{{ $ordersCount }}</div>
            </div>
            <div class="min-w-[130px] shrink-0 rounded-lg bg-white p-3 shadow md:min-w-0">
                <div class="text-xs text-gray-500">Products</div>
                <div class="mt-1 text-lg font-semibold">{{ $inventory->count() }}</div>
            </div>
        </div>

        <section class="mb-6 rounded-xl border border-slate-200 bg-white p-4 shadow sm:p-5">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-slate-900">Sales report</h2>
                <p class="mt-1 text-sm text-slate-600">Download an itemized CSV for a date range. It includes only your products, with saved tax and commission amounts.</p>
            </div>
            <form method="GET" action="{{ route('seller.reports.sales') }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label for="seller-report-start-date" class="mb-1 block text-sm font-medium text-slate-700">From</label>
                    <input id="seller-report-start-date" type="date" name="start_date" required max="{{ now()->format('Y-m-d') }}"
                           value="{{ old('start_date', now()->startOfMonth()->format('Y-m-d')) }}"
                           class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    @error('start_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="seller-report-end-date" class="mb-1 block text-sm font-medium text-slate-700">To</label>
                    <input id="seller-report-end-date" type="date" name="end_date" required max="{{ now()->format('Y-m-d') }}"
                           value="{{ old('end_date', now()->format('Y-m-d')) }}"
                           class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    @error('end_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800">
                    <i class="fas fa-download" aria-hidden="true"></i>
                    Download CSV
                </button>
            </form>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="bg-white p-4 shadow rounded">
                <h2 class="font-semibold mb-3">Product Inventory</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-gray-600">
                            <tr>
                                <th class="py-2">#</th>
                                <th class="py-2">Name</th>
                                <th class="py-2">Stock</th>
                                <th class="py-2">Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($inventory as $product)
                            <tr class="border-t">
                                <td class="py-2">{{ $product->id }}</td>
                                <td class="py-2">{{ $product->name }}</td>
                                <td class="py-2">{{ $product->stock }}</td>
                                <td class="py-2">₱{{ number_format($product->price, 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-gray-500">No products found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="bg-white p-4 shadow rounded">
                <h2 class="font-semibold mb-3">Recent Orders</h2>
                @if($recentOrders->isEmpty())
                    <p class="text-gray-500">No recent orders.</p>
                @else
                    <ul>
                        @foreach($recentOrders as $order)
                        <li class="border-b py-2">
                            <div class="flex justify-between">
                                <div>
                                    <div class="font-medium">Order #{{ $order->order_number ?? $order->id }}</div>
                                    <div class="text-sm text-gray-600">Placed: {{ $order->created_at->copy()->setTimezone('Asia/Manila')->format('Y-m-d H:i') }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-semibold">₱{{ number_format($order->total, 2) }}</div>
                                    <div class="text-sm text-gray-600">{{ ucfirst(str_replace('_', ' ', $order->sellerVisibleStatus())) }}</div>
                                </div>
                            </div>
                        </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</div>

@include('profile.payment-method-modal')
@endsection
