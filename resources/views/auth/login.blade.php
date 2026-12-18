<x-layouts.guest title="Masuk">
    <div class="glass grid w-full max-w-5xl overflow-hidden !rounded-[2rem] lg:grid-cols-2">

        {{-- Panel identitas --}}
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-navy via-[#34467a] to-corporate p-10 text-white lg:flex lg:flex-col">
            <div class="absolute -right-16 -top-16 size-64 rounded-full bg-white/10 blur-2xl"></div>
            <div class="absolute -bottom-20 -left-10 size-72 rounded-full bg-soft/20 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30 backdrop-blur">
                    <i data-lucide="hexagon" class="size-6"></i>
                </span>
                <div>
                    <p class="text-lg font-extrabold leading-tight">Mohalka HRMS</p>
                    <p class="text-sm text-soft">{{ App\Models\Setting::get('company_name') }}</p>
                </div>
            </div>

            <div class="relative mt-auto">
                <h1 class="text-3xl font-extrabold leading-tight">Kelola sumber daya manusia dalam satu tempat.</h1>
                <p class="mt-3 text-soft">Data pegawai, kehadiran, cuti, kontrak, dan penggajian {{ App\Models\Setting::get('company_name') }} tersusun rapi dan aman.</p>

                <ul class="mt-8 space-y-3 text-sm">
                    @foreach ([['users', 'Manajemen pegawai & departemen'], ['calendar-check', 'Rekap kehadiran dan cuti'], ['shield-check', 'Hak akses berbasis role']] as [$icon, $text])
                        <li class="flex items-center gap-3">
                            <span class="flex size-8 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">
                                <i data-lucide="{{ $icon }}" class="size-4"></i>
                            </span>
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Form --}}
        <div class="p-8 sm:p-12">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex size-10 items-center justify-center rounded-2xl bg-gradient-to-br from-corporate to-navy text-white">
                    <i data-lucide="hexagon" class="size-5"></i>
                </span>
                <p class="text-lg font-extrabold text-navy">Mohalka HRMS</p>
            </div>

            <h2 class="text-2xl font-extrabold text-navy">Masuk ke akun Anda</h2>
            <p class="mt-1 text-sm text-corporate">Gunakan email dan kata sandi yang terdaftar.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5"
                  x-data="{ loading: false }" @submit="loading = true">
                @csrf

                <x-form.input label="Email" name="email" type="email" icon="mail"
                              placeholder="nama@mohalka.test" required autofocus autocomplete="username" />

                <x-form.password label="Kata Sandi" name="password" placeholder="Masukkan kata sandi"
                                 required autocomplete="current-password" />

                <div class="flex items-center justify-between gap-4">
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-ink/70">
                        <input type="checkbox" name="remember" class="size-4 rounded border-soft text-navy accent-navy">
                        Ingat saya
                    </label>
                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-corporate transition hover:text-navy">
                        Lupa kata sandi?
                    </a>
                </div>

                <button type="submit" :disabled="loading"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-navy py-3 font-semibold text-white shadow-lg shadow-navy/25 transition hover:bg-[#1e2a4a] focus:outline-none focus-visible:ring-4 focus-visible:ring-navy/30 disabled:opacity-70">
                    <svg x-show="loading" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"></circle>
                        <path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                    </svg>
                    <span x-text="loading ? 'Memproses...' : 'Masuk'">Masuk</span>
                </button>
            </form>

            @if (app()->isLocal())
                <div class="mt-8 rounded-2xl border border-dashed border-soft bg-white/50 p-4 text-xs text-ink/70">
                    <p class="mb-2 flex items-center gap-1.5 font-bold text-navy">
                        <i data-lucide="flask-conical" class="size-3.5"></i> Akun demo (khusus pengembangan)
                    </p>
                    <p>admin@mohalka.test · hrd@mohalka.test · manager@mohalka.test · pegawai@mohalka.test</p>
                    <p class="mt-1">Kata sandi semua akun: <code class="rounded bg-mist px-1.5 py-0.5 font-semibold text-navy">password</code></p>
                </div>
            @endif
        </div>
    </div>
</x-layouts.guest>
