@extends('layouts.app')

@section('content')
<div class="py-6 sm:py-8 lg:py-12">
    <h1 class="mb-4 text-2xl font-bold text-gray-800 sm:text-3xl">Checkout</h1>
    <form action="{{ route('checkout.process') }}" method="POST" class="mx-auto max-w-2xl space-y-6 rounded-lg bg-white p-4 shadow sm:p-6 lg:p-8">
        @csrf

        <!-- Shipping Information -->
        <fieldset class="space-y-4">
            <legend class="text-lg font-semibold text-gray-800">Shipping Information</legend>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Full Name *</label>
                <input type="text" name="name" value="{{ old('name', $defaultAddress->recipient_name ?? $user->name ?? '') }}" required class="min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Phone Number *</label>
                <input type="text" name="phone" value="{{ old('phone', $defaultAddress->phone_number ?? $user->phone_number ?? '') }}" required class="min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="09XXXXXXXXX">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Street Address *</label>
                <input type="text" name="address" value="{{ old('address', $defaultAddress->street_address ?? '') }}" required autocomplete="street-address" aria-autocomplete="list" aria-controls="addressSuggestions" class="address-autocomplete min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="House/Unit No., Building, Street Name">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Postal Code *</label>
                <input type="text" name="postal_code" value="{{ old('postal_code', $defaultAddress->postal_code ?? '') }}" required maxlength="4" pattern="[0-9]{4}" inputmode="numeric" autocomplete="postal-code" class="min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="e.g. 5205">
                <p id="postalCodeStatus" class="mt-1 min-h-5 text-xs text-gray-600" aria-live="polite">Enter a 4-digit Philippine postal code.</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Barangay *</label>
                <input type="text" name="barangay" value="{{ old('barangay', $defaultAddress->barangay ?? '') }}" required autocomplete="address-level3" class="location-auto-fill min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="Filled from postal code">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">City/Municipality *</label>
                    <input type="text" name="city" value="{{ old('city', $defaultAddress->city ?? '') }}" required autocomplete="address-level2" class="location-auto-fill min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="Filled from postal code">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Province *</label>
                    <input type="text" name="province" value="{{ old('province', $defaultAddress->province ?? '') }}" required autocomplete="address-level1" class="location-auto-fill min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="Filled from postal code">
                </div>
            </div>

            <div id="addressSuggestions" role="listbox" aria-label="Address suggestions" class="hidden overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm"></div>
            <p id="addressSuggestionStatus" class="min-h-5 text-sm text-gray-600" aria-live="polite"></p>
            <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
            <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
            <p class="text-xs text-gray-500">Enter a city/municipality or delivery address, then choose a matching suggestion to fill the address and map location.</p>
        </fieldset>

        <!-- Payment Method -->
        <fieldset class="space-y-3">
            <legend class="text-lg font-semibold text-gray-800">Payment Method *</legend>
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-300 p-3 transition hover:bg-gray-50 has-[:checked]:border-orange-500 has-[:checked]:bg-orange-50">
                <input type="radio" name="payment_method" value="cod" {{ old('payment_method') === 'cod' || !old('payment_method') ? 'checked' : '' }} required class="">
                <img src="https://png.pngtree.com/png-vector/20210527/ourlarge/pngtree-cash-on-delivery-truck-icon-png-image_3373084.jpg" alt="COD" class="w-10 h-10 object-contain rounded">
                <div>
                    <div class="font-semibold text-gray-900">Cash on Delivery (COD)</div>
                    <div class="text-sm text-gray-600">Pay when your order arrives</div>
                </div>
            </label>
            <label class="flex {{ $paymongoConfigured ? 'cursor-pointer hover:bg-gray-50' : 'cursor-not-allowed opacity-60' }} items-center gap-3 rounded-lg border border-gray-300 p-3 transition has-[:checked]:border-orange-500 has-[:checked]:bg-orange-50">
                <input type="radio" name="payment_method" value="gcash" {{ old('payment_method') === 'gcash' ? 'checked' : '' }} {{ !$paymongoConfigured ? 'disabled' : '' }} required class="">
                <img src="https://www.thefastmode.com/media/k2/items/src/03160998318f697230a7e611fb0fa87d.jpg?t=20200629_013741" alt="GCash" class="h-10 w-14 object-contain rounded bg-white p-1 shadow-sm">
                <div>
                    <div class="font-semibold text-gray-900">GCash QR Payment</div>
                    <div class="text-sm text-gray-600">
                        @if($paymongoConfigured)
                            Pay securely through PayMongo checkout, where the GCash QR and payment instructions will be displayed.
                        @else
                            Temporarily unavailable because online payment is not configured.
                        @endif
                    </div>
                </div>
            </label>
        </fieldset>

        <!-- Order Summary -->
        <div class="space-y-3 rounded-lg border border-gray-200 bg-gray-50 p-4 sm:p-6">
            <h2 class="font-semibold text-gray-800">Order Summary</h2>
            <ul class="space-y-2 border-b border-gray-200 pb-3 text-sm">
                @foreach($cartItems as $item)
                    <li class="flex justify-between">
                        <span>{{ $item->product->name }} (x{{ $item->quantity }})</span>
                        <span>₱{{ number_format($item->subtotal, 2) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span>Subtotal:</span><span>₱{{ number_format($subtotal, 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Shipping:</span><span>₱{{ number_format($shipping, 2) }}</span>
                </div>
                <div class="flex justify-between border-t border-gray-200 pt-2 font-bold text-lg">
                    <span>Total Amount:</span>
                    <span>₱{{ number_format($total, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col gap-3 sm:flex-row sm:justify-between">
            <a href="{{ route('checkout.cancel') }}" class="min-h-[44px] rounded-lg border border-gray-300 bg-white px-6 py-2 text-center font-semibold text-gray-700 transition hover:bg-gray-100 sm:order-2">
                Cancel
            </a>
            <button type="submit" class="min-h-[44px] rounded-lg bg-orange-600 px-6 py-2 font-semibold text-white shadow-lg transition hover:bg-orange-700 sm:order-3">
                Place Order
            </button>
        </div>
    </form>
</div>

@push('scripts')
    <script>
        const addressFields = Array.from(document.querySelectorAll('.address-autocomplete'));
        const suggestionsList = document.getElementById('addressSuggestions');
        const suggestionStatus = document.getElementById('addressSuggestionStatus');
        const latitudeField = document.getElementById('latitude');
        const longitudeField = document.getElementById('longitude');
        let suggestionTimer = null;
        let suggestionRequest = null;
        let suggestionRequestId = 0;
        let postalRequest = null;
        const postalField = document.querySelector('[name="postal_code"]');
        const postalStatus = document.getElementById('postalCodeStatus');
        const barangayField = document.querySelector('[name="barangay"]');
        const cityField = document.querySelector('[name="city"]');
        const provinceField = document.querySelector('[name="province"]');

        function applyPostalLocation(location) {
            barangayField.value = location.barangay || '';
            cityField.value = location.city || '';
            provinceField.value = location.province || '';
            latitudeField.value = location.latitude || '';
            longitudeField.value = location.longitude || '';
        }

        function lookupPostalCode() {
            const postalCode = postalField.value.trim();
            if (!/^\d{4}$/.test(postalCode)) {
                if (postalRequest) postalRequest.abort();
                postalStatus.textContent = 'Enter a 4-digit Philippine postal code.';
                return;
            }

            if (postalRequest) postalRequest.abort();
            postalRequest = new AbortController();
            postalStatus.textContent = 'Looking up location...';

            fetch('{{ route("checkout.postal-code") }}?postal_code=' + encodeURIComponent(postalCode), {
                headers: { 'Accept': 'application/json' },
                signal: postalRequest.signal,
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('Postal code lookup failed.');
                    return response.json();
                })
                .then(function (data) {
                    const locations = data.locations || [];
                    if (!locations.length) {
                        postalStatus.textContent = 'Postal code not found. Please check it and try again.';
                        return;
                    }

                    const uniqueLocations = locations.filter(function (location, index) {
                        return locations.findIndex(function (candidate) {
                            return candidate.barangay === location.barangay && candidate.city === location.city && candidate.province === location.province;
                        }) === index;
                    });
                    applyPostalLocation(uniqueLocations[0]);
                    postalStatus.textContent = uniqueLocations.length > 1
                        ? 'Location found. Choose your barangay below if needed.'
                        : 'Location filled automatically.';

                    if (uniqueLocations.length > 1 && !uniqueLocations[0].barangay) {
                        barangayField.readOnly = false;
                    } else if (uniqueLocations.length > 1) {
                        const choices = uniqueLocations.map(function (location) { return location.barangay || ''; }).filter(Boolean);
                        const customChoice = window.prompt('This postal code covers several barangays. Enter your barangay: ' + choices.join(', '));
                        if (customChoice) {
                            const match = uniqueLocations.find(function (location) { return (location.barangay || '').toLowerCase() === customChoice.trim().toLowerCase(); });
                            applyPostalLocation(match || uniqueLocations[0]);
                            if (match) barangayField.value = match.barangay;
                        }
                    }
                })
                .catch(function (error) {
                    if (error.name !== 'AbortError') {
                        postalStatus.textContent = 'Location lookup is unavailable. Please enter the address manually if needed.';
                    }
                });
        }

        postalField.addEventListener('input', function () {
            postalField.value = postalField.value.replace(/[^0-9]/g, '').slice(0, 4);
            barangayField.value = '';
            cityField.value = '';
            provinceField.value = '';
            latitudeField.value = '';
            longitudeField.value = '';
            window.clearTimeout(suggestionTimer);
            suggestionTimer = window.setTimeout(lookupPostalCode, 500);
        });

        function currentAddressQuery(activeField) {
            const fieldsByInput = {
                address: ['address', 'barangay', 'city', 'province', 'postal_code'],
                barangay: ['barangay', 'city', 'province'],
                city: ['city'],
                province: ['province'],
                postal_code: ['postal_code', 'city', 'province'],
            };
            const parts = fieldsByInput[activeField]
                .map(function (name) {
                    return document.querySelector('[name="' + name + '"]').value.trim();
                })
                .filter(Boolean);
            const uniqueParts = parts.filter(function (part, index) {
                return parts.findIndex(function (candidate) {
                    return candidate.toLowerCase() === part.toLowerCase();
                }) === index;
            });

            return uniqueParts.concat('Philippines').join(', ');
        }

        function closeAddressSuggestions() {
            if (suggestionRequest) {
                suggestionRequest.abort();
                suggestionRequest = null;
            }
            suggestionRequestId++;
            suggestionsList.classList.add('hidden');
            suggestionsList.replaceChildren();
        }

        function selectAddressSuggestion(suggestion) {
            window.clearTimeout(suggestionTimer);
            const fieldValues = {
                address: suggestion.street_address,
                barangay: suggestion.barangay,
                city: suggestion.city,
                province: suggestion.province,
                postal_code: suggestion.postal_code,
            };

            Object.entries(fieldValues).forEach(function ([name, value]) {
                if (value) {
                    document.querySelector('[name="' + name + '"]').value = value;
                }
            });

            latitudeField.value = suggestion.latitude;
            longitudeField.value = suggestion.longitude;
            suggestionStatus.textContent = 'Address selected. The map location is ready.';
            closeAddressSuggestions();
        }

        function renderAddressSuggestions(suggestions) {
            suggestionsList.replaceChildren();

            suggestions.forEach(function (suggestion) {
                const button = document.createElement('button');
                button.type = 'button';
                button.setAttribute('role', 'option');
                button.className = 'block w-full border-b border-gray-100 px-4 py-3 text-left text-sm text-gray-800 last:border-0 hover:bg-emerald-50 focus:bg-emerald-50 focus:outline-none';
                button.textContent = suggestion.display_name;
                button.addEventListener('click', function () {
                    selectAddressSuggestion(suggestion);
                });
                suggestionsList.appendChild(button);
            });

            suggestionsList.classList.toggle('hidden', suggestions.length === 0);
            suggestionStatus.textContent = suggestions.length
                ? 'Choose a matching address to fill the delivery details.'
                : 'No matching address found. You can still enter the address manually.';
        }

        function requestAddressSuggestions(activeField) {
            const query = currentAddressQuery(activeField);
            if (query.replace(/,\s*Philippines$/, '').trim().length < 3) {
                closeAddressSuggestions();
                suggestionStatus.textContent = 'Enter at least 3 characters to find an address.';
                return;
            }

            if (suggestionRequest) {
                suggestionRequest.abort();
            }

            suggestionRequest = new AbortController();
            const requestId = ++suggestionRequestId;
            suggestionStatus.textContent = 'Searching Philippine addresses...';
            fetch('{{ route("checkout.address-suggestions") }}?q=' + encodeURIComponent(query), {
                headers: { 'Accept': 'application/json' },
                signal: suggestionRequest.signal,
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Address search failed.');
                    }
                    return response.json();
                })
                .then(function (data) {
                    if (requestId !== suggestionRequestId) {
                        return;
                    }
                    renderAddressSuggestions(data.suggestions || []);
                })
                .catch(function (error) {
                    if (error.name !== 'AbortError' && requestId === suggestionRequestId) {
                        suggestionStatus.textContent = 'Address lookup is temporarily unavailable. You can still enter the address manually.';
                    }
                });
        }

        addressFields.forEach(function (field) {
            field.addEventListener('input', function () {
                latitudeField.value = '';
                longitudeField.value = '';
                closeAddressSuggestions();
                window.clearTimeout(suggestionTimer);
                suggestionTimer = window.setTimeout(function () {
                    requestAddressSuggestions(field.name);
                }, 1000);
            });

            field.addEventListener('focus', function () {
                if (field.value.trim().length >= 3) {
                    window.clearTimeout(suggestionTimer);
                    suggestionTimer = window.setTimeout(function () {
                        requestAddressSuggestions(field.name);
                    }, 300);
                }
            });
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('.address-autocomplete') && !event.target.closest('#addressSuggestions')) {
                closeAddressSuggestions();
            }
        });

        if (postalField.value.trim()) {
            lookupPostalCode();
        }
    </script>
@endpush
@endsection
