@props(['breadcrumbs' => []])

@php
    $user = auth()->user();
    $notifications = $user->unreadNotifications()->latest()->limit(6)->get();
    $unreadCount = $user->unreadNotifications()->count();
@endphp

<header class="sticky top-0 z-30 px-4 pt-3 sm:px-6 lg:px-8">
    <div class="glass-thin flex h-16 items-center gap-3 rounded-2xl px-3 shadow-[var(--shadow-glass)] sm:px-4">
        {{-- Buka menu (HP) --}}
        <button type="button" x-data @click="$store.sidebar.mobileOpen = true"
                class="rounded-xl p-2 text-navy transition hover:bg-white/70 lg:hidden" aria-label="Buka menu">
            <i data-lucide="menu" class="size-5"></i>
        </button>
        {{-- Perkecil/perluas sidebar (desktop) --}}
        <button type="button" x-data @click="$store.sidebar.toggle()"
                class="hidden rounded-xl p-2 text-navy transition hover:bg-white/70 lg:inline-flex" aria-label="Perkecil atau perluas sidebar">
            <i data-lucide="panel-left" class="size-5"></i>
        </button>

        <x-breadcrumb :items="$breadcrumbs" class="hidden min-w-0 md:flex" />

        <div class="ml-auto flex items-center gap-1.5 sm:gap-2">
            <span class="hidden text-sm font-medium text-corporate xl:inline">{{ now()->translatedFormat('l, d F Y') }}</span>

            {{-- Notifikasi --}}
            <x-dropdown width="w-80">
                <x-slot:trigger>
                    <button type="button" class="relative rounded-xl p-2 text-navy transition hover:bg-white/70" aria-label="Notifikasi">
                        <i data-lucide="bell" class="size-5"></i>
                        @if ($unreadCount > 0)
                            <span class="absolute right-1.5 top-1.5 flex size-2.5">
                                <span class="absolute inline-flex size-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                                <span class="relative inline-flex size-2.5 rounded-full bg-rose-500"></span>
                            </span>
                        @endif
                    </button>
                </x-slot:trigger>
                <x-slot:content>
                    <div class="flex items-center justify-between px-3 py-2">
                        <p class="text-sm font-bold text-navy">Notifikasi</p>
                        @if ($unreadCount > 0)
                            <x-badge tone="red">{{ $unreadCount }} baru</x-badge>
                        @endif
                    </div>
                    <div class="max-h-96 overflow-y-auto">
                        @forelse ($notifications as $notification)
                            <a href="{{ route('notifications.read', $notification->id) }}" class="flex gap-3 rounded-xl px-3 py-2 transition hover:bg-white/70">
                                <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-navy/10 text-navy">
                                    <i data-lucide="{{ $notification->data['icon'] ?? 'bell' }}" class="size-4"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-ink">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                    <span class="block text-xs text-ink/60">{{ $notification->data['message'] ?? '' }}</span>
                                    <span class="mt-0.5 block text-[0.7rem] text-corporate">{{ $notification->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        @empty
                            <x-empty-state icon="bell-off" title="Tidak ada notifikasi baru" class="py-6" />
                        @endforelse
                    </div>
                    <div class="mt-1 border-t border-white/80 pt-1">
                        @if ($unreadCount > 0)
                            <form method="POST" action="{{ route('notifications.read-all') }}">
                                @csrf
                                <x-dropdown-link icon="check-check">Tandai semua dibaca</x-dropdown-link>
                            </form>
                        @endif
                        <x-dropdown-link :href="route('notifications.index')" icon="inbox">Lihat semua notifikasi</x-dropdown-link>
                    </div>
                </x-slot:content>
            </x-dropdown>

            {{-- Profil --}}
            <x-dropdown width="w-60">
                <x-slot:trigger>
                    <button type="button" class="flex items-center gap-2 rounded-xl p-1 pr-2 transition hover:bg-white/70">
                        <x-avatar :name="$user->name" :src="$user->avatar_url" size="sm" />
                        <span class="hidden text-left sm:block">
                            <span class="block max-w-32 truncate text-sm font-bold text-navy">{{ $user->name }}</span>
                            <span class="block text-xs text-corporate">{{ $user->role->label() }}</span>
                        </span>
                        <i data-lucide="chevron-down" class="hidden size-4 text-corporate sm:block"></i>
                    </button>
                </x-slot:trigger>
                <x-slot:content>
                    <div class="px-3 py-2">
                        <p class="truncate text-sm font-bold text-navy">{{ $user->name }}</p>
                        <p class="truncate text-xs text-corporate">{{ $user->email }}</p>
                    </div>
                    <div class="my-1 border-t border-white/80"></div>
                    @if ($user->employee && Route::has('profile.show'))
                        <x-dropdown-link :href="route('profile.show')" icon="user-round">Profil Saya</x-dropdown-link>
                    @endif
                    <x-dropdown-link :href="route('account.edit')" icon="settings-2">Pengaturan Akun</x-dropdown-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link icon="log-out" class="text-rose-600 hover:text-rose-700">Keluar</x-dropdown-link>
                    </form>
                </x-slot:content>
            </x-dropdown>
        </div>
    </div>
</header>
