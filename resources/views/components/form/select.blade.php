@props(['label' => null, 'name', 'options' => [], 'value' => null, 'placeholder' => null])

@php
    $selected = old($name, $value instanceof \BackedEnum ? $value->value : $value);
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
        <select id="{{ $name }}" name="{{ $name }}"
                {{ $attributes->except('class')->class([
                    'w-full appearance-none rounded-xl border bg-white/70 py-2.5 pl-3.5 pr-10 text-sm text-ink transition focus:bg-white focus:outline-none focus:ring-4',
                    'border-rose-300 focus:border-rose-400 focus:ring-rose-200/60' => $hasError,
                    'border-soft focus:border-corporate focus:ring-soft/50' => ! $hasError,
                ]) }}>
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            {{ $slot }}
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $selected === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-corporate">
            <i data-lucide="chevron-down" class="size-4"></i>
        </span>
    </div>
    @error($name)
        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror
</div>
