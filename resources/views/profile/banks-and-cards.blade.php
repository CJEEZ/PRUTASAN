<!-- Banks & Cards Section -->
<div id="banks-and-cards" class="mt-4 sm:mt-8">
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="px-3 py-2 border-b border-gray-200 bg-gray-50 sm:px-6 sm:py-4">
            <h3 class="text-base font-bold text-gray-800 sm:text-lg">Banks & Cards</h3>
            <p class="text-xs text-gray-600 mt-0.5 sm:mt-1 sm:text-sm">Manage your payment methods</p>
        </div>

        <div class="p-3 sm:p-6">
            <!-- Payment Methods List -->
            <div class="space-y-4">
                @forelse($paymentMethods ?? [] as $method)
                    <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <!-- Payment Method Icon -->
                                <div class="w-12 h-12 rounded-lg bg-gray-100 flex items-center justify-center text-xl">
                                    @if($method->type === 'card')
                                        @if($method->card_type === 'gcash')
                                            <img src="https://www.thefastmode.com/media/k2/items/src/03160998318f697230a7e611fb0fa87d.jpg?t=20200629_013741" alt="GCash" class="h-12 w-14 rounded-lg bg-white object-cover shadow-sm ring-1 ring-gray-200">
                                        @elseif($method->card_type === 'maya')
                                            <img src="https://cdn.manilastandard.net/wp-content/uploads/2025/02/maya-logo-black.png" alt="Maya" class="h-12 w-14 rounded-lg bg-white object-cover shadow-sm ring-1 ring-gray-200">
                                        @elseif($method->card_type === 'bdo')
                                            <img src="https://i.pinimg.com/originals/17/a6/de/17a6de136da9aa796bca4bf04315a0a1.png" alt="BDO" class="h-12 w-14 rounded-lg bg-white object-cover shadow-sm ring-1 ring-gray-200">
                                        @else
                                            <i class="fas fa-credit-card text-2xl text-gray-600"></i>
                                        @endif
                                    @elseif($method->type === 'bank')
                                        <i class="fas fa-university text-2xl text-gray-600"></i>
                                    @else
                                        <i class="fas fa-money-check text-2xl text-gray-600"></i>
                                    @endif
                                </div>

                                <!-- Payment Method Details -->
                                <div>
                                    <h4 class="font-semibold text-gray-800">
                                        @if($method->type === 'card')
                                            @if($method->card_type === 'gcash')
                                                GCash
                                            @elseif($method->card_type === 'maya')
                                                Maya
                                            @elseif($method->card_type === 'bdo')
                                                BDO
                                            @else
                                                {{ ucfirst($method->card_type ?? 'Card') }}
                                            @endif
                                        @else
                                            {{ $method->bank_name ?? $method->account_name }}
                                        @endif
                                    </h4>
                                    <p class="text-sm text-gray-600">
                                        @if($method->type === 'card')
                                            Account: {{ $method->card_last_four ?? substr($method->card_number, -4) }}
                                            @if($method->card_type !== 'gcash')
                                                • Expires {{ $method->expiry_month }}/{{ $method->expiry_year }}
                                            @elseif(auth()->user()->role === 'seller' && blank($method->payout_account_number))
                                                • Re-add to enable withdrawals
                                            @endif
                                        @else
                                            {{ $method->account_number ?? 'Account' }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center space-x-2">
                                @if($method->is_default)
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded-full">
                                        Default
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('payment-methods.setDefault', $method) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 text-sm text-orange-600 hover:text-orange-800 font-medium">
                                            Set Default
                                        </button>
                                    </form>
                                @endif
                                <button onclick="editPaymentMethod({{ $method->id }})" class="px-3 py-1 text-sm text-blue-600 hover:text-blue-800 font-medium">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('payment-methods.destroy', $method) }}" onsubmit="return confirm('Delete this saved payment method? Only this entry will be removed.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 text-sm text-red-600 hover:text-red-800 font-medium">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-6 sm:py-12">
                        <i class="fas fa-credit-card text-3xl text-gray-300 mb-2 sm:text-5xl sm:mb-4"></i>
                        <h3 class="text-base font-semibold text-gray-800 mb-1 sm:text-lg sm:mb-2">No payment methods yet</h3>
                        <p class="text-sm text-gray-600 mb-3 sm:mb-4">Add your first payment method to make checkout faster.</p>
                    </div>
                @endforelse
            </div>

            <!-- Add Payment Method Button at Bottom -->
            <div class="mt-4 pt-3 border-t border-gray-200 sm:mt-6 sm:pt-4">
                <button onclick="showAddPaymentMethodModal()" class="w-full inline-flex items-center justify-center px-4 py-2 text-sm bg-gradient-to-r from-emerald-600 to-green-600 text-white rounded-lg font-semibold hover:from-emerald-700 hover:to-green-700 transition shadow-md sm:px-6 sm:py-3">
                    <i class="fas fa-plus mr-1.5 sm:mr-2"></i>
                    Add Payment Method
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Include the payment method modal -->
@include('profile.payment-method-modal')
