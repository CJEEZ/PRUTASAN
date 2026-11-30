@extends('layouts.admin')

@section('page_title', 'System Settings')
@section('page_subtitle', 'Configure and manage system-wide settings')

@section('content')
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <!-- Settings Form -->
    <div class="lg:col-span-2">
        <div class="stat-card p-3">
            <h3 class="text-base font-semibold text-gray-900 mb-3">General Settings</h3>

            <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
                @csrf
                @method('POST')

                <!-- Commission Rate -->
                <div>
                    <label class="block text-sm text-gray-700 font-semibold mb-1">Seller Commission Rate (%)</label>
                    <input type="number" name="seller_commission" step="0.01" min="0" max="100"
                           value="{{ old('seller_commission', number_format($settings['seller_commission'], 2, '.', '')) }}"
                              class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    @error('seller_commission')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Applied to each product line subtotal (unit price × quantity, such as kilograms or pieces); shipping is excluded. The saved rate is locked to new orders, so earlier orders keep their original commission.</p>
                </div>

                <div>
                    <label class="block text-sm text-gray-700 font-semibold mb-1" for="rider_commission_rate_percent">Rider Commission Rate (%)</label>
                    <input id="rider_commission_rate_percent" type="number" name="rider_commission_rate_percent" step="0.01" min="0" max="100"
                           value="{{ old('rider_commission_rate_percent', number_format($settings['rider_commission_rate_percent'], 2, '.', '')) }}"
                           class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    @error('rider_commission_rate_percent')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Applied to the merchandise subtotal (each item price × quantity, including kg-based quantities). Shipping is charged separately and excluded. The rate and subtotal are locked when the rider first shares a location.</p>
                </div>

                <div>
                    <label class="block text-sm text-gray-700 font-semibold mb-1" for="customer_tax_rate">Customer Tax Rate (%)</label>
                    <input id="customer_tax_rate" type="number" name="customer_tax_rate" step="0.01" min="0" max="100"
                           value="{{ old('customer_tax_rate', number_format($settings['customer_tax_rate'], 2, '.', '')) }}"
                           class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    @error('customer_tax_rate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Tax is included in product prices, shown separately at checkout, and saved with new orders. It does not increase the displayed total.</p>
                </div>

                <div>
                    <input type="hidden" name="tax_shipping" value="0">
                    <label class="flex items-center gap-2 text-sm text-gray-700 font-semibold">
                        <input type="checkbox" name="tax_shipping" value="1" @checked(old('tax_shipping', $settings['tax_shipping']))
                               class="w-3.5 h-3.5 text-green-600 border-gray-300 rounded">
                        Apply tax to shipping (tax included in the shipping charge)
                    </label>
                    @error('tax_shipping')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm text-gray-700 font-semibold mb-1" for="shipping_fee">Shipping Fee (PHP per order)</label>
                    <input id="shipping_fee" type="number" name="shipping_fee" step="0.01" min="0" max="100000"
                           value="{{ old('shipping_fee', number_format($settings['shipping_fee'], 2, '.', '')) }}"
                           class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    @error('shipping_fee')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">A fixed delivery fee charged once per order. Changes apply to new orders; existing orders keep their saved fee.</p>
                </div>

                <!-- Site Name -->
                <div>
                    <label class="block text-sm text-gray-700 font-semibold mb-1">Site Name</label>
                    <input type="text" name="site_name" value="{{ $settings['site_name'] }}"
                           class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <!-- Site URL -->
                <div>
                    <label class="block text-sm text-gray-700 font-semibold mb-1">Site URL</label>
                    <input type="url" name="site_url" value="{{ $settings['site_url'] }}"
                           class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <!-- Maintenance Mode -->
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="maintenance_mode" id="maintenance_mode" value="1"
                           @if($settings['maintenance_mode']) checked @endif
                              class="w-3.5 h-3.5 text-green-600 border-gray-300 rounded">
                          <label for="maintenance_mode" class="text-sm text-gray-700 font-semibold">Enable Maintenance Mode</label>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit" class="px-4 py-2 text-sm bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-semibold">
                        <i class="fas fa-save mr-2"></i>Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Info Panel -->
    <div>
        <!-- System Info -->
        <div class="stat-card p-3 mb-4">
            <h3 class="text-base font-semibold text-gray-900 mb-3">System Information</h3>
            <div class="space-y-2 text-xs">
                <div>
                    <p class="text-gray-500">Laravel Version</p>
                    <p class="font-semibold text-gray-900">{{ app()->version() }}</p>
                </div>
                <div>
                    <p class="text-gray-500">PHP Version</p>
                    <p class="font-semibold text-gray-900">{{ phpversion() }}</p>
                </div>
                <div>
                    <p class="text-gray-500">Environment</p>
                    <p class="font-semibold text-gray-900">{{ config('app.env') }}</p>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="stat-card p-3">
            <h3 class="text-base font-semibold text-gray-900 mb-3">Actions</h3>
            <div class="space-y-2">
                <form method="POST" action="{{ route('admin.settings.clear-cache') }}">
                    @csrf
                    <button type="submit" class="w-full px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition text-xs font-semibold text-left">
                        <i class="fas fa-refresh mr-2"></i>Clear Cache
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.settings.optimize-database') }}">
                    @csrf
                    <button type="submit" class="w-full px-3 py-1.5 bg-purple-100 text-purple-700 rounded-lg hover:bg-purple-200 transition text-xs font-semibold text-left">
                        <i class="fas fa-database mr-2"></i>Optimize Database
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.settings.export-database') }}">
                    @csrf
                    <button type="submit" class="w-full px-3 py-1.5 bg-yellow-100 text-yellow-700 rounded-lg hover:bg-yellow-200 transition text-xs font-semibold text-left">
                        <i class="fas fa-download mr-2"></i>Export Database
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
