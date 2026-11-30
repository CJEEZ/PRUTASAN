<nav class="space-y-3">
    <a href="{{ route('seller.dashboard') }}" class="{{ request()->routeIs('seller.dashboard') ? 'block px-4 py-3 text-base text-orange-600 font-semibold rounded-lg' : 'block px-4 py-3 text-base text-gray-700 hover:bg-gray-50 rounded-lg' }}">Home</a>
    <a href="{{ route('seller.messages') }}" class="flex items-center justify-between gap-3 {{ request()->routeIs('seller.messages') ? 'px-4 py-3 text-base text-orange-600 font-semibold rounded-lg' : 'px-4 py-3 text-base text-gray-700 hover:bg-gray-50 rounded-lg' }}">
        <span>Messages</span>
        @if($sellerNavCounts['messages'] > 0)
            <span class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-none text-white" aria-label="{{ $sellerNavCounts['messages'] }} unread messages">{{ $sellerNavCounts['messages'] > 99 ? '99+' : $sellerNavCounts['messages'] }}</span>
        @endif
    </a>
    <a href="{{ route('seller.shipments') }}" class="flex items-center justify-between gap-3 {{ request()->routeIs('seller.shipments') ? 'px-4 py-3 text-base text-orange-600 font-semibold rounded-lg' : 'px-4 py-3 text-base text-gray-700 hover:bg-gray-50 rounded-lg' }}">
        <span>Shipment</span>
        @if($sellerNavCounts['shipments'] > 0)
            <span class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-none text-white" aria-label="{{ $sellerNavCounts['shipments'] }} unread shipment updates">{{ $sellerNavCounts['shipments'] > 99 ? '99+' : $sellerNavCounts['shipments'] }}</span>
        @endif
    </a>
    <a href="{{ route('seller.orders') }}" class="flex items-center justify-between gap-3 {{ request()->routeIs('seller.orders') ? 'px-4 py-3 text-base text-orange-600 font-semibold rounded-lg' : 'px-4 py-3 text-base text-gray-700 hover:bg-gray-50 rounded-lg' }}">
        <span>Order</span>
        @if($sellerNavCounts['orders'] > 0)
            <span class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-none text-white" aria-label="{{ $sellerNavCounts['orders'] }} pending orders">{{ $sellerNavCounts['orders'] > 99 ? '99+' : $sellerNavCounts['orders'] }}</span>
        @endif
    </a>
    <a href="{{ route('seller.products') }}" class="{{ request()->routeIs('seller.products') ? 'block px-4 py-3 text-base text-orange-600 font-semibold rounded-lg' : 'block px-4 py-3 text-base text-gray-700 hover:bg-gray-50 rounded-lg' }}">Product</a>

    <div class="mt-4 border-t pt-4">
        <h3 class="text-xs text-gray-500 uppercase mb-2">Finance</h3>
        <a href="{{ route('seller.income') }}" class="{{ request()->routeIs('seller.income') ? 'block px-4 py-3 text-base text-orange-600 font-semibold rounded-lg' : 'block px-4 py-3 text-base text-gray-700 hover:bg-gray-50 rounded-lg' }}">My Income</a>
        <a href="{{ route('seller.bank_accounts') }}" class="{{ request()->routeIs('seller.bank_accounts') ? 'block px-4 py-3 text-base text-orange-600 font-semibold rounded-lg' : 'block px-4 py-3 text-base text-gray-700 hover:bg-gray-50 rounded-lg' }}">Bank Accounts</a>
        <a href="{{ route('seller.arindo.properties') }}" class="{{ request()->routeIs('seller.arindo.properties*') ? 'block px-4 py-3 text-base text-orange-600 font-semibold rounded-lg' : 'block px-4 py-3 text-base text-gray-700 hover:bg-gray-50 rounded-lg' }}">Arindo Properties</a>
    </div>

    <div class="mt-6 border-t pt-4">
        <a href="{{ route('dashboard') }}" class="block w-full rounded-lg border border-orange-500 px-4 py-3 text-center text-base font-semibold text-orange-600 transition hover:bg-orange-50">
            Customer Dashboard
        </a>
    </div>
</nav>
