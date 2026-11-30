@extends('layouts.admin')

@section('content')
<div class="w-full min-w-0 space-y-5 sm:space-y-6">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-600 px-5 py-6 text-white shadow-lg sm:px-7 sm:py-7">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full border-[24px] border-white/5"></div>
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-100">Admin account</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Bank &amp; Cards</h2>
                <p class="mt-2 max-w-xl text-sm text-emerald-50/90">Link and manage the bank or GCash account you use for manual platform commission payouts.</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @include('admin.financial._bank-cards')
    </section>
</div>

@include('profile.payment-method-modal')
@endsection
