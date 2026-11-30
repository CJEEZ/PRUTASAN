<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Driver Center | {{ config('app.name', 'FruitExpress') }}</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-50 via-white to-orange-50 text-gray-900">
<main class="relative min-h-screen px-3 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl">
        @if(session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if(session('warning'))
            <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('warning') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if($application && in_array($application->status, ['approved', 'hired'], true))
        <section class="space-y-6">
            <div class="flex flex-col gap-4 rounded-2xl bg-emerald-800 p-5 text-white shadow-lg sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex items-center gap-4">
                    <div class="flex h-16 w-16 flex-shrink-0 items-center justify-center rounded-2xl bg-white p-2 shadow-sm sm:h-20 sm:w-20">
                        <img src="{{ asset('ORNOSFARM_LOGOS.png') }}" alt="FruitExpress" class="max-h-full w-auto object-contain">
                    </div>
                    <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-200">Driver Hub</p>
                    <h2 class="mt-1 text-2xl font-bold">Good day, {{ $driverName }}</h2>
                    <p class="mt-1 text-sm text-emerald-100">You are ready to accept deliveries.</p>
                    </div>
                </div>
                <div class="flex self-end items-center gap-2 sm:self-auto">
                    <form method="POST" action="{{ route('driver.availability') }}" class="flex min-h-[44px] shrink-0 cursor-pointer items-center justify-between gap-2 rounded-lg bg-white/10 px-3 py-2">
                        @csrf @method('PATCH')
                        <span><span class="block text-[10px] text-emerald-100">Availability</span><span id="availability-label" class="text-sm font-bold">{{ $driverAvailable ? 'Online' : 'Offline' }}</span></span>
                        <input id="availability-toggle" name="available" value="1" type="checkbox" {{ $driverAvailable ? 'checked' : '' }} onchange="this.form.submit()" class="peer sr-only">
                        <label for="availability-toggle" class="relative h-6 w-10 cursor-pointer rounded-full bg-emerald-300 transition peer-checked:bg-white after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-emerald-700 after:transition peer-checked:after:translate-x-4"></label>
                    </form>
                    <a href="{{ route('driver.profile') }}" class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white text-emerald-800 shadow-sm transition hover:bg-emerald-50" aria-label="Open driver profile" title="Profile">
                        @if(auth()->user()->profile_photo_path)
                            <img src="{{ asset('storage/' . auth()->user()->profile_photo_path) }}" alt="Profile photo of {{ $driverName }}" class="h-full w-full object-cover">
                        @else
                            <i class="fas fa-user text-sm" aria-hidden="true"></i>
                        @endif
                    </a>
                </div>
            </div>

            <div class="driver-metrics flex gap-2 overflow-x-auto pb-1 lg:grid lg:grid-cols-1 lg:overflow-visible">
                <div class="min-w-[150px] shrink-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-100 lg:min-w-0"><div class="flex items-center justify-between"><p class="text-xs text-gray-500">Today's earnings</p><i class="fas fa-peso-sign text-sm text-emerald-600"></i></div><p class="mt-2 text-xl font-bold text-gray-900">₱{{ number_format((float) $driverPayoutMetrics['today'], 2) }}</p><p class="mt-0.5 text-[10px] text-gray-500">Completed deliveries today</p></div>
                <div class="min-w-[150px] shrink-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-100 lg:min-w-0"><div class="flex items-center justify-between"><p class="text-xs text-gray-500">Weekly total</p><i class="fas fa-chart-line text-sm text-blue-600"></i></div><p class="mt-2 text-xl font-bold text-gray-900">₱{{ number_format((float) $driverPayoutMetrics['week'], 2) }}</p><p class="mt-0.5 text-[10px] text-gray-500">This week's completed commissions</p></div>
                <div class="min-w-[150px] shrink-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-100 lg:min-w-0"><div class="flex items-center justify-between"><p class="text-xs text-gray-500">On-time rate</p><i class="fas fa-stopwatch text-sm text-orange-600"></i></div><p class="mt-2 text-xl font-bold text-gray-900">100%</p><p class="mt-0.5 text-[10px] text-gray-500">Keep up the good work</p></div>
                <div class="min-w-[150px] shrink-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-100 lg:min-w-0"><div class="flex items-center justify-between"><p class="text-xs text-gray-500">Customer rating</p><i class="fas fa-star text-sm text-amber-500"></i></div><p class="mt-2 text-xl font-bold text-gray-900">New</p><p class="mt-0.5 text-[10px] text-gray-500">Build your rating</p></div>
            </div>

            <section class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
                    <p class="text-xs text-gray-500">Total commission earned</p>
                    <p class="mt-2 text-xl font-bold text-emerald-800">₱{{ number_format((float) $driverPayoutMetrics['earned'], 2) }}</p>
                </div>
                <div class="rounded-xl bg-orange-50 p-4 shadow-sm ring-1 ring-orange-100">
                    <p class="text-xs text-orange-700">Pending payout</p>
                    <p class="mt-2 text-xl font-bold text-orange-900">₱{{ number_format((float) $driverPayoutMetrics['pending'], 2) }}</p>
                </div>
                <a href="{{ route('driver.income') }}" class="flex items-center justify-center gap-2 rounded-xl bg-emerald-700 p-4 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800">
                    <i class="fas fa-chart-line"></i> View sales & income
                </a>
            </section>

            <div class="grid gap-6 lg:grid-cols-[1.25fr_0.75fr]">
                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6">
                    <div class="flex items-center justify-between"><div><h2 class="text-lg font-bold text-gray-900">Existing deliveries</h2><p class="mt-1 text-sm text-gray-500">Accepted deliveries appear here. Sellers continue to manage order status updates.</p></div><span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">{{ $activeDeliveries->count() }} active</span></div>
                    @forelse($activeDeliveries as $delivery)
                        <div class="mt-5 rounded-xl border border-emerald-100 bg-emerald-50 p-4">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold text-gray-900">Order #{{ $delivery->order->order_number ?? $delivery->order_id }}</p>
                                <span class="text-xs font-bold uppercase text-emerald-700">{{ str_replace('_', ' ', $delivery->status) }}</span>
                            </div>
                            <p class="mt-2 text-sm text-gray-600">{{ $delivery->order->full_name ?? 'Customer' }}<span class="mx-1">to</span>{{ $delivery->order->city ?? 'Delivery address pending' }}</p>
                            @if($delivery->driver_commission_basis_amount !== null)
                                <p class="mt-2 rounded-lg bg-orange-50 px-3 py-2 text-xs font-semibold text-orange-800">Commission: ₱{{ number_format((float) $delivery->driver_commission_amount, 2) }} · ₱{{ number_format((float) $delivery->driver_commission_basis_amount, 2) }} item subtotal × {{ number_format((float) $delivery->driver_commission_rate_percent, 2) }}%</p>
                            @elseif($delivery->driver_commission_distance_km !== null)
                                <p class="mt-2 rounded-lg bg-orange-50 px-3 py-2 text-xs font-semibold text-orange-800">Historical distance commission: ₱{{ number_format((float) $delivery->driver_commission_amount, 2) }} · {{ number_format((float) $delivery->driver_commission_distance_km, 3) }} road km × ₱{{ number_format((float) $delivery->driver_commission_rate_per_km, 2) }}/km</p>
                            @else
                                <p class="mt-2 rounded-lg bg-orange-50 px-3 py-2 text-xs text-orange-800">Commission is {{ number_format($currentRiderCommissionRate, 2) }}% of the item subtotal. Shipping is excluded.</p>
                            @endif
                            <div
                                class="mt-3 h-64 w-full overflow-hidden rounded-lg border border-emerald-200"
                                data-rider-destination-map
                                data-latitude="{{ $delivery->order->latitude }}"
                                data-longitude="{{ $delivery->order->longitude }}"
                                data-rider-latitude="{{ $delivery->order->driver_latitude }}"
                                data-rider-longitude="{{ $delivery->order->driver_longitude }}"
                                data-address="{{ $delivery->order->street_address }}, {{ $delivery->order->barangay }}, {{ $delivery->order->city }}, {{ $delivery->order->province }} {{ $delivery->order->postal_code }}"
                            ></div>
                            <p data-route-info class="mt-2 text-xs text-gray-600" aria-live="polite">
                                @if($delivery->order->latitude !== null && $delivery->order->longitude !== null && $delivery->order->driver_latitude !== null && $delivery->order->driver_longitude !== null)
                                    Showing your last shared position. Share an update to refresh it.
                                @elseif($delivery->order->latitude !== null && $delivery->order->longitude !== null)
                                    Waiting for your GPS location to display the driving route.
                                @else
                                    Map will center on your location when GPS becomes available. The destination could not be mapped.
                                @endif
                            </p>
                            <p data-location-status class="mt-2 text-xs text-emerald-700">Share your GPS location for live tracking. Rider commission is based on the item subtotal, not the route distance.</p>
                            <div data-location-form data-shipment-id="{{ $delivery->id }}" data-location-url="{{ route('driver.shipments.location', $delivery) }}" class="mt-4">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                @if($delivery->driver_commission_amount === null)
                                    <button type="button" data-location class="min-h-[42px] w-full rounded-lg bg-emerald-700 px-3 text-sm font-semibold text-white hover:bg-emerald-800 sm:w-auto"><i class="fas fa-location-crosshairs mr-1"></i>Share current location</button>
                                @else
                                    <p class="text-sm font-semibold text-emerald-800">Commission amount and rate are locked for this delivery.</p>
                                @endif
                            </div>
                            <p data-commission-summary class="mt-2 text-sm font-semibold text-orange-800" aria-live="polite">
                                @if($delivery->driver_commission_basis_amount !== null)
                                    Commission: &#8369;{{ number_format((float) $delivery->driver_commission_amount, 2) }} · &#8369;{{ number_format((float) $delivery->driver_commission_basis_amount, 2) }} item subtotal × {{ number_format((float) $delivery->driver_commission_rate_percent, 2) }}%
                                @elseif($delivery->driver_commission_distance_km !== null)
                                    Historical distance commission: &#8369;{{ number_format((float) $delivery->driver_commission_amount, 2) }} · {{ number_format((float) $delivery->driver_commission_distance_km, 3) }} road km × &#8369;{{ number_format((float) $delivery->driver_commission_rate_per_km, 2) }}/km
                                @else
                                    Commission will be {{ number_format($currentRiderCommissionRate, 2) }}% of the item subtotal, excluding shipping.
                                @endif
                            </p>
                        </div>
                    @empty
                        <div class="mt-5 rounded-xl border border-dashed border-gray-200 bg-gray-50 px-5 py-10 text-center">
                            <i class="fas fa-route text-3xl text-emerald-600"></i>
                            <p class="mt-3 font-semibold text-gray-800">No active deliveries yet</p>
                            <p class="mt-1 text-sm text-gray-500">Accept a ready pickup below. Sellers continue to manage delivery status updates.</p>
                        </div>
                    @endforelse
                </section>
                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6"><h2 class="text-lg font-bold text-gray-900">Trip payout summary</h2><div class="mt-5 space-y-4"><div class="flex items-center justify-between border-b border-gray-100 pb-4"><span class="text-sm text-gray-500">Commissioned trips</span><span class="font-bold text-gray-900">{{ number_format($driverPayoutMetrics['completed']) }}</span></div><div class="flex items-center justify-between border-b border-gray-100 pb-4"><span class="text-sm text-gray-500">Pending payout</span><span class="font-bold text-orange-700">₱{{ number_format((float) $driverPayoutMetrics['pending'], 2) }}</span></div><div class="flex items-center justify-between"><span class="text-sm text-gray-500">Total earned</span><span class="font-bold text-gray-900">₱{{ number_format((float) $driverPayoutMetrics['earned'], 2) }}</span></div><p class="text-xs leading-5 text-gray-500">Pending commissions are paid manually after the administrator records the transfer.</p></div></section>
            </div>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Available for pickup</h2>
                        <p class="mt-1 text-sm text-gray-500">Unassigned In-House Rider deliveries appear here after the seller starts shipping.</p>
                    </div>
                    <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700">{{ $availableDeliveries->count() }} ready</span>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @forelse($availableDeliveries as $delivery)
                        <article class="rounded-xl border border-gray-100 bg-gray-50 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-semibold text-gray-900">Order #{{ $delivery->order->order_number ?? $delivery->order_id }}</p>
                                <span class="shrink-0 text-xs font-semibold uppercase text-orange-700">{{ str_replace('_', ' ', $delivery->status) }}</span>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2 text-xs">
                                <span class="rounded-full bg-white px-2.5 py-1 text-gray-600 ring-1 ring-gray-200">
                                    <i class="fas fa-location-dot mr-1 text-emerald-700"></i>
                                    {{ collect([$delivery->order->city, $delivery->order->province])->filter()->join(', ') ?: 'Delivery area pending' }}
                                </span>
                                <span class="rounded-full bg-white px-2.5 py-1 text-gray-600 ring-1 ring-gray-200">
                                    {{ $delivery->order->items->count() }} {{ \Illuminate\Support\Str::plural('item', $delivery->order->items->count()) }}
                                </span>
                            </div>
                            <div class="mt-3 rounded-lg border border-gray-100 bg-white p-3">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Order contents</p>
                                <ul class="space-y-2">
                                    @forelse($delivery->order->items as $item)
                                        <li class="flex items-start justify-between gap-3 text-sm">
                                            <span class="min-w-0 break-words text-gray-700">{{ $item->product->name ?? 'Product' }}</span>
                                            <span class="shrink-0 font-medium text-gray-600">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.') }} {{ $item->product->unit ?? 'unit' }}</span>
                                        </li>
                                    @empty
                                        <li class="text-sm text-gray-500">Order item details are unavailable.</li>
                                    @endforelse
                                </ul>
                                <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-2 text-sm">
                                    <span class="text-gray-500">Items subtotal</span>
                                    <span class="font-semibold text-gray-900">&#8369;{{ number_format((float) $delivery->order->subtotal, 2) }}</span>
                                </div>
                            </div>
                            <p class="mt-3 text-xs text-gray-500">Customer name, exact address, and contact details are shown after you accept.</p>
                            <form method="POST" action="{{ route('driver.shipments.claim', $delivery) }}" class="mt-3">
                                @csrf
                                <button class="min-h-[42px] w-full rounded-lg bg-orange-600 px-4 text-sm font-semibold text-white hover:bg-orange-700">
                                    <i class="fas fa-hand-pointer mr-1"></i>Accept order
                                </button>
                            </form>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-5 py-8 text-center text-sm text-gray-500 sm:col-span-2">No unassigned deliveries are available right now.</div>
                    @endforelse
                </div>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Performance metrics</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $performanceMetrics['completed'] > 0 ? 'Your delivery totals update automatically from your assigned shipments.' : 'Your completed delivery totals will appear after your first trip.' }}
                        </p>
                    </div>
                    <i class="fas fa-chart-bar text-xl text-emerald-600"></i>
                </div>
                <div class="driver-performance-metrics mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <div data-testid="driver-completed-deliveries" class="rounded-lg bg-emerald-50 p-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-emerald-700">Completed deliveries</p>
                        <p data-testid="driver-completed-deliveries-value" class="mt-1 text-xl font-bold text-emerald-900">{{ number_format($performanceMetrics['completed']) }}</p>
                        <p class="mt-0.5 text-xs text-emerald-700">All time</p>
                    </div>
                    <div data-testid="driver-active-deliveries" class="rounded-lg bg-blue-50 p-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-700">Active assignments</p>
                        <p data-testid="driver-active-deliveries-value" class="mt-1 text-xl font-bold text-blue-900">{{ number_format($performanceMetrics['active']) }}</p>
                        <p class="mt-0.5 text-xs text-blue-700">Currently assigned</p>
                    </div>
                    <div data-testid="driver-monthly-deliveries" class="rounded-lg bg-orange-50 p-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-orange-700">Completed this month</p>
                        <p data-testid="driver-monthly-deliveries-value" class="mt-1 text-xl font-bold text-orange-900">{{ number_format($performanceMetrics['completedThisMonth']) }}</p>
                        <p class="mt-0.5 text-xs text-orange-700">{{ now()->format('F Y') }}</p>
                    </div>
                </div>
            </section>

            <nav class="driver-navigation sticky bottom-0 z-30 flex gap-1.5 overflow-x-auto rounded-xl bg-white/95 p-1.5 shadow-[0_-6px_20px_rgba(15,23,42,0.08)] ring-1 ring-gray-100 backdrop-blur lg:static lg:grid lg:grid-cols-7 lg:overflow-visible lg:bg-white lg:shadow-sm"><a href="{{ route('driver.dashboard') }}" class="min-w-[76px] shrink-0 rounded-lg bg-emerald-50 px-2 py-2 text-center text-[10px] font-semibold text-emerald-700 lg:min-w-0"><i class="fas fa-truck mb-0.5 block text-sm"></i>Deliveries</a><a href="{{ route('driver.analytics') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold text-gray-500 hover:bg-gray-50 lg:min-w-0"><i class="fas fa-chart-column mb-0.5 block text-sm"></i>Analytics</a><a href="{{ route('driver.schedule') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold text-gray-500 hover:bg-gray-50 lg:min-w-0"><i class="fas fa-calendar mb-0.5 block text-sm"></i>Schedule</a><a href="{{ route('driver.history') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold text-gray-500 hover:bg-gray-50 lg:min-w-0"><i class="fas fa-clock-rotate-left mb-0.5 block text-sm"></i>History</a><a href="{{ route('driver.income') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold text-gray-500 hover:bg-gray-50 lg:min-w-0"><i class="fas fa-peso-sign mb-0.5 block text-sm"></i>Income</a><a href="{{ route('driver.messages') }}" class="relative min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold text-gray-500 hover:bg-gray-50 lg:min-w-0"><i class="fas fa-message mb-0.5 block text-sm"></i>Messages @if(auth()->user()->notifications()->where('is_read', false)->exists())<span class="absolute right-1 top-1 h-1.5 w-1.5 rounded-full bg-orange-500" aria-label="Unread messages"></span>@endif</a><form method="POST" action="{{ route('logout') }}" class="contents" onsubmit="return confirm('Are you sure you want to log out?');"><button type="submit" class="min-h-[44px] min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold text-gray-500 transition hover:bg-red-50 hover:text-red-600 lg:min-w-0"><i class="fas fa-sign-out-alt mb-0.5 block text-sm"></i>Logout</button></form></nav>
        </section>
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            const riderDestinationMaps = new Map();
            const mapboxPublicToken = @json(config('services.mapbox.public_access_token'));
            const riderVehicleSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42"><circle cx="21" cy="21" r="19" fill="#047857" stroke="#ffffff" stroke-width="3"/><path d="M10 15.5h14a2 2 0 0 1 2 2v2h3.2a2 2 0 0 1 1.6.8l2.4 3.2c.3.4.5.9.5 1.4v3.6a1.5 1.5 0 0 1-1.5 1.5H31a4 4 0 0 1-7.8 0h-4.4a4 4 0 0 1-7.8 0H10a1.5 1.5 0 0 1-1.5-1.5V17a1.5 1.5 0 0 1 1.5-1.5Zm16 6v3h5.2l-1.8-2.4a1.5 1.5 0 0 0-1.2-.6H26Z" fill="#ffffff"/><circle cx="15" cy="30" r="2" fill="#064e3b"/><circle cx="27" cy="30" r="2" fill="#064e3b"/></svg>';

            function createRiderVehicleIcon() {
                return L.divIcon({
                    className: '',
                    html: riderVehicleSvg,
                    iconSize: [42, 42],
                    iconAnchor: [21, 21],
                });
            }

            function addBaseMapTiles(map) {
                const openStreetMapUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
                const openStreetMapAttribution = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>';
                const tileLayer = mapboxPublicToken
                    ? L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/streets-v12/tiles/256/{z}/{x}/{y}?access_token=' + encodeURIComponent(mapboxPublicToken), {
                        maxZoom: 22,
                        attribution: '&copy; <a href="https://www.mapbox.com/about/maps/">Mapbox</a> &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                    })
                    : L.tileLayer(openStreetMapUrl, { maxZoom: 19, attribution: openStreetMapAttribution });

                if (mapboxPublicToken) {
                    let fallbackAdded = false;
                    tileLayer.on('tileerror', function () {
                        if (fallbackAdded) return;
                        fallbackAdded = true;
                        map.removeLayer(tileLayer);
                        L.tileLayer(openStreetMapUrl, {
                            maxZoom: 19,
                            attribution: openStreetMapAttribution,
                        }).addTo(map);
                    });
                }

                tileLayer.addTo(map);
            }

            function readCoordinates(latitude, longitude) {
                if (latitude === '' || longitude === '') return null;
                const lat = Number(latitude);
                const lng = Number(longitude);
                if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return null;
                return [lat, lng];
            }

            function initRiderDestinationMaps() {
                if (!window.L) {
                    document.querySelectorAll('[data-route-info]').forEach(function (info) {
                        info.textContent = 'The map library could not be loaded. Refresh the page to try again.';
                    });
                    return;
                }
                document.querySelectorAll('[data-rider-destination-map]').forEach(function (element) {
                    if (element.dataset.mapReady) return;

                    const destination = readCoordinates(element.dataset.latitude, element.dataset.longitude);
                    const riderLocation = readCoordinates(element.dataset.riderLatitude, element.dataset.riderLongitude);
                    const form = element.parentElement.querySelector('[data-location-form]');
                    if (!form) return;

                    const initialCenter = riderLocation || destination || [12.8797, 121.7740];
                    const map = L.map(element).setView(initialCenter, riderLocation || destination ? 14 : 6);
                    addBaseMapTiles(map);
                    if (destination) {
                        L.marker(destination).addTo(map).bindPopup('Delivery destination<br>' + element.dataset.address);
                    }
                    element.dataset.mapReady = 'true';
                    riderDestinationMaps.set(form.dataset.shipmentId, {
                        map: map,
                        destination: destination,
                        riderMarker: null,
                        trackingLine: null,
                        routeRequestId: 0,
                    });
                    if (riderLocation) updateRiderPosition(form.dataset.shipmentId, riderLocation);
                    window.setTimeout(function () { map.invalidateSize(); }, 100);
                });
            }

            function updateRiderRoute(shipmentId, riderLocation) {
                const destinationMap = riderDestinationMaps.get(shipmentId);
                if (!destinationMap || !destinationMap.destination) return;

                const requestId = ++destinationMap.routeRequestId;
                const routeInfo = document.querySelector('[data-location-form][data-shipment-id="' + shipmentId + '"]')
                    ?.closest('.rounded-xl')?.querySelector('[data-route-info]');

                if (destinationMap.trackingLine) {
                    destinationMap.map.removeLayer(destinationMap.trackingLine);
                    destinationMap.trackingLine = null;
                }

                if (!mapboxPublicToken) {
                    if (routeInfo) routeInfo.textContent = 'Driving directions are not configured. A straight-line substitute is not shown.';
                    return;
                }

                const coordinates = [riderLocation, destinationMap.destination]
                    .map(function (point) { return point[1] + ',' + point[0]; })
                    .join(';');
                const url = 'https://api.mapbox.com/directions/v5/mapbox/driving/' + coordinates
                    + '?overview=full&geometries=geojson&steps=false&alternatives=false&access_token='
                    + encodeURIComponent(mapboxPublicToken);

                if (routeInfo) routeInfo.textContent = 'Loading driving route to destination...';

                fetch(url).then(function (response) {
                    if (!response.ok) throw new Error('Route request failed (' + response.status + ').');
                    return response.json();
                }).then(function (data) {
                    if (requestId !== destinationMap.routeRequestId) return;
                    if (data.code !== 'Ok' || !data.routes || !data.routes.length) {
                        throw new Error('A driving route is not available for this location.');
                    }

                    const route = data.routes[0];
                    destinationMap.trackingLine = L.geoJSON(route.geometry, {
                        style: { color: '#f97316', weight: 5, opacity: 0.9 },
                    }).addTo(destinationMap.map);

                    const routeBounds = destinationMap.trackingLine.getBounds();
                    if (routeBounds.isValid()) {
                        routeBounds.extend(riderLocation);
                        routeBounds.extend(destinationMap.destination);
                        destinationMap.map.fitBounds(routeBounds.pad(0.15), { maxZoom: 15, animate: false });
                    }

                    if (routeInfo) {
                        const distanceKm = (route.distance / 1000).toFixed(1);
                        const etaMinutes = Math.round(route.duration / 60);
                        routeInfo.textContent = 'Driving route to destination: ' + distanceKm + ' km · about ' + etaMinutes + ' min.';
                    }
                }).catch(function (error) {
                    if (requestId !== destinationMap.routeRequestId) return;
                    if (routeInfo) routeInfo.textContent = 'The driving route could not be loaded. No straight-line route is shown.';
                    console.warn('Unable to load rider driving route:', error);
                });
            }

            function updateRiderPosition(shipmentId, location) {
                const destinationMap = riderDestinationMaps.get(shipmentId);
                if (!destinationMap) return;

                if (!destinationMap.riderMarker) {
                    destinationMap.riderMarker = L.marker(location, {
                        icon: createRiderVehicleIcon(),
                        title: 'Your current location',
                        zIndexOffset: 1000,
                    }).addTo(destinationMap.map).bindPopup('Your current location');
                } else {
                    destinationMap.riderMarker.setLatLng(location);
                }

                if (destinationMap.destination) {
                    updateRiderRoute(shipmentId, location);
                } else {
                    destinationMap.map.setView(location, 15);
                    const routeInfo = document.querySelector('[data-location-form][data-shipment-id="' + shipmentId + '"]')
                        ?.closest('.rounded-xl')?.querySelector('[data-route-info]');
                    if (routeInfo) routeInfo.textContent = 'Your location is shown, but the delivery destination could not be mapped.';
                }
            }

            document.getElementById('availability-toggle')?.addEventListener('change', function () {
                document.getElementById('availability-label').textContent = this.checked ? 'Online' : 'Offline';
            });
            initRiderDestinationMaps();
            document.querySelectorAll('[data-location]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const form = button.closest('[data-location-form]');
                    const status = form.closest('.rounded-xl')?.querySelector('[data-location-status]');
                    const commissionSummary = form.closest('.rounded-xl')?.querySelector('[data-commission-summary]');
                    if (!navigator.geolocation) {
                        if (status) status.textContent = 'This browser does not support GPS location sharing.';
                        return;
                    }
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Calculating route...';
                    navigator.geolocation.getCurrentPosition(function (position) {
                        const location = [position.coords.latitude, position.coords.longitude];
                        updateRiderPosition(form.dataset.shipmentId, location);
                        const token = form.querySelector('[name="_token"]').value;
                        fetch(form.dataset.locationUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: JSON.stringify({ latitude: location[0], longitude: location[1] }),
                        }).then(function (response) {
                            return response.json().then(function (data) {
                                if (!response.ok) throw new Error(data.message || data.errors?.location?.[0] || 'Unable to save your location.');
                                return data;
                            });
                        }).then(function (data) {
                            if (data.commission_error) {
                                if (status) status.textContent = data.commission_error + ' Try again when GPS or route service is available.';
                                button.disabled = false;
                                button.innerHTML = '<i class="fas fa-location-crosshairs mr-1"></i>Retry location sharing';
                                return;
                            }
                            if (data.commission_amount !== null && commissionSummary) {
                                commissionSummary.textContent = 'Estimated commission: ₱' + Number(data.commission_amount).toFixed(2)
                                    + ' · ₱' + Number(data.commission_basis_amount).toFixed(2) + ' item subtotal × '
                                    + Number(data.commission_rate_percent).toFixed(2) + '%';
                            }
                            if (status) status.textContent = 'GPS location saved. The seller’s delivery status was not changed.';
                            button.remove();
                        }).catch(function (error) {
                            if (status) status.textContent = error.message || 'Could not save your location. Please try again.';
                            button.disabled = false;
                            button.innerHTML = '<i class="fas fa-location-crosshairs mr-1"></i>Retry location sharing';
                        });
                    }, function (error) {
                        button.disabled = false;
                        button.innerHTML = '<i class="fas fa-location-crosshairs mr-1"></i>Share current location';
                        if (status) status.textContent = error.code === error.PERMISSION_DENIED
                            ? 'Location permission was denied. Allow location access in your browser settings.'
                            : 'Could not get your location. Check GPS signal and try again.';
                    }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
                });
            });
        </script>
        @else
        <div class="mx-auto max-w-3xl space-y-6">
            <aside class="space-y-4">
                <div class="relative rounded-2xl bg-emerald-800 p-6 text-white shadow-lg">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-2xl"><i class="fas fa-id-card"></i></div>
                    <h2 class="mt-5 text-xl font-bold">What you need</h2>
                    <ul class="mt-4 space-y-3 text-sm text-emerald-50">
                        <li><i class="fas fa-check mr-2 text-emerald-300"></i>Valid driver's license</li>
                        <li><i class="fas fa-check mr-2 text-emerald-300"></i>Readable OR and CR photos</li>
                        <li><i class="fas fa-check mr-2 text-emerald-300"></i>Clear, well-lit images</li>
                        <li class="absolute right-[-0.5rem] top-1/2 flex -translate-y-1/2 list-none justify-end sm:right-[-1rem] lg:right-[-2rem]">
                            <img src="{{ asset('ORNOSFARM_LOGOS.png') }}" alt="FruitExpress" class="h-24 w-32 object-contain sm:h-40 sm:w-56 lg:h-60 lg:w-[21.5rem]">
                        </li>
                    </ul>
                </div>
                @if($application && $application->status === 'rejected')
                    <div class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-bold text-red-700">Admin feedback</p>
                        <p class="mt-2 text-sm leading-6 text-gray-600">{{ $application->rejection_reason ?: 'Please review your documents and submit clearer photos.' }}</p>
                    </div>
                @endif
            </aside>

            <section class="rounded-2xl bg-white p-5 shadow-lg ring-1 ring-gray-100 sm:p-8">
                <div class="mb-6 border-b border-gray-100 pb-5">
                    <h2 class="text-xl font-bold text-gray-900">Driver application</h2>
                    <p class="mt-1 text-sm text-gray-500">All fields are required for verification.</p>
                </div>
                <form id="driver-application-form" method="POST" action="{{ route('driver.application.submit') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @php $applicationPending = $application && $application->status === 'pending'; @endphp
                    <div>
                        <label for="license_serial_number" class="block text-sm font-semibold text-gray-700">License serial number</label>
                        <input id="license_serial_number" name="license_serial_number" required value="{{ old('license_serial_number', $application->license_serial_number ?? '') }}" class="mt-2 min-h-[46px] w-full rounded-xl border border-gray-200 px-4 text-base outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100">
                    </div>
                    <div>
                        <label for="vehicle_type" class="block text-sm font-semibold text-gray-700">Delivery vehicle</label>
                        <select id="vehicle_type" name="vehicle_type" required {{ $applicationPending ? 'disabled' : '' }} class="mt-2 min-h-[46px] w-full rounded-xl border border-gray-200 px-4 text-base outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100">
                            <option value="">Select vehicle type</option>
                            <option value="two_wheeled" @selected(old('vehicle_type', $application->vehicle_type ?? '') === 'two_wheeled')>Two-wheeled</option>
                            <option value="four_wheeled" @selected(old('vehicle_type', $application->vehicle_type ?? '') === 'four_wheeled')>Four-wheeled</option>
                        </select>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-3">
                        @foreach([['license_photo', 'Driver license'], ['or_photo', 'OR photo'], ['cr_photo', 'CR photo']] as [$field, $label])
                            <div>
                                @php $existingDocument = $application && $application->{$field . '_path'} ? Storage::disk('public')->url($application->{$field . '_path'}) : ''; @endphp
                                <label for="{{ $field }}" class="block text-sm font-semibold text-gray-700">{{ $label }}</label>
                                <label for="{{ $field }}" class="relative mt-2 flex min-h-[150px] flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-gray-200 bg-gray-50 px-3 text-center transition {{ $applicationPending ? 'cursor-not-allowed opacity-90' : 'cursor-pointer hover:border-emerald-400 hover:bg-emerald-50' }}">
                                    <img data-preview="{{ $field }}" src="{{ $existingDocument }}" alt="{{ $label }} preview" class="absolute inset-0 {{ $existingDocument ? '' : 'hidden' }} h-full w-full object-cover">
                                    <span data-placeholder="{{ $field }}" class="relative {{ $existingDocument ? 'hidden' : '' }}"><i class="fas fa-camera mb-2 block text-xl text-emerald-600"></i><span class="text-xs text-gray-500">{{ $applicationPending ? 'Pending admin review' : 'Tap to upload' }}<br>JPG or PNG, max 5MB</span></span>
                                    <input id="{{ $field }}" name="{{ $field }}" type="file" accept="image/jpeg,image/png" {{ $application && $application->{$field . '_path'} ? '' : 'required' }} {{ $applicationPending ? 'disabled' : '' }} class="sr-only">
                                </label>
                            </div>
                        @endforeach
                    </div>
                </form>
                <div class="mt-4 flex flex-row flex-wrap items-center justify-between gap-1.5 border-t border-gray-100 pt-4 sm:gap-3">
                    @if($application && $application->status === 'pending')
                        <button type="button" disabled class="min-h-[44px] w-full cursor-not-allowed rounded-lg bg-amber-100 px-4 py-2 text-sm font-bold text-amber-800 sm:w-auto"><i class="fas fa-clock mr-2"></i>Pending admin review</button>
                    @else
                        <button type="submit" form="driver-application-form" class="min-h-[44px] rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-100">{{ $application && $application->status === 'rejected' ? 'Resubmit for admin review' : 'Submit for admin review' }} <i class="fas fa-arrow-right ml-1"></i></button>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="ml-auto" onsubmit="return confirm('Are you sure you want to log out?');">
                        @csrf
                        <button type="submit" class="flex min-h-[44px] items-center justify-center rounded-lg px-2 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-red-50 hover:text-red-600"><i class="fas fa-sign-out-alt mr-1"></i>Logout</button>
                    </form>
                </div>
            </section>
        </div>
        @endif
    </div>
</main>
<script>
    document.querySelectorAll('input[type="file"]').forEach(function (input) {
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            const preview = document.querySelector('[data-preview="' + input.id + '"]');
            const placeholder = document.querySelector('[data-placeholder="' + input.id + '"]');
            if (!file || !preview) return;
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            if (placeholder) placeholder.classList.add('hidden');
        });
    });
    document.querySelectorAll('[data-preview]').forEach(function (preview) {
        if (preview.getAttribute('src')) {
            preview.classList.remove('hidden');
            const placeholder = document.querySelector('[data-placeholder="' + preview.dataset.preview + '"]');
            if (placeholder) placeholder.classList.add('hidden');
        }
    });
</script>
</body>
</html>
