<x-layouts.guest title="Lupa Kata Sandi">
    <div class="glass w-full max-w-md !rounded-[2rem] p-8 sm:p-10">
        <span class="mb-6 flex size-12 items-center justify-center rounded-2xl bg-gradient-to-br from-corporate to-navy text-white shadow-lg shadow-navy/25">
            <i data-lucide="key-round" class="size-6"></i>
        </span>
        <h1 class="text-2xl font-extrabold text-navy">Lupa kata sandi?</h1>
        <p class="mt-1 text-sm text-corporate">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5"
              x-data="{ loading: false }" @submit="loading = true">
            @csrf
            <x-form.input label="Email" name="email" type="email" icon="mail" placeholder="nama@mohalka.test" required autofocus />

            <button type="submit" :disabled="loading"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-navy py-3 font-semibold text-white shadow-lg shadow-navy/25 transition hover:bg-[#1e2a4a] disabled:opacity-70">
                <span x-text="loading ? 'Mengirim...' : 'Kirim Tautan Reset'">Kirim Tautan Reset</span>
            </button>
        </form>

        @if (config('mail.default') === 'log')
            <p class="mt-6 rounded-xl bg-mist/80 p-3 text-xs text-ink/70">
                Mode pengembangan: email tidak benar-benar dikirim. Tautan reset dapat dilihat di file
                <code class="font-semibold text-navy">storage/logs/laravel.log</code>.
            </p>
        @endif

        <a href="{{ route('login') }}" class="mt-6 flex items-center justify-center gap-1.5 text-sm font-semibold text-corporate transition hover:text-navy">
            <i data-lucide="arrow-left" class="size-4"></i> Kembali ke halaman masuk
        </a>
    </div>
</x-layouts.guest>
