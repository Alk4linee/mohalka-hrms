<x-layouts.guest title="Atur Ulang Kata Sandi">
    <div class="glass w-full max-w-md !rounded-[2rem] p-8 sm:p-10">
        <span class="mb-6 flex size-12 items-center justify-center rounded-2xl bg-gradient-to-br from-corporate to-navy text-white shadow-lg shadow-navy/25">
            <i data-lucide="lock-keyhole" class="size-6"></i>
        </span>
        <h1 class="text-2xl font-extrabold text-navy">Buat kata sandi baru</h1>
        <p class="mt-1 text-sm text-corporate">Minimal 8 karakter.</p>

        <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <x-form.input label="Email" name="email" type="email" icon="mail" :value="$request->email" required />
            <x-form.password label="Kata Sandi Baru" name="password" required autocomplete="new-password" />
            <x-form.password label="Ulangi Kata Sandi" name="password_confirmation" required autocomplete="new-password" />

            <button type="submit" class="w-full rounded-xl bg-navy py-3 font-semibold text-white shadow-lg shadow-navy/25 transition hover:bg-[#1e2a4a]">
                Simpan Kata Sandi
            </button>
        </form>
    </div>
</x-layouts.guest>
