@props(['column', 'label', 'default' => false])

@php
    $currentSort = request('sort', $default ? $column : null);
    $currentDirection = request('direction', 'asc');
    $isActive = $currentSort === $column;
    $nextDirection = $isActive && $currentDirection === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $nextDirection, 'page' => null]);
@endphp

<a href="{{ $url }}" @class(['inline-flex items-center gap-1 transition hover:text-navy', 'text-navy' => $isActive])>
    {{ $label }}
    @if (! $isActive)
        <i data-lucide="chevrons-up-down" class="size-3.5 opacity-50"></i>
    @elseif ($currentDirection === 'asc')
        <i data-lucide="arrow-up" class="size-3.5"></i>
    @else
        <i data-lucide="arrow-down" class="size-3.5"></i>
    @endif
</a>
