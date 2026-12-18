{{-- Toast melayang di pojok kanan atas. Pesan sesi 'success' dan 'error' otomatis muncul. --}}
<div x-data
     x-init="
        @if (session('success')) $store.toast.push('success', @js(session('success'))); @endif
        @if (session('error')) $store.toast.push('error', @js(session('error'))); @endif
     "
     class="pointer-events-none fixed right-4 top-4 z-[70] flex w-full max-w-sm flex-col gap-3">
    <template x-for="toast in $store.toast.items" :key="toast.id">
        <div x-show="toast.visible"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-x-8"
             x-transition:enter-end="opacity-100 translate-x-0"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0 translate-x-8"
             class="glass-milky pointer-events-auto flex items-start gap-3 rounded-2xl p-4">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl"
                  :class="toast.type === 'success' ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white'">
                <span x-show="toast.type === 'success'"><i data-lucide="check" class="size-5"></i></span>
                <span x-show="toast.type !== 'success'"><i data-lucide="alert-triangle" class="size-5"></i></span>
            </span>
            <p class="flex-1 pt-1.5 text-sm font-medium text-ink" x-text="toast.message"></p>
            <button type="button" @click="$store.toast.dismiss(toast.id)" class="rounded-lg p-1 text-corporate transition hover:bg-white/70" aria-label="Tutup">
                <i data-lucide="x" class="size-4"></i>
            </button>
        </div>
    </template>
</div>
