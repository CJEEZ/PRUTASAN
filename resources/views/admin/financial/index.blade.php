@extends('layouts.admin')

@section('page_title', 'Financial & Revenue')
@section('page_subtitle', 'Business Analytics & Revenue Reports')

@section('content')
<div class="w-full min-w-0 space-y-5 sm:space-y-6">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-600 px-5 py-6 text-white shadow-lg sm:px-7 sm:py-7">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full border-[24px] border-white/5"></div>
        <div class="absolute -bottom-20 right-24 h-44 w-44 rounded-full bg-white/5"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-100">Admin overview</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Financial performance</h2>
                <p class="mt-2 max-w-xl text-sm text-emerald-50/90">A clear view of revenue, orders, and recent business activity.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.financial.sales-report') }}" class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-bold text-emerald-800 transition hover:bg-emerald-50">
                    <i class="fas fa-file-csv" aria-hidden="true"></i>
                    Sales report
                </a>
                <div class="inline-flex w-fit items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-2 text-xs font-semibold text-white backdrop-blur">
                    <i class="far fa-calendar-alt"></i>
                    <span>Year to date · {{ now()->format('Y') }}</span>
                </div>
            </div>
        </div>
    </section>

    <section aria-label="Revenue summary" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4 sm:gap-4">
        <article class="group min-w-0 rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">Total revenue</p>
                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">₱{{ number_format($totalRevenue, 2) }}</p>
                    <p class="mt-2 text-xs text-slate-500">Across all orders</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><i class="fas fa-coins"></i></span>
            </div>
        </article>

        <article class="group min-w-0 rounded-2xl border border-blue-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">Revenue this month</p>
                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">₱{{ number_format($monthlyRevenue, 2) }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ now()->format('F Y') }}</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><i class="fas fa-calendar-day"></i></span>
            </div>
        </article>

        <article class="group min-w-0 rounded-2xl border border-violet-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">Total orders</p>
                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ number_format($totalOrders) }}</p>
                    <p class="mt-2 text-xs text-slate-500">All order statuses</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><i class="fas fa-receipt"></i></span>
            </div>
        </article>

        <article class="group min-w-0 rounded-2xl border border-amber-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">Average order value</p>
                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">₱{{ number_format($avgOrderValue, 2) }}</p>
                    <p class="mt-2 text-xs text-slate-500">Average per order</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fas fa-chart-line"></i></span>
            </div>
        </article>
    </section>

    <section aria-label="Revenue charts" class="grid min-w-0 grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-5">
        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 xl:col-span-3">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Monthly revenue</h3>
                    <p class="mt-1 text-xs text-slate-500">Revenue earned each month in {{ now()->format('Y') }}</p>
                </div>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">12-month view</span>
            </div>
            <div class="relative h-64 w-full sm:h-72">
                <canvas id="revenueChart" class="block h-full w-full"></canvas>
            </div>
        </article>

        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 xl:col-span-2">
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-900">Revenue distribution</h3>
                <p class="mt-1 text-xs text-slate-500">Estimated platform, seller, and tax portions</p>
            </div>
            <div class="relative mx-auto h-64 w-full max-w-md sm:h-72">
                <canvas id="distributionChart" class="block h-full w-full"></canvas>
            </div>
            <p class="mt-3 text-center text-[11px] leading-5 text-slate-400">Product commission uses the rate captured on each order line; new orders use {{ number_format($sellerCommissionRate, 2) }}%.</p>
        </article>
    </section>

    <section id="admin-commission" class="scroll-mt-24 overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">
        <div class="border-b border-emerald-100 bg-emerald-50/60 px-4 py-4 sm:px-5">
            <h3 class="text-base font-bold text-slate-900">Your platform commission</h3>
            <p class="mt-1 text-xs text-slate-600">Available commission uses the rate captured for each delivered or completed order line marked paid. New orders use {{ number_format($sellerCommissionRate, 2) }}% of product subtotals (unit price × quantity; shipping excluded).</p>
        </div>

        <div class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-3 sm:p-5">
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Eligible commission</p>
                <p class="mt-2 text-xl font-bold text-slate-900">₱{{ number_format($eligibleCommissionCents / 100, 2) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Pending or withdrawn</p>
                <p class="mt-2 text-xl font-bold text-slate-900">₱{{ number_format($withdrawnCommissionCents / 100, 2) }}</p>
            </div>
            <div class="rounded-xl bg-emerald-50 p-4">
                <p class="text-xs font-medium text-emerald-800">Available to withdraw</p>
                <p class="mt-2 text-xl font-bold text-emerald-900">₱{{ number_format($availableCommissionCents / 100, 2) }}</p>
            </div>
        </div>

        <div class="border-b border-slate-100 p-4 sm:p-5">
            <div class="mb-4">
                <h4 class="text-sm font-bold text-slate-900">Withdraw your platform commission</h4>
                <p class="mt-1 text-xs leading-5 text-slate-500">Choose a saved payout account to submit a withdrawal request. Transfers are completed manually outside the app; mark a request paid only after the transfer.</p>
            </div>

            <form method="POST" action="{{ route('admin.financial.commission-withdrawals.store') }}" class="grid gap-3 rounded-xl border border-orange-100 bg-orange-50/60 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                @csrf
                <div>
                    <label for="admin-commission-amount" class="mb-1 block text-sm font-semibold text-slate-700">Amount (PHP)</label>
                    <input id="admin-commission-amount" name="amount" type="number" min="0.01" max="{{ number_format($availableCommissionCents / 100, 2, '.', '') }}" step="0.01" value="{{ old('amount') }}" required @disabled($availableCommissionCents <= 0 || $adminPayoutMethods->isEmpty()) class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200 disabled:bg-slate-100">
                    @error('amount')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="admin-commission-account" class="mb-1 block text-sm font-semibold text-slate-700">Payout account</label>
                    <select id="admin-commission-account" name="payment_method_id" required @disabled($adminPayoutMethods->isEmpty()) class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200 disabled:bg-slate-100">
                        <option value="">{{ $adminPayoutMethods->isEmpty() ? 'No saved payout account' : 'Select a payout account' }}</option>
                        @foreach($adminPayoutMethods as $method)
                            @php
                                $isBankAccount = $method->type === 'bank';
                                $provider = $isBankAccount ? $method->bank_name : 'GCash';
                                $accountName = $isBankAccount ? $method->account_name : $method->card_holder_name;
                                $lastFour = $isBankAccount
                                    ? substr((string) $method->account_number, -4)
                                    : ($method->card_last_four ?: substr((string) $method->payout_account_number, -4));
                            @endphp
                            <option value="{{ $method->id }}" @selected(old('payment_method_id') == $method->id)>
                                {{ $provider }} — {{ $accountName }} (••{{ $lastFour }})
                            </option>
                        @endforeach
                    </select>
                    @error('payment_method_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" @disabled($availableCommissionCents <= 0 || $adminPayoutMethods->isEmpty()) class="inline-flex min-h-11 items-center justify-center rounded-lg bg-orange-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                    Withdraw
                </button>
            </form>
            @if($adminPayoutMethods->isEmpty())
                <p class="mt-2 text-xs text-slate-500">Add a bank or GCash account to enable withdrawals. <a href="{{ route('admin.financial.bank-cards', [], false) }}" class="font-semibold text-emerald-700 underline">Manage payout accounts</a>.</p>
            @endif
            @if($availableCommissionCents <= 0)
                <p class="mt-2 text-xs text-slate-500">There is no available platform commission to withdraw yet.</p>
            @endif
        </div>

        <div>
            <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
                <h4 class="text-sm font-bold text-slate-900">Admin withdrawal requests</h4>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px]">
                    <thead>
                        <tr class="bg-slate-50/80">
                            <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Amount</th>
                            <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Destination</th>
                            <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</th>
                            <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Requested by</th>
                            <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Date / review</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($adminCommissionWithdrawals as $adminWithdrawal)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-bold text-slate-900">₱{{ number_format($adminWithdrawal->amount, 2) }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    <div class="font-semibold">{{ $adminWithdrawal->bank_name }}</div>
                                    <div>{{ $adminWithdrawal->account_name }} ···· {{ substr((string) $adminWithdrawal->account_number, -4) }}</div>
                                    @if($adminWithdrawal->reference)
                                        <div class="mt-1 text-xs text-slate-500">Ref: {{ $adminWithdrawal->reference }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $adminWithdrawal->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($adminWithdrawal->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ ucfirst($adminWithdrawal->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $adminWithdrawal->admin->name ?? 'Deleted admin' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-500">
                                    <div class="whitespace-nowrap">{{ $adminWithdrawal->created_at->format('M d, Y · H:i') }}</div>
                                    @if($adminWithdrawal->status === 'pending')
                                        <form method="POST" action="{{ route('admin.financial.commission-withdrawals.review', $adminWithdrawal) }}" class="mt-2 grid min-w-48 gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="reference" maxlength="120" placeholder="Transfer reference (optional)" class="min-h-9 rounded-lg border border-slate-300 px-2 text-xs">
                                            <input type="text" name="admin_note" maxlength="1000" placeholder="Note (optional)" class="min-h-9 rounded-lg border border-slate-300 px-2 text-xs">
                                            <div class="flex gap-2">
                                                <button type="submit" name="status" value="paid" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Mark paid</button>
                                                <button type="submit" name="status" value="rejected" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Reject</button>
                                            </div>
                                        </form>
                                    @elseif($adminWithdrawal->processed_at)
                                        <div class="mt-1 whitespace-nowrap">Reviewed {{ $adminWithdrawal->processed_at->format('M d, Y · H:i') }}</div>
                                    @endif
                                    @if($adminWithdrawal->admin_note)
                                        <div class="mt-1 max-w-48 text-xs text-slate-500">{{ $adminWithdrawal->admin_note }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">No admin withdrawal requests yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($adminCommissionWithdrawals->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">{{ $adminCommissionWithdrawals->links() }}</div>
            @endif
        </div>
    </section>

    <section id="driver-commissions" class="scroll-mt-24 overflow-hidden rounded-2xl border border-orange-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-orange-100 bg-orange-50/60 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div>
                <h3 class="text-base font-bold text-slate-900">Rider delivery commissions</h3>
                <p class="mt-1 text-xs text-slate-600">New rider commissions are a percentage of the order item subtotal (price × quantity); shipping is excluded. Historical distance-based commissions remain unchanged. Record a manual transfer only after it has been sent.</p>
            </div>
            <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-orange-100">
                <p class="text-xs font-medium text-slate-500">Pending rider payout</p>
                <p class="mt-1 text-lg font-bold text-slate-900">₱{{ number_format($pendingDriverCommission, 2) }}</p>
            </div>
        </div>
        @error('commission')
            <div class="border-b border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700 sm:px-5">{{ $message }}</div>
        @enderror
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px]">
                <thead>
                    <tr class="bg-slate-50/80">
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Rider / order</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Commission basis</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500">Commission</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Payout status</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Action / record</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($driverCommissionRecords as $delivery)
                        <tr>
                            <td class="px-5 py-4 text-sm">
                                <div class="font-semibold text-slate-900">{{ $delivery->driver->name ?? 'Deleted rider' }}</div>
                                <div class="text-xs text-slate-500">Order #{{ $delivery->order->order_number ?? $delivery->order_id }}</div>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-700">
                                @if($delivery->driver_commission_basis_amount !== null)
                                    <div>Item subtotal: ₱{{ number_format((float) $delivery->driver_commission_basis_amount, 2) }}</div>
                                    <div class="text-xs text-slate-500">{{ number_format((float) $delivery->driver_commission_rate_percent, 2) }}% commission rate</div>
                                    <div class="mt-1 text-xs font-semibold text-emerald-700">Percentage of merchandise subtotal</div>
                                @else
                                    <div>{{ number_format((float) $delivery->driver_commission_distance_km, 3) }} km</div>
                                    <div class="text-xs text-slate-500">₱{{ number_format((float) $delivery->driver_commission_rate_per_km, 2) }} / km</div>
                                    @if($delivery->driver_commission_distance_source === 'fixed_origin_straight_line')
                                        <div class="mt-1 text-xs font-semibold text-amber-700">Bagong Silang straight-line estimate</div>
                                    @elseif($delivery->driver_commission_distance_source === 'fixed_origin_road_route')
                                        <div class="mt-1 text-xs font-semibold text-emerald-700">Bagong Silang driving route</div>
                                    @endif
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-bold text-slate-900">₱{{ number_format((float) $delivery->driver_commission_amount, 2) }}</td>
                            <td class="px-5 py-4 text-sm">
                                @if($delivery->driver_commission_paid_at)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Paid</span>
                                    <div class="mt-1 whitespace-nowrap text-xs text-slate-500">{{ $delivery->driver_commission_paid_at->format('M d, Y · H:i') }}</div>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Pending</span>
                                    <div class="mt-1 whitespace-nowrap text-xs text-slate-500">Earned {{ $delivery->driver_commission_earned_at->format('M d, Y') }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">
                                @if($delivery->driver_commission_paid_at)
                                    <div>{{ $delivery->commissionPaidBy->name ?? 'Admin' }}</div>
                                    @if($delivery->driver_commission_payment_reference)
                                        <div class="mt-1 text-xs text-slate-500">Ref: {{ $delivery->driver_commission_payment_reference }}</div>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('admin.financial.driver-commissions.pay', $delivery) }}" class="grid min-w-48 gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="reference" maxlength="120" placeholder="Transfer reference (optional)" class="min-h-9 rounded-lg border border-slate-300 px-2 text-xs">
                                        @error('reference')
                                            <p class="text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Mark transfer paid</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">No completed rider commissions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($driverCommissionRecords->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $driverCommissionRecords->links() }}</div>
        @endif
    </section>

    <section id="withdrawals" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h3 class="text-base font-bold text-slate-900">Seller withdrawal requests</h3>
            <p class="mt-1 text-xs text-slate-500">Review requests and mark a transfer as paid only after completing it manually.</p>
        </div>
        @if($errors->any())
            <div class="border-b border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700 sm:px-5">
                {{ $errors->first() }}
            </div>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px]">
                <thead>
                    <tr class="bg-slate-50/80">
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Seller</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Requested</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Payout destination</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Review</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($withdrawalRequests as $withdrawal)
                    <tr>
                        <td class="px-5 py-4 text-sm">
                            <div class="font-semibold text-slate-900">{{ $withdrawal->seller->name ?? 'Deleted seller' }}</div>
                            <div class="text-xs text-slate-500">{{ $withdrawal->seller->email ?? '' }}</div>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-sm">
                            <div class="font-bold text-slate-900">₱{{ number_format($withdrawal->amount, 2) }}</div>
                            <div class="text-xs text-slate-500">{{ $withdrawal->created_at->format('M d, Y · H:i') }}</div>
                        </td>
                        <td class="px-5 py-4 text-sm text-slate-700">
                            <div class="font-semibold">{{ $withdrawal->bank_name }}</div>
                            <div>{{ $withdrawal->account_name }}</div>
                            <div class="font-mono text-xs">{{ $withdrawal->account_number }}</div>
                        </td>
                        <td class="px-5 py-4 text-sm">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $withdrawal->status === 'pending' ? 'bg-amber-50 text-amber-700' : ($withdrawal->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700') }}">
                                {{ ucfirst($withdrawal->status) }}
                            </span>
                            @if($withdrawal->reference)
                                <div class="mt-1 text-xs text-slate-500">Ref: {{ $withdrawal->reference }}</div>
                            @endif
                            @if($withdrawal->admin_note)
                                <div class="mt-1 max-w-xs text-xs text-slate-500">{{ $withdrawal->admin_note }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            @if($withdrawal->status === 'pending')
                            <form method="POST" action="{{ route('admin.financial.withdrawals.update', $withdrawal) }}" class="grid min-w-56 gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="status" required class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                    <option value="paid">Mark paid</option>
                                    <option value="rejected">Reject request</option>
                                </select>
                                <input name="reference" type="text" maxlength="120" placeholder="Transfer reference (optional)" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                <input name="admin_note" type="text" maxlength="1000" placeholder="Note to seller (optional)" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Save review</button>
                            </form>
                            @else
                                <span class="text-xs text-slate-500">{{ $withdrawal->processed_at?->format('M d, Y') ?? 'Reviewed' }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">No withdrawal requests yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($withdrawalRequests->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $withdrawalRequests->links() }}</div>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div>
                <h3 class="text-base font-bold text-slate-900">Recent transactions</h3>
                <p class="mt-1 text-xs text-slate-500">The latest 10 orders across your store</p>
            </div>
            <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-emerald-200 px-4 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-50">
                View all orders <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px]">
                <thead>
                    <tr class="bg-slate-50/80">
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Order</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Customer</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500">Amount</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Date</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentOrders as $order)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">
                            <a class="text-emerald-700 hover:text-emerald-800" href="{{ route('admin.orders.show', $order->id) }}">#{{ $order->order_number }}</a>
                        </td>
                        <td class="px-5 py-4 text-sm text-slate-700">{{ $order->user->name ?? 'N/A' }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-bold text-slate-900">₱{{ number_format($order->total, 2) }}</td>
                        <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">{{ $order->created_at->copy()->setTimezone('Asia/Manila')->format('M d, Y · H:i') }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @php
                                $statusClass = match($order->status) {
                                    'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/10',
                                    'shipped' => 'bg-blue-50 text-blue-700 ring-blue-600/10',
                                    default => 'bg-slate-100 text-slate-600 ring-slate-500/10',
                                };
                            @endphp
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ ucfirst($order->status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center">
                            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400"><i class="fas fa-receipt"></i></span>
                            <p class="mt-3 text-sm font-semibold text-slate-700">No transactions yet</p>
                            <p class="mt-1 text-xs text-slate-500">Orders will appear here as soon as customers place them.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@include('profile.payment-method-modal')

<script>
    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        const revenueGradient = revenueCtx.getContext('2d').createLinearGradient(0, 0, 0, 300);
        revenueGradient.addColorStop(0, 'rgba(16, 185, 129, 0.22)');
        revenueGradient.addColorStop(1, 'rgba(16, 185, 129, 0.01)');

        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: @json($monthlyRevenueLabels),
                datasets: [{
                    label: 'Revenue',
                    data: @json($monthlyRevenueData),
                    borderColor: '#10B981',
                    backgroundColor: revenueGradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#10B981',
                    pointBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: context => ' ₱' + Number(context.raw || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', maxRotation: 0, autoSkip: true }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.16)', drawBorder: false },
                        ticks: {
                            color: '#64748b',
                            maxTicksLimit: 5,
                            callback: value => '₱' + Number(value).toLocaleString('en-PH', { notation: 'compact', maximumFractionDigits: 1 })
                        }
                    }
                }
            }
        });
    }

    const distributionCtx = document.getElementById('distributionChart');
    if (distributionCtx) {
        const revenueDistribution = [{{ $platformRevenue }}, {{ $sellerPayouts }}, {{ $taxCollected }}];
        const revenueDistributionTotal = revenueDistribution.reduce((sum, value) => sum + value, 0);

        new Chart(distributionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Platform revenue', 'Seller payout', 'Tax collected'],
                datasets: [{
                    data: revenueDistribution,
                    backgroundColor: ['#059669', '#3b82f6', '#f59e0b'],
                    borderColor: '#fff',
                    borderWidth: 4,
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 18,
                            color: '#475569',
                            generateLabels(chart) {
                                const dataset = chart.data.datasets[0];
                                const total = dataset.data.reduce((sum, value) => sum + value, 0);

                                return chart.data.labels.map((label, index) => ({
                                    text: `${label}: ${total > 0 ? ((dataset.data[index] / total) * 100).toFixed(0) : 0}%`,
                                    fillStyle: dataset.backgroundColor[index],
                                    strokeStyle: dataset.borderColor,
                                    lineWidth: dataset.borderWidth,
                                    hidden: !chart.getDataVisibility(index),
                                    index,
                                }));
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const amount = Number(context.raw || 0);
                                const percentage = revenueDistributionTotal > 0 ? ((amount / revenueDistributionTotal) * 100).toFixed(1) : '0.0';
                                return `${context.label}: ₱${amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
</script>
@endsection
