<x-layouts.app title="Pengaturan" :breadcrumbs="['Pengaturan' => null]">
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data"
          x-data="{
              saving: false,
              logoPreview: @js($logoUrl),
              removeLogo: false,
              pickLogo(event) {
                  const file = event.target.files[0];
                  if (! file) return;
                  if (file.size > 1024 * 1024) {
                      this.$store.toast.push('error', 'Ukuran logo maksimal 1 MB.');
                      event.target.value = '';
                      return;
                  }
                  this.logoPreview = URL.createObjectURL(file);
                  this.removeLogo = false;
              },
          }"
          @submit="saving = true">
        @csrf
        @method('PUT')

        <x-page-header title="Pengaturan" icon="settings" description="Profil perusahaan yang tampil di aplikasi dan laporan">
            <x-slot:actions>
                <x-button type="submit" icon="save" x-bind:disabled="saving">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Pengaturan'"></span>
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <section class="glass p-6">
                <h2 class="mb-4 font-bold text-navy">Logo Perusahaan</h2>
                <div class="flex flex-col items-center text-center">
                    <div class="mb-4 flex size-36 items-center justify-center overflow-hidden rounded-3xl bg-white/80 ring-4 ring-white/80 shadow-lg">
                        <img x-show="logoPreview && ! removeLogo" :src="logoPreview" alt="Logo" class="size-full object-contain p-3" x-cloak>
                        <span x-show="! logoPreview || removeLogo" class="text-corporate"><i data-lucide="image-plus" class="size-10"></i></span>
                    </div>
                    <label class="cursor-pointer rounded-xl bg-white/70 px-4 py-2 text-sm font-semibold text-navy transition hover:bg-white">
                        <span class="flex items-center gap-2"><i data-lucide="upload" class="size-4"></i> Pilih logo</span>
                        <input type="file" name="company_logo" accept="image/png,image/jpeg,image/webp" class="sr-only" x-on:change="pickLogo($event)">
                    </label>
                    <p class="mt-2 text-xs text-ink/50">PNG, JPG, atau WEBP. Maksimal 1 MB. Tampil di sidebar.</p>
                    @error('company_logo')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    @if ($logoUrl)
                        <label class="mt-3 flex items-center gap-2 text-xs text-rose-600">
                            <input type="checkbox" name="remove_logo" value="1" x-model="removeLogo" class="accent-rose-600"> Hapus logo saat ini
                        </label>
                    @endif
                </div>
            </section>

            <section class="glass p-6 xl:col-span-2">
                <h2 class="mb-5 flex items-center gap-2 font-bold text-navy"><i data-lucide="building" class="size-5 text-corporate"></i> Profil Perusahaan</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-form.input label="Nama Perusahaan" name="company_name" :value="$settings['company_name']" required />
                    <x-form.input label="Slogan" name="company_tagline" :value="$settings['company_tagline']" />
                    <x-form.textarea label="Alamat" name="company_address" :value="$settings['company_address']" rows="3" class="md:col-span-2"
                                     placeholder="Tampil di kop laporan PDF" />
                    <x-form.input label="Telepon" name="company_phone" icon="phone" :value="$settings['company_phone']" />
                    <x-form.input label="Email" name="company_email" type="email" icon="mail" :value="$settings['company_email']" />
                    <x-form.input label="Situs Web" name="company_website" type="url" icon="globe" :value="$settings['company_website']"
                                  placeholder="https://" class="md:col-span-2" />
                </div>
            </section>
        </div>
    </form>
</x-layouts.app>
