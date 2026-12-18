{{-- Dropdown filter: formulir terkirim otomatis saat pilihan berubah --}}
@props(['name', 'options' => [], 'placeholder' => 'Semua'])

<div {{ $attributes->class('relative') }}>
    <select name="{{ $name }}" x-on:change="$el.form.requestSubmit()"
            class="w-full appearance-none rounded-xl border border-soft bg-white/70 py-2.5 pl-3.5 pr-10 text-sm text-ink transition focus:border-corporate focus:outline-none focus:ring-4 focus:ring-soft/50">
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $value => $label)
            <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-corporate">
        <i data-lucide="chevron-down" class="size-4"></i>
    </span>
</div>
