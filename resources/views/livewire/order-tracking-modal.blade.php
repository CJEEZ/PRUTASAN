<div wire:poll.5s="refreshOrder">
    @if($showModal && $order)
        <div class="fixed inset-0 z-50 bg-black bg-opacity-40 flex items-center justify-center px-4 py-6">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl overflow-hidden">
                <div class="flex items-center justify-between p-6 border-b border-gray-200">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900">Order #{{ $order->order_number }}</h2>
                        <p class="text-sm text-gray-500">{{ ucfirst($order->status) }} • {{ $order->created_at->copy()->setTimezone('Asia/Manila')->format('M d, Y H:i') }}</p>
                    </div>
                    <button wire:click="close" class="text-gray-500 hover:text-orange-600 text-2xl leading-none">×</button>
                </div>
                <div class="p-6 space-y-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <div class="text-sm text-gray-500">Shipping Address</div>
                            <div class="rounded-lg border border-gray-200 p-4 bg-gray-50 text-sm text-gray-700">
                                {{ $order->street_address }}, {{ $order->barangay }},<br>
                                {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}
                            </div>

                            <div class="text-sm text-gray-500">Phone</div>
                            <div class="rounded-lg border border-gray-200 p-4 bg-gray-50 text-sm text-gray-700">{{ $order->phone }}</div>

                            <div class="text-sm text-gray-500">Shipment</div>
                            <div class="rounded-lg border border-gray-200 p-4 bg-gray-50 text-sm text-gray-700">
                                @if($order->shipment)
                                    Tracking #: <span class="font-semibold">{{ $order->shipment->tracking_number }}</span><br>
                                    Carrier: {{ $order->shipment->carrier ?? 'N/A' }}<br>
                                    Status: {{ ucfirst($order->shipment->status) }}<br>
                                    Shipped At: {{ $order->shipment->shipped_at?->format('M d, Y H:i') ?? 'N/A' }}
                                @else
                                    <span class="text-gray-500">No shipment data yet.</span>
                                @endif
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm text-gray-500">Order Total</div>
                                    <div class="text-2xl font-semibold text-orange-600">₱{{ number_format($order->total, 2) }}</div>
                                </div>
                                @if($order->driver_latitude && $order->driver_longitude)
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold bg-green-100 text-green-800">Driver Active</span>
                                @else
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold bg-gray-100 text-gray-700">Driver location not set</span>
                                @endif
                            </div>

                            <div class="rounded-lg overflow-hidden border border-gray-200">
                                <div id="order-tracking-map" wire:ignore class="w-full h-72"></div>
                            </div>
                            <p id="order-tracking-route-status" class="mt-2 text-xs text-gray-600" role="status" aria-live="polite"></p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <h3 class="text-lg font-semibold text-gray-900">Items</h3>
                        <div class="grid gap-3">
                            @foreach($order->items as $item)
                                <div class="rounded-xl border border-gray-200 p-4 flex items-center gap-4">
                                    <div class="w-16 h-16 rounded-lg bg-gray-100 overflow-hidden flex items-center justify-center">
                                        @if($item->product && $item->product->image_url)
                                            <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" class="w-full h-full object-cover">
                                        @else
                                            <i class="fas fa-box text-gray-400"></i>
                                        @endif
                                    </div>
                                    <div class="flex-1 text-sm text-gray-700">
                                        <div class="font-semibold text-gray-900">{{ $item->product?->name ?? 'Product' }}</div>
                                        <div>{{ $item->quantity }} × ₱{{ number_format($item->price, 2) }}</div>
                                    </div>
                                    <div class="text-right text-sm font-semibold text-orange-600">₱{{ number_format($item->subtotal, 2) }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
    function initOrderTrackingMap() {
        const mapContainer = document.getElementById('order-tracking-map');
        if (!mapContainer) return;

        const orderLat = {{ $order?->latitude ?? 'null' }};
        const orderLng = {{ $order?->longitude ?? 'null' }};
        const driverLat = {{ $order?->driver_latitude ?? 'null' }};
        const driverLng = {{ $order?->driver_longitude ?? 'null' }};
        const mapboxPublicToken = @json(config('services.mapbox.public_access_token'));
        const orderLatitude = Number(orderLat);
        const orderLongitude = Number(orderLng);
        const driverLatitude = driverLat === null || driverLat === '' ? null : Number(driverLat);
        const driverLongitude = driverLng === null || driverLng === '' ? null : Number(driverLng);

        if (
            orderLat === null || orderLng === null || orderLat === '' || orderLng === ''
            || !Number.isFinite(orderLatitude) || Math.abs(orderLatitude) > 90
            || !Number.isFinite(orderLongitude) || Math.abs(orderLongitude) > 180
        ) {
            mapContainer.innerHTML = '<div class="flex h-full items-center justify-center text-gray-500">Delivery location not set.</div>';
            return;
        }

        const hasDriverLocation = Number.isFinite(driverLatitude) && Math.abs(driverLatitude) <= 90
            && Number.isFinite(driverLongitude) && Math.abs(driverLongitude) <= 180;
        let state = window.orderTrackingMapState;
        if (state && state.container !== mapContainer) {
            state.map.remove();
            state = null;
        }

        if (!state) {
            const map = L.map(mapContainer).setView([orderLatitude, orderLongitude], hasDriverLocation ? 11 : 14);
            const tileUrl = mapboxPublicToken
                ? 'https://api.mapbox.com/styles/v1/mapbox/streets-v12/tiles/256/{z}/{x}/{y}?access_token=' + encodeURIComponent(mapboxPublicToken)
                : 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
            const tileAttribution = mapboxPublicToken
                ? '&copy; <a href="https://www.mapbox.com/about/maps/">Mapbox</a> &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                : '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>';
            L.tileLayer(tileUrl, {
                maxZoom: mapboxPublicToken ? 22 : 19,
                attribution: tileAttribution,
            }).addTo(map);

            state = {
                container: mapContainer,
                map: map,
                orderMarker: null,
                driverMarker: null,
                routeLayer: null,
                routeRequestId: 0,
                lastRouteRequestAt: 0,
                completedRouteKey: null,
                lastRouteFailed: false,
            };
            window.orderTrackingMapState = state;
            window.orderTrackingMap = map;
        }

        const map = state.map;
        if (!state.orderMarker) {
            state.orderMarker = L.marker([orderLatitude, orderLongitude]).addTo(map).bindPopup('Delivery Location');
        } else {
            state.orderMarker.setLatLng([orderLatitude, orderLongitude]);
        }

        const routeStatus = document.getElementById('order-tracking-route-status');
        if (hasDriverLocation) {
            if (!state.driverMarker) {
                state.driverMarker = L.marker([driverLatitude, driverLongitude], {icon: L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/1946/1946429.png',
                iconSize: [30, 30],
                iconAnchor: [15, 30]
                })}).addTo(map).bindPopup('Driver Location');
            } else {
                state.driverMarker.setLatLng([driverLatitude, driverLongitude]);
            }

            const bounds = L.latLngBounds([state.driverMarker.getLatLng(), state.orderMarker.getLatLng()]);
            map.fitBounds(bounds.pad(0.15), { maxZoom: 15 });
            const routeKey = `${driverLatitude},${driverLongitude};${orderLatitude},${orderLongitude}`;
            const canRequestRoute = Date.now() - state.lastRouteRequestAt >= 30000;
            if (mapboxPublicToken && routeKey !== state.completedRouteKey && canRequestRoute) {
                state.lastRouteRequestAt = Date.now();
                state.lastRouteFailed = false;
                const requestId = ++state.routeRequestId;
                const coordinates = `${driverLongitude},${driverLatitude};${orderLongitude},${orderLatitude}`;
                const routeUrl = `https://api.mapbox.com/directions/v5/mapbox/driving/${coordinates}?overview=full&geometries=geojson&steps=false&alternatives=false&access_token=${encodeURIComponent(mapboxPublicToken)}`;
                if (routeStatus) routeStatus.textContent = 'Loading driving route...';

                fetch(routeUrl).then(response => {
                    if (!response.ok) throw new Error(`Route request failed (${response.status}).`);
                    return response.json();
                }).then(data => {
                    if (requestId !== state.routeRequestId) return;
                    if (data.code !== 'Ok' || !data.routes || !data.routes.length) {
                        throw new Error('A driving route is not available for these locations.');
                    }

                    const route = data.routes[0];
                    if (state.routeLayer) map.removeLayer(state.routeLayer);
                    state.routeLayer = L.geoJSON(route.geometry, {
                        style: { color: '#2563eb', weight: 5, opacity: 0.9 },
                    }).addTo(map);
                    const routeBounds = state.routeLayer.getBounds();
                    if (routeBounds.isValid()) map.fitBounds(routeBounds.pad(0.12), { maxZoom: 15 });
                    state.completedRouteKey = routeKey;

                    if (routeStatus) {
                        const minutes = Math.round(route.duration / 60);
                        routeStatus.textContent = `Driving route: ${(route.distance / 1000).toFixed(1)} km, about ${minutes} min.`;
                    }
                }).catch(error => {
                    if (requestId !== state.routeRequestId) return;
                    state.lastRouteFailed = true;
                    if (routeStatus) routeStatus.textContent = 'The driving route could not be loaded. No straight-line route is shown.';
                    console.warn('Unable to load order tracking route:', error);
                });
            } else if (!mapboxPublicToken && routeStatus) {
                routeStatus.textContent = 'Driving directions are not configured. A straight-line substitute is not shown.';
            } else if (routeStatus && routeKey !== state.completedRouteKey && !state.lastRouteFailed) {
                routeStatus.textContent = 'Waiting to refresh the driving route...';
            }
        } else if (routeStatus) {
            routeStatus.textContent = 'Waiting for the driver to share a GPS location.';
        }
    }

    document.addEventListener('livewire:load', function () {
        initOrderTrackingMap();

        Livewire.hook('message.processed', (message, component) => {
            initOrderTrackingMap();
        });
    });
</script>
@endpush
