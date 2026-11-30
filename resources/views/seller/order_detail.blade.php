@extends('layouts.app')

@section('hideHeader')@endsection

@section('content')
<div class="flex min-h-[70vh] w-full flex-col gap-4 bg-gray-50 px-3 py-4 sm:px-6 sm:py-6 md:flex-row md:gap-6">
    <aside class="hidden w-64 shrink-0 self-start rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:block">
        @include('seller._sidebar')
    </aside>
    <div class="w-full md:hidden">
        @include('seller._mobile_nav')
    </div>
    <main class="min-w-0 flex-1">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <header class="mb-6 flex flex-col gap-3 border-b border-gray-100 pb-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">Order Details</h1>
                    <div class="mt-2 break-words text-sm text-gray-500">Order #{{ $order->order_number ?? $order->id }} <span class="px-1 text-gray-300">•</span> {{ $order->created_at->copy()->setTimezone('Asia/Manila')->format('Y-m-d') }}</div>
                    <div class="mt-1 break-words font-semibold text-gray-900">{{ $order->full_name ?? 'Customer' }} <span class="font-normal text-gray-400">—</span> ₱{{ number_format($order->total,2) }}</div>
                </div>
                @php
                    $sellerStatusLabels = ['pending' => 'Pending', 'preparing' => 'Preparing', 'ready_for_pickup' => 'To Ship', 'shipped' => 'Shipped', 'in_transit' => 'In Transit', 'out_for_delivery' => 'Out for Delivery', 'to_receive' => 'To Receive', 'delivered' => 'Delivered', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
                    if ($order->isFarmPickup()) $sellerStatusLabels['ready_for_pickup'] = 'Ready for Farm Pickup';
                    $visibleStatus = $order->sellerVisibleStatus();
                @endphp
                <div class="inline-flex max-w-full items-center self-start rounded-full bg-orange-50 px-3 py-1.5 text-sm font-semibold text-orange-800">
                    <span class="mr-1 font-medium text-orange-700">Seller-managed status:</span>
                    <span class="break-words">{{ $sellerStatusLabels[$visibleStatus] ?? ucfirst(str_replace('_', ' ', $visibleStatus)) }}</span>
                </div>
            </header>

            <section class="mb-6" aria-labelledby="order-items-heading">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="order-items-heading" class="text-base font-bold text-gray-900">Items</h2>
                    <span class="text-xs text-gray-500">{{ $order->items->count() }} item(s)</span>
                </div>

                <div class="space-y-3 md:hidden" data-order-items-mobile>
                    @foreach($order->items as $item)
                        <article class="rounded-lg border border-gray-200 p-3">
                            <h3 class="break-words font-semibold text-gray-900">{{ $item->product->name }}</h3>
                            <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-sm">
                                <div>
                                    <dt class="text-xs text-gray-500">Quantity</dt>
                                    <dd class="mt-0.5 text-gray-800">{{ $item->quantity }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500">Price</dt>
                                    <dd class="mt-0.5 text-gray-800">₱{{ number_format($item->price,2) }}</dd>
                                </div>
                                <div class="col-span-2 flex items-center justify-between border-t border-gray-100 pt-2">
                                    <dt class="font-medium text-gray-600">Subtotal</dt>
                                    <dd class="font-semibold text-gray-900">₱{{ number_format($item->subtotal,2) }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto rounded-lg border border-gray-200 md:block">
                    <table class="w-full min-w-[560px] text-left text-sm" data-order-items-table>
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Product</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Qty</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Price</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                        @foreach($order->items as $item)
                            <tr>
                                <td class="break-words px-4 py-3 font-medium text-gray-900">{{ $item->product->name }}</td>
                                <td class="px-4 py-3">{{ $item->quantity }}</td>
                                <td class="px-4 py-3">₱{{ number_format($item->price,2) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">₱{{ number_format($item->subtotal,2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
                <section class="rounded-lg border border-gray-200 p-4" aria-labelledby="shipping-heading">
                    <h2 id="shipping-heading" class="mb-3 text-sm font-bold text-gray-900">Fulfillment</h2>
                    <p class="mb-2 text-sm font-semibold text-emerald-800">{{ $order->shippingMethodLabel() }}</p>
                    @if($order->isFarmPickup())
                        <p class="text-sm leading-6 text-gray-700">Pickup location and schedule will be confirmed with the customer by the seller.</p>
                        <p class="mt-2 text-sm font-semibold text-emerald-700">Seller commission is waived for Farm Pickup.</p>
                    @else
                    <address class="break-words text-sm not-italic leading-6 text-gray-700">
                        {{ $order->street_address }}, {{ $order->barangay }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}
                    </address>
                    @endif
                    <p class="mt-2 break-words text-sm text-gray-600"><span class="font-medium text-gray-700">Phone:</span> {{ $order->phone }}</p>
                </section>

                <section class="rounded-lg border border-gray-200 p-4" aria-labelledby="shipment-heading">
                    <h2 id="shipment-heading" class="mb-3 text-sm font-bold text-gray-900">Shipment</h2>
                @if($order->shipment)
                    <dl class="space-y-2 text-sm">
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                            <dt class="shrink-0 text-gray-500">Tracking #:</dt>
                            <dd class="break-all font-medium text-gray-800">{{ $order->shipment->tracking_number }}</dd>
                        </div>
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                            <dt class="shrink-0 text-gray-500">Carrier:</dt>
                            <dd class="break-words text-gray-800">{{ $order->shipment->carrier }}</dd>
                        </div>
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                            <dt class="shrink-0 text-gray-500">Status:</dt>
                            <dd class="break-words font-medium text-gray-800">{{ ucfirst(str_replace('_', ' ', $order->shipment->status)) }}</dd>
                        </div>
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                            <dt class="shrink-0 text-gray-500">Shipped At:</dt>
                            <dd class="text-gray-800">{{ $order->shipment->shipped_at ? $order->shipment->shipped_at->format('Y-m-d') : '-' }}</dd>
                        </div>
                    @if($order->shipment->driver)
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                            <dt class="shrink-0 text-gray-500">Rider:</dt>
                            <dd class="break-words text-gray-800">{{ $order->shipment->driver->name }}</dd>
                        </div>
                    @endif
                    @if($order->hasRiderHandoff())
                        <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                            <dt class="shrink-0 text-gray-500">Last known area:</dt>
                            <dd class="break-words text-gray-800">{{ $order->current_location ?: ($order->driver_location_updated_at ? 'GPS location shared' : 'Waiting for rider location') }}</dd>
                        </div>
                        @if($order->driver_location_updated_at)
                            <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                                <dt class="shrink-0 text-gray-500">Location updated:</dt>
                                <dd class="text-gray-800">{{ $order->driver_location_updated_at->diffForHumans() }}</dd>
                            </div>
                        @endif
                    @endif
                    </dl>
                @elseif($order->isFarmPickup())
                    <p class="text-sm text-gray-600">Pickup reference: <span class="break-all font-semibold text-gray-900">{{ $order->tracking_number }}</span></p>
                    <p class="mt-2 text-sm text-gray-600">No rider shipment is created for Farm Pickup.</p>
                @else
                    <p class="text-sm text-gray-500">No shipment info yet.</p>
                @endif
                </section>
            </div>

            <div class="mb-6 rounded-lg border border-blue-100 bg-blue-50 p-4 text-sm leading-6 text-blue-800">
                @if($order->isFarmPickup())
                    Sellers handle the full Farm Pickup process and update each status to notify the customer. The pickup reference is assigned automatically.
                @else
                    Sellers manage every order status from preparation through delivery, and each update notifies the customer.
                @endif
            </div>
            @if(session('success'))
                <div role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if(session('error') || $errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ session('error') ?? $errors->first() }}</div>
            @endif
            @if($order->canSellerUpdateStatus())
                <form method="POST" action="{{ route('seller.orders.status', $order->id) }}" class="grid gap-3 rounded-lg border border-orange-100 bg-orange-50 p-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end">
                    @csrf @method('PATCH')
                    <div>
                        <label for="seller-order-status" class="mb-1 block text-sm font-semibold text-gray-800">{{ $order->isFarmPickup() ? 'Order and pickup status' : 'Order and delivery status' }}</label>
                        <select id="seller-order-status" name="status" class="min-h-[44px] min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 text-sm">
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
                        <label for="seller-carrier" class="mb-1 block text-xs font-medium text-gray-600">Carrier</label>
                        <input id="seller-carrier" name="carrier" value="{{ old('carrier', $order->shipment?->driver?->latestDriverApplication?->vehicle_type_label ?? $order->shipment?->carrier ?? $order->shippingMethodLabel()) }}" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 text-sm">
                    </div>
                    @endunless
                    <button class="min-h-[44px] rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700">Update status and notify customer</button>
                </form>
            @else
                <p class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600">This order is closed. Its status can no longer be changed.</p>
            @endif
        </div>
    </main>
</div>
@endsection
