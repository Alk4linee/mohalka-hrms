@php
    $formState = [
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'isSelf' => false,
        'form' => [
            'name' => old('name', ''),
            'email' => old('email', ''),
            'role' => old('role', 'pegawai'),
            'is_active' => (bool) old('is_active', true),
        ],
    ];
    $resetErrors = $errors->getBag('resetPassword');
@endphp

<x-layouts.app title="Pengguna" :breadcrumbs="['Pengguna' => null]">
    <div x-data="{
            ...@js($formState),
            loading: false,
            reset: { id: @js(old('_reset_id')), name: @js(old('_reset_name', '')) },
            openCreate() {
                this.mode = 'create'; this.id = null; this.isSelf = false;
                this.form = { name: '', email: '', role: 'pegawai', is_active: true };
                this.$dispatch('open-modal', 'user-form');
            },
            openEdit(user) {
                this.mode = 'edit'; this.id = user.id; this.isSelf = user.is_self;
                this.form = { name: user.name, email: user.email, role: user.role, is_active: user.is_active };
                this.$dispatch('open-modal', 'user-form');
            },
            openReset(user) {
                this.reset = { id: user.id, name: user.name };
                this.$dispatch('open-modal', 'reset-password');
            },
            get action() {
                return this.mode === 'edit' ? @js(url('pengguna')) + '/' + this.id : @js(route('users.store'));
            },
         }"
         x-init="
            @if ($errors->hasAny(['name', 'email', 'role', 'password'])) $nextTick(() => $dispatch('open-modal', 'user-form')); @endif
            @if ($resetErrors->any()) $nextTick(() => $dispatch('open-modal', 'reset-password')); @endif
         ">

        <x-page-header title="Pengguna" icon="user-cog" description="Kelola akun, role, dan akses Mohalka HRMS">
            <x-slot:actions>
                <x-button icon="plus" x-on:click="openCreate()">Tambah Pengguna</x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Ringkasan role --}}
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach (App\Enums\Role::cases() as $role)
                <a href="{{ request()->fullUrlWithQuery(['role' => $role->value, 'page' => null]) }}"
                   class="glass flex items-center justify-between p-4 transition hover:-translate-y-0.5">
                    <div>
                        <p class="text-xs font-semibold text-corporate">{{ $role->label() }}</p>
                        <p class="text-2xl font-extrabold text-navy">{{ $roleCounts[$role->value] ?? 0 }}</p>
                    </div>
                    <x-badge :tone="$role->tone()">akun</x-badge>
                </a>
            @endforeach
        </div>

        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 md:grid-cols-4" @submit="loading = true">
            <x-search-input placeholder="Cari nama atau email..." class="md:col-span-2" />
            <x-filter-select name="role" :options="$roles" placeholder="Semua role" />
            <x-filter-select name="status" :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']" placeholder="Semua status" />
        </form>

        <div class="glass overflow-hidden transition" :class="loading && 'opacity-50'">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] text-left text-sm">
                    <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                        <tr>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="name" label="Pengguna" default /></th>
                            <th class="px-6 py-4 font-semibold">Role</th>
                            <th class="px-6 py-4 font-semibold">Data Pegawai</th>
                            <th class="px-6 py-4 font-semibold"><x-sort-link column="last_login_at" label="Login Terakhir" /></th>
                            <th class="px-6 py-4 font-semibold">Status</th>
                            <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/70">
                        @forelse ($users as $user)
                            @php($isSelf = auth()->user()->is($user))
                            <tr class="transition hover:bg-white/40">
                                <td class="px-6 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$user->name" :src="$user->avatar_url" />
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-navy">
                                                {{ $user->name }}
                                                @if ($isSelf)<span class="text-xs font-normal text-corporate">(Anda)</span>@endif
                                            </p>
                                            <p class="truncate text-xs text-corporate">{{ $user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-3"><x-badge :tone="$user->role->tone()">{{ $user->role->label() }}</x-badge></td>
                                <td class="px-6 py-3 text-ink/80">
                                    @if ($user->employee)
                                        <a href="{{ route('employees.show', $user->employee) }}" class="font-medium text-navy hover:underline">{{ $user->employee->nip }}</a>
                                        <p class="text-xs text-corporate">{{ $user->employee->department->name }}</p>
                                    @else
                                        <span class="text-ink/40">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-ink/80">{{ $user->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                                <td class="px-6 py-3">
                                    @if ($user->is_active)
                                        <x-badge tone="green">Aktif</x-badge>
                                    @else
                                        <x-badge tone="red">Nonaktif</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-3">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" title="Edit"
                                                x-on:click="openEdit({{ Js::from([...$user->only('id', 'name', 'email', 'is_active'), 'role' => $user->role->value, 'is_self' => $isSelf]) }})"
                                                class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                            <i data-lucide="pencil" class="size-4"></i>
                                        </button>
                                        <button type="button" title="Atur ulang kata sandi"
                                                x-on:click="openReset({{ Js::from($user->only('id', 'name')) }})"
                                                class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                            <i data-lucide="key-round" class="size-4"></i>
                                        </button>
                                        @unless ($isSelf)
                                            <form method="POST" action="{{ route('users.toggle', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                                        class="rounded-xl p-2 text-corporate transition hover:bg-white/80 hover:text-navy">
                                                    @if ($user->is_active)
                                                        <i data-lucide="user-x" class="size-4"></i>
                                                    @else
                                                        <i data-lucide="user-check" class="size-4"></i>
                                                    @endif
                                                </button>
                                            </form>
                                            <button type="button" title="Hapus"
                                                    x-on:click="$dispatch('confirm-delete', {
                                                        action: {{ Js::from(route('users.destroy', $user)) }},
                                                        title: 'Hapus akun pengguna?',
                                                        message: {{ Js::from('Akun '.$user->email.' akan dihapus permanen. Data pegawainya (jika ada) tetap tersimpan.') }}
                                                    })"
                                                    class="rounded-xl p-2 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700">
                                                <i data-lucide="trash-2" class="size-4"></i>
                                            </button>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty-state icon="user-search" title="Pengguna tidak ditemukan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-white/70 px-6 py-4">{{ $users->links() }}</div>
        </div>

        {{-- Modal tambah / edit pengguna --}}
        <x-modal name="user-form">
            <div class="mb-5 flex items-center justify-between">
                <h3 class="text-lg font-bold text-navy" x-text="mode === 'edit' ? 'Edit Pengguna' : 'Tambah Pengguna'"></h3>
                <button type="button" x-on:click="$dispatch('close-modal', 'user-form')" class="rounded-xl p-1.5 text-corporate hover:bg-white/70" aria-label="Tutup">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
            <form method="POST" :action="action" class="space-y-4" x-data="{ saving: false }" @submit="saving = true">
                @csrf
                <input type="hidden" name="_method" :value="mode === 'edit' ? 'PUT' : 'POST'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_id" :value="id">

                <x-form.input label="Nama" name="name" x-model="form.name" icon="user-round" required />
                <x-form.input label="Email" name="email" type="email" x-model="form.email" icon="mail" required />
                <x-form.select label="Role" name="role" :options="$roles" x-model="form.role" x-bind:disabled="isSelf" required />
                <p x-show="isSelf" class="-mt-2 text-xs text-corporate">Role dan status akun Anda sendiri tidak dapat diubah.</p>
                <x-form.password label="Kata Sandi" name="password" autocomplete="new-password"
                                 x-bind:placeholder="mode === 'edit' ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'" />

                <label class="flex items-center justify-between rounded-xl border border-soft bg-white/60 px-4 py-2.5" x-show="! isSelf">
                    <span class="text-sm font-semibold text-ink/80">Akun aktif</span>
                    <input type="hidden" name="is_active" :value="form.is_active ? 1 : 0">
                    <button type="button" role="switch" :aria-checked="form.is_active" x-on:click="form.is_active = ! form.is_active"
                            :class="form.is_active ? 'bg-emerald-500' : 'bg-soft'" class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition">
                        <span :class="form.is_active ? 'translate-x-5' : 'translate-x-0.5'" class="mt-0.5 inline-block size-5 rounded-full bg-white shadow transition"></span>
                    </button>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'user-form')">Batal</x-button>
                    <x-button type="submit" icon="save" x-bind:disabled="saving">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                    </x-button>
                </div>
            </form>
        </x-modal>

        {{-- Modal atur ulang kata sandi --}}
        <x-modal name="reset-password" max-width="max-w-md">
            <div class="mb-5">
                <h3 class="text-lg font-bold text-navy">Atur Ulang Kata Sandi</h3>
                <p class="text-sm text-corporate">Untuk akun <span class="font-semibold text-navy" x-text="reset.name"></span></p>
            </div>
            <form method="POST" :action="@js(url('pengguna')) + '/' + reset.id + '/kata-sandi'" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_reset_id" :value="reset.id">
                <input type="hidden" name="_reset_name" :value="reset.name">
                <x-form.password label="Kata Sandi Baru" name="new_password" autocomplete="new-password" placeholder="Minimal 8 karakter" />
                @if ($resetErrors->has('new_password'))
                    <p class="-mt-2 text-xs font-medium text-rose-600">{{ $resetErrors->first('new_password') }}</p>
                @endif
                <x-form.password label="Ulangi Kata Sandi Baru" name="new_password_confirmation" autocomplete="new-password" />
                <div class="flex justify-end gap-2 pt-2">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'reset-password')">Batal</x-button>
                    <x-button type="submit" icon="key-round">Simpan Kata Sandi</x-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
