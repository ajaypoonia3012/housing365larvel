<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, $value, $group = 'general', $type = 'text', $label = null): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'group' => $group,
                'type' => $type,
                'label' => $label ?? ucwords(str_replace('_', ' ', $key))
            ]
        );
    }

    /**
     * Normalize a stored phone string into a valid tel: URI target (digits + leading +).
     */
    public static function telHref(?string $phone, string $default = '+14178043904'): string
    {
        $raw = trim((string) ($phone ?: $default));
        $cleaned = preg_replace('/[^0-9+]/', '', $raw) ?? '';

        return $cleaned !== '' ? $cleaned : $default;
    }

    /**
     * Normalize a stored phone string into digits suitable for https://wa.me/{digits}.
     */
    public static function whatsappDigits(?string $phone, string $default = '+14178043904'): string
    {
        $raw = trim((string) ($phone ?: $default));
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if ($digits === '') {
            $digits = preg_replace('/[^0-9]/', '', $default) ?? '14178043904';
        }
        if (strlen($digits) === 10 && ! str_starts_with($digits, '1')) {
            $digits = '1' . $digits;
        }

        return $digits;
    }
}
