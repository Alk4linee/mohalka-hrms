{{--
    Modal kaca. Buka dengan: $dispatch('open-modal', 'nama-modal')
    Tutup dengan: $dispatch('close-modal', 'nama-modal') atau tombol Esc.
--}}
@props(['name', 'title' => null, 'maxWidth' => 'max-w-lg', 'show' => false])

<div x-data="{ show: @js($show) }"
     x-on:open-modal.window="if ($event.detail === '{{ $name }}') show = true"
     x-on:close-modal.window="if ($event.detail === '{{ $name }}') show = false"
     x-on:keydown.escape.window="show = false"
     x-effect="document.body.classList.toggle('overflow-hidden', show)"
     x-cloak x-show="show"
     class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto p-4"
     role="dialog" aria-modal="true">

    <div x-show="show" x-transition.opacity @click="show = false"
         class="fixed inset-0 bg-navy/30 backdrop-blur-sm"></div>

    <div x-show="show"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="glass-milky relative w-full {{ $maxWidth }} rounded-3xl p-6">
        @if ($title)
            <div class="mb-5 flex items-center justify-between gap-4">
                <h3 class="text-lg font-bold text-navy">{{ $title }}</h3>
                <button type="button" @click="show = false" class="rounded-xl p-1.5 text-corporate transition hover:bg-white/70 hover:text-navy" aria-label="Tutup">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
        @endif
        {{ $slot }}
    </div>
</div>
