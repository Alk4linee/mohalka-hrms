@props(['variant' => 'primary', 'href' => null, 'icon' => null, 'size' => 'md'])

@php
    $variants = [
        'primary' => 'bg-navy text-white shadow-lg shadow-navy/20 hover:bg-[#1e2a4a] focus-visible:ring-navy/40',
        'secondary' => 'glass-thin text-navy hover:bg-white/80 focus-visible:ring-corporate/40',
        'danger' => 'bg-rose-600 text-white shadow-lg shadow-rose-600/20 hover:bg-rose-700 focus-visible:ring-rose-500/40',
        'ghost' => 'text-corporate hover:bg-white/60 hover:text-navy focus-visible:ring-corporate/30',
    ];
    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-5 py-3 text-base',
    ];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-200 focus:outline-none focus-visible:ring-4 disabled:cursor-not-allowed disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="size-4"></i>@endif
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="size-4"></i>@endif
        {{ $slot }}
    </button>
@endif
