<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    private const CACHE = 'app_settings';

    protected $fillable = ['key', 'value'];

    // Semua pengaturan (di-cache supaya tidak query setiap permintaan)
    public static function values(): array
    {
        return Cache::rememberForever(self::CACHE, fn () => static::query()->pluck('value', 'key')->all());
    }

    // Nilai teks; kosong = nilai bawaan
    public static function get(string $key, mixed $default = null): mixed
    {
        $v = static::values()[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    // Nilai ya/tidak (disimpan sebagai 1/0)
    public static function bool(string $key, bool $default = true): bool
    {
        $v = static::values()[$key] ?? null;

        return $v === null ? $default : filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        static::flush();
    }

    public static function putMany(array $data): void
    {
        foreach ($data as $key => $value) {
            static::put($key, $value);
        }
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE);
    }
}