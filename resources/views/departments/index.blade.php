@php
    $isEditing = old('_mode') === 'edit';
    $formState = [
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'form' => [
            'code' => old('code', ''),
            'name' => old('name', ''),
            'description' => old('description', ''),
        ],
    ];
@endphp

<x-layouts.app title="Departemen" :breadcrumbs="['Departemen' => null]">
    <div x-data="{
            ...@js($formState),
            loading: false,
            openCreate() {
                this.mode = 'create'; this.id = null;
                this.form = { code: '', name: '', description: '' };
                this.$dispatch('open-modal', 'department-form');
            },
            openEdit(department) {
                this.mode = 'edit'; this.id = department.id;
                this.form = { code: department.code, name: department.name, description: department.description ?? '' };
                this.$dispatch('open-modal', 'department-form');
            },
            get action() {
                return this.mode === 'edit' ? @js(url('departemen')) + '/' + this.id : @js(route('departments.store'));
            },
         }"
         x-init="@if ($errors->any()) $nextTick(() => $dispatch('open-modal', 'department-form')) @endif">

        <x-page-header title="Departemen" icon="building-2"
                       :description="'Struktur organisasi Mohalka Company · '.$totalEmployees.' pegawai aktif'">
            <x-slot:actions>
                <x-button icon="plus" x-on:click="openCreate()">Tambah Departemen</x-button>
            </x-slot:actions>
        </x-page-header>

        <form method="GET" class="glass mb-6 flex flex-col gap-3 p-4 sm:flex-row" @submit="loading = true">
            <x-search-input placeholder="Cari nama atau kode departemen..." class="flex-1" />
            <x-filter-select name="sort" placeholder="Urutkan: Nama" class="sm:w-56"
                             :options="['code' => 'Urutkan: Kode', 'employees_count' => 'Urutkan: Jumlah pegawai']" />
        </form>

        <div class="grid grid-cols-1 gap-5 transition md:grid-cols-2 xl:grid-cols-3" :class="loading && 'opacity-50'">
            @forelse ($departments as $department)
                <article class="glass group flex flex-col p-6 transition duration-300 hover:-translate-y-1 hover:shadow-[var(--shadow-glass-lg)]">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex size-12 items-center justify-center rounded-2xl bg-navy text-sm font-extrabold text-white shadow-lg shadow-navy/20">
                                {{ $department->code }}
                            </span>
                            <div>
                                <h2 class="font-bold text-navy">{{ $department->name }}</h2>
                                <p class="text-xs text-corporate">{{ $department->positions_count }} jabatan</p>
                            </div>
                        </div>
                        <x-dropdown width="w-44">
                            <x-slot:trigger>
                                <button type="button" class="rounded-xl p-1.5 text-corporate transition hover:bg-white/70 hover:text-navy" aria-label="Aksi">
                                    <i data-lucide="more-vertical" class="size-5"></i>
                                </button>
                            </x-slot:trigger>
                            <x-slot:content>
                                <x-dropdown-link type="button" icon="pencil"
                                                 x-on:click="open = false; openEdit({{ Js::from($department->only('id', 'code', 'name', 'description')) }})">
                                    Edit
                                </x-dropdown-link>
                                <x-dropdown-link type="button" icon="trash-2" class="text-rose-600"
                                                 x-on:click="open = false; $dispatch('confirm-delete', {
                                                     action: {{ Js::from(route('departments.destroy', $department)) }},
                                                     title: 'Hapus departemen?',
                                                     message: {{ Js::from('Departemen '.$department->name.' akan dihapus. Departemen yang masih memiliki pegawai atau jabatan tidak dapat dihapus.') }}
                                                 })">
                                    Hapus
                                </x-dropdown-link>
                            </x-slot:content>
                        </x-dropdown>
                    </div>

                    <p class="mb-5 line-clamp-3 flex-1 text-sm text-ink/70">{{ $department->description ?: 'Belum ada deskripsi.' }}</p>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-sm">
                            <span class="flex items-center gap-1.5 font-medium text-ink/70"><i data-lucide="users" class="size-4 text-corporate"></i> Pegawai aktif</span>
                            <span class="font-bold text-navy">{{ $department->employees_count }}</span>
                        </div>
                        <x-progress-bar :percent="$totalEmployees > 0 ? $department->employees_count / $totalEmployees * 100 : 0" />
                    </div>

                    @if (Route::has('employees.index'))
                        <a href="{{ route('employees.index', ['department' => $department->id]) }}"
                           class="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-corporate transition hover:text-navy">
                            Lihat pegawai <i data-lucide="arrow-right" class="size-4"></i>
                        </a>
                    @endif
                </article>
            @empty
                <div class="glass md:col-span-2 xl:col-span-3">
                    <x-empty-state icon="building-2" title="Departemen tidak ditemukan">Coba kata kunci lain atau tambahkan departemen baru.</x-empty-state>
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $departments->links() }}</div>

        {{-- Modal tambah / edit --}}
        <x-modal name="department-form">
            <div class="mb-5 flex items-center justify-between">
                <h3 class="text-lg font-bold text-navy" x-text="mode === 'edit' ? 'Edit Departemen' : 'Tambah Departemen'"></h3>
                <button type="button" x-on:click="$dispatch('close-modal', 'department-form')" class="rounded-xl p-1.5 text-corporate hover:bg-white/70" aria-label="Tutup">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
            <form method="POST" :action="action" class="space-y-4" x-data="{ saving: false }" @submit="saving = true">
                @csrf
                <input type="hidden" name="_method" :value="mode === 'edit' ? 'PUT' : 'POST'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_id" :value="id">

                <div class="grid grid-cols-3 gap-4">
                    <x-form.input label="Kode" name="code" x-model="form.code" maxlength="10" placeholder="TI" required class="col-span-1" />
                    <x-form.input label="Nama Departemen" name="name" x-model="form.name" placeholder="Teknologi Informasi" required class="col-span-2" />
                </div>
                <x-form.textarea label="Deskripsi" name="description" x-model="form.description" rows="4"
                                 placeholder="Tugas dan tanggung jawab departemen" />

                <div class="flex justify-end gap-2 pt-2">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'department-form')">Batal</x-button>
                    <x-button type="submit" icon="save" x-bind:disabled="saving">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                    </x-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
