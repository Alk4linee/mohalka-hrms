@php
    $formState = [
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'form' => [
            'department_id' => (string) old('department_id', ''),
            'name' => old('name', ''),
            'level' => old('level', 'staff'),
            'description' => old('description', ''),
        ],
    ];
@endphp

<x-layouts.app title="Jabatan" :breadcrumbs="['Jabatan' => null]">
    <div x-data="{
            ...@js($formState),
            loading: false,
            openCreate() {
                this.mode = 'create'; this.id = null;
                this.form = { department_id: '', name: '', level: 'staff', description: '' };
                this.$dispatch('open-modal', 'position-form');
            },
            openEdit(position) {
                this.mode = 'edit'; this.id = position.id;
                this.form = { department_id: String(position.department_id), name: position.name, level: position.level, description: position.description ?? '' };
                this.$dispatch('open-modal', 'position-form');
            },
            get action() {
                return this.mode === 'edit' ? @js(url('jabatan')) + '/' + this.id : @js(route('positions.store'));
            },
         }"
         x-init="@if ($errors->any()) $nextTick(() => $dispatch('open-modal', 'position-form')) @endif">

        <x-page-header title="Jabatan" icon="briefcase" description="Daftar jabatan, level, dan deskripsi pekerjaan">
            <x-slot:actions>
                <x-button icon="plus" x-on:click="openCreate()">Tambah Jabatan</x-button>
            </x-slot:actions>
        </x-page-header>

        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 md:grid-cols-4" @submit="loading = true">
            <x-search-input placeholder="Cari nama jabatan..." class="md:col-span-2" />
            <x-filter-select name="department" :options="$departments" placeholder="Semua departemen" />
            <x-filter-select name="level" :options="$levels" placeholder="Semua level" />
        </form>

        <div class="glass overflow-hidden transition" :class="loading && 'opacity-50'">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                        <tr>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="name" label="Jabatan" default /></th>
                            <th class="px-6 py-4 font-semibold">Departemen</th>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="level" label="Level" /></th>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="employees_count" label="Pegawai" /></th>
                            <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/70">
                        @forelse ($positions as $position)
                            <tr class="transition hover:bg-white/40">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-navy">{{ $position->name }}</p>
                                    <p class="line-clamp-1 max-w-md text-xs text-ink/60">{{ $position->description ?: '-' }}</p>
                                </td>
                                <td class="px-6 py-4 text-ink/80">{{ $position->department->name }}</td>
                                <td class="px-6 py-4"><x-badge :tone="$position->level->tone()">{{ $position->level->label() }}</x-badge></td>
                                <td class="px-6 py-4 font-semibold text-navy">{{ $position->employees_count }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" title="Edit"
                                                x-on:click="openEdit({{ Js::from([...$position->only('id', 'department_id', 'name', 'description'), 'level' => $position->level->value]) }})"
                                                class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </button>
                                        <button type="button" title="Hapus"
                                                x-on:click="$dispatch('confirm-delete', {
                                                    action: {{ Js::from(route('positions.destroy', $position)) }},
                                                    title: 'Hapus jabatan?',
                                                    message: {{ Js::from('Jabatan '.$position->name.' akan dihapus. Jabatan yang masih dipegang pegawai tidak dapat dihapus.') }}
                                                })"
                                                class="rounded-xl p-2 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700">
                                            <i data-lucide="trash-2" class="size-4"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty-state icon="briefcase" title="Jabatan tidak ditemukan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-white/70 px-6 py-4">{{ $positions->links() }}</div>
        </div>

        <x-modal name="position-form">
            <div class="mb-5 flex items-center justify-between">
                <h3 class="text-lg font-bold text-navy" x-text="mode === 'edit' ? 'Edit Jabatan' : 'Tambah Jabatan'"></h3>
                <button type="button" x-on:click="$dispatch('close-modal', 'position-form')" class="rounded-xl p-1.5 text-corporate hover:bg-white/70" aria-label="Tutup">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
            <form method="POST" :action="action" class="space-y-4" x-data="{ saving: false }" @submit="saving = true">
                @csrf
                <input type="hidden" name="_method" :value="mode === 'edit' ? 'PUT' : 'POST'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_id" :value="id">

                <x-form.select label="Departemen" name="department_id" :options="$departments" placeholder="Pilih departemen" x-model="form.department_id" required />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-form.input label="Nama Jabatan" name="name" x-model="form.name" placeholder="Software Engineer" required class="sm:col-span-2" />
                    <x-form.select label="Level" name="level" :options="$levels" x-model="form.level" required />
                </div>
                <x-form.textarea label="Deskripsi Pekerjaan" name="description" x-model="form.description" rows="4"
                                 placeholder="Tugas utama jabatan ini" />

                <div class="flex justify-end gap-2 pt-2">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'position-form')">Batal</x-button>
                    <x-button type="submit" icon="save" x-bind:disabled="saving">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                    </x-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
