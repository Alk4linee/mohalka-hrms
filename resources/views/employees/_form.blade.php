{{-- Formulir bersama untuk tambah & edit pegawai. Variabel: $employee, $departments, $positions, opsi enum, $roles --}}
@php
    $enumValue = fn ($value) => $value instanceof \BackedEnum ? $value->value : $value;
    $positionsByDepartment = $positions->groupBy('department_id')
        ->map(fn ($items) => $items->map(fn ($position) => ['id' => $position->id, 'name' => $position->name])->values());
@endphp

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3"
     x-data="{
        departmentId: @js((string) old('department_id', $employee->department_id)),
        positionId: @js((string) old('position_id', $employee->position_id)),
        positionsByDepartment: @js($positionsByDepartment),
        get availablePositions() { return this.positionsByDepartment[this.departmentId] ?? []; },
        employmentStatus: @js(old('employment_status', $enumValue($employee->employment_status))),
        contractType: @js(old('contract_type', $enumValue($employee->contract_type))),
        photoPreview: @js($employee->photo_url),
        removePhoto: false,
        createAccount: @js((bool) old('create_account', false)),
        pickPhoto(event) {
            const file = event.target.files[0];
            if (! file) return;
            if (file.size > 2 * 1024 * 1024) {
                this.$store.toast.push('error', 'Ukuran foto maksimal 2 MB.');
                event.target.value = '';
                return;
            }
            this.photoPreview = URL.createObjectURL(file);
            this.removePhoto = false;
        },
     }"
     x-effect="if (employmentStatus === 'tetap') contractType = 'pkwtt'">

    {{-- Kolom kiri: foto & akun --}}
    <div class="space-y-6">
        <section class="glass p-6">
            <h2 class="mb-4 font-bold text-navy">Foto Profil</h2>
            <div class="flex flex-col items-center text-center">
                <div class="relative mb-4">
                    <img x-show="photoPreview && ! removePhoto" :src="photoPreview" alt="Pratinjau foto"
                         class="size-36 rounded-3xl object-cover ring-4 ring-white/80 shadow-lg" x-cloak>
                    <div x-show="! photoPreview || removePhoto"
                         class="flex size-36 items-center justify-center rounded-3xl bg-mist text-corporate ring-4 ring-white/80">
                        <i data-lucide="image-plus" class="size-10"></i>
                    </div>
                </div>
                <label class="cursor-pointer rounded-xl bg-white/70 px-4 py-2 text-sm font-semibold text-navy transition hover:bg-white">
                    <span class="flex items-center gap-2"><i data-lucide="upload" class="size-4"></i> Pilih foto</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="pickPhoto($event)">
                </label>
                <p class="mt-2 text-xs text-ink/50">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                @error('photo')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror

                @if ($employee->photo)
                    <label class="mt-3 flex items-center gap-2 text-xs text-rose-600">
                        <input type="checkbox" name="remove_photo" value="1" x-model="removePhoto" class="accent-rose-600"> Hapus foto saat ini
                    </label>
                @endif
            </div>
        </section>

        <section class="glass p-6">
            <h2 class="mb-1 font-bold text-navy">Akun Login</h2>
            @if ($employee->user)
                <p class="mb-4 text-sm text-corporate">Pegawai ini sudah memiliki akun.</p>
                <div class="flex items-center gap-3 rounded-2xl bg-white/60 p-3">
                    <x-avatar :name="$employee->user->name" size="sm" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-navy">{{ $employee->user->email }}</p>
                        <x-badge :tone="$employee->user->role->tone()">{{ $employee->user->role->label() }}</x-badge>
                    </div>
                </div>
                <p class="mt-3 text-xs text-ink/50">Nama, email, dan status aktif akun ikut diperbarui sesuai data pegawai.</p>
            @else
                <p class="mb-4 text-sm text-corporate">Buat akun agar pegawai bisa masuk ke Mohalka HRMS.</p>
                <label class="mb-4 flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink/80">
                    <input type="hidden" name="create_account" value="0">
                    <input type="checkbox" name="create_account" value="1" x-model="createAccount" class="size-4 accent-navy">
                    Buatkan akun login
                </label>
                <div x-show="createAccount" class="space-y-4" x-cloak>
                    <x-form.select label="Role" name="role" :options="$roles" value="pegawai" />
                    <x-form.password label="Kata Sandi Awal" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" />
                    <p class="text-xs text-ink/50">Email login sama dengan email pegawai.</p>
                </div>
            @endif
        </section>
    </div>

    {{-- Kolom kanan: data --}}
    <div class="space-y-6 xl:col-span-2">
        <section class="glass p-6">
            <h2 class="mb-5 flex items-center gap-2 font-bold text-navy"><i data-lucide="user-round" class="size-5 text-corporate"></i> Data Pribadi</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-form.input label="NIP" name="nip" :value="$employee->nip" icon="id-card" required maxlength="20" />
                <x-form.input label="Nama Lengkap" name="full_name" :value="$employee->full_name" required />
                <x-form.select label="Jenis Kelamin" name="gender" :options="$genders" :value="$employee->gender" placeholder="Pilih jenis kelamin" required />
                <x-form.select label="Pendidikan Terakhir" name="education" :options="$educations" :value="$employee->education" placeholder="Pilih pendidikan" required />
                <x-form.input label="Tempat Lahir" name="birth_place" :value="$employee->birth_place" required />
                <x-form.input label="Tanggal Lahir" name="birth_date" type="date" :value="$employee->birth_date?->format('Y-m-d')" required />
                <x-form.input label="Email" name="email" type="email" icon="mail" :value="$employee->email" required />
                <x-form.input label="Nomor Telepon" name="phone" icon="phone" :value="$employee->phone" placeholder="08xxxxxxxxxx" required />
                <x-form.textarea label="Alamat" name="address" :value="$employee->address" rows="3" required class="md:col-span-2" />
            </div>
        </section>

        <section class="glass p-6">
            <h2 class="mb-5 flex items-center gap-2 font-bold text-navy"><i data-lucide="briefcase" class="size-5 text-corporate"></i> Data Pekerjaan</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-form.select label="Departemen" name="department_id" :options="$departments" placeholder="Pilih departemen" required
                               x-model="departmentId" x-on:change="positionId = ''" />

                <div class="space-y-1.5">
                    <label for="position_id" class="block text-sm font-semibold text-ink/80">Jabatan <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <select id="position_id" name="position_id" x-model="positionId" :disabled="! departmentId" required
                                class="w-full appearance-none rounded-xl border border-soft bg-white/70 py-2.5 pl-3.5 pr-10 text-sm text-ink transition focus:border-corporate focus:bg-white focus:outline-none focus:ring-4 focus:ring-soft/50 disabled:opacity-60">
                            <option value="" x-text="departmentId ? 'Pilih jabatan' : 'Pilih departemen dahulu'"></option>
                            <template x-for="position in availablePositions" :key="position.id">
                                <option :value="String(position.id)" x-text="position.name" :selected="String(position.id) === positionId"></option>
                            </template>
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-corporate">
                            <i data-lucide="chevron-down" class="size-4"></i>
                        </span>
                    </div>
                    @error('position_id')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <x-form.input label="Tanggal Bergabung" name="join_date" type="date" :value="$employee->join_date?->format('Y-m-d')" required />
                <x-form.select label="Status Kepegawaian" name="employment_status" :options="$employmentStatuses" required x-model="employmentStatus" />
                <x-form.select label="Jenis Kontrak" name="contract_type" :options="$contractTypes" required x-model="contractType" />

                <div class="flex items-end">
                    <label class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl border border-soft bg-white/60 px-4 py-2.5"
                           x-data="{ active: @js((bool) old('is_active', $employee->is_active ?? true)) }">
                        <span class="text-sm font-semibold text-ink/80">Status aktif</span>
                        <input type="hidden" name="is_active" :value="active ? 1 : 0">
                        <button type="button" role="switch" :aria-checked="active" x-on:click="active = ! active"
                                :class="active ? 'bg-emerald-500' : 'bg-soft'"
                                class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition">
                            <span :class="active ? 'translate-x-5' : 'translate-x-0.5'"
                                  class="mt-0.5 inline-block size-5 rounded-full bg-white shadow transition"></span>
                        </button>
                    </label>
                </div>
            </div>
        </section>
    </div>
</div>
