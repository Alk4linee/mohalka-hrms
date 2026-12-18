@props(['icon' => 'inbox', 'title' => 'Belum ada data'])

<div {{ $attributes->class('flex flex-col items-center justify-center px-6 py-10 text-center') }}>
    <span class="mb-3 flex size-12 items-center justify-center rounded-2xl bg-mist text-corporate">
        <i data-lucide="{{ $icon }}" class="size-6"></i>
    </span>
    <p class="font-semibold text-navy">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <p class="mt-1 text-sm text-ink/60">{{ $slot }}</p>
    @endif
</div>
