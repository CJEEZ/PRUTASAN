@extends('layouts.app')

@section('content')
<div class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('profile.show') }}" class="text-blue-600 hover:text-blue-800 font-semibold mb-4 inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Orders
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Order Tracking</h1>
            <p class="text-gray-600 mt-2">Order #{{ $order->order_number }}</p>
            @if($shipment?->driver)
                <p class="mt-2 text-sm text-emerald-700"><i class="fas fa-truck mr-1"></i> Assigned driver: <strong>{{ $shipment->driver->name }}</strong></p>
            @elseif($shipment)
                <p class="mt-2 text-sm text-amber-700"><i class="fas fa-clock mr-1"></i> Waiting for a driver to accept this shipment</p>
            @endif
            {{-- Map and broadcast status will be shown near the map so the page remains friendly. --}}
        </div>

        <!-- Status Banner with LIVE Badge for "To Receive" -->
        <div class="bg-gradient-to-r from-{{ $statusInfo['color'] }}-50 to-{{ $statusInfo['color'] }}-100 border border-{{ $statusInfo['color'] }}-200 rounded-lg p-6 mb-8 {{ in_array($order->status, ['to_receive', 'out_for_delivery']) ? 'shadow-lg' : '' }}">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <i class="fas fa-{{ $statusInfo['icon'] }} text-{{ $statusInfo['color'] }}-600 text-2xl"></i>
                        <div>
                            <h2 class="text-2xl font-bold text-{{ $statusInfo['color'] }}-900">{{ $statusInfo['label'] }}</h2>
                            @if(in_array($order->status, ['to_receive', 'out_for_delivery']))
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-sm font-medium bg-red-500 text-white">
                                        <span class="flex h-2 w-2 rounded-full bg-white mr-1.5 animate-pulse"></span>
                                        LIVE TRACKING
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <p class="text-{{ $statusInfo['color'] }}-700">{{ $statusInfo['description'] }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-{{ $statusInfo['color'] }}-600 mb-1">Order Date</p>
                    <p class="text-lg font-semibold text-{{ $statusInfo['color'] }}-900">{{ $order->created_at->format('M d, Y') }}</p>
                </div>
            </div>
        </div>

        <!-- Live Map -->
        @if($hasLocation || $hasDriverLocation || !empty($fullAddress))
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-8">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-map-location-dot text-red-600"></i>
                        Live Order Location
                    </h3>
                    @if($hasDriverLocation || in_array($order->status, ['to_receive', 'out_for_delivery', 'shipped', 'in_transit']))
                        <span class="px-3 py-1 bg-red-500 text-white text-sm font-semibold rounded-full animate-pulse">
                            Updating in Real-Time
                        </span>
                    @endif
                </div>
                <div id="liveTrackingMap" class="w-full h-96 rounded-lg border border-gray-200"></div>
                @unless($hasLocation)
                    <p class="mt-2 text-sm text-amber-700">The delivery destination has not been mapped yet. The rider's shared location will still be shown.</p>
                @endunless

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <a
                        id="deliveryDirectionsLink"
                        href="https://www.google.com/maps/dir/?api=1&destination={{ rawurlencode($hasLocation ? $order->latitude . ',' . $order->longitude : $fullAddress) }}&travelmode=driving"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white transition hover:bg-emerald-800"
                    >
                        <i class="fas fa-diamond-turn-right"></i>
                        Get delivery directions
                    </a>
                    <span class="text-sm text-gray-600">Opens turn-by-turn directions to the customer's delivery address in Google Maps.</span>
                </div>

                <div class="mt-3 text-sm text-gray-600 flex items-center gap-4">
                    <div class="inline-flex items-center px-3 py-1 bg-gray-50 border border-gray-200 rounded">
                        <strong class="mr-2">Map:</strong>
                        <span class="text-green-700">{{ config('services.mapbox.public_access_token') ? 'Mapbox' : 'OpenStreetMap' }}</span>
                    </div>

                    <div class="inline-flex items-center px-3 py-1 bg-gray-50 border border-gray-200 rounded">
                        <strong class="mr-2">Live updates:</strong>
                        @if(env('BROADCAST_CONNECTION') === 'reverb')
                            <span class="text-green-700">Enabled (Reverb)</span>
                        @else
                            <span class="text-yellow-700">Disabled — polling only</span>
                        @endif
                    </div>

                    <a href="/docs/tracking-setup" class="ml-auto text-sm text-blue-600 hover:underline">Setup instructions</a>
                </div>

                @if($hasDriverLocation || $latestDriverLocation)
                    <div class="mt-4 rounded-lg border border-red-100 bg-red-50 p-4 text-sm text-red-900">
                        <p class="font-semibold"><i class="fas fa-location-dot mr-2"></i>Rider's last reported location</p>
                        <p class="mt-1">{{ $order->current_location ?: 'GPS location available' }}</p>
                        <p id="driverLocationFreshness" class="mt-1 text-xs text-red-700">Last GPS update: {{ $order->driver_location_updated_at?->diffForHumans() ?? 'from tracking history' }}</p>
                    </div>
                @else
                    <div class="mt-4 rounded-lg border border-yellow-100 bg-yellow-50 p-4 text-sm text-yellow-900">
                        The rider has not shared a GPS location yet.
                    </div>
                @endif

                <div id="routeInfo" class="mt-3 text-sm text-gray-700 hidden">
                    <strong>ETA:</strong> <span id="routeEta">—</span>
                    <span class="mx-2">•</span>
                    <strong>Distance:</strong> <span id="routeDistance">—</span>
                </div>

                @if($hasDriverLocation && in_array($order->status, ['to_receive', 'out_for_delivery']))
                    <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Driver is on the way!</strong> Your order will arrive shortly. The location updates automatically.
                        </p>
                    </div>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Tracking Timeline -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">Tracking Timeline</h3>

                    <div class="relative">
                        <!-- Timeline Line -->
                        <div class="absolute left-6 top-0 bottom-0 w-0.5 bg-gray-200"></div>

                        <!-- Timeline Items -->
                        <div class="space-y-6">
                            @foreach($timeline as $index => $event)
                                <div class="relative pl-20">
                                    <!-- Timeline Dot -->
                                    <div class="absolute left-0 top-0 w-14 h-14 rounded-full flex items-center justify-center" style="background-color: {{ $event['completed'] ? '#10b981' : '#e5e7eb' }}; left: -1rem;">
                                        <i class="fas fa-{{ $event['icon'] }} text-white text-lg"></i>
                                    </div>

                                    <!-- Content -->
                                    <div class="bg-gray-50 rounded-lg p-4">
                                        <div class="flex items-start justify-between">
                                            <div>
                                                <h4 class="font-semibold text-gray-900">{{ $event['label'] }}</h4>
                                                <p class="text-sm text-gray-600 mt-1">{{ $event['description'] }}</p>

                                                @if(isset($event['carrier']) && $event['carrier'])
                                                    <p class="text-xs text-gray-500 mt-2">
                                                        <strong>Carrier:</strong> {{ $event['carrier'] }}
                                                    </p>
                                                    <p class="text-xs text-gray-500">
                                                        <strong>Tracking:</strong> {{ $event['tracking_number'] }}
                                                    </p>
                                                @endif

                                                @if(isset($event['current_location']) && $event['current_location'])
                                                    <p class="text-xs text-gray-500 mt-2">
                                                        <strong>Current Location:</strong> {{ $event['current_location'] }}
                                                    </p>
                                                @endif
                                            </div>
                                            @if($event['timestamp'])
                                                <div class="text-right flex-shrink-0">
                                                    <p class="text-sm font-medium text-gray-900">{{ \Carbon\Carbon::parse($event['timestamp'])->format('M d') }}</p>
                                                    <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($event['timestamp'])->format('H:i') }}</p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Items List -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Order Items</h3>

                    <div class="space-y-3">
                        @foreach($order->items as $item)
                            <div class="flex items-center justify-between py-3 border-b border-gray-100 last:border-b-0">
                                <div class="flex items-center gap-3">
                                    @if($item->product && $item->product->image_url)
                                        <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" class="w-12 h-12 rounded object-cover">
                                    @else
                                        <div class="w-12 h-12 rounded bg-gray-100 flex items-center justify-center">
                                            <i class="fas fa-box text-gray-300"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $item->product->name ?? 'Item' }}</p>
                                        <p class="text-sm text-gray-600">Qty: {{ $item->quantity }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-gray-900">₱{{ number_format($item->subtotal, 2) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Order Summary -->
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <div class="space-y-2">
                            <div class="flex justify-between text-gray-700">
                                <span>Subtotal</span>
                                <span>₱{{ number_format($order->subtotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-700">
                                <span>Shipping</span>
                                <span>₱{{ number_format($order->shipping, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-lg font-bold text-gray-900 pt-2 border-t border-gray-200">
                                <span>Total</span>
                                <span>₱{{ number_format($order->total, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Shipment Info -->
                @if($shipment)
                    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Shipment Details</h3>

                        <div class="space-y-3">
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Carrier</p>
                                <p class="text-gray-900 font-medium">{{ $shipment->carrier ?? 'Standard Shipping' }}</p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Tracking Number</p>
                                <div class="flex items-center gap-2 mt-1">
                                    <code class="bg-gray-100 text-gray-900 px-3 py-2 rounded text-sm font-mono">{{ $shipment->tracking_number }}</code>
                                    <button class="text-gray-500 hover:text-gray-700" onclick="copyToClipboard('{{ $shipment->tracking_number }}')">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Status</p>
                                @php
                                    $customerShipmentStatusLabels = ['ready_for_pickup' => 'To Ship', 'in_transit' => 'In Transit', 'out_for_delivery' => 'Out for Delivery', 'to_receive' => 'To Receive', 'delivered' => 'Delivered'];
                                @endphp
                                <p class="text-gray-900 font-medium">{{ $customerShipmentStatusLabels[$shipment->status] ?? ucfirst(str_replace('_', ' ', $shipment->status ?? 'In Transit')) }}</p>
                            </div>

                            @if($shipment->shipped_at)
                                <div>
                                    <p class="text-xs font-semibold text-gray-500 uppercase">Shipped Date</p>
                                    <p class="text-gray-900 font-medium">{{ $shipment->shipped_at->format('M d, Y') }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Delivery Address -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Delivery Address</h3>

                    <div class="space-y-2">
                        <p class="font-semibold text-gray-900">{{ $order->full_name }}</p>
                        <p class="text-gray-700">{{ $order->street_address }}</p>
                        <p class="text-gray-700">{{ $order->barangay }}, {{ $order->city }}</p>
                        <p class="text-gray-700">{{ $order->province }} {{ $order->postal_code }}</p>
                        <p class="text-gray-700 mt-3">
                            <i class="fas fa-phone mr-2"></i> {{ $order->phone }}
                        </p>
                    </div>
                </div>

                <!-- Payment Info -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Payment Information</h3>

                    <div class="space-y-3">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase">Method</p>
                            <p class="text-gray-900 font-medium capitalize">{{ $order->payment_method ?? 'Not specified' }}</p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase">Status</p>
                            <div class="mt-1">
                                @if($order->payment_status === 'completed')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i> Paid
                                    </span>
                                @elseif($order->payment_status === 'pending')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-clock mr-1"></i> Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800">
                                        {{ ucfirst($order->payment_status) }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if($order->payment_confirmed_at)
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Confirmed At</p>
                                <p class="text-gray-900 font-medium">{{ $order->payment_confirmed_at->format('M d, Y H:i') }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Actions -->
                <div class="space-y-2">
                    @if($order->status === 'delivered')
                        <form method="POST" action="{{ route('order.request_return', $order) }}" onsubmit="return confirm('Request a return for this order?');">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white font-semibold rounded-lg transition">
                                <i class="fas fa-undo mr-2"></i> Request Return
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('order.buy_again', $order) }}">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition">
                            <i class="fas fa-shopping-cart mr-2"></i> Buy Again
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    let liveMap = null;
    let driverMarker = null;
    let customerMarker = null;
    let destinationMarker = null;
    let liveRoutePath = null;
    let staticMap = null;
    let staticRoutePath = null;
    let directionsService = null;
    let directionsRenderer = null;
    // Leaflet fallback instances (prefix L_)
    let L_liveMap = null;
    let L_driverMarker = null;
    let L_customerMarker = null;
    let L_destinationMarker = null;
    let L_liveRoute = null;
    let L_trackingLine = null;
    const fallbackOrderAddress = @json($fullAddress ?? '');
    const mapboxPublicToken = @json(config('services.mapbox.public_access_token'));
    const storedDestination = {
        lat: @json($order->latitude),
        lng: @json($order->longitude),
    };
    const storedRiderLocation = {
        lat: @json($driverLatitude),
        lng: @json($driverLongitude),
    };
    const riderVehicleSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42"><circle cx="21" cy="21" r="19" fill="#047857" stroke="#ffffff" stroke-width="3"/><path d="M10 15.5h14a2 2 0 0 1 2 2v2h3.2a2 2 0 0 1 1.6.8l2.4 3.2c.3.4.5.9.5 1.4v3.6a1.5 1.5 0 0 1-1.5 1.5H31a4 4 0 0 1-7.8 0h-4.4a4 4 0 0 1-7.8 0H10a1.5 1.5 0 0 1-1.5-1.5V17a1.5 1.5 0 0 1 1.5-1.5Zm16 6v3h5.2l-1.8-2.4a1.5 1.5 0 0 0-1.2-.6H26Z" fill="#ffffff"/><circle cx="15" cy="30" r="2" fill="#064e3b"/><circle cx="27" cy="30" r="2" fill="#064e3b"/></svg>';

    function createLeafletRiderIcon() {
        return L.divIcon({
            className: '',
            html: riderVehicleSvg,
            iconSize: [42, 42],
            iconAnchor: [21, 21],
        });
    }

    function resolveMapCenter(callback) {
        if (storedDestination.lat !== null && storedDestination.lng !== null
            && Number.isFinite(Number(storedDestination.lat))
            && Number.isFinite(Number(storedDestination.lng))
            && Math.abs(Number(storedDestination.lat)) <= 90
            && Math.abs(Number(storedDestination.lng)) <= 180) {
            callback({
                lat: Number(storedDestination.lat),
                lng: Number(storedDestination.lng),
            });
            return;
        }

        if (storedRiderLocation.lat !== null && storedRiderLocation.lng !== null
            && Number.isFinite(Number(storedRiderLocation.lat))
            && Number.isFinite(Number(storedRiderLocation.lng))
            && Math.abs(Number(storedRiderLocation.lat)) <= 90
            && Math.abs(Number(storedRiderLocation.lng)) <= 180) {
            callback({
                lat: Number(storedRiderLocation.lat),
                lng: Number(storedRiderLocation.lng),
            });
            return;
        }

        callback(null);
    }

    function updateDeliveryDirectionsOrigin(position) {
        const directionsLink = document.getElementById('deliveryDirectionsLink');
        if (!directionsLink) return;

        try {
            const directionsUrl = new URL(directionsLink.href);
            if (position && Number.isFinite(Number(position.lat)) && Number.isFinite(Number(position.lng))) {
                directionsUrl.searchParams.set('origin', Number(position.lat) + ',' + Number(position.lng));
            } else {
                directionsUrl.searchParams.delete('origin');
            }
            directionsLink.href = directionsUrl.toString();
        } catch (error) {
            console.warn('Unable to update delivery directions link:', error);
        }
    }

    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Tracking number copied to clipboard!');
        });
    }

    function createMarker(position, map, title, iconUrl) {
        const isRiderMarker = title === 'Driver Location';
        return new google.maps.Marker({
            position,
            map,
            title,
            icon: {
                url: isRiderMarker ? 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(riderVehicleSvg) : iconUrl,
                scaledSize: new google.maps.Size(isRiderMarker ? 42 : 32, isRiderMarker ? 42 : 32),
                ...(isRiderMarker ? { anchor: new google.maps.Point(21, 21) } : {}),
            },
        });
    }

    function getDestinationPosition() {
        return {
            lat: Number(storedDestination.lat),
            lng: Number(storedDestination.lng),
        };
    }

    function updateRoutePath(map, routePath, driverMarker, destinationMarker) {
        if (!map || !driverMarker || !destinationMarker) {
            return null;
        }

        const path = [driverMarker.getPosition(), destinationMarker.getPosition()];

        if (routePath) {
            routePath.setPath(path);
            return routePath;
        }

        return new google.maps.Polyline({
            path,
            geodesic: true,
            strokeColor: '#2563eb',
            strokeOpacity: 0.8,
            strokeWeight: 4,
            map,
        });
    }

    function fitMapToMarkers(map, markers) {
        const bounds = new google.maps.LatLngBounds();
        let hasMarker = false;

        markers.forEach(marker => {
            if (marker) {
                bounds.extend(marker.getPosition());
                hasMarker = true;
            }
        });

        if (hasMarker) {
            map.fitBounds(bounds, 50);
        }
    }

    function initializeLiveTrackingMap() {
        const liveMapElement = document.getElementById('liveTrackingMap');
        if (!liveMapElement || !window.google || !window.google.maps) return;

        resolveMapCenter((center) => {
            if (!center) {
                liveMapElement.textContent = 'Destination coordinates are unavailable. Please check the delivery address.';
                return;
            }

            liveMap = new google.maps.Map(liveMapElement, {
                center,
                zoom: 14,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
            });

            const destinationPosition = getDestinationPosition();
            destinationMarker = createMarker(
                destinationPosition,
                liveMap,
                'Delivery Destination',
                'https://maps.google.com/mapfiles/ms/icons/green-dot.png'
            );

            new google.maps.InfoWindow({
                content: '<strong>Delivery Destination</strong><br>' + @json($fullAddress)
            }).open(liveMap, destinationMarker);

            @if($hasLocation)
                customerMarker = createMarker(
                    { lat: parseFloat('{{ $order->latitude }}'), lng: parseFloat('{{ $order->longitude }}') },
                    liveMap,
                    'Delivery Address',
                    'https://maps.google.com/mapfiles/ms/icons/blue-dot.png'
                );

                new google.maps.InfoWindow({
                    content: '<strong>Delivery Address</strong><br>' + @json($fullAddress)
                }).open(liveMap, customerMarker);
            @endif

            @if($hasDriverLocation)
                driverMarker = createMarker(
                    { lat: parseFloat('{{ $driverLatitude }}'), lng: parseFloat('{{ $driverLongitude }}') },
                    liveMap,
                    'Driver Location',
                    'https://maps.google.com/mapfiles/ms/icons/red-dot.png'
                );

                new google.maps.InfoWindow({
                    content: '<strong>Driver Location</strong><br>On the way to you'
                }).open(liveMap, driverMarker);
            @endif

            liveRoutePath = updateRoutePath(liveMap, liveRoutePath, driverMarker, destinationMarker);
            fitMapToMarkers(liveMap, [customerMarker, driverMarker, destinationMarker]);

            // Initialize Directions service and renderer for driving route + ETA
            if (window.google && window.google.maps) {
                try {
                    directionsService = new google.maps.DirectionsService();
                    directionsRenderer = new google.maps.DirectionsRenderer({
                        suppressMarkers: true,
                        polylineOptions: { strokeColor: '#2563eb', strokeWeight: 5, strokeOpacity: 0.9 },
                    });
                    directionsRenderer.setMap(liveMap);

                    // If we have a driver position, request initial route
                    if (driverMarker && destinationMarker) {
                        requestRoute(driverMarker.getPosition(), destinationMarker.getPosition());
                    }
                } catch (e) {
                    console.warn('DirectionsService init failed', e);
                }
            }
        });
    }

    function initializeStaticTrackingMap() {
        const trackingMapElement = document.getElementById('trackingMap');
        if (!trackingMapElement || !window.google || !window.google.maps) return;

        resolveMapCenter((center) => {
            if (!center) {
                trackingMapElement.textContent = 'Destination coordinates are unavailable. Please check the delivery address.';
                return;
            }

            staticMap = new google.maps.Map(trackingMapElement, {
                center,
                zoom: 13,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
            });

            const destinationPosition = getDestinationPosition();
            const staticDestinationMarker = createMarker(
                destinationPosition,
                staticMap,
                'Delivery Destination',
                'https://maps.google.com/mapfiles/ms/icons/green-dot.png'
            );

            new google.maps.InfoWindow({
                content: '<strong>Delivery Destination</strong><br>' + @json($fullAddress)
            }).open(staticMap, staticDestinationMarker);

            let staticCustomerMarker = null;
            let staticDriverMarker = null;
            if ({{ $hasLocation ? 'true' : 'false' }}) {
                staticCustomerMarker = createMarker(
                    { lat: parseFloat('{{ $order->latitude }}'), lng: parseFloat('{{ $order->longitude }}') },
                    staticMap,
                    'Delivery Address',
                    'https://maps.google.com/mapfiles/ms/icons/blue-dot.png'
                );
            }

            @if($hasDriverLocation && in_array($order->status, ['shipped', 'in_transit', 'out_for_delivery']))
                staticDriverMarker = createMarker(
                    { lat: parseFloat('{{ $driverLatitude }}'), lng: parseFloat('{{ $driverLongitude }}') },
                    staticMap,
                    'Driver Location',
                    'https://maps.google.com/mapfiles/ms/icons/red-dot.png'
                );
            @endif

            staticRoutePath = updateRoutePath(staticMap, staticRoutePath, staticDriverMarker, staticDestinationMarker);
            fitMapToMarkers(staticMap, [staticCustomerMarker, staticDriverMarker, staticDestinationMarker]);
        });
    }

    function updateLiveTrackingLocation() {
        fetch('{{ route("tracking.getTrackingData", $order) }}')
            .then(response => response.json())
            .then(data => {
                if (data.driver_latitude !== null && data.driver_latitude !== ''
                    && data.driver_longitude !== null && data.driver_longitude !== '') {
                    const newPosition = {
                        lat: Number(data.driver_latitude),
                        lng: Number(data.driver_longitude),
                    };
                    if (!Number.isFinite(newPosition.lat) || !Number.isFinite(newPosition.lng)) return;
                    storedRiderLocation.lat = newPosition.lat;
                    storedRiderLocation.lng = newPosition.lng;
                    updateDeliveryDirectionsOrigin(newPosition);

                    if (!L_liveMap) {
                        initLeafletFallback();
                    }
                    if (typeof L !== 'undefined' && L_liveMap) {
                        updateLeafletDriverMarker(newPosition);
                    }
                }

                if (data.status) {
                    console.log('Order status:', data.status);
                }

                const freshness = document.getElementById('driverLocationFreshness');
                if (freshness && data.driver_location_updated_at) {
                    freshness.textContent = 'Last GPS update: ' + new Date(data.driver_location_updated_at).toLocaleTimeString();
                }
            })
            .catch(error => console.log('Error fetching tracking data:', error));
    }

    function subscribeToRiderLocationUpdates() {
        if (!window.Echo || !window.Echo.private) {
            console.warn('Echo is not available. Falling back to polling.');
            return;
        }

        try {
            const channel = window.Echo.private(`orders.{{ $order->id }}`);
            channel.listen('RiderLocationUpdated', handleBroadcastLocationUpdate);
        } catch (error) {
            console.warn('Unable to subscribe to broadcast channel:', error);
        }
    }

    function handleBroadcastLocationUpdate(payload) {
        if (!payload || payload.driver_latitude === null || payload.driver_latitude === ''
            || payload.driver_longitude === null || payload.driver_longitude === '') {
            return;
        }

        const position = {
            lat: Number(payload.driver_latitude),
            lng: Number(payload.driver_longitude),
        };
        if (!Number.isFinite(position.lat) || !Number.isFinite(position.lng)) return;

        storedRiderLocation.lat = position.lat;
        storedRiderLocation.lng = position.lng;
        updateDeliveryDirectionsOrigin(position);

        if (!L_liveMap) {
            initLeafletFallback();
        }
        if (typeof L !== 'undefined' && L_liveMap) {
            updateLeafletDriverMarker(position);
        }

        const freshness = document.getElementById('driverLocationFreshness');
        if (freshness && payload.driver_location_updated_at) {
            freshness.textContent = 'Last GPS update: ' + new Date(payload.driver_location_updated_at).toLocaleTimeString();
        }
    }

    function animateMarker(marker, targetPosition, duration = 800) {
        if (!marker) return;

        const startPosition = marker.getPosition();
        const startLat = startPosition.lat();
        const startLng = startPosition.lng();
        const latStep = (targetPosition.lat - startLat) / Math.max(1, Math.round(duration / 16));
        const lngStep = (targetPosition.lng - startLng) / Math.max(1, Math.round(duration / 16));
        let frame = 0;
        const frames = Math.max(1, Math.round(duration / 16));

        function step() {
            frame += 1;
            marker.setPosition({
                lat: startLat + latStep * frame,
                lng: startLng + lngStep * frame,
            });

            if (frame < frames) {
                requestAnimationFrame(step);
            }
        }

        requestAnimationFrame(step);
    }

    function updateDriverMarker(position) {
        if (!liveMap) {
            return;
        }

        if (driverMarker) {
            animateMarker(driverMarker, position);
        } else {
            driverMarker = createMarker(position, liveMap, 'Driver Location', 'https://maps.google.com/mapfiles/ms/icons/red-dot.png');
        }

        if (destinationMarker) {
            liveRoutePath = updateRoutePath(liveMap, liveRoutePath, driverMarker, destinationMarker);
            // Update driving route and ETA via Directions API when available
            if (typeof requestRoute === 'function' && directionsService && directionsRenderer) {
                try {
                    requestRoute(driverMarker.getPosition(), destinationMarker.getPosition());
                } catch (e) {
                    console.warn('requestRoute failed', e);
                }
            }
        }

        if (customerMarker || destinationMarker) {
            fitMapToMarkers(liveMap, [customerMarker, driverMarker, destinationMarker]);
        } else {
            liveMap.panTo(position);
        }
    }

    let trackingPoll = null;
    window.initOrderTrackingMap = function() {
        initLeafletFallback();
        subscribeToRiderLocationUpdates();
        if (storedRiderLocation.lat !== null && storedRiderLocation.lng !== null) {
            updateDeliveryDirectionsOrigin(storedRiderLocation);
        }
        updateLiveTrackingLocation();

        if (!trackingPoll) {
            trackingPoll = setInterval(
                updateLiveTrackingLocation,
                ['in_transit', 'out_for_delivery', 'to_receive'].includes('{{ $order->status }}') ? 5000 : 15000
            );
        }
    };

    // Request a driving route from origin to destination and display ETA/distance
    function requestRoute(originLatLng, destinationLatLng) {
        if (!directionsService || !directionsRenderer || !window.google || !window.google.maps) return;

        const request = {
            origin: originLatLng,
            destination: destinationLatLng,
            travelMode: google.maps.TravelMode.DRIVING,
            provideRouteAlternatives: false,
        };

        directionsService.route(request, function(result, status) {
            if (status === 'OK' && result && result.routes && result.routes.length) {
                directionsRenderer.setDirections(result);
                try {
                    const leg = result.routes[0].legs[0];
                    const durationText = leg.duration ? leg.duration.text : null;
                    const distanceText = leg.distance ? leg.distance.text : null;
                    const routeInfoEl = document.getElementById('routeInfo');
                    const etaEl = document.getElementById('routeEta');
                    const distEl = document.getElementById('routeDistance');

                    if (etaEl) etaEl.textContent = durationText || '—';
                    if (distEl) distEl.textContent = distanceText || '—';
                    if (routeInfoEl) routeInfoEl.classList.remove('hidden');
                } catch (e) {
                    console.warn('Failed to parse directions result', e);
                }
            } else {
                console.warn('Directions request failed:', status);
            }
        });
    }
</script>
<script>
    function initLeafletFallback() {
        const liveEl = document.getElementById('liveTrackingMap');
        if (!liveEl || L_liveMap) return;
        if (typeof L === 'undefined') {
            liveEl.textContent = 'The map could not be loaded. Please refresh the page and try again.';
            return;
        }

        resolveMapCenter((center) => {
            const mapCenter = center || { lat: 12.8797, lng: 121.7740 };

            L_liveMap = L.map(liveEl).setView([mapCenter.lat, mapCenter.lng], center ? 14 : 6);
            const tileUrl = mapboxPublicToken
                ? 'https://api.mapbox.com/styles/v1/mapbox/streets-v12/tiles/256/{z}/{x}/{y}?access_token=' + encodeURIComponent(mapboxPublicToken)
                : 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
            const tileAttribution = mapboxPublicToken
                ? '&copy; <a href="https://www.mapbox.com/about/maps/">Mapbox</a> &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                : '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>';
            L.tileLayer(tileUrl, {
                maxZoom: mapboxPublicToken ? 22 : 19,
                attribution: tileAttribution,
            }).addTo(L_liveMap);

            const destinationPopup = document.createElement('div');
            destinationPopup.textContent = fallbackOrderAddress || 'Delivery destination';
            if (storedDestination.lat !== null && storedDestination.lng !== null) {
                L_destinationMarker = L.circleMarker([Number(storedDestination.lat), Number(storedDestination.lng)], {
                    radius: 10,
                    color: '#ffffff',
                    weight: 3,
                    fillColor: '#15803d',
                    fillOpacity: 1,
                }).addTo(L_liveMap).bindPopup(destinationPopup);
            }

            if (storedRiderLocation.lat !== null && storedRiderLocation.lng !== null) {
                updateLeafletDriverMarker({
                    lat: Number(storedRiderLocation.lat),
                    lng: Number(storedRiderLocation.lng),
                });
                fitLeafletMapToMarkers();
            }

            setTimeout(function () {
                L_liveMap.invalidateSize();
            }, 100);
        });
    }

    function fitLeafletMapToMarkers() {
        if (!L_liveMap) return;

        const markers = [];
        if (L_destinationMarker) markers.push(L_destinationMarker);
        if (L_driverMarker) markers.push(L_driverMarker);
        if (markers.length === 0) return;
        const bounds = L.latLngBounds(markers.map(marker => marker.getLatLng()));
        if (markers.length === 1) {
            L_liveMap.setView(markers[0].getLatLng(), 15);
            return;
        }
        L_liveMap.fitBounds(bounds.pad(0.2), { maxZoom: 15 });
    }

    function updateLeafletTrackingLine() {
        if (!L_liveMap || !L_driverMarker || !L_destinationMarker) return;

        const points = [L_driverMarker.getLatLng(), L_destinationMarker.getLatLng()];
        if (L_trackingLine) {
            L_trackingLine.setLatLngs(points);
        } else {
            L_trackingLine = L.polyline(points, {
                color: '#f97316',
                weight: 5,
                opacity: 0.9,
                dashArray: '9 7',
            }).addTo(L_liveMap);
        }
        L_trackingLine.bringToBack();
    }

    function startTrackingMap() {
        window.initOrderTrackingMap();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startTrackingMap, { once: true });
    } else {
        startTrackingMap();
    }

    function requestLeafletRoute(originLatLng, destinationLatLng) {
        if (!originLatLng || !destinationLatLng || typeof L === 'undefined' || !L_liveMap) return;

        const src = originLatLng.lng + ',' + originLatLng.lat;
        const dst = destinationLatLng.lng + ',' + destinationLatLng.lat;
        const url = `https://router.project-osrm.org/route/v1/driving/${src};${dst}?overview=full&geometries=geojson`;

        fetch(url).then(r => r.json()).then(data => {
            if (!data || data.code !== 'Ok' || !data.routes || !data.routes.length) {
                console.warn('OSRM route not available', data);
                return;
            }

            const route = data.routes[0];

            if (L_liveRoute) {
                try { L_liveMap.removeLayer(L_liveRoute); } catch (e) { /* ignore */ }
                L_liveRoute = null;
            }

            L_liveRoute = L.geoJSON(route.geometry, {
                style: { color: '#2563eb', weight: 5, opacity: 0.9 }
            }).addTo(L_liveMap);

            try {
                const bounds = L_liveRoute.getBounds();
                if (bounds && bounds.isValid()) L_liveMap.fitBounds(bounds.pad(0.12));
            } catch (e) { /* ignore */ }

            try {
                const durationSec = route.duration || 0;
                const distanceMeters = route.distance || 0;
                const mins = Math.round(durationSec / 60);
                const km = (distanceMeters / 1000).toFixed(1);
                const etaEl = document.getElementById('routeEta');
                const distEl = document.getElementById('routeDistance');
                const routeInfoEl = document.getElementById('routeInfo');

                if (etaEl) etaEl.textContent = (mins > 0) ? `${mins} min` : `${Math.round(durationSec)} sec`;
                if (distEl) distEl.textContent = `${km} km`;
                if (routeInfoEl) routeInfoEl.classList.remove('hidden');
            } catch (e) {
                console.warn('Failed to update Leaflet route info', e);
            }
        }).catch(err => console.warn('OSRM fetch error', err));
    }

    let lastLeafletRouteRequestAt = 0;
    function updateLeafletDriverMarker(position) {
        if (!position || typeof L === 'undefined' || !L_liveMap) return;

        const lat = position.lat;
        const lng = position.lng;

        if (L_driverMarker) {
            L_driverMarker.setLatLng([lat, lng]);
        } else {
            L_driverMarker = L.marker([lat, lng], {
                icon: createLeafletRiderIcon(),
                title: 'Rider location',
                zIndexOffset: 1000,
            }).addTo(L_liveMap).bindPopup('Rider location');
        }

        updateLeafletTrackingLine();

        if (L_destinationMarker) {
            if (Date.now() - lastLeafletRouteRequestAt >= 30000) {
                lastLeafletRouteRequestAt = Date.now();
                requestLeafletRoute(L_driverMarker.getLatLng(), L_destinationMarker.getLatLng());
            }
        }
        fitLeafletMapToMarkers();
    }
</script>
@endsection
