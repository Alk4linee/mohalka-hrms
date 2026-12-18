@props(['tone' => 'gray'])

@php
    $tones = [
        'navy' => 'bg-navy/10 text-navy ring-navy/15',
        'blue' => 'bg-corporate/15 text-corporate ring-corporate/20',
        'green' => 'bg-emerald-100/80 text-emerald-700 ring-emerald-600/15',
        'amber' => 'bg-amber-100/80 text-amber-700 ring-amber-600/15',
        'red' => 'bg-rose-100/80 text-rose-700 ring-rose-600/15',
        'gray' => 'bg-mist text-ink/70 ring-ink/10',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset', $tones[$tone] ?? $tones['gray']]) }}>
    {{ $slot }}
</span>
