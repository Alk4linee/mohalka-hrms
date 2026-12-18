<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Profil perusahaan (khusus Administrator).
     */
    public function index(): View
    {
        return view('settings.index', [
            'settings' => collect(array_keys(Setting::DEFAULTS))->mapWithKeys(fn (string $key) => [$key => Setting::get($key)]),
            'logoUrl' => Setting::logoUrl(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:100'],
            'company_tagline' => ['nullable', 'string', 'max:150'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'company_website' => ['nullable', 'url', 'max:150'],
            'company_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'remove_logo' => ['boolean'],
        ], [], [
            'company_name' => 'nama perusahaan',
            'company_tagline' => 'slogan',
            'company_address' => 'alamat',
            'company_phone' => 'telepon',
            'company_email' => 'email',
            'company_website' => 'situs web',
            'company_logo' => 'logo',
        ]);

        $oldLogo = Setting::get('company_logo');
        $values = collect($data)->except(['company_logo', 'remove_logo'])->all();

        if ($request->hasFile('company_logo')) {
            $values['company_logo'] = $request->file('company_logo')->store('company', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $values['company_logo'] = null;
        }

        Setting::put($values);

        if ($oldLogo && array_key_exists('company_logo', $values) && $values['company_logo'] !== $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        ActivityLogger::log('update', 'Memperbarui profil perusahaan');

        return back()->with('success', 'Profil perusahaan berhasil disimpan.');
    }
}
