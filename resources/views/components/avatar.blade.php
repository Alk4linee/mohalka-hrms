@props(['name' => '', 'initials' => null, 'src' => null, 'size' => 'md'])

@php
    $sizes = ['sm' => 'size-8 text-xs', 'md' => 'size-10 text-sm', 'lg' => 'size-16 text-xl', 'xl' => 'size-24 text-3xl'];
    $initials ??= collect(explode(' ', trim($name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp

@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" {{ $attributes->class(['shrink-0 rounded-full object-cover ring-2 ring-white/80', $sizes[$size] ?? $sizes['md']]) }}>
@else
    <span {{ $attributes->class(['flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-corporate to-navy font-bold text-white ring-2 ring-white/80', $sizes[$size] ?? $sizes['md']]) }}>
        {{ $initials }}
    </span>
@endif
