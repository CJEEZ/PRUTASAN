<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ ucfirst($section) }} | Driver Hub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-50 via-white to-orange-50 text-gray-900">
<main class="min-h-screen px-3 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl">
        <header class="mb-6 flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700">Driver Hub</p>
                <h1 class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ ucfirst($section) }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ $section === 'analytics' ? 'Track your delivery performance and earnings.' : ($section === 'schedule' ? 'Plan and review your upcoming delivery assignments.' : ($section === 'income' ? 'Review your sales volume, earned commissions, and payout history.' : 'Review your completed delivery history.')) }}</p>
            </div>
        </header>

        @if($section === 'analytics')
            @php
                $completed = $shipments->whereIn('status', ['delivered', 'completed'])->count();
                $active = $shipments->whereNotIn('status', ['delivered', 'completed', 'cancelled'])->count();
                $deliveredThisMonth = $shipments->whereIn('status', ['delivered', 'completed'])->filter(fn ($shipment) => $shipment->updated_at && $shipment->updated_at->isCurrentMonth())->count();
                $commissionedShipments = $shipments->whereIn('status', ['delivered', 'completed'])->whereNotNull('driver_commission_amount');
                $totalCommissionEarned = $commissionedShipments->sum('driver_commission_amount');
                $pendingCommission = $commissionedShipments->whereNull('driver_commission_paid_at')->sum('driver_commission_amount');
            @endphp
            <div class="driver-analytics-metrics flex gap-2 overflow-x-auto pb-1 sm:grid sm:grid-cols-3 sm:overflow-visible">
                <div class="min-w-[145px] shrink-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-100 sm:min-w-0"><p class="text-xs text-gray-500">Completed deliveries</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ $completed }}</p><p class="mt-0.5 text-[10px] text-gray-400">All time</p></div>
                <div class="min-w-[145px] shrink-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-100 sm:min-w-0"><p class="text-xs text-gray-500">Active assignments</p><p class="mt-1 text-2xl font-bold text-blue-700">{{ $active }}</p><p class="mt-0.5 text-[10px] text-gray-400">Currently assigned</p></div>
                <div class="min-w-[145px] shrink-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-100 sm:min-w-0"><p class="text-xs text-gray-500">This month</p><p class="mt-1 text-2xl font-bold text-orange-700">{{ $deliveredThisMonth }}</p><p class="mt-0.5 text-[10px] text-gray-400">Completed trips</p></div>
            </div>
            <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6"><h2 class="text-lg font-bold">Performance overview</h2><div class="mt-5 space-y-4"><div><div class="mb-2 flex justify-between text-sm"><span class="text-gray-500">Completion rate</span><span class="font-semibold">{{ $shipments->count() ? round(($completed / $shipments->count()) * 100) : 0 }}%</span></div><div class="h-3 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-emerald-600" style="width: {{ $shipments->count() ? round(($completed / $shipments->count()) * 100) : 0 }}%"></div></div></div><div class="grid gap-3 sm:grid-cols-2"><div class="rounded-xl bg-emerald-50 p-4"><p class="text-xs text-emerald-700">Total commissions earned</p><p class="mt-1 text-xl font-bold text-emerald-900">₱{{ number_format((float) $totalCommissionEarned, 2) }}</p></div><div class="rounded-xl bg-orange-50 p-4"><p class="text-xs text-orange-700">Pending manual payout</p><p class="mt-1 text-xl font-bold text-orange-900">₱{{ number_format((float) $pendingCommission, 2) }}</p></div></div></div></section>
        @elseif($section === 'schedule')
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6"><div class="flex items-center justify-between"><div><h2 class="text-lg font-bold">Upcoming assignments</h2><p class="mt-1 text-sm text-gray-500">Shipments assigned to you that still need delivery.</p></div><span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">{{ $shipments->count() }} scheduled</span></div><div class="mt-5 space-y-3">@forelse($shipments as $shipment)<div class="flex flex-col gap-3 rounded-xl border border-gray-100 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between"><div><p class="font-semibold">Order #{{ $shipment->order->order_number ?? $shipment->order_id }}</p><p class="mt-1 text-sm text-gray-500">{{ $shipment->order->full_name ?? 'Customer' }}<span class="mx-1">to</span>{{ $shipment->order->city ?? 'Address pending' }}</p></div><div class="text-left sm:text-right"><span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">{{ str_replace('_', ' ', $shipment->status) }}</span><p class="mt-2 text-xs text-gray-500">{{ $shipment->shipped_at ? $shipment->shipped_at->format('M d, Y g:i A') : 'Awaiting schedule' }}</p></div></div>@empty<div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-5 py-12 text-center"><i class="fas fa-calendar-check text-3xl text-blue-600"></i><p class="mt-3 font-semibold">Your schedule is clear</p><p class="mt-1 text-sm text-gray-500">New assignments will appear here.</p></div>@endforelse</div></section>
        @elseif($section === 'income')
            <section class="space-y-5">
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
                        <p class="text-xs font-medium text-gray-500">Delivered sales volume</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">₱{{ number_format((float) $incomeSummary['sales_volume'], 2) }}</p>
                        <p class="mt-1 text-xs text-gray-500">Order subtotal handled; not rider earnings</p>
                    </div>
                    <div class="rounded-2xl bg-emerald-50 p-4 shadow-sm ring-1 ring-emerald-100">
                        <p class="text-xs font-medium text-emerald-700">Commission earned</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-900">₱{{ number_format((float) $incomeSummary['commission_earned'], 2) }}</p>
                        <p class="mt-1 text-xs text-emerald-700">{{ number_format($incomeSummary['deliveries']) }} completed deliveries</p>
                    </div>
                    <div class="rounded-2xl bg-orange-50 p-4 shadow-sm ring-1 ring-orange-100">
                        <p class="text-xs font-medium text-orange-700">Pending payout</p>
                        <p class="mt-2 text-2xl font-bold text-orange-900">₱{{ number_format((float) $incomeSummary['pending_payout'], 2) }}</p>
                        <p class="mt-1 text-xs text-orange-700">Awaiting administrator transfer</p>
                    </div>
                    <div class="rounded-2xl bg-blue-50 p-4 shadow-sm ring-1 ring-blue-100">
                        <p class="text-xs font-medium text-blue-700">Paid out</p>
                        <p class="mt-2 text-2xl font-bold text-blue-900">₱{{ number_format((float) $incomeSummary['paid_out'], 2) }}</p>
                        <p class="mt-1 text-xs text-blue-700">₱{{ number_format((float) $incomeSummary['earned_this_month'], 2) }} earned this month</p>
                    </div>
                </div>

                <section class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100 sm:p-6">
                    <div class="mb-4">
                        <h2 class="text-lg font-bold text-slate-900">Completed delivery income</h2>
                        <p class="mt-1 text-sm text-gray-500">Rider commission is a percentage of item prices × quantities. Shipping is excluded.</p>
                    </div>
                    <div class="space-y-3">
                        @forelse($shipments as $shipment)
                            <article class="flex flex-col gap-3 rounded-xl border border-gray-100 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">Order #{{ $shipment->order->order_number ?? $shipment->order_id }}</p>
                                    <p class="mt-1 text-sm text-gray-500">{{ $shipment->order->full_name ?? 'Customer' }} · {{ ($shipment->driver_commission_earned_at ?? $shipment->updated_at)?->format('M d, Y') }}</p>
                                    @if($shipment->driver_commission_basis_amount !== null)
                                        <p class="mt-1 text-xs text-gray-500">₱{{ number_format((float) $shipment->driver_commission_basis_amount, 2) }} item subtotal × {{ number_format((float) $shipment->driver_commission_rate_percent, 2) }}%</p>
                                    @elseif($shipment->driver_commission_distance_km !== null)
                                        <p class="mt-1 text-xs text-gray-500">{{ number_format((float) $shipment->driver_commission_distance_km, 3) }} km × ₱{{ number_format((float) $shipment->driver_commission_rate_per_km, 2) }}/km</p>
                                        @if($shipment->driver_commission_distance_source === 'fixed_origin_straight_line')
                                            <p class="mt-1 text-xs font-semibold text-amber-700">Bagong Silang straight-line estimate</p>
                                        @elseif($shipment->driver_commission_distance_source === 'fixed_origin_road_route')
                                            <p class="mt-1 text-xs font-semibold text-emerald-700">Bagong Silang driving route</p>
                                        @endif
                                    @else
                                        <p class="mt-1 text-xs text-amber-700">Commission record is not available for this delivery.</p>
                                    @endif
                                </div>
                                <div class="grid grid-cols-2 gap-4 text-left sm:shrink-0 sm:text-right">
                                    <div>
                                        <p class="text-[10px] font-medium uppercase tracking-wide text-gray-500">Order sales</p>
                                        <p class="mt-1 font-semibold text-slate-700">₱{{ number_format((float) ($shipment->order?->subtotal ?? 0), 2) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-medium uppercase tracking-wide text-gray-500">Rider commission</p>
                                        @if($shipment->driver_commission_amount !== null)
                                            <p class="mt-1 font-bold text-emerald-700">₱{{ number_format((float) $shipment->driver_commission_amount, 2) }}</p>
                                            <p class="text-xs {{ $shipment->driver_commission_paid_at ? 'text-blue-700' : 'text-orange-700' }}">{{ $shipment->driver_commission_paid_at ? 'Paid' : 'Pending payout' }}</p>
                                        @else
                                            <p class="mt-1 text-sm text-gray-500">—</p>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-5 py-12 text-center">
                                <i class="fas fa-wallet text-3xl text-emerald-600"></i>
                                <p class="mt-3 font-semibold text-slate-800">No delivery income yet</p>
                                <p class="mt-1 text-sm text-gray-500">Completed deliveries and commissions will appear here.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </section>
        @else
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold">Completed deliveries</h2>
                        <p class="mt-1 text-sm text-gray-500">A record of your finished assignments and item-subtotal commissions.</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">{{ $shipments->count() }} trips</span>
                </div>
                <div class="mt-5 space-y-4">
                    @forelse($shipments as $shipment)
                        @php($order = $shipment->order)
                        <article class="rounded-xl border border-gray-100 bg-gray-50 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <p class="font-semibold">Order #{{ $order->order_number ?? $shipment->order_id }}</p>
                                    <p class="mt-1 text-sm text-gray-500">{{ $order->full_name ?? 'Customer' }} · Delivered {{ $shipment->updated_at->format('M d, Y') }}</p>
                                    @if($shipment->driver_commission_basis_amount !== null)
                                        <p class="mt-1 text-xs text-gray-500">₱{{ number_format((float) $shipment->driver_commission_basis_amount, 2) }} item subtotal × {{ number_format((float) $shipment->driver_commission_rate_percent, 2) }}%</p>
                                    @elseif($shipment->driver_commission_distance_km !== null)
                                        <p class="mt-1 text-xs text-gray-500">{{ number_format((float) $shipment->driver_commission_distance_km, 3) }} km × &#8369;{{ number_format((float) $shipment->driver_commission_rate_per_km, 2) }}/km</p>
                                        @if($shipment->driver_commission_distance_source === 'fixed_origin_straight_line')
                                            <p class="mt-1 text-xs font-semibold text-amber-700">Bagong Silang straight-line estimate</p>
                                        @elseif($shipment->driver_commission_distance_source === 'fixed_origin_road_route')
                                            <p class="mt-1 text-xs font-semibold text-emerald-700">Bagong Silang driving route</p>
                                        @endif
                                    @else
                                        <p class="mt-1 text-xs text-gray-500">No distance commission snapshot for this delivery.</p>
                                    @endif
                                </div>
                                <div class="shrink-0 text-left sm:text-right">
                                    <span class="font-semibold text-emerald-700"><i class="fas fa-check-circle mr-1"></i>{{ ucfirst(str_replace('_', ' ', $shipment->status)) }}</span>
                                    @if($shipment->driver_commission_amount !== null)
                                        <p class="mt-1 font-bold text-slate-900">&#8369;{{ number_format((float) $shipment->driver_commission_amount, 2) }}</p>
                                        <p class="text-xs {{ $shipment->driver_commission_paid_at ? 'text-emerald-700' : 'text-orange-700' }}">{{ $shipment->driver_commission_paid_at ? 'Paid' : 'Pending payout' }}</p>
                                    @endif
                                </div>
                            </div>

                            <details class="mt-4 rounded-lg border border-gray-200 bg-white">
                                <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-emerald-800">View full order details</summary>
                                <div class="space-y-5 border-t border-gray-100 p-4">
                                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                        <div>
                                            <dt class="text-xs font-medium uppercase text-gray-500">Customer</dt>
                                            <dd class="mt-1 text-gray-900">{{ $order->full_name ?? 'Not available' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-medium uppercase text-gray-500">Phone</dt>
                                            <dd class="mt-1 text-gray-900">{{ $order->phone ?? 'Not available' }}</dd>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <dt class="text-xs font-medium uppercase text-gray-500">Delivery address</dt>
                                            <dd class="mt-1 text-gray-900">{{ collect([$order->street_address, $order->barangay, $order->city, $order->province, $order->postal_code])->filter()->join(', ') ?: 'Not available' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-medium uppercase text-gray-500">Payment</dt>
                                            <dd class="mt-1 text-gray-900">{{ strtoupper(str_replace('_', ' ', $order->payment_method ?? 'Not available')) }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-medium uppercase text-gray-500">Tracking number</dt>
                                            <dd class="mt-1 break-all text-gray-900">{{ $shipment->tracking_number ?? $order->tracking_number ?? 'Not available' }}</dd>
                                        </div>
                                    </dl>

                                    <div>
                                        <h3 class="text-sm font-semibold text-gray-900">Items</h3>
                                        <ul class="mt-2 divide-y divide-gray-100">
                                            @forelse($order->items as $item)
                                                <li class="flex flex-wrap items-start justify-between gap-3 py-3 text-sm">
                                                    <div>
                                                        <p class="font-medium text-gray-900">{{ $item->product->name ?? 'Product unavailable' }}</p>
                                                        <p class="text-xs text-gray-500">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.') }} {{ $item->product->unit ?? 'unit' }} × &#8369;{{ number_format((float) $item->price, 2) }}</p>
                                                    </div>
                                                    <span class="font-medium text-gray-700">&#8369;{{ number_format((float) $item->subtotal, 2) }}</span>
                                                </li>
                                            @empty
                                                <li class="py-3 text-sm text-gray-500">No item details are available for this order.</li>
                                            @endforelse
                                        </ul>
                                    </div>

                                    <dl class="space-y-2 border-t border-gray-100 pt-3 text-sm">
                                        <div class="flex justify-between gap-4"><dt class="text-gray-500">Items subtotal</dt><dd class="font-medium text-gray-900">&#8369;{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                                        <div class="flex justify-between gap-4"><dt class="text-gray-500">Shipping</dt><dd class="font-medium text-gray-900">&#8369;{{ number_format((float) $order->shipping, 2) }}</dd></div>
                                        <div class="flex justify-between gap-4 border-t border-gray-100 pt-2 font-semibold"><dt class="text-gray-900">Order total</dt><dd class="text-gray-900">&#8369;{{ number_format((float) $order->total, 2) }}</dd></div>
                                    </dl>
                                </div>
                            </details>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-5 py-12 text-center">
                            <i class="fas fa-clock-rotate-left text-3xl text-emerald-600"></i>
                            <p class="mt-3 font-semibold">No completed trips yet</p>
                            <p class="mt-1 text-sm text-gray-500">Your delivery history will build as you finish assignments.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        @endif

        <nav class="driver-navigation sticky bottom-0 z-30 mt-6 flex gap-1.5 overflow-x-auto rounded-xl bg-white/95 p-1.5 shadow-[0_-6px_20px_rgba(15,23,42,0.08)] ring-1 ring-gray-100 backdrop-blur lg:static lg:grid lg:grid-cols-7 lg:overflow-visible lg:bg-white lg:shadow-sm"><a href="{{ route('driver.dashboard') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold {{ $section === 'dashboard' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-500 hover:bg-gray-50' }} lg:min-w-0"><i class="fas fa-truck mb-0.5 block text-sm"></i>Deliveries</a><a href="{{ route('driver.analytics') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold {{ $section === 'analytics' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-500 hover:bg-gray-50' }} lg:min-w-0"><i class="fas fa-chart-column mb-0.5 block text-sm"></i>Analytics</a><a href="{{ route('driver.schedule') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold {{ $section === 'schedule' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-500 hover:bg-gray-50' }} lg:min-w-0"><i class="fas fa-calendar mb-0.5 block text-sm"></i>Schedule</a><a href="{{ route('driver.history') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold {{ $section === 'history' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-500 hover:bg-gray-50' }} lg:min-w-0"><i class="fas fa-clock-rotate-left mb-0.5 block text-sm"></i>History</a><a href="{{ route('driver.income') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold {{ $section === 'income' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-500 hover:bg-gray-50' }} lg:min-w-0"><i class="fas fa-peso-sign mb-0.5 block text-sm"></i>Income</a><a href="{{ route('driver.messages') }}" class="min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold text-gray-500 hover:bg-gray-50 lg:min-w-0"><i class="fas fa-message mb-0.5 block text-sm"></i>Messages</a><form method="POST" action="{{ route('logout') }}" class="contents" onsubmit="return confirm('Are you sure you want to log out?');"><button type="submit" class="min-h-[44px] min-w-[76px] shrink-0 rounded-lg px-2 py-2 text-center text-[10px] font-semibold text-gray-500 transition hover:bg-red-50 hover:text-red-600 lg:min-w-0"><i class="fas fa-sign-out-alt mb-0.5 block text-sm"></i>Logout</button></form></nav>
    </div>
</main>
</body>
</html>
