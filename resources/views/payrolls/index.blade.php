@php
    $rupiah = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $periodValue = $period->format('Y-m');
@endphp

<x-layouts.app title="Penggajian" :breadcrumbs="['Penggajian' => null]">
    <div x-data="{
            loading: false,
            slip: null,
            edit: { id: @js(old('_id')), name: @js(old('_name', '')), basic_salary: @js(old('basic_salary', 0)), allowance: @js(old('allowance', 0)), deduction: @js(old('deduction', 0)), note: @js(old('note', '')) },
            get editTotal() { return (Number(this.edit.basic_salary) || 0) + (Number(this.edit.allowance) || 0) - (Number(this.edit.deduction) || 0); },
            rupiah(value) { return 'Rp ' + Number(value || 0).toLocaleString('id-ID'); },
            openSlip(data) { this.slip = data; this.$dispatch('open-modal', 'payroll-slip'); },
            openEdit(data) { this.edit = { ...data }; this.$dispatch('open-modal', 'payroll-edit'); },
         }"
         x-init="@if ($errors->any()) $nextTick(() => $dispatch('open-modal', 'payroll-edit')) @endif">

        <x-page-header title="Penggajian" icon="wallet" :description="'Periode '.$period->translatedFormat('F Y')">
            <x-slot:actions>
                <form method="POST" action="{{ route('payrolls.generate') }}" x-data="{ sending: false }" @submit="sending = true">
                    @csrf
                    <input type="hidden" name="period" value="{{ $periodValue }}">
                    <x-button type="submit" icon="sparkles" x-bind:disabled="sending || {{ $summary['missing'] === 0 ? 'true' : 'false' }}"
                              title="Buat draft gaji untuk pegawai yang belum memiliki data gaji periode ini">
                        Generate Gaji ({{ $summary['missing'] }})
                    </x-button>
                </form>
                @if ($summary['draft'] > 0)
                    <form method="POST" action="{{ route('payrolls.pay-all') }}" x-data="{ sending: false }"
                          @submit="if (! confirm('Tandai {{ $summary['draft'] }} gaji draft periode ini sebagai sudah dibayar?')) { $event.preventDefault(); return; } sending = true">
                        @csrf
                        <input type="hidden" name="period" value="{{ $periodValue }}">
                        <x-button type="submit" variant="secondary" icon="badge-check" x-bind:disabled="sending">Bayar Semua Draft</x-button>
                    </form>
                @endif
            </x-slot:actions>
        </x-page-header>

        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="glass col-span-2 p-5 transition hover:-translate-y-1 lg:col-span-1">
                <p class="text-sm font-medium text-corporate">Total Pengeluaran Gaji</p>
                <p class="mt-2 text-2xl font-extrabold text-navy">{{ $rupiah($summary['total']) }}</p>
                <p class="mt-1 text-xs text-ink/50">{{ $summary['count'] }} pegawai</p>
            </div>
            <x-stat-card label="Sudah Dibayar" :value="$summary['paid']" icon="badge-check" tone="green" />
            <x-stat-card label="Masih Draft" :value="$summary['draft']" icon="file-clock" tone="amber" />
            <x-stat-card label="Belum Dibuat" :value="$summary['missing']" icon="user-round-x" tone="red" hint="Pegawai aktif tanpa data gaji" />
        </div>

        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 md:grid-cols-5" @submit="loading = true">
            <label class="flex items-center gap-2 rounded-xl border border-soft bg-white/70 px-3 text-sm text-corporate">
                Periode <input type="month" name="period" value="{{ $periodValue }}" x-on:change="$el.form.requestSubmit()" class="w-full bg-transparent py-2.5 text-ink focus:outline-none">
            </label>
            <x-search-input placeholder="Cari nama atau NIP..." class="md:col-span-2" />
            <x-filter-select name="department" :options="$departments" placeholder="Semua departemen" />
            <x-filter-select name="status" :options="$statuses" placeholder="Semua status" />
        </form>

        <div class="glass overflow-hidden transition" :class="loading && 'opacity-50'">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] text-left text-sm">
                    <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                        <tr>
                            <th class="px-6 py-4 font-semibold">Pegawai</th>
                            <th class="px-4 py-4 text-right font-semibold">Gaji Pokok</th>
                            <th class="px-4 py-4 text-right font-semibold">Tunjangan</th>
                            <th class="px-4 py-4 text-right font-semibold">Potongan</th>
                            <th class="px-4 py-4 text-right font-semibold">Total</th>
                            <th class="px-4 py-4 font-semibold">Status</th>
                            <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/70">
                        @forelse ($payrolls as $payroll)
                            @php
                                $slip = [
                                    'name' => $payroll->employee->full_name,
                                    'nip' => $payroll->employee->nip,
                                    'position' => $payroll->employee->position->name.' · '.$payroll->employee->department->name,
                                    'period' => $payroll->period->translatedFormat('F Y'),
                                    'basic_salary' => (float) $payroll->basic_salary,
                                    'allowance' => (float) $payroll->allowance,
                                    'deduction' => (float) $payroll->deduction,
                                    'total' => (float) $payroll->total,
                                    'status' => $payroll->status->label(),
                                    'paid_at' => $payroll->paid_at?->translatedFormat('d F Y H:i'),
                                    'note' => $payroll->note,
                                ];
                            @endphp
                            <tr class="hover:bg-white/40">
                                <td class="px-6 py-3">
                                    <p class="font-semibold text-navy">{{ $payroll->employee->full_name }}</p>
                                    <p class="text-xs text-corporate">{{ $payroll->employee->nip }} · {{ $payroll->employee->department->name }}</p>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-ink/80">{{ $rupiah($payroll->basic_salary) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-emerald-700">+{{ $rupiah($payroll->allowance) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-rose-600">−{{ $rupiah($payroll->deduction) }}</td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums text-navy">{{ $rupiah($payroll->total) }}</td>
                                <td class="px-4 py-3"><x-badge :tone="$payroll->status->tone()">{{ $payroll->status->label() }}</x-badge></td>
                                <td class="px-6 py-3">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" title="Lihat slip" x-on:click="openSlip({{ Js::from($slip) }})"
                                                class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                            <i data-lucide="receipt" class="size-4"></i>
                                        </button>
                                        @can('update', $payroll)
                                            <button type="button" title="Edit"
                                                    x-on:click="openEdit({{ Js::from([
                                                        'id' => $payroll->id,
                                                        'name' => $payroll->employee->full_name,
                                                        'basic_salary' => (int) $payroll->basic_salary,
                                                        'allowance' => (int) $payroll->allowance,
                                                        'deduction' => (int) $payroll->deduction,
                                                        'note' => $payroll->note,
                                                    ]) }})"
                                                    class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                                <i data-lucide="pencil" class="size-4"></i>
                                            </button>
                                            <form method="POST" action="{{ route('payrolls.pay', $payroll) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Tandai dibayar" class="rounded-xl p-2 text-emerald-600 transition hover:bg-emerald-50">
                                                    <i data-lucide="badge-check" class="size-4"></i>
                                                </button>
                                            </form>
                                        @endcan
                                        @can('delete', $payroll)
                                            <button type="button" title="Hapus draft"
                                                    x-on:click="$dispatch('confirm-delete', {
                                                        action: {{ Js::from(route('payrolls.destroy', $payroll)) }},
                                                        title: 'Hapus draft gaji?',
                                                        message: {{ Js::from('Draft gaji '.$payroll->employee->full_name.' periode '.$payroll->period->translatedFormat('F Y').' akan dihapus.') }}
                                                    })"
                                                    class="rounded-xl p-2 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700">
                                                <i data-lucide="trash-2" class="size-4"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-empty-state icon="wallet" title="Belum ada data gaji pada periode ini">
                                        Klik “Generate Gaji” untuk membuat draft gaji pegawai aktif.
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-white/70 px-6 py-4">{{ $payrolls->links() }}</div>
        </div>

        @include('payrolls._slip-modal')

        {{-- Modal edit draft --}}
        <x-modal name="payroll-edit" title="Edit Draft Gaji">
            <form method="POST" :action="@js(url('penggajian')) + '/' + edit.id" class="space-y-4" x-data="{ saving: false }" @submit="saving = true">
                @csrf
                @method('PUT')
                <input type="hidden" name="_id" :value="edit.id">
                <input type="hidden" name="_name" :value="edit.name">
                <p class="rounded-2xl bg-white/60 px-4 py-3 font-semibold text-navy" x-text="edit.name"></p>
                <x-form.input label="Gaji Pokok (Rp)" name="basic_salary" type="number" min="0" step="1000" x-model.number="edit.basic_salary" required />
                <div class="grid grid-cols-2 gap-4">
                    <x-form.input label="Tunjangan (Rp)" name="allowance" type="number" min="0" step="1000" x-model.number="edit.allowance" required />
                    <x-form.input label="Potongan (Rp)" name="deduction" type="number" min="0" step="1000" x-model.number="edit.deduction" required />
                </div>
                <x-form.input label="Catatan" name="note" x-model="edit.note" placeholder="Opsional" />
                <div class="flex items-center justify-between rounded-2xl bg-navy px-4 py-3 text-white">
                    <span class="text-sm">Total diterima</span>
                    <span class="text-lg font-extrabold" x-text="rupiah(editTotal)"></span>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'payroll-edit')">Batal</x-button>
                    <x-button type="submit" icon="save" x-bind:disabled="saving || editTotal < 0">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                    </x-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
