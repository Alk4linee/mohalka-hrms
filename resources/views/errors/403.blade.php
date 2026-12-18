<x-layouts.guest title="Akses Ditolak">
    <div class="glass w-full max-w-md !rounded-[2rem] p-10 text-center">
        <span class="mx-auto mb-6 flex size-14 items-center justify-center rounded-2xl bg-rose-500 text-white shadow-lg shadow-rose-500/25">
            <i data-lucide="shield-x" class="size-7"></i>
        </span>
        <p class="text-sm font-bold uppercase tracking-widest text-corporate">Error 403</p>
        <h1 class="mt-1 text-2xl font-extrabold text-navy">Akses ditolak</h1>
        <p class="mt-2 text-sm text-ink/70">{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses ke halaman ini.' }}</p>
        <a href="{{ url('/dashboard') }}" class="mt-8 inline-flex items-center gap-2 rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1e2a4a]">
            <i data-lucide="arrow-left" class="size-4"></i> Kembali ke Dashboard
        </a>
    </div>
</x-layouts.guest>
