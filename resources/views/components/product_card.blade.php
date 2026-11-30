@if($product->is_arindo)
    @php
        $propertyImage = $product->image_url ?: 'https://placehold.co/900x600/14532d/ffffff?text=' . urlencode($product->name);
        $messageSellerUrl = route('profile.notifications', ['recipient_id' => $product->seller_id, 'product_id' => $product->id]);
    @endphp
    <article class="col-span-full flex min-h-52 overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm transition-shadow hover:shadow-lg sm:min-h-64">
        <a href="{{ route('products.show', $product) }}" class="group relative w-[38%] shrink-0 overflow-hidden bg-emerald-900 sm:w-2/5">
            <img src="{{ $propertyImage }}"
                 alt="{{ $product->name }}"
                 onerror="this.onerror=null;this.src='https://placehold.co/900x600/14532d/ffffff?text=Property+Image';"
                 class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
            <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/85 via-emerald-950/10 to-transparent"></div>
            <span class="absolute left-2 top-2 rounded-full bg-amber-400 px-2 py-1 text-[9px] font-bold uppercase tracking-wide text-emerald-950 shadow sm:left-4 sm:top-4 sm:text-xs">Arindo Property</span>
            <span class="absolute bottom-2 left-2 right-2 text-sm font-extrabold text-white sm:bottom-4 sm:left-4 sm:right-4 sm:text-xl">₱{{ number_format($product->price, 2) }}</span>
        </a>

        <div class="flex min-w-0 flex-1 flex-col justify-center p-3 sm:p-5 md:p-6">
            <p class="text-[9px] font-semibold uppercase tracking-[0.18em] text-emerald-700 sm:text-xs">Property listing</p>
            <a href="{{ route('products.show', $product) }}" class="mt-1 text-sm font-bold leading-tight text-slate-900 hover:text-emerald-700 sm:text-xl">
                {{ $product->name }}
            </a>
            @if($product->location)
                <p class="mt-1 flex items-start gap-1.5 text-[10px] leading-4 text-slate-600 sm:mt-2 sm:text-sm">
                    <i class="fas fa-map-marker-alt mt-0.5 shrink-0 text-emerald-700"></i>
                    <span class="line-clamp-2">{{ $product->location }}@if($product->postal_code), {{ $product->postal_code }}@endif</span>
                </p>
            @endif
            @if($product->description)
                <p class="mt-2 hidden line-clamp-2 text-sm leading-5 text-slate-600 sm:block">{{ $product->description }}</p>
            @endif

            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-[9px] text-slate-600 sm:mt-3 sm:gap-x-5 sm:text-xs">
                @if($product->loan_amount)
                    <span><strong class="text-slate-800">Loan:</strong> ₱{{ number_format($product->loan_amount, 2) }}</span>
                @endif
                @if($product->term_years)
                    <span><strong class="text-slate-800">Term:</strong> {{ $product->term_years }} years</span>
                @endif
            </div>

            <a href="{{ $messageSellerUrl }}" class="mt-3 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 sm:mt-4 sm:w-auto sm:self-start sm:px-5 sm:text-sm">
                <i class="fas fa-comment-dots" aria-hidden="true"></i>
                <span>Message seller</span>
            </a>
        </div>
    </article>
