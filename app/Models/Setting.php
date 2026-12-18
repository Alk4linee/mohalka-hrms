<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Pengaturan aplikasi berbentuk key-value (profil perusahaan, logo, kontak).
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    private const CACHE_KEY = 'mohalka.settings';

    /**
     * Nilai bawaan jika belum diatur.
     *
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'company_name' => 'Mohalka Company',
        'company_tagline' => 'Sistem Manajemen Pegawai',
        'company_address' => '',
        'company_phone' => '',
        'company_email' => '',
        'company_website' => '',
        'company_logo' => '',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = static::all_()[$key] ?? null;

        return filled($value) ? $value : ($default ?? (self::DEFAULTS[$key] ?? null));
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    public static function logoUrl(): ?string
    {
        $logo = static::get('company_logo');

        return $logo ? Storage::disk('public')->url($logo) : null;
    }

    /**
     * @return array<string, string|null>
     */
    private static function all_(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            // Aman dipanggil sebelum migrasi dijalankan
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return static::query()->pluck('value', 'key')->all();
        });
    }
}
