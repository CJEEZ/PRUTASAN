@php
    $seoTitle = trim($__env->yieldContent('seo_title')) ?: 'FruitExpress | Fresh Local Fruits Delivered';
    $seoDescription = trim($__env->yieldContent('seo_description')) ?: 'Shop fresh seasonal fruits from local farms in Victoria, Oriental Mindoro and get convenient delivery to your home.';
    $seoImage = trim($__env->yieldContent('seo_image')) ?: asset('Screenshot 2026-07-04 102403.png');
    $publicIndexableRoutes = ['home', 'catalog.index', 'products.show', 'inquiries.create'];
    $isIndexable = request()->routeIs($publicIndexableRoutes);
    $canonicalUrl = $isIndexable ? url()->current() : url('/');
    $organizationSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'FruitExpress',
        'url' => url('/'),
        'logo' => asset('Screenshot 2026-07-04 102403.png'),
        'areaServed' => 'Victoria, Oriental Mindoro, Philippines',
    ];
    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'FruitExpress',
        'url' => url('/'),
        'description' => $seoDescription,
    ];
@endphp

<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ $isIndexable ? 'index,follow' : 'noindex,nofollow' }}">
<link rel="canonical" href="{{ $canonicalUrl }}">

<meta property="og:type" content="{{ request()->routeIs('products.show') ? 'product' : 'website' }}">
<meta property="og:site_name" content="FruitExpress">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">

@if ($isIndexable)
    <script type="application/ld+json">
        {!! json_encode($organizationSchema, JSON_UNESCAPED_SLASHES) !!}
    </script>
    <script type="application/ld+json">
        {!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES) !!}
    </script>
@endif

@yield('seo_schema')
