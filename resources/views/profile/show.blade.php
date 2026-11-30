@extends('layouts.app')

@section('content')
@php
    $customerNotificationCounts = $user->notifications()
        ->where('is_read', false)
        ->whereIn('type', ['message', 'order_update'])
        ->selectRaw('type, COUNT(*) as aggregate')
        ->groupBy('type')
        ->pluck('aggregate', 'type');
    $customerUnreadMessageCount = (int) $customerNotificationCounts->get('message', 0);
    $customerUnreadOrderUpdateCount = (int) $customerNotificationCounts->get('order_update', 0);
@endphp
<div class="min-h-screen bg-gradient-to-br from-emerald-50 via-slate-50 to-orange-50 py-5 text-slate-800 sm:py-8">
    <div class="mx-auto max-w-6xl px-3 sm:px-4">
        @if(session('success'))
            <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800 shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        <div class="mb-3 xl:hidden">
            <details class="rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
                @php $mobileProfileSection = $activeSection ?? 'account'; @endphp
                <summary class="flex cursor-pointer list-none items-center justify-between rounded-xl px-2 py-2 text-sm font-semibold text-slate-800 [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2">
                        <span class="relative inline-flex h-4 w-4 shrink-0 items-center justify-center">
                            <i class="fas {{ $mobileProfileSection === 'edit' ? 'fa-user-circle' : ($mobileProfileSection === 'messages' ? 'fa-comment-dots' : ($mobileProfileSection === 'banks' ? 'fa-credit-card' : ($mobileProfileSection === 'change-password' ? 'fa-lock' : 'fa-shopping-bag'))) }} w-4 text-center text-emerald-700"></i>
                            @if($customerUnreadMessageCount > 0)
                                <span data-profile-message-counter class="absolute -right-2 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold leading-none text-white" aria-label="{{ $customerUnreadMessageCount }} unread messages">{{ $customerUnreadMessageCount > 99 ? '99+' : $customerUnreadMessageCount }}</span>
                            @endif
                        </span>
                        <span>{{ $mobileProfileSection === 'edit' ? 'My Account' : ($mobileProfileSection === 'messages' ? 'Messages' : ($mobileProfileSection === 'banks' ? 'Banks & Cards' : ($mobileProfileSection === 'change-password' ? 'Change Password' : 'My Purchase'))) }}</span>
                    </span>
                    <i class="fas fa-chevron-down text-xs text-slate-500"></i>
                </summary>
                <nav class="mt-2">
                    <ul class="space-y-1">
                        <li><a href="{{ route('profile.show') }}" @if($mobileProfileSection === 'account') aria-current="page" @endif class="flex items-center gap-2 rounded-xl px-2 py-2 text-sm {{ $mobileProfileSection === 'account' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><span class="relative inline-flex h-4 w-4 shrink-0 items-center justify-center"><i class="fas fa-shopping-bag w-4 text-center"></i>@if($customerUnreadOrderUpdateCount > 0)<span class="absolute -right-2 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold leading-none text-white" aria-label="{{ $customerUnreadOrderUpdateCount }} unread order updates">{{ $customerUnreadOrderUpdateCount > 99 ? '99+' : $customerUnreadOrderUpdateCount }}</span>@endif</span><span class="min-w-0 flex-1">My Purchase</span></a></li>
                        <li><a href="{{ route('profile.edit') }}" @if($mobileProfileSection === 'edit') aria-current="page" @endif class="flex items-center gap-2 rounded-xl px-2 py-2 text-sm {{ $mobileProfileSection === 'edit' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><i class="fas fa-user-circle w-4 text-center"></i><span>My Account</span></a></li>
                        <li><a href="{{ route('profile.notifications') }}" @if($mobileProfileSection === 'messages') aria-current="page" @endif class="flex items-center gap-2 rounded-xl px-2 py-2 text-sm {{ $mobileProfileSection === 'messages' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><i class="fas fa-comment-dots w-4 text-center"></i><span class="min-w-0 flex-1">Messages</span></a></li>
                        <li><a href="{{ route('profile.banks') }}" @if($mobileProfileSection === 'banks') aria-current="page" @endif class="flex items-center gap-2 rounded-xl px-2 py-2 text-sm {{ $mobileProfileSection === 'banks' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><i class="fas fa-credit-card w-4 text-center"></i><span>Banks &amp; Cards</span></a></li>
                        <li><a href="{{ route('profile.change_password') }}" @if($mobileProfileSection === 'change-password') aria-current="page" @endif class="flex items-center gap-2 rounded-xl px-2 py-2 text-sm {{ $mobileProfileSection === 'change-password' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><i class="fas fa-lock w-4 text-center"></i><span>Change Password</span></a></li>
                    </ul>
                </nav>
            </details>
        </div>

        <div class="grid grid-cols-1 gap-3 xl:grid-cols-4 xl:gap-6">
            <!-- Sidebar -->
            <aside class="col-span-1 hidden xl:block w-72">
                <div class="rounded-[1.5rem] border border-slate-200 bg-white p-3 shadow-lg shadow-slate-200/60 xl:p-6">
                    <div class="flex items-center gap-2 xl:gap-3">
                        <div class="relative shrink-0">
                            @if(!empty($user->profile_photo_path))
                                <div class="h-12 w-12 overflow-hidden rounded-full border border-emerald-200 ring-2 ring-emerald-100 xl:h-16 xl:w-16">
                                    <img src="{{ $user->profile_photo_url ?: 'https://placehold.co/200x200/FF7F00/ffffff?text=No+Photo' }}" alt="{{ $user->name }}" class="block h-full w-full aspect-square rounded-full object-cover" onerror="this.onerror=null;this.src='https://placehold.co/200x200/FF7F00/ffffff?text=No+Photo';">
                                </div>
                            @else
                                <div class="flex h-12 w-12 aspect-square items-center justify-center rounded-full bg-emerald-100 text-xl font-semibold text-emerald-800 ring-2 ring-emerald-50 xl:h-16 xl:w-16 xl:text-2xl">{{ strtoupper(substr($user->name,0,1)) }}</div>
                            @endif
                            @if($customerUnreadMessageCount > 0)
                                <span data-profile-message-counter class="absolute -right-1 -top-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white" aria-label="{{ $customerUnreadMessageCount }} unread messages">{{ $customerUnreadMessageCount > 99 ? '99+' : $customerUnreadMessageCount }}</span>
                            @endif
                        </div>
                        <div>
                            <p class="text-base font-semibold text-slate-900 xl:text-xl">{{ $user->name }}</p>
                            <p class="max-w-[11rem] truncate text-xs text-slate-500 xl:max-w-[14rem]">{{ $user->email }}</p>
                        </div>
                    </div>

                    <a href="{{ route('profile.edit') }}" class="mt-3 inline-flex min-h-10 items-center gap-2 rounded-xl bg-emerald-700 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-800 xl:mt-5 xl:px-4 xl:text-sm">
                        <i class="fas fa-edit text-xs"></i>
                        Edit Profile
                    </a>
                    <nav class="mt-3 divide-y divide-slate-100 xl:mt-5">
                        <ul class="space-y-1 py-1 xl:space-y-3 xl:py-3">
                            <li><a href="{{ route('home') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 xl:px-4 xl:py-3 xl:text-base"><i class="fas fa-home w-4 text-emerald-700 xl:w-5"></i> Home</a></li>
                            <li><a href="{{ route('profile.show') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition xl:px-4 xl:py-3 xl:text-base {{ ($activeSection ?? 'account') === 'account' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><span class="relative inline-flex h-4 w-4 shrink-0 items-center justify-center xl:h-5 xl:w-5"><i class="fas fa-shopping-bag w-4 xl:w-5"></i>@if($customerUnreadOrderUpdateCount > 0)<span class="absolute -right-2 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold leading-none text-white" aria-label="{{ $customerUnreadOrderUpdateCount }} unread order updates">{{ $customerUnreadOrderUpdateCount > 99 ? '99+' : $customerUnreadOrderUpdateCount }}</span>@endif</span><span class="min-w-0 flex-1">My Purchase</span></a></li>
                            <li><a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition xl:px-4 xl:py-3 xl:text-base {{ ($activeSection ?? '') === 'edit' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><i class="fas fa-user-circle w-4 xl:w-5"></i> My Account</a></li>
                            <li><a href="{{ route('profile.notifications') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition xl:px-4 xl:py-3 xl:text-base {{ ($activeSection ?? '') === 'messages' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><i class="fas fa-comment-dots w-4 xl:w-5"></i><span class="min-w-0 flex-1">Messages</span></a></li>
                            <li><a href="{{ route('profile.banks') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition xl:px-4 xl:py-3 xl:text-base {{ ($activeSection ?? '') === 'banks' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><i class="fas fa-credit-card w-4 xl:w-5"></i> Banks &amp; Cards</a></li>
                            <li><a href="{{ route('profile.change_password') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition xl:px-4 xl:py-3 xl:text-base {{ ($activeSection ?? '') === 'change-password' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"><i class="fas fa-lock w-4 xl:w-5"></i> Change Password</a></li>
                        </ul>
                    </nav>
                </div>
            </aside>

            <!-- Main -->
            <main class="col-span-1 xl:col-span-3">
                <div class="min-h-[28vh] min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-lg shadow-slate-200/60 sm:p-5 md:min-h-[32vh] md:p-6">
                    <div class="mb-3 flex flex-col items-start justify-between gap-2 md:mb-4 md:flex-row md:items-center">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 sm:text-3xl">Customer Dashboard</h1>
                            <p class="max-w-2xl text-xs leading-5 text-slate-500 sm:text-sm">Track orders, manage your profile, and access account tools in one place.</p>
                        </div>
                    </div>

                    @if(($activeSection ?? 'account') === 'account')
                        @isset($orderStats)
                            <div class="mb-3 overflow-x-auto sm:mb-4">
                                <div class="flex min-w-max gap-1 sm:gap-2">
                                    @php
                                        $labels = [
                                            'all' => 'All',
                                            'pending' => 'To Pay',
                                            'packed' => 'To Ship',
                                            'shipped' => 'To Receive',
                                            'delivered' => 'Completed',
                                        ];
                                    @endphp
                                    @php $currentFilter = $activeOrderFilter ?? request()->query('status', 'all'); @endphp
                                    @foreach($labels as $key => $label)
                                        <a href="{{ route('profile.show', ['status' => $key]) }}" data-status="{{ $key }}" class="purchase-filter flex min-w-[88px] flex-1 flex-col justify-center rounded-xl border px-1.5 py-1.5 text-left transition sm:min-w-[132px] sm:rounded-2xl sm:px-3 sm:py-2.5 {{ $currentFilter === $key ? 'border-emerald-300 bg-emerald-50 ring-1 ring-emerald-200' : 'border-slate-200 bg-slate-50 hover:border-emerald-200 hover:bg-emerald-50/70' }}">
                                            <p class="text-[8px] uppercase tracking-[0.15em] text-slate-500 sm:text-[9px] sm:tracking-[0.2em]">{{ $label }}</p>
                                            <div class="mt-1 flex items-end justify-between gap-1 sm:mt-1.5 sm:gap-2">
                                                <span class="text-lg font-semibold leading-none text-slate-900 sm:text-2xl">{{ $orderStats[$key]['count'] ?? 0 }}</span>
                                                <span class="text-[10px] font-semibold text-emerald-800 sm:text-xs">₱{{ number_format($orderStats[$key]['total'] ?? 0, 2) }}</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endisset

                        {{-- recent orders list (if available) --}}
                        @includeWhen(View::exists('profile.orders-list'), 'profile.orders-list')

                        <!-- Server-side filtering via links; no client interception to ensure reliability -->
                    @else
                        @switch($activeSection ?? '')
                            @case('edit')
                                @includeWhen(View::exists('profile.edit'), 'profile.edit')
                                @break
                            @case('messages')
                                @includeWhen(View::exists('profile.notifications-section'), 'profile.notifications-section')
                                @break
                            @case('banks')
                                @includeWhen(View::exists('profile.banks-and-cards'), 'profile.banks-and-cards')
                                @break
                            @case('change-password')
                                @includeWhen(View::exists('profile.change-password'), 'profile.change-password')
                                @break
                            @default
                                <div class="text-gray-600">Select a section from the left to view details.</div>
                        @endswitch
                    @endif
                </div>
            </main>
        </div>
    </div>
</div>
@endsection
