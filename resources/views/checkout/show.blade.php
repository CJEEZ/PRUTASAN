@extends('layouts.app')

@section('content')
<div class="py-6 sm:py-8 lg:py-12">
    <h1 class="mb-4 text-2xl font-bold text-gray-800 sm:text-3xl">Checkout</h1>
    <form action="{{ route('checkout.process') }}" method="POST" class="mx-auto max-w-2xl space-y-6 rounded-lg bg-white p-4 shadow sm:p-6 lg:p-8">
        @csrf

        <!-- Shipping Information -->
        <fieldset class="space-y-4">
            <legend class="text-lg font-semibold text-gray-800">Contact and fulfillment</legend>
            <input type="hidden" name="shipping_method" value="{{ \App\Models\Order::SHIPPING_METHOD_IN_HOUSE_RIDER }}" data-shipping-fee="{{ number_format($shippingFee, 2, '.', '') }}">

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Full Name *</label>
                <input type="text" name="name" value="{{ old('name', $defaultAddress->recipient_name ?? $user->name ?? '') }}" required class="min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Phone Number *</label>
                <input type="tel" name="phone" value="{{ old('phone', $defaultAddress->phone_number ?? $user->phone_number ?? '') }}" required inputmode="tel" autocomplete="tel" pattern="(?:\+?63|0)9(?:[\s-]?[0-9]){9}" class="min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="09XXXXXXXXX or +639XXXXXXXXX" aria-describedby="phoneHelp">
                <p id="phoneHelp" class="mt-1 text-xs text-gray-500">Enter a Philippine mobile number. You can optionally receive order updates by SMS below.</p>
            </div>

            @if(filled(config('services.iprog_sms.api_token')))
                <p class="rounded-lg border border-emerald-100 bg-emerald-50/60 p-3 text-xs leading-5 text-gray-700">Order confirmations, payment changes, and status or delivery updates will be sent by SMS to the phone number above.</p>
            @else
                <p class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs text-gray-600">SMS updates are temporarily unavailable. The phone number will still be used for delivery coordination.</p>
            @endif

            <div id="delivery-address-fields" class="space-y-4">
                <div class="rounded-lg border border-emerald-100 bg-emerald-50 p-3 text-sm text-emerald-900">
                    Delivery is currently available only within Oriental Mindoro.
                    <input type="hidden" name="province" value="Oriental Mindoro">
                </div>

                <div>
                    <label for="postal_code" class="mb-1 block text-sm font-medium text-gray-700">Postal Code *</label>
                    <select name="postal_code" id="postal_code" required class="min-h-[40px] w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="">Choose a postal code</option>
                        @foreach($municipalities as $municipality)
                            <option value="{{ $municipality['postal_code'] }}" @selected((string) old('postal_code', $defaultAddress->postal_code ?? '') === (string) $municipality['postal_code'])>
                                {{ $municipality['postal_code'] }} — {{ $municipality['name'] }}
                            </option>
                        @endforeach
                    </select>
                    @error('postal_code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="city" class="mb-1 block text-sm font-medium text-gray-700">Municipality / City *</label>
                    <input type="text" name="city" id="city" value="{{ old('city', $defaultAddress->city ?? '') }}" readonly disabled autocomplete="address-level2" class="min-h-[40px] w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="Automatically filled from postal code">
                    <p id="municipalityStatus" class="mt-1 min-h-5 text-xs text-gray-600" aria-live="polite">Choose a postal code to fill the municipality.</p>
                    @error('city')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="barangay" class="mb-1 block text-sm font-medium text-gray-700">Barangay *</label>
                    <select name="barangay" id="barangay" disabled class="min-h-[40px] w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="">Choose a municipality first</option>
                    </select>
                    <p id="barangayStatus" class="mt-1 min-h-5 text-xs text-gray-600" aria-live="polite"></p>
                    @error('barangay')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="address" class="mb-1 block text-sm font-medium text-gray-700">Street / Sitio / Purok *</label>
                    <input type="text" name="address" id="address" value="{{ old('address', $defaultAddress->street_address ?? '') }}" autocomplete="street-address" class="min-h-[40px] w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="House/lot number, street, sitio, or purok">
                    @error('address')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <!-- Payment Method -->
        <fieldset class="space-y-3">
            <legend class="text-lg font-semibold text-gray-800">Payment Method *</legend>
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-300 p-3 transition hover:bg-gray-50 has-[:checked]:border-orange-500 has-[:checked]:bg-orange-50">
                <input type="radio" name="payment_method" value="cod" {{ old('payment_method') === 'cod' || !old('payment_method') ? 'checked' : '' }} required class="">
                <img src="https://png.pngtree.com/png-vector/20210527/ourlarge/pngtree-cash-on-delivery-truck-icon-png-image_3373084.jpg" alt="COD" class="w-10 h-10 object-contain rounded">
                <div>
                    <div class="font-semibold text-gray-900">Cash on Delivery (COD)</div>
                    <div id="cod-payment-description" class="text-sm text-gray-600">Pay when your order arrives</div>
                </div>
            </label>
            <label class="flex {{ $paymongoConfigured ? 'cursor-pointer hover:bg-gray-50' : 'cursor-not-allowed opacity-60' }} items-center gap-3 rounded-lg border border-gray-300 p-3 transition has-[:checked]:border-orange-500 has-[:checked]:bg-orange-50">
                <input type="radio" name="payment_method" value="qrph" {{ old('payment_method') === 'qrph' ? 'checked' : '' }} {{ !$paymongoConfigured ? 'disabled' : '' }} required class="">
                <span aria-hidden="true" class="flex h-10 w-14 items-center justify-center rounded bg-white text-xs font-bold text-gray-800 shadow-sm">QR Ph</span>
                <div>
                    <div class="font-semibold text-gray-900">QR Ph Payment</div>
                    <div class="text-sm text-gray-600">
                        @if($paymongoConfigured)
                            Pay securely with a QR code from PayMongo checkout.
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
                    <span id="checkout-shipping-label">Shipping:</span><span id="checkout-shipping-amount">₱{{ number_format($shipping, 2) }}</span>
                </div>
                <div class="flex justify-between text-gray-600">
                    <span>Tax included ({{ number_format($taxRate, 2) }}%):</span>
                    <span id="checkout-tax-amount">₱{{ number_format($taxAmount, 2) }}</span>
                </div>
                <p class="text-xs text-gray-500">
                    Tax is included in product prices{{ $taxShipping ? ' and shipping' : '' }}; it is not added on top.
                </p>
                <div class="flex justify-between border-t border-gray-200 pt-2 font-bold text-lg">
                    <span>Total Amount:</span>
                    <span id="checkout-total-amount">₱{{ number_format($total, 2) }}</span>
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
        const postalField = document.querySelector('[name="postal_code"]');
        const barangayField = document.getElementById('barangay');
        const cityField = document.querySelector('[name="city"]');
        const municipalityStatus = document.getElementById('municipalityStatus');
        const barangayStatus = document.getElementById('barangayStatus');
        const provinceField = document.querySelector('[name="province"]');
        const deliveryAddressField = document.getElementById('address');
        const shippingAmountField = document.getElementById('checkout-shipping-amount');
        const shippingLabelField = document.getElementById('checkout-shipping-label');
        const taxAmountField = document.getElementById('checkout-tax-amount');
        const totalAmountField = document.getElementById('checkout-total-amount');
        const orderSubtotal = Number(@json($subtotal));
        const itemTaxAmount = Number(@json($itemsTaxAmount));
        const checkoutTaxRate = Number(@json($taxRate));
        const shippingIsTaxable = @json($taxShipping);
        const shippingMethodField = document.querySelector('input[name="shipping_method"]');
        const barangaysEndpoint = '{{ route("api.locations.oriental-mindoro.municipalities.barangays", ["municipalityCode" => "__CODE__"]) }}';
        const initialCity = @json(old('city', $defaultAddress->city ?? ''));
        const initialPostalCode = @json(old('postal_code', $defaultAddress->postal_code ?? ''));
        const initialBarangay = @json(old('barangay', $defaultAddress->barangay ?? ''));
        const municipalities = @json($municipalities);
        let barangayOptionsLoaded = false;
        let barangayRequest = null;

        function updateCheckoutTotals() {
            const shipping = Number(shippingMethodField.dataset.shippingFee);
            const shippingTax = shippingIsTaxable && checkoutTaxRate > 0
                ? Math.round(Math.round(shipping * 100) * checkoutTaxRate / (100 + checkoutTaxRate)) / 100
                : 0;

            postalField.required = true;
            postalField.disabled = false;
            cityField.required = true;
            cityField.disabled = !postalField.value;
            barangayField.required = true;
            barangayField.disabled = !barangayOptionsLoaded;
            deliveryAddressField.required = true;
            deliveryAddressField.disabled = false;

            shippingLabelField.textContent = 'Shipping:';
            shippingAmountField.textContent = '₱' + shipping.toFixed(2);
            taxAmountField.textContent = '₱' + (itemTaxAmount + shippingTax).toFixed(2);
            totalAmountField.textContent = '₱' + (orderSubtotal + shipping).toFixed(2);
        }

        async function loadBarangays(municipality, selectedBarangay) {
            if (barangayRequest) barangayRequest.abort();
            barangayRequest = new AbortController();
            const request = barangayRequest;
            barangayOptionsLoaded = false;
            barangayField.disabled = true;
            barangayField.replaceChildren(new Option('Loading barangays...', ''));
            barangayStatus.textContent = 'Loading barangays...';

            try {
                const url = barangaysEndpoint.replace('__CODE__', encodeURIComponent(municipality.code));
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    signal: request.signal,
                });
                if (!response.ok) throw new Error('Barangay lookup failed.');

                const data = await response.json();
                if (!Array.isArray(data.barangays)) throw new Error('Barangay list response is invalid.');
                if (request !== barangayRequest) return;

                barangayField.replaceChildren(new Option('Choose a barangay', ''));
                data.barangays.forEach(function (barangay) {
                    barangayField.add(new Option(barangay, barangay));
                });
                barangayOptionsLoaded = true;

                const selected = data.barangays.find(function (barangay) {
                    return barangay.toLowerCase() === String(selectedBarangay || '').trim().toLowerCase();
                });
                if (selected) barangayField.value = selected;
                barangayStatus.textContent = 'Choose the barangay for ' + municipality.name + '.';
                updateCheckoutTotals();
            } catch (error) {
                if (error.name === 'AbortError' || request !== barangayRequest) return;
                barangayOptionsLoaded = false;
                barangayStatus.textContent = 'Barangays could not be loaded. Please try selecting the municipality again.';
                barangayField.replaceChildren(new Option('Barangay list unavailable', ''));
                updateCheckoutTotals();
            }
        }

        function selectMunicipality(municipality, selectedBarangay) {
            if (!municipality) {
                if (barangayRequest) {
                    barangayRequest.abort();
                    barangayRequest = null;
                }
                postalField.value = '';
                cityField.value = '';
                cityField.disabled = true;
                barangayOptionsLoaded = false;
                barangayField.disabled = true;
                barangayField.replaceChildren(new Option('Choose a municipality first', ''));
                barangayStatus.textContent = '';
                updateCheckoutTotals();
                return;
            }

            postalField.value = municipality.postal_code;
            cityField.value = municipality.name;
            provinceField.value = 'Oriental Mindoro';
            municipalityStatus.textContent = 'Delivery province: Oriental Mindoro.';
            updateCheckoutTotals();
            loadBarangays(municipality, selectedBarangay);
        }

        provinceField.value = 'Oriental Mindoro';
        const initialMunicipality = municipalities.find(function (municipality) {
            return municipality.name.toLowerCase() === String(initialCity).trim().toLowerCase();
        }) || municipalities.find(function (municipality) {
            return municipality.postal_code === String(initialPostalCode);
        });

        if (initialMunicipality) {
            selectMunicipality(initialMunicipality, initialBarangay);
        } else {
            municipalityStatus.textContent = 'Choose your Oriental Mindoro postal code and municipality.';
        }

        postalField.addEventListener('change', function () {
            const municipality = municipalities.find(function (candidate) {
                return candidate.postal_code === postalField.value;
            });
            selectMunicipality(municipality, '');
        });
        updateCheckoutTotals();
    </script>
@endpush
@endsection
