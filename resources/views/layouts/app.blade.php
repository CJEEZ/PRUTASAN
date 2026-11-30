<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, user-scalable=yes, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="FruitExpress">
    <meta name="theme-color" content="#558467">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('partials.seo')

    @vite(['resources/css/app.css','resources/js/app.js'])

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">



<script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .two-level-shadow {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.06);
        }
        /* Brand color override: map existing orange utility classes to new brand color (#558467)
           This keeps templates unchanged while updating button and accent colors globally. */
        .bg-orange-600 { background-color: #558467 !important; }
        .hover\:bg-orange-700:hover { background-color: #476d58 !important; }
        .bg-orange-500 { background-color: #6da07b !important; }
        .bg-orange-100 { background-color: rgba(85,132,103,0.08) !important; }
        .text-orange-600 { color: #558467 !important; }
        .border-orange-200 { border-color: rgba(85,132,103,0.2) !important; }
        .cart-sidebar-item {
            display: grid;
            grid-template-columns: 3rem minmax(0, 1fr);
            align-items: start;
            gap: 0.75rem;
            min-width: 0;
            padding: 0.75rem;
        }
        .cart-sidebar-item__image {
            width: 3rem;
            height: 3rem;
            flex-shrink: 0;
            border-radius: 0.5rem;
            object-fit: cover;
        }
        .cart-sidebar-item__content { min-width: 0; }
        .cart-sidebar-item__controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 0;
            margin-top: 0.5rem;
        }
        .cart-sidebar-item__quantity {
            display: inline-flex;
            flex-shrink: 0;
            align-items: center;
            border: 1px solid #d1d5db;
            border-radius: 0.25rem;
        }
        .cart-sidebar-item__remove { margin-left: auto; flex-shrink: 0; }
        .cart-sidebar-item__subtotal {
            grid-column: 1 / -1;
            min-width: 0;
            overflow-wrap: anywhere;
            text-align: right;
        }
        @media (min-width: 640px) {
            .cart-sidebar-item {
                display: flex;
                align-items: center;
                padding: 1rem;
            }
            .cart-sidebar-item__image { width: 4rem; height: 4rem; }
            .cart-sidebar-item__content { flex: 1; }
            .cart-sidebar-item__subtotal {
                flex-shrink: 0;
                margin-left: auto;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body class="bg-gray-50 antialiased min-h-screen flex flex-col overflow-x-hidden text-gray-900">

    @php
        $isAdminLayout = auth()->check() && auth()->user()->role === 'admin' && request()->is('admin*');
        $isSellerApproval = request()->routeIs('seller.approval.*');
        $isLandingPage = request()->routeIs('home');
        $hideMobileBottomNav = $isLandingPage || request()->routeIs('login');
        $searchRouteName = request()->routeIs('dashboard') ? 'dashboard' : 'catalog.index';
        $searchAction = route($searchRouteName);
        $searchClearUrl = route($searchRouteName, request()->except('search'));
    @endphp

    @unless(View::hasSection('hideHeader') || $isAdminLayout)
    <header class="{{ request()->routeIs('profile.*') ? 'hidden sm:block' : '' }} sticky top-0 z-40 two-level-shadow bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/80">
        <!-- Top Info Bar (Full Width) - hidden on seller routes -->
            @unless(request()->routeIs('seller.*') || request()->routeIs('profile.*'))
            <div class="relative z-50 isolate rounded-b-2xl bg-emerald-800 text-white text-[10px] py-1.5 sm:py-2 sm:text-base">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                    <img src="{{ asset('images/landing/tropical-leaves-background.png') }}"
                         alt=""
                         class="absolute inset-0 h-full w-full rounded-b-2xl object-cover object-center">
                    <div class="absolute inset-0 rounded-b-2xl bg-emerald-950/60"></div>
                </div>
                <div class="relative z-10 w-full mx-auto px-2 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                        <a href="{{ route('catalog.index') }}" class="flex shrink-0 items-center gap-1.5">
                            <img src="{{ asset('ORNOSFARM_LOGOS.png') }}" alt="FruitExpress" class="h-12 w-auto object-contain sm:h-20">
                        </a>
                        <div class="flex min-w-0 items-center gap-2">
                            <i class="fas fa-map-marker-alt text-sm"></i>
                            <span class="truncate">Bagong Silang, Victoria, Oriental Mindoro</span>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1 sm:gap-4">
                        @auth
                            @if(auth()->user()->role === 'seller' && auth()->user()->computed_seller_status === 'approved')
                                <a href="{{ route('seller.dashboard') }}" class="hidden h-7 w-7 items-center justify-center rounded-full hover:bg-white/10 hover:text-emerald-200 sm:inline-flex" title="Seller dashboard" aria-label="Seller dashboard">
                                    <i class="fas fa-store text-sm"></i>
                                </a>
                            @else
                                <a href="{{ route('seller.start') }}" class="hidden whitespace-nowrap hover:text-emerald-200 sm:inline">Start Selling</a>
                            @endif
                        @else
                            <a href="{{ route('seller.start') }}" class="hidden whitespace-nowrap hover:text-emerald-200 sm:inline">Start Selling</a>
                        @endauth

                        @unless($isLandingPage)
                            @auth
                                @unless($isSellerApproval)
                                    <a href="{{ route('profile.show') }}" aria-label="Profile" title="Profile" class="relative inline-flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full border border-white/50 bg-white/15 text-xs font-semibold text-white transition hover:bg-white/25 focus:outline-none focus:ring-2 focus:ring-white/60 sm:h-9 sm:w-9">
                                        <span class="flex h-full w-full items-center justify-center">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                                        @if(auth()->user()->profile_photo_path)
                                            <img src="{{ asset('storage/' . auth()->user()->profile_photo_path) }}"
                                                 alt=""
                                                 class="absolute inset-0 h-full w-full object-cover"
                                                 onerror="this.remove();">
                                        @endif
                                    </a>
                                @endunless
                            @endauth

                            <div class="relative">
                                <button id="header-notification-toggle"
                                        type="button"
                                        class="relative rounded-full p-2 text-white/90 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60"
                                        aria-label="Notifications"
                                        aria-expanded="false">
                                    <i class="fas fa-bell text-base"></i>
                                    <span id="header-notification-badge" class="absolute -right-1 -top-1 hidden min-w-[18px] rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-emerald-950"></span>
                                </button>

                                <div id="header-notification-panel" class="absolute right-0 top-12 z-50 hidden w-[min(92vw,22rem)] overflow-hidden rounded-xl border border-emerald-700 bg-white text-gray-800 shadow-2xl">
                                    <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                                        <h3 class="text-sm font-semibold text-gray-900">Notifications</h3>
                                        <button id="header-notification-mark-all" type="button" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">Mark all read</button>
                                    </div>
                                    <div id="header-notification-list" class="max-h-80 overflow-y-auto"></div>
                                </div>
                            </div>
                        @endunless
                    </div>
                </div>
            </div>
            @endunless

            @unless(request()->routeIs('profile.*') || request()->routeIs('seller.messages'))
            <!-- Main Navigation Bar (Full Width) -->
            <div class="bg-white">
                <div class="w-full mx-auto px-2 sm:px-6 lg:px-8">
                    <div class="flex justify-between h-12 sm:h-20 items-center">

                        @if(request()->routeIs('seller.*'))
                            <div class="flex-shrink-0 flex items-center h-full">
                                <a href="{{ route('catalog.index') }}" class="flex items-center gap-1.5 sm:gap-3 min-h-touch-target">
                                    <img src="{{ asset('ORNOSFARM_LOGOS.png') }}" alt="FruitExpress" class="h-12 w-auto object-contain sm:h-20">
                                    <span class="text-[10px] leading-tight text-gray-500 sm:text-xs">Oriental Mindoro</span>
                                </a>
                            </div>
                        @endif


                        <!-- Right: Cart/Auth Icons -->
                        <div class="flex min-w-0 flex-1 items-center justify-start gap-1 sm:gap-4 lg:justify-between lg:gap-6">

                            @unless($isSellerApproval || request()->routeIs('profile.*') || request()->routeIs('tracking.show') || request()->routeIs('checkout.*') || request()->routeIs('seller.messages'))
                                <div class="min-w-0 flex-1 max-w-2xl">
                                    <form action="{{ $searchAction }}" method="GET" class="relative w-full">
                                        <button type="submit" aria-label="Search catalog" class="absolute left-0 top-0 flex h-10 w-10 items-center justify-center text-emerald-700 transition hover:text-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700">
                                            <i class="fas fa-search" aria-hidden="true"></i>
                                        </button>
                                        <input type="search" name="search" placeholder="Search fruits..."
                                               class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-10 pr-10 text-sm text-gray-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                               value="{{ request('search') }}">
                                        @if(request()->filled('search'))
                                            <a href="{{ $searchClearUrl }}" aria-label="Clear search" title="Clear search" class="absolute right-0 top-0 flex h-10 w-10 items-center justify-center rounded-r-lg bg-emerald-600 text-white transition hover:bg-emerald-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                                <i class="fas fa-times" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                    </form>
                                </div>
                            @endunless

                            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                            <!-- Cart Button -->
                            @unless($isSellerApproval || $isLandingPage || request()->routeIs('checkout.show'))
                                <button id="open-cart-sidebar" class="relative p-2 min-h-touch-target min-w-touch-target text-gray-600 hover:text-emerald-600 transition duration-150 focus:outline-none rounded-full">
                                    <i class="fas fa-shopping-cart text-lg"></i>
                                    <span id="cart-count" class="absolute top-0 right-1 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-red-600 rounded-full">
                                        {{ $cartService->getTotalQuantity() }}
                                    </span>
                                </button>
                            @endunless

                            <!-- Auth/Logout Button -->
                            @auth
                                @if($isSellerApproval)
                                    <a href="{{ route('home') }}" class="hidden sm:flex items-center space-x-1 text-base font-medium text-gray-700 transition duration-150 hover:text-emerald-600">
                                        <i class="fas fa-home text-xl mr-1"></i>Back to Home
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:flex items-center space-x-1" onsubmit="return confirm('Are you sure you want to log out?');">
                                        @csrf
                                        <button type="submit" aria-label="Logout" title="Logout" class="text-base text-gray-700 hover:text-emerald-600 transition duration-150 font-medium">
                                            <i class="fas fa-sign-out-alt text-xl" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="{{ $isLandingPage ? 'inline-flex' : 'hidden sm:inline-flex' }} min-h-10 items-center justify-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:text-emerald-950 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 sm:px-4">
                                    <i class="fas fa-sign-in-alt"></i>
                                    <span>Login</span>
                                </a>
                            @endauth

                            </div>

                        </div>
                    </div>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-gray-200 p-4">
                <div class="space-y-3">

                    @auth
                        @unless($isSellerApproval)
                            <!-- Profile Link in Mobile Menu (New) -->
                            <a href="{{ route('profile.show') }}" class="w-full text-left block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-emerald-50 hover:text-emerald-600">
                                Profile
                            </a>
                        @endunless
                        @if(auth()->user()->role === 'seller')
                            <a href="{{ route('seller.dashboard') }}" class="w-full text-left block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-emerald-50 hover:text-emerald-600">
                                Seller Dashboard
                            </a>
                        @endif
                        @if($isSellerApproval)
                            <a href="{{ route('home') }}" class="w-full text-left block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-emerald-50 hover:text-emerald-600">
                                Back to Home
                            </a>
                        @else
                            <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Are you sure you want to log out?');">
                                @csrf
                                <button type="submit" class="w-full text-left block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-red-50 hover:text-red-600">
                                    Logout ({{ Auth::user()->name }})
                                </button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-emerald-50 hover:text-emerald-600">Login</a>
                        <a href="{{ route('register') }}" class="block px-3 py-2 rounded-md text-base font-medium text-white bg-emerald-600 hover:bg-emerald-700 mt-2 text-center">Register</a>
                    @endauth
                </div>
            </div>
            @endunless
    </header>
    @endunless



<main class="flex-grow {{ $hideMobileBottomNav ? 'pb-0' : 'pb-24 md:pb-0' }}">
        @yield('content')
    </main>

    @unless($isAdminLayout || $hideMobileBottomNav)
    <nav class="mobile-bottom-nav md:hidden" aria-label="Primary">
        <div class="mx-auto flex max-w-5xl items-center justify-around px-1 py-1 sm:px-2 sm:py-2">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }} flex-1" @if(request()->routeIs('home')) aria-current="page" @endif>
                <i class="fas fa-home text-lg"></i>
                <span>Home</span>
            </a>
            @guest
                @unless($isLandingPage)
                    <a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.index') ? 'active' : '' }} flex-1" @if(request()->routeIs('catalog.index')) aria-current="page" @endif>
                        <i class="fas fa-box-open text-lg"></i>
                        <span>Products</span>
                    </a>
                @endunless
            @endguest
            @auth
                @php
                    $sellerMobileRoute = auth()->user()->role === 'seller' ? 'seller.dashboard' : 'seller.start';
                @endphp
                <a href="{{ route($sellerMobileRoute) }}" class="{{ request()->routeIs('seller.*') ? 'active' : '' }} flex-1" @if(request()->routeIs('seller.*')) aria-current="page" @endif>
                    <i class="fas fa-store text-lg"></i>
                    <span>Seller</span>
                </a>
                @unless($isSellerApproval)
                    <a href="{{ route('profile.show') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }} flex-1" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                        <i class="fas fa-user-circle text-lg"></i>
                        <span>Account</span>
                    </a>
                @endunless
                <form method="POST" action="{{ route('logout') }}" class="flex flex-1" onsubmit="return confirm('Are you sure you want to log out?');">
                    @csrf
                    <button type="submit" class="flex min-h-[44px] w-full flex-col items-center justify-center gap-0.5 rounded-full px-1 py-1 text-[10px] font-semibold text-gray-600 transition hover:bg-red-50 hover:text-red-600 sm:min-h-[52px] sm:py-2 sm:text-xs">
                        <i class="fas fa-sign-out-alt text-base sm:text-lg"></i>
                        <span>Logout</span>
                    </button>
                </form>
            @endauth
        </div>
    </nav>
    @endunless

    @stack('scripts')

    @unless($isAdminLayout || $isLandingPage)
    <!-- Cart Sidebar -->
    <div id="cart-sidebar" class="fixed inset-y-0 right-0 w-full sm:w-96 bg-white z-50 transform translate-x-full transition-transform duration-300 shadow-2xl flex flex-col">
        <div class="flex justify-between items-center p-6 border-b border-gray-200 bg-gradient-to-r from-emerald-600 to-emerald-800">
            <h2 class="text-xl font-bold text-white">Shopping Cart</h2>
            <button id="close-cart-sidebar" class="text-white hover:text-gray-200 transition">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div id="cart-items-container" class="p-4 space-y-4 overflow-y-auto flex-grow">
            <div class="text-center text-gray-500 py-16">
                <i class="fas fa-shopping-cart text-5xl mb-4 text-gray-300"></i>
                <p>Your cart is currently empty.</p>
            </div>
        </div>
        <p id="cart-sidebar-status" class="hidden px-4 pb-2 text-sm text-red-600" role="status" aria-live="polite"></p>
        <div class="p-6 border-t border-gray-200 bg-gray-50">
            <div class="mb-4 space-y-2">
                <div class="flex justify-between text-gray-700">
                    <span>Subtotal:</span>
                    <span id="cart-subtotal" class="font-semibold text-gray-800">₱0.00</span>
                </div>
                <div class="flex justify-between text-gray-700 pb-4 border-b border-gray-200">
                    <span>Shipping:</span>
                    <span id="cart-shipping" data-shipping-fee="{{ app(\App\Services\ShippingFee::class)->amount() }}" class="font-semibold text-gray-800">₱0.00</span>
                </div>
                <div class="flex justify-between text-lg font-bold">
                    <span class="text-gray-800">Total:</span>
                    <span id="cart-total" class="text-emerald-600">₱0.00</span>
                </div>
            </div>
            @auth
            <a href="{{ route('checkout.show') }}" class="block w-full text-center px-4 py-3 bg-emerald-600 text-white rounded-lg font-semibold hover:bg-emerald-700 transition shadow-lg mb-2">
                Proceed to Checkout
            </a>
            @else
            <a href="{{ route('login') }}" class="block w-full text-center px-4 py-3 bg-emerald-400 text-white rounded-lg font-semibold transition shadow-lg mb-2">
                Login to Proceed
            </a>
            @endauth
            <a href="{{ route('cart.show') }}" class="block w-full text-center px-4 py-3 bg-gray-200 text-gray-800 rounded-lg font-semibold hover:bg-gray-300 transition">
                View Full Cart
            </a>
        </div>
    </div>
    @endunless

    @unless($isAdminLayout)
    <script>
        const notificationToggle = document.getElementById('header-notification-toggle');
        const notificationPanel = document.getElementById('header-notification-panel');
        const notificationBadge = document.getElementById('header-notification-badge');
        const notificationList = document.getElementById('header-notification-list');
        const markAllReadButton = document.getElementById('header-notification-mark-all');
        const canLoadNotifications = @json(auth()->check());

        let headerNotifications = [];
        let headerUnreadCount = 0;

        function escapeNotificationText(value) {
            return String(value ?? '').replace(/[&<>'"]/g, character => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
            }[character]));
        }

        function renderNotifications() {
            if (!notificationList || !notificationBadge) {
                return;
            }

            const notifications = headerNotifications;
            const unreadCount = headerUnreadCount;

            notificationBadge.textContent = unreadCount > 9 ? '9+' : unreadCount;
            notificationBadge.classList.toggle('hidden', unreadCount === 0);

            if (notifications.length === 0) {
                notificationList.innerHTML = '<div class="px-4 py-8 text-center text-sm text-gray-500">All caught up. No new notifications.</div>';
                return;
            }

            notificationList.innerHTML = notifications.map(notification => `
                <button type="button" data-notification-id="${notification.id}" data-order-id="${notification.order_id || ''}" class="flex w-full items-start gap-3 border-b border-gray-100 px-4 py-3 text-left transition hover:bg-gray-50 ${notification.read ? 'bg-white' : 'bg-emerald-50/60'}">
                    <span class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full ${notification.read ? 'bg-gray-100 text-gray-500' : 'bg-emerald-100 text-emerald-700'}">
                        <i class="fas ${notification.read ? 'fa-check' : 'fa-bell'} text-xs"></i>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-gray-900">${escapeNotificationText(notification.title)}</span>
                        <span class="mt-1 block text-xs leading-5 text-gray-600">${escapeNotificationText(notification.message)}</span>
                        <span class="mt-1 block text-[11px] text-gray-400">${escapeNotificationText(notification.time)}</span>
                    </span>
                    ${notification.read ? '' : '<span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-600"></span>'}
                </button>
            `).join('');

            notificationList.querySelectorAll('[data-notification-id]').forEach(button => {
                button.addEventListener('click', () => {
                    const item = headerNotifications.find(entry => String(entry.id) === button.dataset.notificationId);
                    if (!item) return;
                    fetch('/notifications/' + item.id + '/read', {
                        method: 'PATCH',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
                    }).then(() => loadNotifications());
                    if (item.order_id) window.location.href = '/tracking/' + item.order_id;
                });
            });
        }

        function markAllNotificationsRead() {
            fetch('/notifications/read-all', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
            }).then(() => loadNotifications());
        }

        function loadNotifications() {
            fetch('{{ route('notifications.index') }}', { headers: { 'Accept': 'application/json' } })
                .then(response => response.ok ? response.json() : null)
                .then(data => {
                    if (!data) return;
                    headerNotifications = data.notifications || [];
                    headerUnreadCount = Number(data.unread_count || 0);
                    renderNotifications();
                })
                .catch(() => {});
        }

        if (notificationToggle && notificationPanel) {
            notificationToggle.addEventListener('click', () => {
                const isHidden = notificationPanel.classList.toggle('hidden');
                notificationToggle.setAttribute('aria-expanded', String(!isHidden));
            });

            document.addEventListener('click', (event) => {
                const target = event.target;

                if (!notificationPanel.contains(target) && !notificationToggle.contains(target)) {
                    notificationPanel.classList.add('hidden');
                    notificationToggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        if (markAllReadButton) {
            markAllReadButton.addEventListener('click', markAllNotificationsRead);
        }

        if (canLoadNotifications) {
            renderNotifications();
            loadNotifications();
            setInterval(loadNotifications, 30000);
        }

        const cartSidebarQueues = new Map();
        const cartSidebarTimers = new Map();

        function escapeCartHtml(value) {
            return String(value ?? '').replace(/[&<>'"]/g, character => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
            }[character]));
        }

        function formatCartAmount(amount) {
            return '₱' + Number(amount).toFixed(2);
        }

        function showCartSidebarStatus(message = '') {
            const status = document.getElementById('cart-sidebar-status');
            if (!status) return;
            status.textContent = message;
            status.classList.toggle('hidden', !message);
        }

        let cartFeedbackTimer;

        function showCartFeedback(message, isError = false) {
            let feedback = document.getElementById('cart-add-feedback');
            if (!feedback) {
                feedback = document.createElement('div');
                feedback.id = 'cart-add-feedback';
                feedback.setAttribute('role', 'status');
                feedback.setAttribute('aria-live', 'polite');
                feedback.style.cssText = 'position:fixed;top:1rem;right:1rem;z-index:100;max-width:min(90vw,24rem);padding:.75rem 1rem;border-radius:.75rem;color:#fff;font-size:.875rem;font-weight:600;box-shadow:0 10px 25px rgba(0,0,0,.18);opacity:0;transform:translateY(-.5rem);transition:opacity .2s ease,transform .2s ease;pointer-events:none';
                document.body.appendChild(feedback);
            }

            feedback.textContent = message;
            feedback.style.backgroundColor = isError ? '#b91c1c' : '#166534';
            feedback.style.opacity = '1';
            feedback.style.transform = 'translateY(0)';
            clearTimeout(cartFeedbackTimer);
            cartFeedbackTimer = setTimeout(() => {
                feedback.style.opacity = '0';
                feedback.style.transform = 'translateY(-.5rem)';
            }, 2400);
        }

        function cartSidebarReady() {
            return [
                'open-cart-sidebar',
                'cart-count',
                'cart-items-container',
                'cart-subtotal',
                'cart-shipping',
                'cart-total',
            ].every(id => document.getElementById(id));
        }

        function animateItemIntoCart(form) {
            const cartButton = document.getElementById('open-cart-sidebar');
            if (!cartButton) return;

            let source = form.querySelector('img');
            let ancestor = form.parentElement;
            while (!source && ancestor) {
                source = ancestor.querySelector('img');
                ancestor = ancestor.parentElement;
            }

            const sourceRect = (source || form.querySelector('button') || form).getBoundingClientRect();
            const cartRect = cartButton.getBoundingClientRect();
            const flyer = document.createElement(source ? 'img' : 'span');
            if (source) {
                flyer.src = source.currentSrc || source.src;
                flyer.alt = '';
            } else {
                flyer.innerHTML = '<i class="fas fa-shopping-bag"></i>';
            }
            flyer.setAttribute('aria-hidden', 'true');
            flyer.style.cssText = `position:fixed;z-index:110;display:flex;align-items:center;justify-content:center;width:3.5rem;height:3.5rem;left:${sourceRect.left + sourceRect.width / 2 - 28}px;top:${sourceRect.top + sourceRect.height / 2 - 28}px;object-fit:cover;border-radius:.75rem;background:#166534;color:#fff;font-size:1.5rem;box-shadow:0 8px 20px rgba(0,0,0,.25);pointer-events:none;transition:transform .65s cubic-bezier(.2,.8,.2,1),opacity .65s ease`;
            document.body.appendChild(flyer);

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                flyer.remove();
                return;
            }

            const startX = sourceRect.left + sourceRect.width / 2;
            const startY = sourceRect.top + sourceRect.height / 2;
            const endX = cartRect.left + cartRect.width / 2;
            const endY = cartRect.top + cartRect.height / 2;
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    flyer.style.transform = `translate(${endX - startX}px,${endY - startY}px) scale(.15) rotate(12deg)`;
                    flyer.style.opacity = '0.25';
                });
            });

            flyer.addEventListener('transitionend', () => flyer.remove(), { once: true });
            setTimeout(() => flyer.remove(), 800);
            cartButton.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.12)' }, { transform: 'scale(1)' }], { duration: 450 });
        }

        function updateCartSidebarTotals() {
            if (!cartSidebarReady()) return;

            let subtotal = 0;
            let count = 0;
            const items = document.querySelectorAll('[data-cart-sidebar-item]');

            items.forEach(item => {
                const quantityInput = item.querySelector('[data-cart-quantity]');
                const quantity = Number.parseInt(quantityInput.value, 10) || 0;
                const price = Number.parseFloat(item.dataset.unitPrice) || 0;
                const itemSubtotal = quantity * price;
                subtotal += itemSubtotal;
                count += quantity;
                item.querySelector('[data-cart-item-subtotal]').textContent = formatCartAmount(itemSubtotal);
            });

            const shippingFee = Number(document.getElementById('cart-shipping').dataset.shippingFee);
            const shipping = items.length > 0 ? shippingFee : 0;
            if (items.length === 0) {
                document.getElementById('cart-items-container').innerHTML = '<div class="text-center text-gray-500 py-16"><i class="fas fa-shopping-cart text-5xl mb-4 text-gray-300"></i><p>Your cart is currently empty.</p></div>';
            }
            document.getElementById('cart-subtotal').textContent = formatCartAmount(subtotal);
            document.getElementById('cart-shipping').textContent = formatCartAmount(shipping);
            document.getElementById('cart-total').textContent = formatCartAmount(subtotal + shipping);
            document.getElementById('cart-count').textContent = count;
        }

        // Load cart items from AJAX endpoint
        function loadCartItems() {
            if (!cartSidebarReady()) return;

            fetch('/cart/api/items')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('cart-items-container');
                    const cartCount = document.getElementById('cart-count');
                    const shipping = Number(data.shipping) || 0;

                    if (data.items.length === 0) {
                        container.innerHTML = '<div class="text-center text-gray-500 py-16"><i class="fas fa-shopping-cart text-5xl mb-4 text-gray-300"></i><p>Your cart is currently empty.</p></div>';
                        document.getElementById('cart-subtotal').textContent = formatCartAmount(0);
                        document.getElementById('cart-shipping').textContent = formatCartAmount(0);
                        document.getElementById('cart-total').textContent = formatCartAmount(0);
                        cartCount.textContent = '0';
                        return;
                    }

                    // Build cart items HTML
                    let html = '';
                    data.items.forEach(item => {
                        const name = escapeCartHtml(item.name);
                        const imageUrl = escapeCartHtml(item.image_url || '');
                        const unit = escapeCartHtml(item.unit || '');
                        const stock = item.stock === null ? '' : `max="${Number(item.stock)}"`;
                        const quantity = Number(item.quantity);
                        const productId = Number(item.id);
                        html += `
                            <div data-cart-sidebar-item data-product-id="${productId}" data-unit-price="${Number(item.price)}" class="cart-sidebar-item rounded-lg border border-gray-200 bg-gray-50 transition hover:border-orange-300">
                                <img src="${imageUrl}" alt="${name}" class="cart-sidebar-item__image">
                                <div class="cart-sidebar-item__content">
                                    <h4 class="break-words font-semibold text-sm text-gray-800">${name}</h4>
                                    <p class="break-words text-xs text-gray-500">₱${Number(item.price).toFixed(2)} / ${unit}</p>
                                    <div class="cart-sidebar-item__controls">
                                        <div class="cart-sidebar-item__quantity">
                                            <button type="button" data-cart-quantity-step="-1" aria-label="Decrease ${name} quantity" class="px-2 py-1 text-gray-600 hover:bg-gray-200 font-bold">−</button>
                                            <input type="number" data-cart-quantity value="${quantity}" min="1" ${stock} aria-label="${name} quantity" class="w-12 border-0 bg-transparent px-1 py-1 text-center text-sm font-semibold focus:ring-0">
                                            <button type="button" data-cart-quantity-step="1" aria-label="Increase ${name} quantity" ${item.stock !== null && quantity >= Number(item.stock) ? 'disabled' : ''} class="px-2 py-1 text-gray-600 hover:bg-gray-200 font-bold disabled:cursor-not-allowed disabled:opacity-40">+</button>
                                        </div>
                                        <button type="button" data-cart-remove aria-label="Remove ${name}" title="Remove item" class="cart-sidebar-item__remove inline-flex h-8 w-8 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-50 hover:text-red-700">
                                            <i class="fas fa-trash-alt text-sm"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="cart-sidebar-item__subtotal">
                                    <p data-cart-item-subtotal class="break-words font-semibold text-emerald-600">${formatCartAmount(item.subtotal)}</p>
                                </div>
                            </div>
                        `;
                    });

                    container.innerHTML = html;
                    document.getElementById('cart-subtotal').textContent = formatCartAmount(data.total);
                    document.getElementById('cart-shipping').textContent = formatCartAmount(shipping);
                    document.getElementById('cart-total').textContent = formatCartAmount(Number(data.total) + shipping);
                    cartCount.textContent = data.count;
                })
                .catch(error => {
                    console.error('Error loading cart items:', error);
                    showCartSidebarStatus('Could not load your cart. Please try again.');
                });
        }

        function updateQty(productId, quantity) {
            const previousUpdate = cartSidebarQueues.get(productId) || Promise.resolve();
            const update = previousUpdate.catch(() => {}).then(async () => {
                const response = await fetch(`/cart/update/${productId}`, {
                    method: 'PUT',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ quantity }),
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Could not update the cart. Please try again.');
                }

                const latestQuantity = document.querySelector(`[data-cart-sidebar-item][data-product-id="${productId}"] [data-cart-quantity]`);
                if (latestQuantity && Number.parseInt(latestQuantity.value, 10) === quantity) {
                    showCartSidebarStatus();
                    loadCartItems();
                }
            }).catch(error => {
                showCartSidebarStatus(error.message);
                loadCartItems();
            });

            cartSidebarQueues.set(productId, update);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('cart-sidebar');
            const cartItems = document.getElementById('cart-items-container');
            const openButton = document.getElementById('open-cart-sidebar');
            const closeButton = document.getElementById('close-cart-sidebar');

            if (cartItems) {
                cartItems.addEventListener('click', event => {
                    const button = event.target.closest('button');
                    if (!button) return;

                    const item = button.closest('[data-cart-sidebar-item]');
                    if (!item) return;
                    const input = item.querySelector('[data-cart-quantity]');
                    const productId = Number(item.dataset.productId);

                    if (button.hasAttribute('data-cart-remove')) {
                        item.remove();
                        updateCartSidebarTotals();
                        updateQty(productId, 0);
                        return;
                    }

                    if (button.hasAttribute('data-cart-quantity-step')) {
                        const nextQuantity = Number.parseInt(input.value, 10) + Number(button.dataset.cartQuantityStep);
                        const max = input.max === '' ? Infinity : Number(input.max);
                        if (nextQuantity < 1 || nextQuantity > max) return;
                        input.value = nextQuantity;
                        const incrementButton = item.querySelector('[data-cart-quantity-step="1"]');
                        if (incrementButton && Number.isFinite(max)) {
                            incrementButton.disabled = nextQuantity >= max;
                        }
                        updateCartSidebarTotals();
                        updateQty(productId, nextQuantity);
                    }
                });

                cartItems.addEventListener('input', event => {
                    const input = event.target.closest('[data-cart-quantity]');
                    if (!input) return;
                    const item = input.closest('[data-cart-sidebar-item]');
                    clearTimeout(cartSidebarTimers.get(item.dataset.productId));
                    const quantity = Number.parseInt(input.value, 10);
                    const max = input.max === '' ? Infinity : Number(input.max);
                    if (!Number.isInteger(quantity) || quantity < 1 || quantity > max) return;

                    const incrementButton = item.querySelector('[data-cart-quantity-step="1"]');
                    if (incrementButton && Number.isFinite(max)) {
                        incrementButton.disabled = quantity >= max;
                    }
                    updateCartSidebarTotals();
                    cartSidebarTimers.set(item.dataset.productId, setTimeout(() => {
                        updateQty(Number(item.dataset.productId), quantity);
                    }, 350));
                });

                cartItems.addEventListener('change', event => {
                    const input = event.target.closest('[data-cart-quantity]');
                    if (!input) return;
                    const quantity = Number.parseInt(input.value, 10);
                    const max = input.max === '' ? Infinity : Number(input.max);
                    if (!Number.isInteger(quantity) || quantity < 1 || quantity > max) {
                        loadCartItems();
                        return;
                    }
                    clearTimeout(cartSidebarTimers.get(input.closest('[data-cart-sidebar-item]').dataset.productId));
                    updateQty(Number(input.closest('[data-cart-sidebar-item]').dataset.productId), quantity);
                });
            }

            if (openButton && sidebar) {
                openButton.addEventListener('click', () => {
                    loadCartItems();
                    sidebar.classList.remove('translate-x-full');
                });
            }

            if (closeButton && sidebar) {
                closeButton.addEventListener('click', () => {
                    sidebar.classList.add('translate-x-full');
                });
            }

            document.querySelectorAll('form[action*="/cart/add/"]').forEach(form => {
                form.addEventListener('submit', async event => {
                    if (!document.getElementById('open-cart-sidebar')) return;

                    event.preventDefault();
                    const button = form.querySelector('button[type="submit"], button:not([type])');
                    if (button?.disabled) return;

                    const originalButtonHtml = button?.innerHTML;
                    if (button) button.disabled = true;

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: new FormData(form),
                        });
                        const data = await response.json();

                        if (!response.ok) {
                            throw new Error(data.message || 'Could not add this item to your cart.');
                        }

                        animateItemIntoCart(form);
                        if (button) {
                            button.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i><span>Added</span>';
                        }
                        showCartFeedback(data.message || 'Added to your cart');
                        loadCartItems();

                        setTimeout(() => {
                            if (button && button.isConnected) button.innerHTML = originalButtonHtml;
                        }, 1400);
                    } catch (error) {
                        showCartFeedback(error.message || 'Could not add this item to your cart.', true);
                    } finally {
                        if (button) button.disabled = false;
                    }
                });
            });

            if (sidebar) {
                document.querySelectorAll('a[href="{{ route('checkout.show') }}"], a[href="{{ route('login') }}"]').forEach(link => {
                    link.addEventListener('click', () => {
                        sidebar.classList.add('translate-x-full');
                    });
                });
            }

            loadCartItems();
        });
    </script>
    @endunless
    @include('partials.message-polling')
</body>
</html>
