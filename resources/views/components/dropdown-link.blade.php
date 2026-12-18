@props(['href' => null, 'icon' => null])

@php
    $classes = 'flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-medium text-ink/80 transition hover:bg-white/80 hover:text-navy';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="size-4 text-corporate"></i>@endif
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="size-4 text-corporate"></i>@endif
        {{ $slot }}
    </button>
@endif
