@props(['label' => null, 'name', 'type' => 'text', 'icon' => null, 'value' => null, 'hint' => null])

@php
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->only('class')->class('space-y-1.5') }}>
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-ink/80">
            {{ $label }}
            @if ($attributes->has('required'))<span class="text-rose-500">*</span>@endif
        </label>
    @endif
    <div class="relative">
        @if ($icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-corporate">
                <i data-lucide="{{ $icon }}" class="size-4"></i>
            </span>
        @endif
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
               value="{{ old($name, $value) }}"
               {{ $attributes->except('class')->class([
                   'w-full rounded-xl border bg-white/70 py-2.5 pr-3.5 text-sm text-ink placeholder:text-ink/35 transition focus:bg-white focus:outline-none focus:ring-4',
                   'pl-10' => $icon,
                   'pl-3.5' => ! $icon,
                   'border-rose-300 focus:border-rose-400 focus:ring-rose-200/60' => $hasError,
                   'border-soft focus:border-corporate focus:ring-soft/50' => ! $hasError,
               ]) }}>
    </div>
    @error($name)
        <p class="flex items-center gap-1 text-xs font-medium text-rose-600">{{ $message }}</p>
    @else
        @if ($hint)<p class="text-xs text-ink/50">{{ $hint }}</p>@endif
    @enderror
</div>
