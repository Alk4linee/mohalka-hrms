@php
    $rupiah = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $latest = $payrolls->first();
@endphp

<x-layouts.app title="Gaji Saya" :breadcrumbs="['Penggajian' => null]">
    <div x-data="{
            slip: null,
            rupiah(value) { return 'Rp ' + Number(value || 0).toLocaleString('id-ID'); },
            openSlip(data) { this.slip = data; this.$dispatch('open-modal', 'payroll-slip'); },
         }">
        <x-page-header title="Gaji Saya" icon="wallet" description="Riwayat penggajian pribadi. Informasi ini hanya dapat dilihat oleh Anda, HRD, dan Administrator." />

        @if (! $employee)
            <div class="glass"><x-empty-state icon="user-x" title="Akun belum terhubung dengan data pegawai" /></div>
        @else
            @if ($latest)
                <section class="glass relative mb-6 overflow-hidden p-6">
                    <div class="pointer-events-none absolute -right-10 -top-16 size-56 rounded-full bg-soft/60 blur-3xl"></div>
                    <p class="text-sm font-semibold text-corporate">Gaji terakhir · {{ $latest->period->translatedFormat('F Y') }}</p>
                    <p class="mt-1 text-4xl font-extrabold text-navy">{{ $rupiah($latest->total) }}</p>
                    <x-badge :tone="$latest->status->tone()" class="mt-2">{{ $latest->status->label() }}</x-badge>
                </section>
            @endif

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($payrolls as $payroll)
                    <button type="button"
                            x-on:click="openSlip({{ Js::from([
                                'name' => $employee->full_name,
                                'nip' => $employee->nip,
                                'position' => $employee->position->name.' · '.$employee->department->name,
                                'period' => $payroll->period->translatedFormat('F Y'),
                                'basic_salary' => (float) $payroll->basic_salary,
                                'allowance' => (float) $payroll->allowance,
                                'deduction' => (float) $payroll->deduction,
                                'total' => (float) $payroll->total,
                                'status' => $payroll->status->label(),
                                'paid_at' => $payroll->paid_at?->translatedFormat('d F Y H:i'),
                                'note' => $payroll->note,
                            ]) }})"
                            class="glass p-5 text-left transition hover:-translate-y-1 hover:shadow-[var(--shadow-glass-lg)]">
                        <div class="mb-3 flex items-center justify-between">
                            <p class="font-bold text-navy">{{ $payroll->period->translatedFormat('F Y') }}</p>
                            <x-badge :tone="$payroll->status->tone()">{{ $payroll->status->label() }}</x-badge>
                        </div>
                        <p class="text-2xl font-extrabold tabular-nums text-navy">{{ $rupiah($payroll->total) }}</p>
                        <p class="mt-2 flex items-center gap-1 text-xs font-semibold text-corporate"><i data-lucide="receipt" class="size-3.5"></i> Lihat slip</p>
                    </button>
                @empty
                    <div class="glass md:col-span-2 xl:col-span-3"><x-empty-state icon="wallet" title="Belum ada data gaji" /></div>
                @endforelse
            </div>

            <div class="mt-6">{{ $payrolls->links() }}</div>
        @endif

        @include('payrolls._slip-modal')
    </div>
</x-layouts.app>
