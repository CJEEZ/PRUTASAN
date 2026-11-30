@extends('layouts.app')

@section('hideHeader')@endsection

@section('content')
<div class="mx-auto min-h-[70vh] w-full max-w-7xl px-3 py-4 sm:px-5 lg:px-6 lg:py-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:gap-6">
        <aside class="hidden w-64 shrink-0 rounded-xl bg-white p-4 shadow lg:block">
            @include('seller._sidebar')
        </aside>

        <div class="w-full lg:hidden">
            @include('seller._mobile_nav')
        </div>

        <main class="min-w-0 flex-1">
            <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-4 py-4 sm:px-6">
                    <h2 class="text-lg font-semibold text-gray-900 sm:text-xl">Shipment Tracking</h2>
                    <p class="mt-1 break-all text-sm text-gray-500">
                        Order #{{ $order->order_number ?? $order->id }} • {{ $order->created_at->copy()->setTimezone('Asia/Manila')->format('Y-m-d') }}
                    </p>
                </div>

                <div class="space-y-5 p-4 sm:p-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="min-w-0 rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h3 class="mb-3 font-semibold text-gray-900">Order Details</h3>
                            <dl class="space-y-2 text-sm text-gray-700">
                                <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between">
                                    <dt class="font-medium text-gray-500">Customer</dt>
                                    <dd class="break-words text-gray-900 sm:text-right">{{ $order->full_name ?? 'Customer' }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="font-medium text-gray-500">Total</dt>
                                    <dd class="font-semibold text-gray-900">₱{{ number_format($order->total, 2) }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="font-medium text-gray-500">Status</dt>
                                    <dd class="font-semibold capitalize text-gray-900">{{ str_replace('_', ' ', $order->status) }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="min-w-0 rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h3 class="mb-3 font-semibold text-gray-900">Delivery Address</h3>
                            <p class="break-words text-sm leading-6 text-gray-700">
                                {{ collect([$order->street_address, $order->barangay, $order->city, $order->province, $order->postal_code])->filter()->implode(', ') }}
                            </p>
                            @if($order->phone)
                                <p class="mt-2 break-all text-sm text-gray-700"><span class="font-medium text-gray-500">Phone:</span> {{ $order->phone }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <h3 class="mb-3 font-semibold text-gray-900">Shipment Information</h3>
                        @if($shipment)
                            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                <div class="min-w-0 rounded-md bg-white p-3 ring-1 ring-gray-100">
                                    <dt class="text-xs font-medium uppercase text-gray-500">Tracking number</dt>
                                    <dd class="mt-1 break-all font-semibold text-gray-900">{{ $shipment->tracking_number }}</dd>
                                </div>
                                <div class="rounded-md bg-white p-3 ring-1 ring-gray-100">
                                    <dt class="text-xs font-medium uppercase text-gray-500">Carrier</dt>
                                    <dd class="mt-1 font-semibold text-gray-900">{{ $shipment->carrier ?: '-' }}</dd>
                                </div>
                                <div class="rounded-md bg-white p-3 ring-1 ring-gray-100">
                                    <dt class="text-xs font-medium uppercase text-gray-500">Status</dt>
                                    <dd class="mt-1 font-semibold capitalize text-gray-900">{{ str_replace('_', ' ', $shipment->status) }}</dd>
                                </div>
                                <div class="rounded-md bg-white p-3 ring-1 ring-gray-100">
                                    <dt class="text-xs font-medium uppercase text-gray-500">Shipped at</dt>
                                    <dd class="mt-1 font-semibold text-gray-900">{{ $shipment->shipped_at ? $shipment->shipped_at->format('Y-m-d') : '-' }}</dd>
                                </div>
                            </dl>
                        @else
                            <p class="text-sm text-gray-600">No shipment record was found for this order.</p>
                        @endif
                    </div>

                    <div class="flex flex-col gap-2 border-t border-gray-100 pt-5 sm:flex-row sm:flex-wrap">
                        <a href="{{ route('seller.orders.detail', $order->id) }}" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-gray-200 px-4 py-2 text-center text-sm font-semibold text-gray-800 hover:bg-gray-300">
                            Back to Order
                        </a>
                        <a href="{{ route('seller.shipments') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-orange-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-orange-700">
                            View All Shipments
                        </a>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>
@endsection

