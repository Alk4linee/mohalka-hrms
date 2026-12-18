@php
    $employee = $user->employee;
    $passwordErrors = $errors->getBag('password');
@endphp

<x-layouts.app title="Pengaturan Akun" :breadcrumbs="['Pengaturan Akun' => null]">
    <x-page-header title="Pengaturan Akun" icon="settings-2" description="Kelola profil dan keamanan akun Anda" />

    <div x-data="{ tab: @js($passwordErrors->any() ? 'keamanan' : 'profil') }">
        <div class="glass-thin mb-6 inline-flex gap-1 rounded-2xl p-1.5">
            @foreach (['profil' => 'Profil', 'keamanan' => 'Kata Sandi'] as $key => $label)
                <button type="button" x-on:click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-navy text-white shadow-lg shadow-navy/20' : 'text-corporate hover:bg-white/70 hover:text-navy'"
                        class="rounded-xl px-4 py-2 text-sm font-semibold transition">{{ $label }}</button>
            @endforeach
        </div>

        {{-- Profil --}}
        <form x-show="tab === 'profil'" method="POST" action="{{ route('account.profile') }}" enctype="multipart/form-data"
              class="grid grid-cols-1 gap-6 xl:grid-cols-3"
              x-data="{
                  saving: false,
                  preview: @js($user->avatar_url),
                  pick(event) {
                      const file = event.target.files[0];
                      if (! file) return;
                      if (file.size > 2 * 1024 * 1024) {
                          this.$store.toast.push('error', 'Ukuran foto maksimal 2 MB.');
                          event.target.value = '';
                          return;
                      }
                      this.preview = URL.createObjectURL(file);
                  },
              }"
              @submit="saving = true">
            @csrf
            @method('PUT')

            <section class="glass p-6 text-center">
                <div class="mx-auto mb-4 size-32">
                    <img x-show="preview" :src="preview" alt="Foto profil" class="size-32 rounded-3xl object-cover shadow-lg ring-4 ring-white" x-cloak>
                    <span x-show="! preview" class="flex size-32 items-center justify-center rounded-3xl bg-gradient-to-br from-corporate to-navy text-4xl font-extrabold text-white shadow-lg ring-4 ring-white">
                        {{ $user->initials }}
                    </span>
                </div>
                <p class="font-bold text-navy">{{ $user->name }}</p>
                <p class="text-sm text-corporate">{{ $user->email }}</p>
                <x-badge :tone="$user->role->tone()" class="mt-2">{{ $user->role->label() }}</x-badge>
                <label class="mt-5 inline-flex cursor-pointer rounded-xl bg-white/70 px-4 py-2 text-sm font-semibold text-navy transition hover:bg-white">
                    <span class="flex items-center gap-2"><i data-lucide="camera" class="size-4"></i> Ganti foto</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="pick($event)">
                </label>
                @error('photo')<p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-4 text-xs text-ink/50">Login terakhir: {{ $user->last_login_at?->translatedFormat('d M Y, H:i') ?? '-' }}</p>
            </section>

            <section class="glass p-6 xl:col-span-2">
                <h2 class="mb-5 font-bold text-navy">Informasi Profil</h2>
                @if ($employee)
                    <div class="mb-5 grid grid-cols-1 gap-3 rounded-2xl bg-white/50 p-4 text-sm sm:grid-cols-2">
                        <p><span class="text-corporate">Nama:</span> <strong class="text-navy">{{ $employee->full_name }}</strong></p>
                        <p><span class="text-corporate">NIP:</span> <strong class="text-navy">{{ $employee->nip }}</strong></p>
                        <p><span class="text-corporate">Email:</span> <strong class="text-navy">{{ $employee->email }}</strong></p>
                        <p><span class="text-corporate">Jabatan:</span> <strong class="text-navy">{{ $employee->position->name }} · {{ $employee->department->name }}</strong></p>
                        <p class="text-xs text-ink/50 sm:col-span-2">Nama, email, dan data kepegawaian dikelola oleh HRD. Anda dapat memperbarui kontak dan foto.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4">
                        <x-form.input label="Nomor Telepon" name="phone" icon="phone" :value="$employee->phone" required />
                        <x-form.textarea label="Alamat" name="address" :value="$employee->address" rows="3" required />
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-form.input label="Nama" name="name" icon="user-round" :value="$user->name" required />
                        <x-form.input label="Email" name="email" type="email" icon="mail" :value="$user->email" required />
                    </div>
                @endif
                <div class="mt-6 flex justify-end">
                    <x-button type="submit" icon="save" x-bind:disabled="saving">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Profil'"></span>
                    </x-button>
                </div>
            </section>
        </form>

        {{-- Kata sandi --}}
        <form x-show="tab === 'keamanan'" x-cloak method="POST" action="{{ route('account.password') }}" class="glass max-w-xl space-y-4 p-6">
            @csrf
            @method('PUT')
            <h2 class="font-bold text-navy">Ganti Kata Sandi</h2>
            <p class="-mt-2 text-sm text-corporate">Gunakan minimal 8 karakter yang tidak mudah ditebak.</p>

            <x-form.password label="Kata Sandi Saat Ini" name="current_password" autocomplete="current-password" />
            @if ($passwordErrors->has('current_password'))<p class="-mt-2 text-xs font-medium text-rose-600">{{ $passwordErrors->first('current_password') }}</p>@endif
            <x-form.password label="Kata Sandi Baru" name="password" autocomplete="new-password" />
            @if ($passwordErrors->has('password'))<p class="-mt-2 text-xs font-medium text-rose-600">{{ $passwordErrors->first('password') }}</p>@endif
            <x-form.password label="Ulangi Kata Sandi Baru" name="password_confirmation" autocomplete="new-password" />

            <div class="flex justify-end pt-2">
                <x-button type="submit" icon="key-round">Ganti Kata Sandi</x-button>
            </div>
        </form>
    </div>
</x-layouts.app>
