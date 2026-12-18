@php
    $breadcrumbs = auth()->user()->can('viewAny', App\Models\Employee::class)
        ? ['Pegawai' => route('employees.index'), $employee->full_name => null]
        : ['Profil Saya' => null];
    $tabs = ['profil' => 'Profil', 'kehadiran' => 'Kehadiran', 'cuti' => 'Cuti', 'kontrak' => 'Kontrak'];
    if ($canViewSalary) {
        $tabs['gaji'] = 'Gaji';
    }
    $rupiah = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
@endphp

<x-layouts.app :title="$employee->full_name" :breadcrumbs="$breadcrumbs">
    {{-- Kartu profil --}}
    <section class="glass relative mb-6 overflow-hidden">
        <div class="h-28 bg-gradient-to-r from-navy via-[#3b4d82] to-corporate sm:h-32"></div>
        <div class="px-6 pb-6 sm:px-8">
            <div class="-mt-14 flex flex-col gap-5 sm:-mt-16 sm:flex-row sm:items-end">
                @if ($employee->photo_url)
                    <img src="{{ $employee->photo_url }}" alt="{{ $employee->full_name }}"
                         class="size-28 rounded-3xl object-cover shadow-xl ring-4 ring-white sm:size-32">
                @else
                    <span class="flex size-28 items-center justify-center rounded-3xl bg-gradient-to-br from-corporate to-navy text-4xl font-extrabold text-white shadow-xl ring-4 ring-white sm:size-32">
                        {{ $employee->initials }}
                    </span>
                @endif
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-extrabold text-navy">{{ $employee->full_name }}</h1>
                        @if ($employee->is_active)
                            <x-badge tone="green"><i data-lucide="circle-check" class="size-3.5"></i> Aktif</x-badge>
                        @else
                            <x-badge tone="red">Nonaktif</x-badge>
                        @endif
                    </div>
                    <p class="text-corporate">{{ $employee->position->name }} · {{ $employee->department->name }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @can('update', $employee)
                        <x-button :href="route('employees.edit', $employee)" icon="pencil">Edit</x-button>
                    @endcan
                    @can('delete', $employee)
                        <x-button variant="secondary" icon="archive" class="!text-rose-600"
                                  x-data x-on:click="$dispatch('confirm-delete', {
                                      action: {{ Js::from(route('employees.destroy', $employee)) }},
                                      title: 'Arsipkan pegawai?',
                                      message: {{ Js::from($employee->full_name.' akan diarsipkan dan akun loginnya dinonaktifkan.') }},
                                      confirmLabel: 'Ya, arsipkan'
                                  })">
                            Arsipkan
                        </x-button>
                    @endcan
                </div>
            </div>

            <dl class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ([
                    ['id-card', 'NIP', $employee->nip],
                    ['calendar', 'Bergabung', $employee->join_date->translatedFormat('d F Y')],
                    ['hourglass', 'Masa kerja', $employee->join_date->locale('id')->diffForHumans(now(), \Carbon\CarbonInterface::DIFF_ABSOLUTE, false, 2)],
                    ['file-signature', 'Status', $employee->employment_status->label()],
                ] as [$icon, $label, $value])
                    <div class="rounded-2xl bg-white/60 p-3">
                        <dt class="flex items-center gap-1.5 text-xs font-semibold text-corporate"><i data-lucide="{{ $icon }}" class="size-3.5"></i> {{ $label }}</dt>
                        <dd class="mt-0.5 font-semibold text-navy">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Tabs --}}
    <div x-data="{ tab: 'profil' }">
        <div class="glass-thin mb-6 inline-flex flex-wrap gap-1 rounded-2xl p-1.5">
            @foreach ($tabs as $key => $label)
                <button type="button" x-on:click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-navy text-white shadow-lg shadow-navy/20' : 'text-corporate hover:bg-white/70 hover:text-navy'"
                        class="rounded-xl px-4 py-2 text-sm font-semibold transition">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Profil --}}
        <div x-show="tab === 'profil'" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="glass p-6">
                <h2 class="mb-4 font-bold text-navy">Data Pribadi</h2>
                <dl class="divide-y divide-white/70 text-sm">
                    @foreach ([
                        'Jenis kelamin' => $employee->gender->label(),
                        'Tempat, tanggal lahir' => $employee->birth_place.', '.$employee->birth_date->translatedFormat('d F Y'),
                        'Usia' => $employee->birth_date->age.' tahun',
                        'Pendidikan terakhir' => $employee->education->label(),
                        'Email' => $employee->email,
                        'Telepon' => $employee->phone,
                        'Alamat' => $employee->address,
                    ] as $label => $value)
                        <div class="grid grid-cols-3 gap-3 py-2.5">
                            <dt class="text-corporate">{{ $label }}</dt>
                            <dd class="col-span-2 font-medium text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
            <section class="glass p-6">
                <h2 class="mb-4 font-bold text-navy">Data Pekerjaan</h2>
                <dl class="divide-y divide-white/70 text-sm">
                    @foreach ([
                        'Departemen' => $employee->department->name,
                        'Jabatan' => $employee->position->name,
                        'Level' => $employee->position->level->label(),
                        'Status kepegawaian' => $employee->employment_status->label(),
                        'Jenis kontrak' => $employee->contract_type->label(),
                        'Kontrak aktif' => $employee->activeContract
                            ? $employee->activeContract->contract_number.($employee->activeContract->end_date ? ' (s.d. '.$employee->activeContract->end_date->translatedFormat('d M Y').')' : ' (tanpa batas waktu)')
                            : '-',
                        'Akun login' => $employee->user ? $employee->user->email.' · '.$employee->user->role->label() : 'Belum memiliki akun',
                    ] as $label => $value)
                        <div class="grid grid-cols-3 gap-3 py-2.5">
                            <dt class="text-corporate">{{ $label }}</dt>
                            <dd class="col-span-2 font-medium text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>

        {{-- Kehadiran --}}
        <div x-show="tab === 'kehadiran'" x-cloak class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <section class="glass p-6">
                <h2 class="mb-4 font-bold text-navy">Bulan Ini</h2>
                <div class="space-y-3">
                    @foreach ($attendanceSummary as $item)
                        <div class="flex items-center justify-between rounded-xl bg-white/60 px-3 py-2 text-sm">
                            <x-badge :tone="$item['tone']">{{ $item['label'] }}</x-badge>
                            <span class="font-bold text-navy">{{ $item['count'] }} hari</span>
                        </div>
                    @endforeach
                </div>
            </section>
            <section class="glass overflow-hidden lg:col-span-2">
                <h2 class="px-6 pt-6 font-bold text-navy">15 Catatan Terakhir</h2>
                <div class="overflow-x-auto p-2">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-corporate">
                            <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Masuk</th><th class="px-4 py-3">Pulang</th><th class="px-4 py-3">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-white/70">
                            @forelse ($attendances as $attendance)
                                <tr>
                                    <td class="px-4 py-2.5 font-medium text-ink">{{ $attendance->date->translatedFormat('D, d M Y') }}</td>
                                    <td class="px-4 py-2.5 text-ink/80">{{ $attendance->check_in ? substr($attendance->check_in, 0, 5) : '-' }}</td>
                                    <td class="px-4 py-2.5 text-ink/80">{{ $attendance->check_out ? substr($attendance->check_out, 0, 5) : '-' }}</td>
                                    <td class="px-4 py-2.5"><x-badge :tone="$attendance->status->tone()">{{ $attendance->status->label() }}</x-badge></td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><x-empty-state icon="calendar-x" title="Belum ada catatan kehadiran" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Cuti --}}
        <section x-show="tab === 'cuti'" x-cloak class="glass overflow-hidden">
            <div class="overflow-x-auto p-2">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-corporate">
                        <tr><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Lama</th><th class="px-4 py-3">Alasan</th><th class="px-4 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-white/70">
                        @forelse ($leaveRequests as $leaveRequest)
                            <tr>
                                <td class="px-4 py-3 font-medium text-navy">{{ $leaveRequest->leave_type->label() }}</td>
                                <td class="px-4 py-3 text-ink/80">{{ $leaveRequest->start_date->translatedFormat('d M') }} – {{ $leaveRequest->end_date->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3 text-ink/80">{{ $leaveRequest->days }} hari</td>
                                <td class="max-w-xs px-4 py-3 text-ink/70">{{ $leaveRequest->reason }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :tone="$leaveRequest->status->tone()">{{ $leaveRequest->status->label() }}</x-badge>
                                    @if ($leaveRequest->approver)
                                        <p class="mt-1 text-xs text-corporate">oleh {{ $leaveRequest->approver->name }}</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty-state icon="plane" title="Belum ada pengajuan cuti" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Kontrak --}}
        <section x-show="tab === 'kontrak'" x-cloak class="glass p-6">
            <ol class="relative space-y-5 border-l-2 border-soft pl-6">
                @forelse ($contracts as $contract)
                    <li class="relative">
                        <span @class([
                            'absolute -left-[1.95rem] top-1 size-3.5 rounded-full ring-4 ring-white',
                            'bg-emerald-500' => $contract->status === App\Enums\ContractStatus::Active,
                            'bg-soft' => $contract->status !== App\Enums\ContractStatus::Active,
                        ])></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-mono text-sm font-bold text-navy">{{ $contract->contract_number }}</p>
                            <x-badge :tone="$contract->status->tone()">{{ $contract->status->label() }}</x-badge>
                            <x-badge tone="gray">{{ $contract->contract_type->label() }}</x-badge>
                        </div>
                        <p class="mt-1 text-sm text-ink/70">
                            {{ $contract->start_date->translatedFormat('d F Y') }} – {{ $contract->end_date?->translatedFormat('d F Y') ?? 'tanpa batas waktu' }}
                        </p>
                        @if ($contract->note)<p class="text-xs text-corporate">{{ $contract->note }}</p>@endif
                    </li>
                @empty
                    <li><x-empty-state icon="file-x" title="Belum ada kontrak" /></li>
                @endforelse
            </ol>
        </section>

        {{-- Gaji (dibatasi) --}}
        @if ($canViewSalary)
            <section x-show="tab === 'gaji'" x-cloak class="glass overflow-hidden">
                <div class="overflow-x-auto p-2">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-corporate">
                            <tr>
                                <th class="px-4 py-3">Periode</th><th class="px-4 py-3 text-right">Gaji Pokok</th><th class="px-4 py-3 text-right">Tunjangan</th>
                                <th class="px-4 py-3 text-right">Potongan</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/70">
                            @forelse ($payrolls as $payroll)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-navy">{{ $payroll->period->translatedFormat('F Y') }}</td>
                                    <td class="px-4 py-3 text-right text-ink/80">{{ $rupiah($payroll->basic_salary) }}</td>
                                    <td class="px-4 py-3 text-right text-emerald-700">+{{ $rupiah($payroll->allowance) }}</td>
                                    <td class="px-4 py-3 text-right text-rose-600">−{{ $rupiah($payroll->deduction) }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-navy">{{ $rupiah($payroll->total) }}</td>
                                    <td class="px-4 py-3"><x-badge :tone="$payroll->status->tone()">{{ $payroll->status->label() }}</x-badge></td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><x-empty-state icon="wallet" title="Belum ada data gaji" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
