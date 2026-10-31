@props(['active' => false])

@php
    $classes = ($active ?? false)
        ? 'nav-link active border-b-2 border-indigo-600 text-indigo-700'
        : 'nav-link text-gray-600 hover:text-gray-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
