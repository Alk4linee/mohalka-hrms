@props(['label', 'value' => 0, 'icon' => 'activity', 'tone' => 'navy', 'hint' => null])

@php
    $tones = [
        'navy' => 'bg-navy text-white',
        'blue' => 'bg-corporate text-white',
        'green' => 'bg-emerald-500 text-white',
        'amber' => 'bg-amber-500 text-white',
        'red' => 'bg-rose-500 text-white',
        'gray' => 'bg-soft text-navy',
    ];
@endphp

<div {{ $attributes->class('glass group relative overflow-hidden p-5 transition duration-300 hover:-translate-y-1 hover:shadow-[var(--shadow-glass-lg)]') }}>
    <div class="pointer-events-none absolute -right-8 -top-8 size-28 rounded-full bg-white/50 blur-2xl transition duration-500 group-hover:bg-soft/70"></div>
    <div class="relative flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-corporate">{{ $label }}</p>
            <p class="mt-2 text-3xl font-extrabold tracking-tight text-navy" x-data="counter({{ (int) $value }})" x-text="formatted">{{ number_format((int) $value, 0, ',', '.') }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-ink/50">{{ $hint }}</p>
            @endif
        </div>
        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl shadow-lg {{ $tones[$tone] ?? $tones['navy'] }}">
            <i data-lucide="{{ $icon }}" class="size-5"></i>
        </span>
    </div>
</div>
