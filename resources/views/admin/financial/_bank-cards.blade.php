<div id="admin-bank-cards" class="border-b border-slate-100 p-4 sm:p-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h4 class="text-sm font-bold text-slate-900">Bank &amp; Cards</h4>
            <p class="mt-1 text-xs text-slate-500">Manage the payout methods saved to your admin account.</p>
        </div>
        <button type="button" onclick="showAddPaymentMethodModal()" class="inline-flex min-h-9 shrink-0 items-center justify-center gap-1 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
            <i class="fas fa-plus"></i> Add
        </button>
    </div>

    @if($adminPaymentMethods->isEmpty())
        <div class="mt-3 rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-500">
            No bank or card saved yet. Add a bank account or GCash account to use it for commission payouts.
        </div>
    @else
        <div class="mt-4 space-y-3">
            @foreach($adminPaymentMethods as $method)
                @php
                    $providerLabel = $method->type === 'card'
                        ? match($method->card_type ?? '') {
                            'gcash' => 'GCash',
                            'maya' => 'Maya',
                            'bdo' => 'BDO',
                            default => ucfirst($method->card_type ?? 'Card'),
                        }
                        : ($method->bank_name ?: 'Bank account');
                    $accountName = $method->type === 'card' ? $method->card_holder_name : $method->account_name;
                    $lastFour = $method->type === 'card'
                        ? ($method->card_last_four ?: substr((string) $method->card_number, -4))
                        : substr((string) $method->account_number, -4);
                @endphp
                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-slate-600 ring-1 ring-slate-200">
                            <i class="fas {{ $method->type === 'bank' ? 'fa-university' : 'fa-credit-card' }}"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-semibold text-slate-800">{{ $providerLabel }}</div>
                            <div class="truncate text-xs text-slate-500">{{ $accountName }} ·•••• {{ $lastFour }}</div>
                            @if($method->type === 'card' && $method->card_type === 'gcash' && blank($method->payout_account_number))
                                <div class="mt-1 text-xs text-amber-700">Re-add this GCash account to enable payouts.</div>
                            @endif
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if($method->is_default)
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-semibold text-emerald-800">Default</span>
                        @else
                            <form method="POST" action="{{ route('payment-methods.setDefault', ['paymentMethod' => $method->id], false) }}" class="inline-flex">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">Set default</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('payment-methods.destroy', ['paymentMethod' => $method->id], false) }}" onsubmit="return confirm('Delete this saved payment method? Only this entry will be removed.')" class="inline-flex">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Delete {{ $providerLabel }} payment method" title="Delete payment method" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-red-600 transition hover:bg-red-50 hover:text-red-700">
                                <i class="fas fa-trash-alt text-sm"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
