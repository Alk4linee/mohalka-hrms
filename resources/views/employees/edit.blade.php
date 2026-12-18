<x-layouts.app title="Edit Pegawai" :breadcrumbs="['Pegawai' => route('employees.index'), $employee->full_name => route('employees.show', $employee), 'Edit' => null]">
    <form method="POST" action="{{ route('employees.update', $employee) }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')
        <x-page-header title="Edit Pegawai" icon="user-pen" :description="$employee->full_name.' · '.$employee->nip">
            <x-slot:actions>
                <x-button :href="route('employees.show', $employee)" variant="secondary">Batal</x-button>
                <x-button type="submit" icon="save" x-bind:disabled="saving">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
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
