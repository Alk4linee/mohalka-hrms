@php
    $user = auth()->user();
    $isEmployee = $user->hasRole(App\Enums\Role::Employee);
    $formState = [
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'form' => [
            'employee_id' => (string) old('employee_id', ''),
            'date' => old('date', today()->toDateString()),
            'status' => old('status', 'hadir'),
            'check_in' => old('check_in', '08:00'),
            'check_out' => old('check_out', '17:00'),
            'note' => old('note', ''),
        ],
    ];
    $tabUrl = fn ($tab) => request()->fullUrlWithQuery(['tab' => $tab, 'page' => null, 'status' => null]);
    $time = fn ($value) => $value ? substr($value, 0, 5) : '–';
@endphp

<x-layouts.app title="Kehadiran" :breadcrumbs="['Kehadiran' => null]">
    <div x-data="{
            ...@js($formState),
            loading: false,
            openCreate() {
                this.mode = 'create'; this.id = null;
                this.form = { employee_id: '', date: @js(today()->toDateString()), status: 'hadir', check_in: '08:00', check_out: '17:00', note: '' };
                this.$dispatch('open-modal', 'attendance-form');
            },
            openEdit(row) {
                this.mode = 'edit'; this.id = row.id;
                this.form = { employee_id: String(row.employee_id), date: row.date, status: row.status, check_in: row.check_in ?? '', check_out: row.check_out ?? '', note: row.note ?? '' };
                this.$dispatch('open-modal', 'attendance-form');
            },
            get needsTime() { return ['hadir', 'terlambat'].includes(this.form.status); },
            get action() {
                return this.mode === 'edit' ? @js(url('kehadiran')) + '/' + this.id : @js(route('attendances.store'));
            },
         }"
         x-init="@if ($errors->any()) $nextTick(() => $dispatch('open-modal', 'attendance-form')) @endif">

        <x-page-header title="Kehadiran" icon="calendar-check"
                       :description="'Periode '.$from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y')">
            @if ($canManage)
                <x-slot:actions>
                    <x-button icon="plus" x-on:click="openCreate()">Tambah Kehadiran</x-button>
                </x-slot:actions>
            @endif
        </x-page-header>

        {{-- Absen mandiri --}}
        @if ($canClockIn)
            <section class="glass relative mb-6 overflow-hidden p-6"
                     x-data="{ now: new Date(), init() { setInterval(() => this.now = new Date(), 1000) } }">
                <div class="pointer-events-none absolute -right-10 -top-16 size-56 rounded-full bg-soft/60 blur-3xl"></div>
                <div class="relative flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
                    <div class="flex items-center gap-4">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-navy text-white shadow-lg shadow-navy/25">
                            <i data-lucide="clock-4" class="size-7"></i>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-corporate">{{ today()->translatedFormat('l, d F Y') }}</p>
                            <p class="text-3xl font-extrabold tabular-nums text-navy"
                               x-text="now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })">--:--:--</p>
                            <p class="text-xs text-ink/60">Jam masuk {{ config('hrms.work_start') }} · toleransi {{ config('hrms.late_tolerance_minutes') }} menit</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        @if ($todayAttendance)
                            <div class="rounded-2xl bg-white/60 px-4 py-2 text-sm">
                                <x-badge :tone="$todayAttendance->status->tone()">{{ $todayAttendance->status->label() }}</x-badge>
                                <span class="ml-2 text-ink/70">Masuk <strong class="text-navy">{{ $time($todayAttendance->check_in) }}</strong>
                                    · Pulang <strong class="text-navy">{{ $time($todayAttendance->check_out) }}</strong></span>
                            </div>
                        @endif

                        @if (! $todayAttendance)
                            <form method="POST" action="{{ route('attendances.clock-in') }}" x-data="{ sending: false }" @submit="sending = true">
                                @csrf
                                <x-button type="submit" icon="log-in" size="lg" x-bind:disabled="sending">Absen Masuk</x-button>
                            </form>
                        @elseif ($todayAttendance->check_in && ! $todayAttendance->check_out)
                            <form method="POST" action="{{ route('attendances.clock-out') }}" x-data="{ sending: false }" @submit="sending = true">
                                @csrf
                                <x-button type="submit" icon="log-out" size="lg" variant="secondary" x-bind:disabled="sending">Absen Pulang</x-button>
                            </form>
                        @elseif (! $todayAttendance->check_in)
                            <p class="max-w-xs text-sm text-ink/70">Hari ini Anda tercatat <strong>{{ strtolower($todayAttendance->status->label()) }}</strong>, jadi absen tidak diperlukan. Hubungi HRD jika ini keliru.</p>
                        @else
                            <p class="flex items-center gap-1.5 text-sm font-semibold text-emerald-600"><i data-lucide="circle-check" class="size-4"></i> Absen hari ini sudah lengkap</p>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- Tab daftar / rekap --}}
        @unless ($isEmployee)
            <div class="glass-thin mb-4 inline-flex gap-1 rounded-2xl p-1.5">
                @foreach (['daftar' => 'Daftar Kehadiran', 'rekap' => 'Rekap per Pegawai'] as $key => $label)
                    <a href="{{ $tabUrl($key) }}" @class([
                        'rounded-xl px-4 py-2 text-sm font-semibold transition',
                        'bg-navy text-white shadow-lg shadow-navy/20' => $tab === $key,
                        'text-corporate hover:bg-white/70 hover:text-navy' => $tab !== $key,
                    ])>{{ $label }}</a>
                @endforeach
            </div>
        @endunless

        {{-- Filter --}}
        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-6" @submit="loading = true">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label class="flex items-center gap-2 rounded-xl border border-soft bg-white/70 px-3 text-sm text-corporate">
                Dari <input type="date" name="from" value="{{ $from->toDateString() }}" x-on:change="$el.form.requestSubmit()" class="w-full bg-transparent py-2.5 text-ink focus:outline-none">
            </label>
            <label class="flex items-center gap-2 rounded-xl border border-soft bg-white/70 px-3 text-sm text-corporate">
                s.d. <input type="date" name="to" value="{{ $to->toDateString() }}" x-on:change="$el.form.requestSubmit()" class="w-full bg-transparent py-2.5 text-ink focus:outline-none">
            </label>
            @unless ($isEmployee)
                <x-search-input placeholder="Cari nama atau NIP..." class="xl:col-span-2" />
            @endunless
            @if ($user->hasRole(App\Enums\Role::Admin, App\Enums\Role::Hrd))
                <x-filter-select name="department" :options="$departments" placeholder="Semua departemen" />
            @endif
            @if ($tab === 'daftar')
                <x-filter-select name="status" :options="$statuses" placeholder="Semua status" />
            @endif
        </form>

        {{-- Ringkasan --}}
        <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-5">
            @foreach ($summary as $item)
                <div class="glass flex items-center justify-between px-4 py-3">
                    <x-badge :tone="$item['status']->tone()">{{ $item['status']->label() }}</x-badge>
                    <span class="text-xl font-extrabold text-navy">{{ $item['count'] }}</span>
                </div>
            @endforeach
        </div>

        <div class="glass overflow-hidden transition" :class="loading && 'opacity-50'">
            @if ($tab === 'rekap')
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[52rem] text-left text-sm">
                        <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Pegawai</th>
                                @foreach (App\Enums\AttendanceStatus::cases() as $status)
                                    <th class="px-4 py-4 text-center font-semibold">{{ $status->label() }}</th>
                                @endforeach
                                <th class="px-6 py-4 font-semibold">Tingkat Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/70">
                            @forelse ($employeesRecap as $employee)
                                @php
                                    $rows = $recapRows->get($employee->id, collect())->pluck('aggregate', 'status');
                                    $total = (int) $rows->sum();
                                    $present = (int) (($rows['hadir'] ?? 0) + ($rows['terlambat'] ?? 0));
                                    $rate = $total > 0 ? round($present / $total * 100, 1) : 0;
                                @endphp
                                <tr class="hover:bg-white/40">
                                    <td class="px-6 py-3">
                                        <p class="font-semibold text-navy">{{ $employee->full_name }}</p>
                                        <p class="text-xs text-corporate">{{ $employee->nip }} · {{ $employee->department->name }}</p>
                                    </td>
                                    @foreach (App\Enums\AttendanceStatus::cases() as $status)
                                        <td class="px-4 py-3 text-center font-semibold text-ink/80">{{ $rows[$status->value] ?? 0 }}</td>
                                    @endforeach
                                    <td class="px-6 py-3">
                                        <div class="flex items-center gap-3">
                                            <x-progress-bar :percent="$rate" :tone="$rate >= 90 ? 'green' : ($rate >= 75 ? 'amber' : 'red')" class="w-28" />
                                            <span class="font-bold text-navy">{{ $rate }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><x-empty-state icon="users" title="Tidak ada pegawai" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-white/70 px-6 py-4">{{ $employeesRecap->links() }}</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left text-sm">
                        <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Tanggal</th>
                                @unless ($isEmployee)<th class="px-6 py-4 font-semibold">Pegawai</th>@endunless
                                <th class="px-6 py-4 font-semibold">Masuk</th>
                                <th class="px-6 py-4 font-semibold">Pulang</th>
                                <th class="px-6 py-4 font-semibold">Status</th>
                                <th class="px-6 py-4 font-semibold">Keterangan</th>
                                @if ($canManage)<th class="px-6 py-4 text-right font-semibold">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/70">
                            @forelse ($attendances as $attendance)
                                <tr class="hover:bg-white/40">
                                    <td class="px-6 py-3 font-medium text-ink">{{ $attendance->date->translatedFormat('D, d M Y') }}</td>
                                    @unless ($isEmployee)
                                        <td class="px-6 py-3">
                                            <p class="font-semibold text-navy">{{ $attendance->employee->full_name }}</p>
                                            <p class="text-xs text-corporate">{{ $attendance->employee->department->name }}</p>
                                        </td>
                                    @endunless
                                    <td class="px-6 py-3 tabular-nums text-ink/80">{{ $time($attendance->check_in) }}</td>
                                    <td class="px-6 py-3 tabular-nums text-ink/80">{{ $time($attendance->check_out) }}</td>
                                    <td class="px-6 py-3"><x-badge :tone="$attendance->status->tone()">{{ $attendance->status->label() }}</x-badge></td>
                                    <td class="px-6 py-3 text-ink/60">{{ $attendance->note ?: '–' }}</td>
                                    @if ($canManage)
                                        <td class="px-6 py-3">
                                            <div class="flex justify-end gap-1">
                                                <button type="button" title="Edit"
                                                        x-on:click="openEdit({{ Js::from([
                                                            'id' => $attendance->id,
                                                            'employee_id' => $attendance->employee_id,
                                                            'date' => $attendance->date->toDateString(),
                                                            'status' => $attendance->status->value,
                                                            'check_in' => $attendance->check_in ? substr($attendance->check_in, 0, 5) : null,
                                                            'check_out' => $attendance->check_out ? substr($attendance->check_out, 0, 5) : null,
                                                            'note' => $attendance->note,
                                                        ]) }})"
                                                        class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                                    <i data-lucide="pencil" class="size-4"></i>
                                                </button>
                                                <button type="button" title="Hapus"
                                                        x-on:click="$dispatch('confirm-delete', {
                                                            action: {{ Js::from(route('attendances.destroy', $attendance)) }},
                                                            title: 'Hapus catatan kehadiran?',
                                                            message: {{ Js::from('Kehadiran '.$attendance->employee->full_name.' tanggal '.$attendance->date->translatedFormat('d M Y').' akan dihapus.') }}
                                                        })"
                                                        class="rounded-xl p-2 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700">
                                                    <i data-lucide="trash-2" class="size-4"></i>
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="7"><x-empty-state icon="calendar-x" title="Tidak ada catatan kehadiran">Ubah periode atau filter.</x-empty-state></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-white/70 px-6 py-4">{{ $attendances->links() }}</div>
            @endif
        </div>

        {{-- Modal tambah / edit (Admin & HRD) --}}
        @if ($canManage)
            <x-modal name="attendance-form">
                <div class="mb-5 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-navy" x-text="mode === 'edit' ? 'Edit Kehadiran' : 'Tambah Kehadiran'"></h3>
                    <button type="button" x-on:click="$dispatch('close-modal', 'attendance-form')" class="rounded-xl p-1.5 text-corporate hover:bg-white/70" aria-label="Tutup">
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
                    <div class="grid grid-cols-2 gap-4">
                        <x-form.input label="Tanggal" name="date" type="date" x-model="form.date" :max="today()->toDateString()" required />
                        <x-form.select label="Status" name="status" :options="$statuses" x-model="form.status" required />
                    </div>
                    <div class="grid grid-cols-2 gap-4" x-show="needsTime">
                        <x-form.input label="Jam Masuk" name="check_in" type="time" x-model="form.check_in" />
                        <x-form.input label="Jam Pulang" name="check_out" type="time" x-model="form.check_out" />
                    </div>
                    <x-form.input label="Keterangan" name="note" x-model="form.note" placeholder="Opsional" />

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'attendance-form')">Batal</x-button>
                        <x-button type="submit" icon="save" x-bind:disabled="saving">
                            <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                        </x-button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
