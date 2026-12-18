@props(['items' => []])

<nav aria-label="Breadcrumb" {{ $attributes->class('flex items-center gap-1.5 text-sm') }}>
    <a href="{{ route('dashboard') }}" class="text-corporate transition hover:text-navy" aria-label="Dashboard">
        <i data-lucide="home" class="size-4"></i>
    </a>
    @foreach ($items as $label => $url)
        <i data-lucide="chevron-right" class="size-3.5 text-soft"></i>
        @if ($url && ! $loop->last)
            <a href="{{ $url }}" class="font-medium text-corporate transition hover:text-navy">{{ $label }}</a>
        @else
            <span class="font-semibold text-navy">{{ $label }}</span>
        @endif
    @endforeach
</nav>
