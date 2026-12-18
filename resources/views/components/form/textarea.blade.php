@props(['label' => null, 'name', 'value' => null, 'rows' => 3])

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
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
              {{ $attributes->except('class')->class([
                  'w-full rounded-xl border bg-white/70 px-3.5 py-2.5 text-sm text-ink placeholder:text-ink/35 transition focus:bg-white focus:outline-none focus:ring-4',
                  'border-rose-300 focus:border-rose-400 focus:ring-rose-200/60' => $hasError,
                  'border-soft focus:border-corporate focus:ring-soft/50' => ! $hasError,
              ]) }}>{{ old($name, $value) }}</textarea>
    @error($name)
        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror
</div>
