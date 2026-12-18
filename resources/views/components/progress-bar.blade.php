@props(['percent' => 0, 'tone' => 'navy'])

@php
    $tones = [
        'navy' => 'bg-navy',
        'blue' => 'bg-corporate',
        'green' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'red' => 'bg-rose-500',
        'gray' => 'bg-ink/30',
    ];
    $percent = max(0, min(100, (float) $percent));
@endphp

<div {{ $attributes->class('h-2 w-full overflow-hidden rounded-full bg-mist') }}
     x-data="{ width: 0 }" x-init="setTimeout(() => width = {{ $percent }}, 150)">
    <div class="h-full rounded-full transition-[width] duration-1000 ease-out {{ $tones[$tone] ?? $tones['navy'] }}"
         :style="`width: ${width}%`"></div>
</div>
