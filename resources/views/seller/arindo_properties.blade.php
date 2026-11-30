@extends('layouts.app')

@section('hideHeader')@endsection

@section('content')
<div class="flex min-h-screen w-full flex-col gap-4 p-3 sm:gap-6 sm:p-4 lg:flex-row lg:p-6">
    <aside class="hidden w-64 shrink-0 rounded bg-white p-4 shadow lg:block">
        @include('seller._sidebar')
    </aside>
    <div class="w-full lg:hidden">
        @include('seller._mobile_nav')
    </div>
    <main class="min-w-0 flex-1">
        <div class="mb-4 rounded bg-white p-4 shadow sm:mb-6 sm:p-6">
            <div class="flex flex-col items-stretch justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold sm:text-3xl">My Arindo Properties</h1>
                    <p class="mt-1 text-sm text-gray-600 sm:text-base">Manage your land listings, track verification status, and update property terms.</p>
                </div>
                <a href="{{ route('seller.arindo.properties.create') }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-orange-600 px-5 py-3 text-center font-semibold text-white transition hover:bg-orange-700 sm:w-auto">Add New Arindo Property</a>
            </div>
        </div>

        <div class="mb-4 grid grid-cols-2 gap-3 sm:mb-6 sm:gap-4 lg:grid-cols-4">
            <div class="rounded-xl bg-white p-4 shadow sm:p-5">
                <p class="text-sm text-gray-500">Total Properties</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $summary['total'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow sm:p-5">
                <p class="text-sm text-gray-500">Pending Verification</p>
                <p class="mt-1 text-2xl font-bold text-yellow-600 sm:text-3xl">{{ $summary['pending'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow sm:p-5">
                <p class="text-sm text-gray-500">Active for Arindo</p>
                <p class="mt-1 text-2xl font-bold text-green-600 sm:text-3xl">{{ $summary['active'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow sm:p-5">
                <p class="text-sm text-gray-500">Currently Pawned</p>
                <p class="mt-1 text-2xl font-bold text-red-600 sm:text-3xl">{{ $summary['pawned'] ?? 0 }}</p>
            </div>
        </div>

        <section class="overflow-hidden rounded-xl bg-white shadow">
            <div class="border-b border-gray-200 px-4 py-4 sm:px-6">
                <h2 class="text-lg font-semibold text-gray-900 sm:text-xl">Property Listings</h2>
            </div>
            <div class="space-y-3 p-3 sm:hidden">
                @forelse($properties as $property)
                    <article class="rounded-lg border border-gray-200 p-3">
                        <div class="flex items-start gap-3">
                            <div class="h-16 w-20 shrink-0 overflow-hidden rounded-lg bg-slate-100">
                                <img src="{{ $property->image_url ?? 'https://placehold.co/160x120' }}" alt="{{ $property->name }}" class="h-full w-full object-cover">
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="break-words font-semibold text-gray-900">{{ $property->name }}</p>
                                <p class="break-words text-xs text-gray-500">{{ $property->location ?? 'Location not set' }}</p>
                                @if($property->postal_code)
                                    <p class="mt-1 text-xs font-medium text-gray-700">Postal code: {{ $property->postal_code }}</p>
                                @endif
                                <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold uppercase {{ $property->arindo_status === 'available_for_arindo' ? 'bg-green-100 text-green-800' : ($property->arindo_status === 'pending_verification' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                    {{ str_replace('_', ' ', ucfirst($property->arindo_status)) }}
                                </span>
                            </div>
                        </div>
                        <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 border-t border-gray-100 pt-3 text-sm">
                            <div>
                                <dt class="text-xs text-gray-500">Loan</dt>
                                <dd class="font-medium text-orange-600">₱{{ number_format($property->loan_amount, 2) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Term</dt>
                                <dd>{{ $property->term_years }} yrs</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Expires</dt>
                                <dd>{{ $property->expiration_date ? $property->expiration_date->format('M d, Y') : 'N/A' }}</dd>
                            </div>
                            <div class="flex items-end justify-end">
                                <a href="{{ route('seller.products.edit', $property->id) }}" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Edit</a>
                            </div>
                        </dl>
                    </article>
                @empty
                    <p class="px-2 py-8 text-center text-sm text-gray-500">No Arindo properties yet. Add one to start the verification process.</p>
                @endforelse
            </div>
            <div class="hidden overflow-x-auto sm:block">
                <table class="min-w-[720px] w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-5 py-3">Property</th>
                            <th class="px-5 py-3">Loan</th>
                            <th class="px-5 py-3">Term</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Expires</th>
                            <th class="px-5 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($properties as $property)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-14 w-20 rounded-xl overflow-hidden bg-slate-100">
                                            <img src="{{ $property->image_url ?? 'https://placehold.co/160x120' }}" alt="{{ $property->name }}" class="w-full h-full object-cover">
                                        </div>
                                        <div>
                                            <p class="font-semibold text-gray-900">{{ $property->name }}</p>
                                            <p class="text-xs text-gray-500">{{ $property->location ?? 'Location not set' }}</p>
                                            @if($property->postal_code)
                                                <p class="mt-1 text-xs font-medium text-gray-700">Postal code: {{ $property->postal_code }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-orange-600">₱{{ number_format($property->loan_amount, 2) }}</td>
                                <td class="px-5 py-4">{{ $property->term_years }} yrs</td>
                                <td class="px-5 py-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold uppercase {{ $property->arindo_status === 'available_for_arindo' ? 'bg-green-100 text-green-800' : ($property->arindo_status === 'pending_verification' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                        {{ str_replace('_', ' ', ucfirst($property->arindo_status)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">{{ $property->expiration_date ? $property->expiration_date->format('M d, Y') : 'N/A' }}</td>
                                <td class="px-5 py-4 space-x-2">
                                    <a href="{{ route('seller.products.edit', $property->id) }}" class="px-3 py-1 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-gray-500">No Arindo properties yet. Add one to start the verification process.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </section>
        </main>
    </div>
</div>
@endsection
