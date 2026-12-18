{{-- Pencarian langsung: formulir terkirim otomatis 400 ms setelah berhenti mengetik --}}
@props(['placeholder' => 'Cari...'])

<div {{ $attributes->class('relative') }}>
    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-corporate">
        <i data-lucide="search" class="size-4"></i>
    </span>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}"
           x-on:input.debounce.400ms="$el.form.requestSubmit()"
           x-init="if ($el.value) { $el.focus(); $el.setSelectionRange($el.value.length, $el.value.length) }"
           class="w-full rounded-xl border border-soft bg-white/70 py-2.5 pl-10 pr-3.5 text-sm text-ink placeholder:text-ink/40 transition focus:border-corporate focus:bg-white focus:outline-none focus:ring-4 focus:ring-soft/50">
</div>
