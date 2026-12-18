<x-layouts.app title="Dashboard" :breadcrumbs="['Dashboard' => null]">
    @if (! $employee)
        <div class="glass p-8">
            <x-empty-state icon="user-x" title="Akun belum terhubung dengan data pegawai">
                Hubungi HRD agar akun Anda dihubungkan dengan data kepegawaian.
            </x-empty-state>
        </div>
    @else
        {{-- Profil singkat --}}
        <section class="glass relative mb-6 overflow-hidden p-6 sm:p-8">
            <div class="pointer-events-none absolute -right-10 -top-20 size-72 rounded-full bg-soft/60 blur-3xl"></div>
            <div class="relative flex flex-col gap-6 md:flex-row md:items-center">
                <x-avatar :name="$employee->full_name" :initials="$employee->initials" :src="$employee->photo_url" size="xl" />
                <div class="flex-1">
                    <p class="text-sm font-semibold text-corporate">{{ $greeting }},</p>
                    <h1 class="text-2xl font-extrabold text-navy sm:text-3xl">{{ $employee->full_name }}</h1>
                    <p class="mt-1 text-corporate">{{ $employee->position->name }} · {{ $employee->department->name }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-badge tone="navy"><i data-lucide="id-card" class="size-3.5"></i> {{ $employee->nip }}</x-badge>
                        <x-badge :tone="$employee->employment_status->tone()">{{ $employee->employment_status->label() }}</x-badge>
                        <x-badge tone="gray">Bergabung {{ $employee->join_date->translatedFormat('d F Y') }}</x-badge>
                        @if ($employee->activeContract?->end_date)
                            <x-badge tone="amber">Kontrak s.d. {{ $employee->activeContract->end_date->translatedFormat('d M Y') }}</x-badge>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('leave-requests.index', ['ajukan' => 1])" icon="plane">Ajukan Cuti</x-button>
                    <x-button :href="route('attendances.index')" icon="clock-4" variant="secondary">Absen</x-button>
                </div>
            </div>
        </section>

        {{-- Statistik pribadi --}}
        <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="glass p-5 transition duration-300 hover:-translate-y-1">
                <p class="text-sm font-medium text-corporate">Kehadiran Bulan Ini</p>
                <p class="mt-2 text-3xl font-extrabold text-navy">{{ $attendanceThisMonth['presentRate'] }}%</p>
                <x-progress-bar :percent="$attendanceThisMonth['presentRate']" tone="green" class="mt-3" />
            </div>
            <x-stat-card label="Sisa Cuti Tahunan" :value="$leave['remaining']" icon="calendar-days" tone="blue" :hint="'Terpakai '.$leave['used'].' dari '.$leave['quota'].' hari'" />
            <x-stat-card label="Cuti Menunggu" :value="$leave['pending']" icon="hourglass" tone="amber" hint="Belum diputuskan" />
            <div class="glass p-5 transition duration-300 hover:-translate-y-1">
                <p class="text-sm font-medium text-corporate">Gaji Terakhir</p>
                @if ($latestPayroll)
                    <p class="mt-2 text-2xl font-extrabold text-navy">Rp {{ number_format($latestPayroll->total, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-ink/50">Periode {{ $latestPayroll->period->translatedFormat('F Y') }} · {{ $latestPayroll->status->label() }}</p>
                @else
                    <p class="mt-2 text-sm text-ink/50">Belum ada data gaji.</p>
                @endif
            </div>
        </section>

        <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="glass p-6 xl:col-span-2">
                <div class="mb-4">
                    <h2 class="font-bold text-navy">Riwayat Kehadiran Saya</h2>
                    <p class="text-xs text-corporate">6 bulan terakhir</p>
                </div>
                <div class="h-72"><canvas id="myAttendanceChart"></canvas></div>
            </div>

            <div class="glass p-6">
                <h2 class="mb-4 font-bold text-navy">Kehadiran Bulan Ini</h2>
                <div class="space-y-4">
                    @foreach ($attendanceThisMonth['items'] as $item)
                        <div>
                            <div class="mb-1.5 flex justify-between text-sm">
                                <span class="font-medium text-ink/80">{{ $item['label'] }}</span>
                                <span class="font-semibold text-navy">{{ $item['count'] }} hari</span>
                            </div>
                            <x-progress-bar :percent="$item['percent']" :tone="$item['tone']" />
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="glass p-6 xl:col-span-3">
                <h2 class="mb-4 font-bold text-navy">Pengajuan Cuti Terakhir</h2>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                    @forelse ($recentLeaves as $leaveRequest)
                        <div class="rounded-2xl bg-white/60 p-4">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-navy">{{ $leaveRequest->leave_type->label() }}</p>
                                <x-badge :tone="$leaveRequest->status->tone()">{{ $leaveRequest->status->label() }}</x-badge>
                            </div>
                            <p class="text-xs text-corporate">
                                {{ $leaveRequest->start_date->translatedFormat('d M') }} – {{ $leaveRequest->end_date->translatedFormat('d M Y') }}
                                · {{ $leaveRequest->days }} hari
                            </p>
                        </div>
                    @empty
                        <x-empty-state icon="plane" title="Belum ada pengajuan cuti" class="md:col-span-2 xl:col-span-4" />
                    @endforelse
                </div>
            </div>
        </section>

        @push('scripts')
            <script type="module">
                new Chart(document.getElementById('myAttendanceChart'), {
                    type: 'bar',
                    data: {
                        labels: @json($monthlyAttendance['labels']),
                        datasets: [
                            { label: 'Hadir', data: @json($monthlyAttendance['present']), backgroundColor: '#26345B', borderRadius: 8, maxBarThickness: 36 },
                            { label: 'Tidak hadir', data: @json($monthlyAttendance['absent']), backgroundColor: '#B9C8E8', borderRadius: 8, maxBarThickness: 36 },
                        ],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } },
                    },
                });
            </script>
        @endpush
    @endif
</x-layouts.app>
