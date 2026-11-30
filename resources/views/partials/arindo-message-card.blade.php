<section class="mt-3 w-full max-w-sm overflow-hidden rounded-xl border border-emerald-200 bg-white text-slate-700 shadow-sm">
    <div class="bg-emerald-50 px-3 py-2">
        <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-800">Arindo property inquiry</p>
        <h5 class="mt-0.5 break-words text-sm font-semibold text-slate-900">{{ $arindo['name'] ?: 'Arindo property' }}</h5>
    </div>
    @if($arindo['image'])
        <img src="{{ $arindo['image'] }}" alt="{{ $arindo['name'] ?: 'Arindo property' }}" class="max-h-48 w-full object-cover">
    @else
        <div class="flex h-28 items-center justify-center bg-slate-100 text-xs text-slate-500">No property image</div>
    @endif
    @if($arindo['description'])
        <p class="px-3 pt-3 text-xs leading-5">{{ $arindo['description'] }}</p>
    @endif
    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 px-3 py-3 text-[11px]">
        @foreach([
            'Price' => $arindo['price'] !== null ? '₱' . $arindo['price'] : null,
            'Category' => $arindo['category'],
            'Stock' => $arindo['stock'] !== null ? $arindo['stock'] : null,
            'Unit' => $arindo['unit'],
            'Status' => $arindo['status'],
            'Loan amount' => $arindo['loan_amount'] !== null ? '₱' . $arindo['loan_amount'] : null,
            'Term' => $arindo['term_years'] !== null ? $arindo['term_years'] . ' years' : null,
            'Location' => $arindo['location'],
            'Postal code' => $arindo['postal_code'],
            'Map pin' => $arindo['map_location'],
            'Crop/yield details' => $arindo['crop_yield_description'],
            'Expiration' => $arindo['expiration_date'],
            'Verified' => $arindo['verified_at'],
        ] as $label => $value)
            <div class="min-w-0">
                <dt class="font-semibold text-slate-500">{{ $label }}</dt>
                <dd class="break-words">{{ $value !== null && $value !== '' ? $value : 'Not provided' }}</dd>
            </div>
        @endforeach
    </dl>
    @if($arindo['land_photos'])
        <div class="border-t border-slate-100 px-3 py-3">
            <p class="mb-2 text-[11px] font-semibold text-slate-700">Land photos</p>
            <div class="grid grid-cols-2 gap-2">
                @foreach($arindo['land_photos'] as $photo)
                    <a href="{{ $photo }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg">
                        <img src="{{ $photo }}" alt="Arindo land photo" class="h-20 w-full object-cover">
                    </a>
                @endforeach
            </div>
        </div>
    @endif
    @if($arindo['soil_report_url'] || $arindo['legal_document_url'])
        <div class="flex flex-wrap gap-2 border-t border-slate-100 px-3 py-3">
            @if($arindo['soil_report_url'])
                <a href="{{ $arindo['soil_report_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-800">Soil report</a>
            @endif
            @if($arindo['legal_document_url'])
                <a href="{{ $arindo['legal_document_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-800">Legal document</a>
            @endif
        </div>
    @endif
</section>
