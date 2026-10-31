@props(['align' => 'right', 'width' => '48'])

@php
    $widthClasses = match ($width) {
        '48' => 'w-48',
        default => 'w-48',
    };
@endphp

<div class="relative" x-data="{ open: false }">
    <div @click="open = ! open">
        {{ $trigger }}
    </div>

    <div x-show="open" x-cloak @click.outside="open = false" @close.stop="open = false"
        class="absolute z-50 mt-2 {{ $widthClasses }} rounded-md shadow-lg end-0 origin-top-right"
        style="display: none;">
        <div class="rounded-md ring-1 ring-black ring-opacity-5 bg-white">
            {{ $content }}
        </div>
    </div>
</div>
