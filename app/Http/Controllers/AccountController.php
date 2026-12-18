<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Pengaturan akun & profil pengguna yang sedang login.
     */
    public function edit(Request $request): View
    {
        return view('account.edit', [
            'user' => $request->user()->load('employee.department', 'employee.position'),
        ]);
    }

    /**
     * Pegawai hanya mengubah kontak & foto; nama/email/jabatan dikelola HRD.
     * Akun tanpa data pegawai (mis. Administrator) boleh mengubah nama & email.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee;

        $data = $request->validate([
            'name' => [$employee ? 'prohibited' : 'required', 'string', 'max:150'],
            'email' => [$employee ? 'prohibited' : 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [$employee ? 'required' : 'prohibited', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'address' => [$employee ? 'required' : 'prohibited', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], ['phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, atau - (8–20 karakter).'], [
            'name' => 'nama', 'phone' => 'nomor telepon', 'address' => 'alamat', 'photo' => 'foto',
        ]);

        $oldPhoto = $employee ? $employee->photo : $user->avatar;
        $newPhoto = $request->file('photo')?->store($employee ? 'employees' : 'avatars', 'public');

        DB::transaction(function () use ($user, $employee, $data, $newPhoto): void {
            if ($employee) {
                $employee->update([
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    ...($newPhoto ? ['photo' => $newPhoto] : []),
                ]);
            } else {
                $user->update([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    ...($newPhoto ? ['avatar' => $newPhoto] : []),
                ]);
            }
        });

        if ($newPhoto && $oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        ActivityLogger::log('update', "{$user->name} memperbarui profil akunnya");

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], ['password.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.'], [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ]);

        $request->user()->update(['password' => $request->string('password')->toString()]);
        ActivityLogger::log('update', "{$request->user()->name} mengganti kata sandi");

        return back()->with('success', 'Kata sandi berhasil diganti.');
    }
}
