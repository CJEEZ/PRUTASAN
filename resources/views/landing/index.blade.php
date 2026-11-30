@extends('layouts.app')

@section('seo_title', 'FruitExpress | Fresh Local Fruits Delivered')
@section('seo_description', 'Discover fresh seasonal fruits from local farms in Victoria, Oriental Mindoro, delivered from our community to your home.')

@section('content')
<main class="bg-emerald-950 pb-16 text-white">
    <section class="relative isolate overflow-hidden rounded-b-3xl bg-emerald-950 text-white shadow-xl">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <img src="{{ asset('images/landing/tropical-leaves-background.png') }}"
                 alt=""
                 class="absolute inset-0 h-full w-full object-cover object-center">
            <video autoplay loop muted playsinline preload="metadata"
                   poster="{{ asset('Screenshot 2026-07-04 102403.png') }}"
                   class="absolute inset-0 h-full w-full object-cover object-center">
                <source src="{{ asset('video/hero-fruits.mp4') }}" type="video/mp4">
                <img src="{{ asset('Screenshot 2026-07-04 102403.png') }}" alt="">
            </video>
            <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/90 via-emerald-900/75 to-emerald-950/50"></div>
        </div>

        <div class="mx-auto grid min-h-[26rem] max-w-7xl items-center gap-8 px-5 py-14 sm:px-8 sm:py-20 lg:grid-cols-[1.2fr_0.8fr] lg:px-10">
            <div class="max-w-3xl">
                <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-2 text-sm font-medium text-emerald-50 backdrop-blur">
                    <span aria-hidden="true">🌿</span>
                    Fresh from Victoria, Oriental Mindoro
                </p>
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                    Good food starts with <span class="text-lime-200">local farms.</span>
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-white/90 sm:text-lg">
                    Discover fresh seasonal fruits grown with care and delivered from our community to your home.
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('register') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/50 bg-emerald-950/20 px-6 py-3 font-semibold text-white transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        Join FruitExpress
                    </a>
                </div>
                <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-white/90">
                    <span><span class="mr-2 text-lime-200" aria-hidden="true">✓</span>Locally grown</span>
                    <span><span class="mr-2 text-lime-200" aria-hidden="true">✓</span>Seasonal picks</span>
                    <span><span class="mr-2 text-lime-200" aria-hidden="true">✓</span>Convenient delivery</span>
                </div>
            </div>

            <a href="#top-orders" class="hidden rounded-3xl border border-white/20 bg-white/10 p-6 text-white shadow-2xl backdrop-blur-sm transition hover:bg-white/15 lg:block">
                <span class="text-sm font-semibold uppercase tracking-[0.18em] text-lime-100">From our community</span>
                <span class="mt-3 block text-3xl font-extrabold">Picked fresh.<br>Shared with care.</span>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-white/90">See what customers love <span aria-hidden="true">↓</span></span>
            </a>
        </div>
    </section>

    <section id="top-orders" class="relative isolate overflow-hidden bg-emerald-950 text-white scroll-mt-8">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <img src="{{ asset('images/landing/tropical-leaves-background.png') }}"
                 alt=""
                 class="absolute inset-0 h-full w-full scale-105 object-cover object-center blur-sm">
            <div class="absolute inset-0 bg-emerald-950/60"></div>
        </div>
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="mb-7 flex flex-col gap-4 sm:mb-9 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-emerald-200">Customer favorites</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Top orders from local farms</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-emerald-100/80 sm:text-base">The fruits customers are ordering most, ready to discover.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center gap-2 self-start font-semibold text-emerald-200 transition hover:text-white sm:self-auto">
                View all fruits <span aria-hidden="true">→</span>
            </a>
        </div>

        @if($topProducts->isNotEmpty())
            <div class="grid gap-4 md:grid-cols-2 md:gap-5">
                @foreach($topProducts as $product)
                    <a href="{{ route('products.show', $product) }}" class="group flex min-h-36 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                        <div class="relative w-[38%] shrink-0 overflow-hidden bg-emerald-50 sm:w-[34%]">
                            <img src="{{ $product->image_url ?: asset('Screenshot 2026-07-04 102403.png') }}"
                                 alt="{{ $product->name }}"
                                 onerror="this.onerror=null;this.src='{{ asset('Screenshot 2026-07-04 102403.png') }}';"
                                 class="h-full min-h-36 w-full object-cover transition duration-500 group-hover:scale-105">
                            <span class="absolute left-2 top-2 rounded-full bg-white/95 px-2.5 py-1 text-xs font-bold text-emerald-900 shadow-sm">
                                #{{ $loop->iteration }} favorite
                            </span>
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col justify-center p-3 sm:p-5">
                            @if($product->category)
                                <span class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ $product->category->name }}</span>
                            @endif
                            <h3 class="mt-1 line-clamp-2 text-base font-bold text-slate-900 sm:text-lg">{{ $product->name }}</h3>
                            <p class="mt-1 text-xs text-slate-500 sm:text-sm">{{ number_format((int) ($product->sold_quantity ?? 0)) }} ordered</p>
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-lg font-extrabold text-emerald-800">₱{{ number_format($product->price, 2) }}</span>
                                <span class="text-xs font-semibold text-emerald-800 sm:text-sm">Discover fruit <span aria-hidden="true">→</span></span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-emerald-700 bg-emerald-900/70 px-6 py-10 text-center">
                <p class="text-lg font-semibold text-white">Fresh picks are on their way.</p>
                <p class="mt-2 text-sm text-emerald-100/80">Visit the catalog to see what is available today.</p>
                <a href="{{ route('catalog.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-500">Browse the catalog</a>
            </div>
        @endif
        </div>
    </section>

    <section class="relative isolate overflow-hidden bg-emerald-900 text-white">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <img src="{{ asset('images/landing/tropical-leaves-background.png') }}"
                 alt=""
                 class="absolute inset-0 h-full w-full object-cover object-center">
            <div class="absolute inset-0 bg-emerald-950/60"></div>
        </div>
        <div class="relative z-10 mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[0.9fr_1.1fr] lg:items-center lg:px-8">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-emerald-200">Grown close to home</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Meet the farmers behind every harvest.</h2>
                <p class="mt-4 text-base leading-7 text-emerald-50/90">
                    FruitExpress connects local growers with families looking for fresh, seasonal produce. We are proud to share the people and care behind the fruits you enjoy.
                </p>
                <p class="mt-4 text-sm font-medium text-emerald-100">From the people who grow it to the hands that pack it, every order starts with our community.</p>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                @php
                    $communityPhotos = [
                        ['image' => 'farmers-community-meeting.png', 'alt' => 'FruitExpress team members posing with local farmers at a community meeting', 'caption' => 'Building connections with local farmers'],
                        ['image' => 'farm-growers.jpg', 'alt' => 'Local growers beside a harvest cart at their farm', 'caption' => 'Growing and gathering close to home'],
                        ['image' => 'community-partners.jpg', 'alt' => 'Local community partners sharing a produce box', 'caption' => 'Working together with local growers'],
                        ['image' => 'fruitexpress-community.jpg', 'alt' => 'FruitExpress team sharing the ordering app with a local grower', 'caption' => 'Bringing local farms online'],
                        ['image' => 'harvest-packing.jpg', 'alt' => 'Freshly gathered produce being sorted at a farm', 'caption' => 'Fresh harvest, carefully sorted'],
                        ['image' => 'delivery-preparation.jpg', 'alt' => 'Orders being prepared for delivery at a local packing station', 'caption' => 'Packed with care for delivery'],
                    ];
                @endphp

                @foreach($communityPhotos as $photo)
                    <figure @class([
                        'group relative isolate overflow-hidden rounded-2xl bg-emerald-800 shadow-sm',
                        'col-span-2 aspect-[16/8]' => $loop->first,
                        'aspect-[4/3]' => !$loop->first,
                    ])>
                        @php($photoUrl = asset('images/landing/'.$photo['image']))
                        <img src="{{ $photoUrl }}"
                             alt="{{ $photo['alt'] }}"
                             loading="lazy"
                             decoding="async"
                             class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-transparent"></div>
                        <figcaption class="absolute inset-x-0 bottom-0 p-3 text-xs font-semibold text-white drop-shadow sm:p-4 sm:text-sm">{{ $photo['caption'] }}</figcaption>
                        <button type="button"
                                data-gallery-image="{{ $photoUrl }}"
                                data-gallery-alt="{{ $photo['alt'] }}"
                                data-gallery-caption="{{ $photo['caption'] }}"
                                aria-label="View photo: {{ $photo['caption'] }}"
                                aria-haspopup="dialog"
                                class="absolute inset-0 z-10 rounded-2xl focus-visible:outline focus-visible:outline-4 focus-visible:outline-offset-[-4px] focus-visible:outline-white">
                            <span class="sr-only">View photo</span>
                            <span aria-hidden="true" class="absolute right-3 top-3 inline-flex h-9 w-9 items-center justify-center rounded-full bg-slate-950/60 text-white opacity-0 shadow transition group-hover:opacity-100 group-focus-within:opacity-100">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" stroke-width="2"></circle>
                                    <path d="m16 16 4 4M11 8v6m-3-3h6" stroke-width="2" stroke-linecap="round"></path>
                                </svg>
                            </span>
                        </button>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    <dialog id="community-photo-viewer"
            aria-label="Community photo viewer"
            class="m-auto w-[calc(100%-2rem)] max-w-5xl overflow-visible bg-transparent p-0 text-white backdrop:bg-slate-950/90 backdrop:backdrop-blur-sm">
        <div class="relative">
            <button type="button"
                    data-gallery-close
                    aria-label="Close photo viewer"
                    class="absolute -right-2 -top-12 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-2xl text-white transition hover:bg-white/25 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:-right-3">
                <span aria-hidden="true">&times;</span>
            </button>
            <img data-gallery-viewer-image
                 src=""
                 alt=""
                 class="mx-auto max-h-[78vh] w-full rounded-xl object-contain shadow-2xl sm:rounded-2xl">
            <p data-gallery-viewer-caption class="mt-3 text-center text-sm font-medium text-white sm:text-base"></p>
        </div>
    </dialog>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
        <div class="relative isolate flex flex-col items-start justify-between gap-5 overflow-hidden rounded-3xl bg-emerald-800 px-6 py-8 text-white sm:px-10 sm:py-10 md:flex-row md:items-center">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <img src="{{ asset('images/landing/tropical-leaves-background.png') }}"
                     alt=""
                     class="absolute inset-0 h-full w-full object-cover object-center">
                <div class="absolute inset-0 bg-emerald-950/60"></div>
            </div>
            <div>
                <h2 class="text-2xl font-extrabold sm:text-3xl">Bring the local harvest home.</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-emerald-50/90 sm:text-base">Explore what is in season and find your new favorite fruit.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-xl bg-white px-6 py-3 font-bold text-emerald-900 transition hover:bg-lime-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Shop the catalog</a>
        </div>
    </section>
</main>
@endsection

@push('scripts')
    <script>
        const initializeCommunityPhotoViewer = () => {
            const viewer = document.getElementById('community-photo-viewer');
            const viewerImage = viewer?.querySelector('[data-gallery-viewer-image]');
            const viewerCaption = viewer?.querySelector('[data-gallery-viewer-caption]');

            if (!viewer || !viewerImage || !viewerCaption) {
                return;
            }

            document.querySelectorAll('[data-gallery-image]').forEach(button => {
                button.addEventListener('click', () => {
                    viewerImage.src = button.dataset.galleryImage;
                    viewerImage.alt = button.dataset.galleryAlt || '';
                    viewerCaption.textContent = button.dataset.galleryCaption || '';
                    viewer.showModal();
                });
            });

            viewer.querySelector('[data-gallery-close]')?.addEventListener('click', () => viewer.close());
            viewer.addEventListener('click', event => {
                if (event.target === viewer) {
                    viewer.close();
                }
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeCommunityPhotoViewer, { once: true });
        } else {
            initializeCommunityPhotoViewer();
        }
    </script>
@endpush
