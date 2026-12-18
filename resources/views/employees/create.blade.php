<x-layouts.app title="Tambah Pegawai" :breadcrumbs="['Pegawai' => route('employees.index'), 'Tambah' => null]">
    <form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        <x-page-header title="Tambah Pegawai" icon="user-plus" description="Lengkapi data pegawai baru Mohalka Company">
            <x-slot:actions>
                <x-button :href="route('employees.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" icon="save" x-bind:disabled="saving">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Pegawai'"></span>
                </x-button>
            </x-slot:actions>
        </x-page-header>

        @if ($errors->any())
            <div class="glass mb-6 flex items-start gap-3 !rounded-2xl border-rose-200 bg-rose-50/70 p-4 text-sm text-rose-700">
                <i data-lucide="alert-circle" class="mt-0.5 size-5 shrink-0"></i>
                <p>Ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa kolom yang ditandai merah.</p>
            </div>
        @endif

        @include('employees._form')
    </form>
</x-layouts.app>
