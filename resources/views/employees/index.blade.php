<x-layouts.app title="Pegawai" :breadcrumbs="['Pegawai' => null]">
    <div x-data="{ loading: false }">
        <x-page-header title="Pegawai" icon="users"
                       :description="$isScoped ? 'Pegawai di departemen Anda' : 'Data seluruh pegawai Mohalka Company'">
            @can('create', App\Models\Employee::class)
                <x-slot:actions>
                    <x-button :href="route('employees.create')" icon="user-plus">Tambah Pegawai</x-button>
                </x-slot:actions>
            @endcan
        </x-page-header>

        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 md:grid-cols-2 xl:grid-cols-5" @submit="loading = true">
            <input type="hidden" name="sort" value="{{ request('sort') }}">
            <input type="hidden" name="direction" value="{{ request('direction') }}">
            <x-search-input placeholder="Cari nama, NIP, atau email..." class="md:col-span-2" />
            @unless ($isScoped)
                <x-filter-select name="department" :options="$departments" placeholder="Semua departemen" />
            @endunless
            <x-filter-select name="employment_status" :options="$employmentStatuses" placeholder="Semua status kepegawaian" />
            <x-filter-select name="status" :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']" placeholder="Aktif & nonaktif" />
        </form>

        <div class="glass overflow-hidden transition" :class="loading && 'opacity-50'">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[56rem] text-left text-sm">
                    <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                        <tr>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="full_name" label="Pegawai" default /></th>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="nip" label="NIP" /></th>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="department" label="Departemen / Jabatan" /></th>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="join_date" label="Bergabung" /></th>
                            <th class="px-6 py-4 font-semibold">Status</th>
                            <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/70">
                        @forelse ($employees as $employee)
                            <tr class="transition hover:bg-white/40">
                                <td class="px-6 py-3">
                                    <a href="{{ route('employees.show', $employee) }}" class="flex items-center gap-3">
                                        <x-avatar :name="$employee->full_name" :initials="$employee->initials" :src="$employee->photo_url" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-semibold text-navy hover:underline">{{ $employee->full_name }}</span>
                                            <span class="block truncate text-xs text-corporate">{{ $employee->email }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="px-6 py-3 font-mono text-xs font-semibold text-ink/80">{{ $employee->nip }}</td>
                                <td class="px-6 py-3">
                                    <p class="font-medium text-ink">{{ $employee->department->name }}</p>
                                    <p class="text-xs text-corporate">{{ $employee->position->name }}</p>
                                </td>
                                <td class="px-6 py-3 text-ink/80">{{ $employee->join_date->translatedFormat('d M Y') }}</td>
                                <td class="px-6 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <x-badge :tone="$employee->employment_status->tone()">{{ $employee->employment_status->label() }}</x-badge>
                                        @unless ($employee->is_active)
                                            <x-badge tone="red">Nonaktif</x-badge>
                                        @endunless
                                    </div>
                                </td>
                                <td class="px-6 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('employees.show', $employee) }}" title="Detail"
                                           class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                            <i data-lucide="eye" class="size-4"></i>
                                        </a>
                                        @can('update', $employee)
                                            <a href="{{ route('employees.edit', $employee) }}" title="Edit"
                                               class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                                <i data-lucide="pencil" class="size-4"></i>
                                            </a>
                                        @endcan
                                        @can('delete', $employee)
                                            <button type="button" title="Arsipkan"
                                                    x-on:click="$dispatch('confirm-delete', {
                                                        action: {{ Js::from(route('employees.destroy', $employee)) }},
                                                        title: 'Arsipkan pegawai?',
                                                        message: {{ Js::from($employee->full_name.' akan diarsipkan dan akun loginnya dinonaktifkan. Riwayat kehadiran, cuti, dan gaji tetap tersimpan.') }},
                                                        confirmLabel: 'Ya, arsipkan'
                                                    })"
                                                    class="rounded-xl p-2 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700">
                                                <i data-lucide="archive" class="size-4"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty-state icon="user-search" title="Pegawai tidak ditemukan">Ubah kata kunci atau filter pencarian.</x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-white/70 px-6 py-4">{{ $employees->links() }}</div>
        </div>
    </div>
</x-layouts.app>