@else
<div class="flex h-full flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl">
    <a href="{{ route('products.show', $product) }}" class="group block flex-1">
        <div class="relative aspect-[5/3] overflow-hidden sm:h-32 sm:aspect-auto md:h-36 lg:h-40">
            <img src="{{ $product->image_url ?? 'https://placehold.co/600x400/FF7F00/ffffff?text=' . urlencode($product->name) }}"
                 alt="{{ $product->name }}"
                 onerror="this.onerror=null;this.src='https://placehold.co/600x400/FF7F00/ffffff?text=Image+Unavailable';"
                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">

            <!-- Top Left Status Badge (In Season / All Year) -->
            <span class="absolute top-2 left-2 bg-green-600 text-white text-xs font-semibold px-2 py-0.5 rounded-md shadow-md">
                 {{ (isset($product->is_seasonal) && $product->is_seasonal) ? 'In Season' : 'All Year' }}
            </span>

            <!-- Top Right Discount Badge (Mock) -->
            <span class="absolute top-2 right-2 bg-red-600 text-white text-xs font-bold px-2 py-0.5 rounded-md shadow-md">
                 -18%
            </span>
        </div>
        <div class="flex flex-1 flex-col p-1 sm:p-3">
            <h3 class="product-card-title line-clamp-2 text-[10px] font-semibold text-gray-800 sm:text-sm">
                {{ $product->name }} ({{ $product->unit ?? '1kg' }})
            </h3>
            @if($product->seller && $product->seller->shop_name)
                <p class="mt-1 truncate text-[9px] font-medium text-orange-700 sm:text-xs">
                    <i class="fas fa-store mr-1"></i>{{ $product->seller->shop_name }}
                </p>
            @endif

            <!-- Rating and sales count -->
            <div class="mt-0.5 flex min-w-0 items-center text-[9px] text-gray-500 sm:mt-1 sm:text-xs">
                <span class="flex flex-row text-amber-400" dir="ltr" aria-label="{{ number_format($product->average_rating ?? 0, 1) }} out of 5 stars">
                    @for($star = 1; $star <= 5; $star++){!! $star <= round($product->average_rating ?? 0) ? '&#9733;' : '&#9734;' !!}@endfor
                </span>
                <span class="ml-1 mr-1 font-bold sm:mr-2">{{ number_format($product->average_rating ?? 0, 1) }}</span>
                <span class="text-gray-400">|</span>
                <span class="ml-1 truncate sm:ml-2">{{ number_format($product->sold_quantity ?? 0, 0) }} sold</span>
            </div>

            <!-- Price -->
            <div class="mt-0.5 flex flex-wrap items-center gap-0.5 sm:mt-1 sm:gap-1">
                <span class="text-sm font-extrabold text-emerald-600 sm:text-lg">
                    ₱{{ number_format($product->price, 2) }}
                </span>
                <!-- Mock Old Price -->
                <span class="text-[9px] font-light text-gray-400 line-through sm:text-xs">
                    ₱{{ number_format($product->price * 1.25, 2) }}
                </span>
            </div>

            <!-- Stock Info -->
            <div class="mt-0.5 text-[9px] text-gray-600 sm:mt-1 sm:text-xs">
                @if(isset($product->stock) && $product->stock > 0)
                    <span class="font-medium text-green-600">In stock: {{ $product->stock }}</span>
                @else
                    <span class="font-medium text-red-600">Out of stock</span>
                @endif
            </div>
        </div>
    </a>

    <div class="mt-1 px-1 pb-1 sm:mt-2 sm:px-3 sm:pb-3">
        <!-- Call to Action -->
        @auth
            @if(isset($product->stock) && $product->stock > 0)
                <div class="mt-1 flex flex-col gap-1.5 sm:mt-3 sm:gap-2 md:flex-row">
                    <form method="POST" action="{{ route('cart.add', $product) }}" class="min-w-0 flex-1">
                        @csrf
                        <button type="submit" class="flex min-h-[44px] w-full min-w-0 items-center justify-center gap-1 rounded-lg bg-emerald-600 px-1 py-2 text-[10px] font-semibold text-white shadow-md transition duration-150 hover:bg-emerald-700 active:scale-[0.98] sm:gap-1.5 sm:text-xs lg:gap-2 lg:text-sm">
                            <i class="fas fa-cart-plus shrink-0"></i>
                            <span class="min-w-0 truncate">Add to Cart</span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('checkout.direct-buy', $product) }}" class="min-w-0 flex-1">
                        @csrf
                        <button type="submit" class="flex min-h-[44px] w-full min-w-0 items-center justify-center gap-1 rounded-lg bg-orange-600 px-1 py-2 text-[10px] font-semibold text-white shadow-md transition duration-150 hover:bg-orange-700 active:scale-[0.98] sm:gap-1.5 sm:text-xs lg:gap-2 lg:text-sm">
                            <i class="fas fa-bolt shrink-0"></i>
                            <span class="min-w-0 truncate">Buy Now</span>
                        </button>
                    </form>
                </div>
            @else
                <button type="button" disabled class="mt-1 flex min-h-[44px] w-full items-center justify-center gap-1 rounded-lg bg-gray-300 px-1 py-2 text-[10px] font-semibold text-gray-600 cursor-not-allowed sm:mt-3 sm:gap-1.5 sm:text-xs lg:gap-2 lg:text-sm">
                    <i class="fas fa-ban shrink-0"></i>
                    <span>Out of stock</span>
                </button>
            @endif
        @else
            <a href="{{ route('login') }}" class="mt-1 flex min-h-[44px] w-full min-w-0 items-center justify-center gap-1 rounded-lg bg-emerald-600 px-1 py-2 text-[10px] font-semibold text-white shadow-md transition duration-150 hover:bg-emerald-700 active:scale-[0.98] sm:mt-3 sm:gap-1.5 sm:text-xs lg:gap-2 lg:text-sm">
                <i class="fas fa-sign-in-alt shrink-0"></i>
                <span class="min-w-0 truncate">Login to Continue</span>
            </a>
        @endauth
    </div>
</div>
@endif
