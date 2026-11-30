@extends('layouts.app')

@section('hideHeader')@endsection

@section('content')
<div class="flex min-h-[70vh] w-full items-start gap-4 p-3 sm:gap-6 sm:p-6">
    <aside class="hidden w-64 shrink-0 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm md:block">
        @include('seller._sidebar')
    </aside>

    <div class="min-w-0 flex-1 space-y-4">
        <div class="md:hidden">
            @include('seller._mobile_nav')
        </div>

        <div class="min-w-0 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:p-6">
            <div class="mb-5 flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold text-gray-900 sm:text-2xl">Orders</h2>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600">{{ $orders->total() }} total</span>
            </div>

            @if(session('success'))
                <div role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if(session('error') || $errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ session('error') ?? $errors->first() }}</div>
            @endif

            @forelse($orders as $order)
                <div class="mb-4 min-w-0 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm last:mb-0 sm:p-5">
                    <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="break-words text-xs font-medium text-gray-500 sm:text-sm">Order #{{ $order->order_number ?? $order->id }} <span class="px-1 text-gray-300">•</span> {{ $order->created_at->copy()->setTimezone('Asia/Manila')->format('M d, Y') }}</div>
                            <div class="mt-1 break-words font-semibold text-gray-900">{{ $order->full_name ?? 'Customer' }}</div>
                            <div class="mt-1 text-xs text-gray-500">Fulfillment: {{ $order->shippingMethodLabel() }}</div>
                            <div class="mt-1 text-lg font-bold text-gray-900">₱{{ number_format($order->total,2) }}</div>
                        </div>
                        <div class="w-full min-w-0 sm:w-auto sm:max-w-sm sm:text-right">
                            @php
                                $sellerStatusLabels = ['pending' => 'Pending', 'preparing' => 'Preparing', 'ready_for_pickup' => 'To Ship', 'shipped' => 'Shipped', 'in_transit' => 'In Transit', 'out_for_delivery' => 'Out for Delivery', 'to_receive' => 'To Receive', 'delivered' => 'Delivered', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
                                if ($order->isFarmPickup()) {
                                    $sellerStatusLabels['ready_for_pickup'] = 'Ready for Farm Pickup';
                                    $sellerStatusLabels['delivered'] = 'Picked Up by Customer';
                                }
                                $visibleStatus = $order->sellerVisibleStatus();
                            @endphp
                            <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                <span class="text-xs text-gray-500">Seller-managed status</span>
                                <span class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700">{{ $sellerStatusLabels[$visibleStatus] ?? ucfirst(str_replace('_', ' ', $visibleStatus)) }}</span>
                            </div>
                            @if($order->isFarmPickup())
                                <div class="mt-2 break-all text-sm text-gray-600">Pickup reference: <span class="font-medium text-orange-600">{{ $order->tracking_number }}</span></div>
                            @elseif($order->shipment)
                                <div class="mt-2 break-all text-sm text-gray-600 sm:break-words">Tracking: <a href="{{ route('seller.orders.track', $order) }}" class="font-medium text-orange-600 hover:underline">{{ $order->shipment->tracking_number }}</a></div>
                            @else
                                <div class="mt-2 break-all text-sm text-gray-500">Tracking number assigned: {{ $order->tracking_number }}</div>
                            @endif
                            @if($order->hasRiderHandoff())
                                <div class="mt-3 rounded-xl border border-emerald-100 bg-emerald-50 p-3 text-left text-xs leading-relaxed text-emerald-900 sm:max-w-sm sm:ml-auto">
                                    <p class="font-semibold"><i class="fas fa-truck mr-1.5" aria-hidden="true"></i>Rider delivery update</p>
                                    @if($order->shipment?->driver)
                                        <p class="mt-1 break-words">Rider: {{ $order->shipment->driver->name }}</p>
                                    @endif
                                    <p class="mt-1">Last known area: {{ $order->current_location ?: ($order->driver_location_updated_at ? 'GPS location shared' : 'Waiting for rider location') }}</p>
                                    @if($order->driver_location_updated_at)
                                        <p class="mt-1">Location updated {{ $order->driver_location_updated_at->diffForHumans() }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:flex-wrap sm:items-center">
                        <a href="{{ route('seller.orders.detail', $order->id) }}" class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 sm:w-auto">View Details</a>
                        @if($order->canSellerUpdateStatus())
                            <form action="{{ route('seller.orders.status', $order->id) }}" method="POST" class="grid w-full grid-cols-1 gap-2 sm:grid-cols-2 sm:items-end xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
                                @csrf @method('PATCH')
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">{{ $order->isFarmPickup() ? 'Order and pickup status' : 'Order and delivery status' }}</label>
                                    <select name="status" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white p-2 text-sm focus:border-orange-500 focus:ring-orange-500">
                                        <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending · New order</option>
                                        <option value="preparing" {{ $order->status === 'preparing' ? 'selected' : '' }}>Preparing · Accepted and packing</option>
                                        <option value="ready_for_pickup" {{ $order->status === 'ready_for_pickup' ? 'selected' : '' }}>{{ $order->isFarmPickup() ? 'Ready for Farm Pickup · Notify customer' : 'Ready to Ship · Notify customer' }}</option>
                                        @unless($order->isFarmPickup())
                                            <option value="shipped" {{ $order->status === 'shipped' ? 'selected' : '' }}>Shipped · Notify customer</option>
                                            <option value="in_transit" {{ $order->status === 'in_transit' ? 'selected' : '' }}>In Transit · Notify customer</option>
                                            <option value="out_for_delivery" {{ $order->status === 'out_for_delivery' ? 'selected' : '' }}>Out for Delivery · Notify customer</option>
                                        @endunless
                                        <option value="delivered" {{ $order->status === 'delivered' ? 'selected' : '' }}>{{ $order->isFarmPickup() ? 'Picked Up by Customer · Notify customer' : 'Delivered · Notify customer' }}</option>
                                        <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled · Unable to fulfill</option>
                                    </select>
                                </div>
                                <p class="text-xs leading-5 text-gray-600">Tracking number is assigned automatically: <span class="break-all font-medium">{{ $order->shipment?->tracking_number ?? $order->tracking_number }}</span></p>
                                @unless($order->isFarmPickup())
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Carrier</label>
                                    <input name="carrier" value="{{ old('carrier', $order->shipment?->driver?->latestDriverApplication?->vehicle_type_label ?? $order->shipment?->carrier) }}" class="min-h-[44px] w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-orange-500 focus:ring-orange-500">
                                </div>
                                @endunless
                                <button class="min-h-[44px] w-full rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700">Update status and notify customer</button>
                            </form>
                        @else
                            <p class="w-full text-xs leading-relaxed text-gray-500">This order is closed. Its status can no longer be changed.</p>
                        @endif
                        @if($order->shipment)
                            <a href="{{ route('seller.orders.track', $order) }}" class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 sm:w-auto">View Tracking</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-gray-500">No orders found.</div>
            @endforelse

            <div class="mt-5 overflow-x-auto">{{ $orders->links() }}</div>
        </div>
    </div>
</div>
@endsection
