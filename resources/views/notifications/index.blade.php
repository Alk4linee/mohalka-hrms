<x-layouts.app title="Notifikasi" :breadcrumbs="['Notifikasi' => null]">
    <x-page-header title="Notifikasi" icon="bell" :description="$unreadCount.' notifikasi belum dibaca'">
        @if ($unreadCount > 0)
            <x-slot:actions>
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" icon="check-check">Tandai semua dibaca</x-button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="glass-thin mb-6 inline-flex gap-1 rounded-2xl p-1.5">
        @foreach (['semua' => 'Semua', 'belum-dibaca' => 'Belum dibaca'] as $key => $label)
            <a href="{{ route('notifications.index', ['filter' => $key]) }}" @class([
                'rounded-xl px-4 py-2 text-sm font-semibold transition',
                'bg-navy text-white shadow-lg shadow-navy/20' => $filter === $key,
                'text-corporate hover:bg-white/70 hover:text-navy' => $filter !== $key,
            ])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse ($notifications as $notification)
            <a href="{{ route('notifications.read', $notification->id) }}"
               @class(['glass flex items-start gap-4 p-5 transition hover:-translate-y-0.5', '!bg-white/80' => ! $notification->read_at])>
                <span @class([
                    'flex size-11 shrink-0 items-center justify-center rounded-2xl',
                    'bg-navy text-white shadow-lg shadow-navy/20' => ! $notification->read_at,
                    'bg-mist text-corporate' => $notification->read_at,
                ])>
                    <i data-lucide="{{ $notification->data['icon'] ?? 'bell' }}" class="size-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-bold text-navy">{{ $notification->data['title'] ?? 'Notifikasi' }}</p>
                        @unless ($notification->read_at)
                            <x-badge tone="red">Baru</x-badge>
                        @endunless
                    </div>
                    <p class="text-sm text-ink/70">{{ $notification->data['message'] ?? '' }}</p>
                    <p class="mt-1 text-xs text-corporate">{{ $notification->created_at->translatedFormat('d M Y, H:i') }} · {{ $notification->created_at->diffForHumans() }}</p>
                </div>
                <i data-lucide="chevron-right" class="mt-3 size-5 shrink-0 text-soft"></i>
            </a>
        @empty
            <div class="glass"><x-empty-state icon="bell-off" title="Tidak ada notifikasi" /></div>
        @endforelse
    </div>

    <div class="mt-6">{{ $notifications->links() }}</div>
</x-layouts.app>
