@php
    $formState = [
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'form' => [
            'employee_id' => (string) old('employee_id', ''),
            'contract_type' => old('contract_type', 'pkwt'),
            'contract_number' => old('contract_number', ''),
            'start_date' => old('start_date', today()->toDateString()),
            'end_date' => old('end_date', today()->addYear()->subDay()->toDateString()),
            'status' => old('status', 'aktif'),
            'note' => old('note', ''),
        ],
    ];
@endphp

<x-layouts.app title="Kontrak" :breadcrumbs="['Kontrak' => null]">
    <div x-data="{
            ...@js($formState),
            loading: false,
            nextSequence: @js($nextSequence),
            suggestNumber() {
                const year = (this.form.start_date || @js(today()->toDateString())).slice(0, 4);
                return `MHK/${this.form.contract_type.toUpperCase()}/${year}/${String(this.nextSequence).padStart(3, '0')}`;
            },
            openCreate() {
                this.mode = 'create'; this.id = null;
                this.form = { employee_id: '', contract_type: 'pkwt', contract_number: '', start_date: @js(today()->toDateString()), end_date: @js(today()->addYear()->subDay()->toDateString()), status: 'aktif', note: '' };
                this.form.contract_number = this.suggestNumber();
                this.$dispatch('open-modal', 'contract-form');
            },
            openEdit(contract) {
                this.mode = 'edit'; this.id = contract.id;
                this.form = { ...contract, employee_id: String(contract.employee_id), end_date: contract.end_date ?? '', note: contract.note ?? '' };
                this.$dispatch('open-modal', 'contract-form');
            },
            get action() {
                return this.mode === 'edit' ? @js(url('kontrak')) + '/' + this.id : @js(route('contracts.store'));
            },
         }"
         x-init="@if ($errors->any()) $nextTick(() => $dispatch('open-modal', 'contract-form')) @endif">

        <x-page-header title="Kontrak" icon="file-signature" description="Kontrak kerja pegawai Mohalka Company">
            <x-slot:actions>
                <x-button icon="plus" x-on:click="openCreate()">Tambah Kontrak</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card label="Kontrak Aktif" :value="$stats['active']" icon="file-check" tone="green" />
            <x-stat-card label="Berakhir ≤ 30 Hari" :value="$stats['ending']" icon="alarm-clock" tone="amber" />
            <x-stat-card label="Berakhir / Diputus" :value="$stats['ended']" icon="file-x" tone="gray" />
        </div>

        {{-- Pengingat --}}
        @if ($endingSoon->isNotEmpty())
            <section class="glass mb-6 border-amber-200/80 p-5">
                <h2 class="mb-3 flex items-center gap-2 font-bold text-navy">
                    <i data-lucide="bell-ring" class="size-5 text-amber-500"></i> Pengingat kontrak segera berakhir
                </h2>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($endingSoon as $contract)
                        @php($daysLeft = (int) today()->diffInDays($contract->end_date))
                        <div class="flex items-center justify-between gap-3 rounded-2xl bg-white/60 p-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-navy">{{ $contract->employee->full_name }}</p>
                                <p class="text-xs text-corporate">{{ $contract->contract_number }} · {{ $contract->end_date->translatedFormat('d M Y') }}</p>
                            </div>
                            <x-badge :tone="$daysLeft <= 7 ? 'red' : 'amber'">{{ $daysLeft }} hari lagi</x-badge>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 md:grid-cols-5" @submit="loading = true">
            <x-search-input placeholder="Cari nomor kontrak atau nama pegawai..." class="md:col-span-2" />
            <x-filter-select name="status" :options="$statuses" placeholder="Semua status" />
            <x-filter-select name="type" :options="$types" placeholder="Semua jenis" />
            <x-filter-select name="ending" :options="['30' => 'Berakhir ≤ 30 hari']" placeholder="Semua masa berlaku" />
        </form>

        <div class="glass overflow-hidden transition" :class="loading && 'opacity-50'">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[56rem] text-left text-sm">
                    <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                        <tr>
                            <th class="px-6 py-4 font-semibold">Nomor Kontrak</th>
                            <th class="px-6 py-4 font-semibold">Pegawai</th>
                            <th class="px-6 py-4 font-semibold">Jenis</th>
                            <th class="px-6 py-4 font-semibold">Masa Berlaku</th>
                            <th class="px-6 py-4 font-semibold">Status</th>
                            <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/70">
                        @forelse ($contracts as $contract)
                            <tr class="hover:bg-white/40">
                                <td class="px-6 py-3 font-mono text-xs font-bold text-navy">{{ $contract->contract_number }}</td>
                                <td class="px-6 py-3">
                                    <a href="{{ route('employees.show', $contract->employee) }}" class="font-semibold text-navy hover:underline">{{ $contract->employee->full_name }}</a>
                                    <p class="text-xs text-corporate">{{ $contract->employee->department->name }}</p>
                                </td>
                                <td class="px-6 py-3"><x-badge :tone="$contract->contract_type->tone()">{{ $contract->contract_type->label() }}</x-badge></td>
                                <td class="px-6 py-3 text-ink/80">
                                    {{ $contract->start_date->translatedFormat('d M Y') }} – {{ $contract->end_date?->translatedFormat('d M Y') ?? 'tanpa batas' }}
                                </td>
                                <td class="px-6 py-3"><x-badge :tone="$contract->status->tone()">{{ $contract->status->label() }}</x-badge></td>
                                <td class="px-6 py-3">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" title="Edit"
                                                x-on:click="openEdit({{ Js::from([
                                                    'id' => $contract->id,
                                                    'employee_id' => $contract->employee_id,
                                                    'contract_type' => $contract->contract_type->value,
                                                    'contract_number' => $contract->contract_number,
                                                    'start_date' => $contract->start_date->toDateString(),
                                                    'end_date' => $contract->end_date?->toDateString(),
                                                    'status' => $contract->status->value,
                                                    'note' => $contract->note,
                                                ]) }})"
                                                class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </button>
                                        <button type="button" title="Hapus"
                                                x-on:click="$dispatch('confirm-delete', {
                                                    action: {{ Js::from(route('contracts.destroy', $contract)) }},
                                                    title: 'Hapus kontrak?',
                                                    message: {{ Js::from('Kontrak '.$contract->contract_number.' akan dihapus (diarsipkan).') }}
                                                })"
                                                class="rounded-xl p-2 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700">
                                            <i data-lucide="trash-2" class="size-4"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty-state icon="file-search" title="Kontrak tidak ditemukan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-white/70 px-6 py-4">{{ $contracts->links() }}</div>
        </div>

        <x-modal name="contract-form" max-width="max-w-xl">
            <div class="mb-5 flex items-center justify-between">
                <h3 class="text-lg font-bold text-navy" x-text="mode === 'edit' ? 'Edit Kontrak' : 'Tambah Kontrak'"></h3>
                <button type="button" x-on:click="$dispatch('close-modal', 'contract-form')" class="rounded-xl p-1.5 text-corporate hover:bg-white/70" aria-label="Tutup">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
            <form method="POST" :action="action" class="space-y-4" x-data="{ saving: false }" @submit="saving = true">
                @csrf
                <input type="hidden" name="_method" :value="mode === 'edit' ? 'PUT' : 'POST'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_id" :value="id">

                <x-form.select label="Pegawai" name="employee_id" placeholder="Pilih pegawai" x-model="form.employee_id" required
                               :options="$employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->full_name.' · '.$employee->nip])->all()" />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-form.select label="Jenis Kontrak" name="contract_type" :options="$types" x-model="form.contract_type" required
                                   x-on:change="if (mode === 'create') form.contract_number = suggestNumber()" />
                    <x-form.select label="Status" name="status" :options="$statuses" x-model="form.status" required />
                </div>
                <x-form.input label="Nomor Kontrak" name="contract_number" x-model="form.contract_number" icon="hash" required />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-form.input label="Tanggal Mulai" name="start_date" type="date" x-model="form.start_date" required />
                    <div x-show="form.contract_type !== 'pkwtt'">
                        <x-form.input label="Tanggal Berakhir" name="end_date" type="date" x-model="form.end_date" x-bind:min="form.start_date" />
                    </div>
                    <p x-show="form.contract_type === 'pkwtt'" class="self-end rounded-xl bg-mist/80 px-3 py-2.5 text-sm text-navy">PKWTT berlaku tanpa batas waktu.</p>
                </div>
                <x-form.textarea label="Catatan" name="note" x-model="form.note" rows="2" placeholder="Opsional" />
                <p class="text-xs text-ink/50">Jika status Aktif, kontrak aktif lain milik pegawai yang sama otomatis ditandai Berakhir.</p>

                <div class="flex justify-end gap-2 pt-2">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'contract-form')">Batal</x-button>
                    <x-button type="submit" icon="save" x-bind:disabled="saving">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                    </x-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
