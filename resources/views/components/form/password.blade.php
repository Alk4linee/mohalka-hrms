@props(['label' => 'Kata Sandi', 'name' => 'password', 'icon' => 'lock'])

@php
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->only('class')->class('space-y-1.5') }} x-data="{ visible: false }">
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-ink/80">{{ $label }}</label>
    @endif
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-corporate">
            <i data-lucide="{{ $icon }}" class="size-4"></i>
        </span>
        <input id="{{ $name }}" name="{{ $name }}" :type="visible ? 'text' : 'password'" type="password"
               {{ $attributes->except('class')->class([
                   'w-full rounded-xl border bg-white/70 py-2.5 pl-10 pr-11 text-sm text-ink placeholder:text-ink/35 transition focus:bg-white focus:outline-none focus:ring-4',
                   'border-rose-300 focus:border-rose-400 focus:ring-rose-200/60' => $hasError,
                   'border-soft focus:border-corporate focus:ring-soft/50' => ! $hasError,
               ]) }}>
        <button type="button" @click="visible = ! visible"
                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-corporate transition hover:text-navy"
                :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
            <span x-show="! visible"><i data-lucide="eye" class="size-4"></i></span>
            <span x-show="visible" x-cloak><i data-lucide="eye-off" class="size-4"></i></span>
        </button>
    </div>
    @error($name)
        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror
</div>
