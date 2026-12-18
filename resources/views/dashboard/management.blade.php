@php
    $quickActions = collect([
        ['route' => 'employees.create', 'label' => 'Tambah Pegawai', 'icon' => 'user-plus'],
        ['route' => 'attendances.index', 'label' => 'Kehadiran', 'icon' => 'calendar-check'],
        ['route' => 'leave-requests.index', 'label' => 'Pengajuan Cuti', 'icon' => 'plane'],
        ['route' => 'reports.index', 'label' => 'Laporan', 'icon' => 'file-bar-chart'],
    ])->filter(fn ($action) => Route::has($action['route']));
@endphp

<x-layouts.app title="Dashboard" :breadcrumbs="['Dashboard' => null]">
    {{-- Sambutan --}}
    <section class="glass relative mb-6 overflow-hidden p-6 sm:p-8">
        <div class="pointer-events-none absolute -right-10 -top-20 size-72 rounded-full bg-soft/60 blur-3xl"></div>
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <x-badge tone="navy" class="mb-3">
                    <i data-lucide="sparkles" class="size-3.5"></i> {{ $scopeLabel }}
                </x-badge>
                <h1 class="text-2xl font-extrabold text-navy sm:text-3xl">{{ $greeting }}, {{ auth()->user()->name }}!</h1>
                <p class="mt-1 text-corporate">Berikut ringkasan sumber daya manusia hari ini.</p>
            </div>
            @if ($quickActions->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach ($quickActions as $action)
                        <x-button :href="route($action['route'])" :icon="$action['icon']" :variant="$loop->first ? 'primary' : 'secondary'">
                            {{ $action['label'] }}
                        </x-button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Statistik --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-stat-card label="Total Pegawai" :value="$stats['total']" icon="users" tone="navy" />
        <x-stat-card label="Pegawai Aktif" :value="$stats['active']" icon="user-check" tone="green" />
        <x-stat-card label="Pegawai Nonaktif" :value="$stats['inactive']" icon="user-x" tone="red" />
        <x-stat-card label="Departemen" :value="$stats['departments']" icon="building-2" tone="blue" />
        <x-stat-card label="Pegawai Baru" :value="$stats['new']" icon="user-plus" tone="amber" hint="30 hari terakhir" />
    </section>

    {{-- Grafik --}}
    <section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="glass p-6 xl:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-navy">Kehadiran Bulanan</h2>
                    <p class="text-xs text-corporate">6 bulan terakhir</p>
                </div>
                <i data-lucide="trending-up" class="size-5 text-corporate"></i>
            </div>
            <div class="h-72"><canvas id="monthlyAttendanceChart"></canvas></div>
        </div>

        <div class="glass p-6">
            <div class="mb-4">
                <h2 class="font-bold text-navy">Komposisi Status Pegawai</h2>
                <p class="text-xs text-corporate">Pegawai aktif</p>
            </div>
            <div class="h-72"><canvas id="compositionChart"></canvas></div>
        </div>
    </section>

    <section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="glass p-6 xl:col-span-2">
            <div class="mb-4">
                <h2 class="font-bold text-navy">Pegawai per Departemen</h2>
                <p class="text-xs text-corporate">Jumlah pegawai aktif</p>
            </div>
            <div class="h-72"><canvas id="departmentChart"></canvas></div>
        </div>

        <div class="glass p-6">
            <div class="mb-1 flex items-center justify-between">
                <h2 class="font-bold text-navy">Kehadiran Bulan Ini</h2>
                <x-badge tone="green">{{ $attendanceThisMonth['presentRate'] }}% hadir</x-badge>
            </div>
            <p class="mb-5 text-xs text-corporate">{{ number_format($attendanceThisMonth['total'], 0, ',', '.') }} catatan kehadiran</p>
            <div class="space-y-4">
                @foreach ($attendanceThisMonth['items'] as $item)
                    <div>
                        <div class="mb-1.5 flex justify-between text-sm">
                            <span class="font-medium text-ink/80">{{ $item['label'] }}</span>
                            <span class="font-semibold text-navy">{{ $item['count'] }} <span class="text-xs font-normal text-corporate">({{ $item['percent'] }}%)</span></span>
                        </div>
                        <x-progress-bar :percent="$item['percent']" :tone="$item['tone']" />
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Pegawai terbaru + Aktivitas/Notifikasi --}}
    <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="glass p-6 xl:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold text-navy">Pegawai Terbaru</h2>
                @if (Route::has('employees.index'))
                    <x-button :href="route('employees.index')" variant="ghost" size="sm">Lihat semua</x-button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-xs uppercase tracking-wide text-corporate">
                            <th class="pb-3 font-semibold">Pegawai</th>
                            <th class="pb-3 font-semibold">Departemen</th>
                            <th class="pb-3 font-semibold">Bergabung</th>
                            <th class="pb-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/80">
                        @forelse ($latestEmployees as $employee)
                            <tr>
                                <td class="py-3">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$employee->full_name" :initials="$employee->initials" :src="$employee->photo_url" size="sm" />
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-navy">{{ $employee->full_name }}</p>
                                            <p class="truncate text-xs text-corporate">{{ $employee->position->name }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 text-ink/80">{{ $employee->department->name }}</td>
                                <td class="py-3 text-ink/80">{{ $employee->join_date->translatedFormat('d M Y') }}</td>
                                <td class="py-3">
                                    <x-badge :tone="$employee->employment_status->tone()">{{ $employee->employment_status->label() }}</x-badge>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state icon="users" title="Belum ada data pegawai" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass p-6" x-data="{ tab: 'alerts' }">
            <div class="mb-4 flex gap-1 rounded-xl bg-white/50 p-1">
                <button type="button" @click="tab = 'alerts'"
                        :class="tab === 'alerts' ? 'bg-white text-navy shadow' : 'text-corporate hover:text-navy'"
                        class="flex-1 rounded-lg px-3 py-1.5 text-sm font-semibold transition">
                    Notifikasi <span class="text-xs">({{ count($alerts) }})</span>
                </button>
                <button type="button" @click="tab = 'activities'"
                        :class="tab === 'activities' ? 'bg-white text-navy shadow' : 'text-corporate hover:text-navy'"
                        class="flex-1 rounded-lg px-3 py-1.5 text-sm font-semibold transition">
                    Aktivitas
                </button>
            </div>

            <div x-show="tab === 'alerts'" class="space-y-3">
                @forelse ($alerts as $alert)
                    @php
                        $alertTones = ['amber' => 'bg-amber-500', 'red' => 'bg-rose-500', 'blue' => 'bg-corporate'];
                    @endphp
                    <div class="flex gap-3 rounded-2xl bg-white/60 p-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl text-white {{ $alertTones[$alert['tone']] ?? 'bg-navy' }}">
                            <i data-lucide="{{ $alert['icon'] }}" class="size-4"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-navy">{{ $alert['title'] }}</p>
                            <p class="text-xs text-ink/60">{{ $alert['description'] }}</p>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="check-circle-2" title="Semua aman">Tidak ada hal mendesak saat ini.</x-empty-state>
                @endforelse
            </div>

            <ol x-show="tab === 'activities'" x-cloak class="relative space-y-4 border-l border-soft pl-5">
                @forelse ($activities as $activity)
                    <li class="relative">
                        <span class="absolute -left-[1.6rem] top-1 size-2.5 rounded-full bg-corporate ring-4 ring-white/80"></span>
                        <p class="text-sm font-medium text-ink">{{ $activity->description }}</p>
                        <p class="text-xs text-corporate">{{ $activity->created_at->diffForHumans() }}</p>
                    </li>
                @empty
                    <li><x-empty-state icon="history" title="Belum ada aktivitas" /></li>
                @endforelse
            </ol>
        </div>
    </section>

    @push('scripts')
        <script type="module">
            const palette = ['#26345B', '#6979A9', '#B9C8E8', '#8E9CC6', '#3D4E80', '#D5DEF2'];

            new Chart(document.getElementById('monthlyAttendanceChart'), {
                type: 'line',
                data: {
                    labels: @json($charts['monthlyAttendance']['labels']),
                    datasets: [
                        {
                            label: 'Hadir',
                            data: @json($charts['monthlyAttendance']['present']),
                            borderColor: '#26345B',
                            backgroundColor: 'rgba(38, 52, 91, 0.12)',
                            fill: true,
                            tension: 0.4,
                            pointRadius: 4,
                            pointBackgroundColor: '#fff',
                            pointBorderWidth: 2,
                        },
                        {
                            label: 'Tidak hadir (izin, sakit, alpa)',
                            data: @json($charts['monthlyAttendance']['absent']),
                            borderColor: '#6979A9',
                            backgroundColor: 'rgba(105, 121, 169, 0.08)',
                            fill: true,
                            tension: 0.4,
                            pointRadius: 4,
                            pointBackgroundColor: '#fff',
                            pointBorderWidth: 2,
                        },
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } },
                },
            });

            new Chart(document.getElementById('compositionChart'), {
                type: 'doughnut',
                data: {
                    labels: @json($charts['composition']['labels']),
                    datasets: [{ data: @json($charts['composition']['data']), backgroundColor: palette, borderWidth: 3, borderColor: 'rgba(255,255,255,0.9)' }],
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } },
                },
            });

            new Chart(document.getElementById('departmentChart'), {
                type: 'bar',
                data: {
                    labels: @json($charts['perDepartment']['labels']),
                    datasets: [{ label: 'Pegawai aktif', data: @json($charts['perDepartment']['data']), backgroundColor: palette, borderRadius: 10, maxBarThickness: 48 }],
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } },
                },
            });
        </script>
    @endpush
</x-layouts.app>
