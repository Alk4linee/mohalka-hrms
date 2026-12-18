{{--
    Modal konfirmasi hapus global (dipasang sekali di layout).
    Pemicu: $dispatch('confirm-delete', { action: url, title: '...', message: '...' })
--}}
<div x-data="{ action: '', title: '', message: '', confirmLabel: 'Ya, hapus', loading: false }"
     x-on:confirm-delete.window="
        action = $event.detail.action;
        title = $event.detail.title ?? 'Hapus data ini?';
        message = $event.detail.message ?? 'Tindakan ini tidak dapat dibatalkan.';
        confirmLabel = $event.detail.confirmLabel ?? 'Ya, hapus';
        loading = false;
        $dispatch('open-modal', 'confirm-delete');
     ">
    <x-modal name="confirm-delete" max-width="max-w-md">
        <div class="text-center">
            <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-rose-500 text-white shadow-lg shadow-rose-500/25">
                <i data-lucide="trash-2" class="size-6"></i>
            </span>
            <h3 class="text-lg font-bold text-navy" x-text="title"></h3>
            <p class="mt-1 text-sm text-ink/70" x-text="message"></p>
        </div>
        <form :action="action" method="POST" class="mt-6 flex gap-3" @submit="loading = true">
            @csrf
            @method('DELETE')
            <x-button variant="secondary" class="flex-1" x-on:click="$dispatch('close-modal', 'confirm-delete')">Batal</x-button>
            <x-button type="submit" variant="danger" class="flex-1" x-bind:disabled="loading">
                <span x-text="loading ? 'Memproses...' : confirmLabel"></span>
            </x-button>
        </form>
    </x-modal>
</div>
