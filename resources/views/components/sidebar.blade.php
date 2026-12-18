{{-- $menu disuntikkan oleh View Composer di AppServiceProvider (sesuai role + route yang tersedia) --}}
<div x-data>
    {{-- Lapisan gelap saat sidebar terbuka di HP --}}
    <div x-cloak x-show="$store.sidebar.mobileOpen" x-transition.opacity
         @click="$store.sidebar.mobileOpen = false"
         class="fixed inset-0 z-40 bg-navy/30 backdrop-blur-sm lg:hidden"></div>

    <aside class="glass-milky fixed inset-y-0 left-0 z-50 flex flex-col rounded-r-3xl transition-all duration-300 lg:inset-y-3 lg:left-3 lg:rounded-3xl"
           :class="[
               $store.sidebar.mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
               $store.sidebar.collapsed ? 'w-72 lg:w-[4.5rem]' : 'w-72',
           ]">

        {{-- Logo --}}
        <div class="flex h-20 shrink-0 items-center gap-3 px-4">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
                @if ($logoUrl = App\Models\Setting::logoUrl())
                    <img src="{{ $logoUrl }}" alt="Logo" class="size-10 shrink-0 rounded-2xl bg-white object-contain p-1 shadow-lg shadow-navy/15">
                @else
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-corporate to-navy text-white shadow-lg shadow-navy/25">
                        <i data-lucide="hexagon" class="size-5"></i>
                    </span>
                @endif
                <span class="min-w-0" :class="$store.sidebar.collapsed && 'lg:hidden'">
                    <span class="block truncate text-base font-extrabold leading-tight text-navy">Mohalka HRMS</span>
                    <span class="block truncate text-xs font-medium text-corporate">{{ App\Models\Setting::get('company_name') }}</span>
                </span>
            </a>
            <button type="button" @click="$store.sidebar.mobileOpen = false"
                    class="ml-auto rounded-xl p-1.5 text-corporate hover:bg-white/70 lg:hidden" aria-label="Tutup menu">
                <i data-lucide="x" class="size-5"></i>
            </button>
        </div>

        {{-- Menu --}}
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-2">
            @foreach ($menu as $group => $items)
                <div>
                    <p class="mb-2 px-3 text-[0.65rem] font-bold uppercase tracking-[0.14em] text-corporate/70"
                       :class="$store.sidebar.collapsed && 'lg:hidden'">{{ $group }}</p>
                    <ul class="space-y-1">
                        @foreach ($items as $item)
                            @php($isActive = request()->routeIs($item['active']))
                            <li>
                                <a href="{{ route($item['route']) }}"
                                   title="{{ $item['label'] }}"
                                   @class([
                                       'group relative flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition duration-200',
                                       'bg-navy text-white shadow-lg shadow-navy/25' => $isActive,
                                       'text-ink/70 hover:bg-white/70 hover:text-navy' => ! $isActive,
                                   ])
                                   :class="$store.sidebar.collapsed && 'lg:justify-center'">
                                    <i data-lucide="{{ $item['icon'] }}" class="size-5 shrink-0"></i>
                                    <span class="truncate" :class="$store.sidebar.collapsed && 'lg:hidden'">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        {{-- Pengguna --}}
        <div class="shrink-0 border-t border-white/70 p-3">
            <div class="flex items-center gap-3 rounded-2xl bg-white/50 p-2.5" :class="$store.sidebar.collapsed && 'lg:justify-center'">
                <x-avatar :name="auth()->user()->name" :src="auth()->user()->avatar_url" size="sm" />
                <div class="min-w-0" :class="$store.sidebar.collapsed && 'lg:hidden'">
                    <p class="truncate text-sm font-bold text-navy">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-corporate">{{ auth()->user()->role->label() }}</p>
                </div>
            </div>
        </div>
    </aside>
</div>
