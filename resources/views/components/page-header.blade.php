@props(['title', 'description' => null, 'icon' => null])

<div {{ $attributes->class('mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="flex items-center gap-4">
        @if ($icon)
            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-corporate to-navy text-white shadow-lg shadow-navy/20">
                <i data-lucide="{{ $icon }}" class="size-6"></i>
            </span>
        @endif
        <div>
            <h1 class="text-2xl font-extrabold text-navy">{{ $title }}</h1>
            @if ($description)
                <p class="text-sm text-corporate">{{ $description }}</p>
            @endif
        </div>
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
