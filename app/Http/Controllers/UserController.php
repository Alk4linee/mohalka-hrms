<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('q'));
        $sort = in_array($request->query('sort'), ['name', 'email', 'last_login_at'], true) ? $request->query('sort') : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $users = User::query()
            ->with('employee.department')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($request->filled('role'), fn (Builder $query) => $query->where('role', $request->query('role')))
            ->when($request->query('status') === 'aktif', fn (Builder $query) => $query->where('is_active', true))
            ->when($request->query('status') === 'nonaktif', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy($sort, $direction)
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => Role::options(),
            'roleCounts' => User::toBase()->selectRaw('role, count(*) as aggregate')->groupBy('role')->pluck('aggregate', 'role'),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create([...$request->validated(), 'email_verified_at' => now()]);
        ActivityLogger::log('create', "Menambahkan pengguna {$user->name} ({$user->role->label()})", $user);

        return redirect()->route('users.index')->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        // Admin tidak bisa menurunkan role atau menonaktifkan dirinya sendiri
        if ($request->user()->is($user)) {
            $data['role'] = Role::Admin->value;
            $data['is_active'] = true;
        }

        $user->update($data);
        $user->employee?->update(['full_name' => $user->name, 'email' => $user->email]);
        ActivityLogger::log('update', "Memperbarui pengguna {$user->name}", $user);

        return back()->with('success', "Pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;
        $user->delete();
        ActivityLogger::log('delete', "Menghapus akun pengguna {$name}");

        return back()->with('success', "Akun {$name} berhasil dihapus. Data pegawainya (jika ada) tetap tersimpan.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $user->update(['is_active' => ! $user->is_active]);
        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLogger::log('update', "Akun {$user->name} {$status}", $user);

        return back()->with('success', "Akun {$user->name} berhasil {$status}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $request->validateWithBag('resetPassword', [
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['new_password' => 'kata sandi baru']);

        $user->update(['password' => $request->string('new_password')->toString()]);
        ActivityLogger::log('update', "Mengatur ulang kata sandi {$user->name}", $user);

        return back()->with('success', "Kata sandi {$user->name} berhasil diatur ulang.");
    }
}
