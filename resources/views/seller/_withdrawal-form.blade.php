<form method="POST" action="{{ route('seller.withdraw') }}" class="mt-5 grid gap-3 rounded-xl border border-orange-100 bg-orange-50/60 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
    @csrf
    <div>
        <label for="withdrawal-amount" class="mb-1 block text-sm font-semibold text-slate-700">Amount (PHP)</label>
        <input
            id="withdrawal-amount"
            name="amount"
            type="number"
            min="0.01"
            max="{{ number_format($withdrawableBalance, 2, '.', '') }}"
            step="0.01"
            value="{{ old('amount') }}"
            required
            class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200"
            @disabled($withdrawableBalance <= 0 || $payoutPaymentMethods->isEmpty())
        >
        @error('amount')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label for="withdrawal-payment-method" class="mb-1 block text-sm font-semibold text-slate-700">Payout account</label>
        <select
            id="withdrawal-payment-method"
            name="payment_method_id"
            required
            class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200"
            @disabled($payoutPaymentMethods->isEmpty())
        >
            <option value="">Select a payout account</option>
            @foreach($payoutPaymentMethods as $payoutAccount)
                <option value="{{ $payoutAccount->id }}" @selected(old('payment_method_id') == $payoutAccount->id)>
                    @if($payoutAccount->type === 'card')
                        GCash — {{ $payoutAccount->card_holder_name }} (••{{ substr($payoutAccount->payout_account_number, -4) }})
                    @else
                        {{ $payoutAccount->bank_name }} — {{ $payoutAccount->account_name }} (••{{ substr($payoutAccount->account_number, -4) }})
                    @endif
                </option>
            @endforeach
        </select>
        @error('payment_method_id')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <button
        type="submit"
        @disabled($withdrawableBalance <= 0 || $payoutPaymentMethods->isEmpty())
        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-orange-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:cursor-not-allowed disabled:bg-slate-300"
    >
        Request withdrawal
    </button>
</form>
@if($payoutPaymentMethods->isEmpty())
    <p class="mt-2 text-xs text-slate-500">No complete bank or GCash payout account is linked. Existing GCash entries saved before GCash withdrawals were enabled must be re-added so the full number can be stored securely. <a href="{{ route('seller.bank_accounts') }}" class="font-semibold text-emerald-700 underline">Manage payout accounts</a>.</p>
@endif
@if($withdrawableBalance <= 0)
    <p class="mt-2 text-xs text-slate-500">Your withdrawable balance is ₱0.00. It includes delivered and paid product sales less included tax, each order line’s saved commission, and pending or paid withdrawals.</p>
@endif
