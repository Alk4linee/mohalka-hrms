@php
    $actionTones = [
        'login' => 'blue', 'logout' => 'gray', 'create' => 'green', 'update' => 'amber',
        'delete' => 'red', 'approve' => 'green', 'reject' => 'red', 'export' => 'navy',
    ];
@endphp

<x-layouts.app title="Log Aktivitas" :breadcrumbs="['Log Aktivitas' => null]">
    <div x-data="{ loading: false }">
        <x-page-header title="Log Aktivitas" icon="history" description="Jejak seluruh aktivitas pengguna di Mohalka HRMS" />

        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 md:grid-cols-2 xl:grid-cols-5" @submit="loading = true">
            <x-search-input placeholder="Cari deskripsi aktivitas..." class="xl:col-span-2" />
            <x-filter-select name="user" :options="$users" placeholder="Semua pengguna" />
            <x-filter-select name="action" :options="$actions" placeholder="Semua aksi" />
            <input type="date" name="date" value="{{ request('date') }}" x-on:change="$el.form.requestSubmit()"
                   class="rounded-xl border border-soft bg-white/70 px-3 py-2.5 text-sm text-ink focus:border-corporate focus:outline-none focus:ring-4 focus:ring-soft/50">
        </form>

        <section class="glass overflow-hidden transition" :class="loading && 'opacity-50'">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[48rem] text-left text-sm">
                    <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                        <tr>
                            <th class="px-6 py-4 font-semibold">Waktu</th>
                            <th class="px-6 py-4 font-semibold">Pengguna</th>
                            <th class="px-6 py-4 font-semibold">Aksi</th>
                            <th class="px-6 py-4 font-semibold">Aktivitas</th>
                            <th class="px-6 py-4 font-semibold">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/70">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-white/40">
                                <td class="whitespace-nowrap px-6 py-3">
                                    <p class="font-medium text-ink">{{ $log->created_at->translatedFormat('d M Y, H:i') }}</p>
                                    <p class="text-xs text-corporate">{{ $log->created_at->diffForHumans() }}</p>
                                </td>
                                <td class="px-6 py-3">
                                    @if ($log->user)
                                        <div class="flex items-center gap-2">
                                            <x-avatar :name="$log->user->name" size="sm" />
                                            <div>
                                                <p class="font-semibold text-navy">{{ $log->user->name }}</p>
                                                <p class="text-xs text-corporate">{{ $log->user->role->label() }}</p>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-ink/40">Sistem / akun dihapus</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3"><x-badge :tone="$actionTones[$log->action] ?? 'gray'">{{ $actions[$log->action] ?? $log->action }}</x-badge></td>
                                <td class="px-6 py-3 text-ink/80">{{ $log->description }}</td>
                                <td class="px-6 py-3 font-mono text-xs text-ink/60">{{ $log->ip_address ?? '–' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty-state icon="history" title="Tidak ada aktivitas" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-white/70 px-6 py-4">{{ $logs->links() }}</div>
        </section>
    </div>
</x-layouts.app>
