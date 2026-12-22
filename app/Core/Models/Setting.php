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
     * Format a phone string in clean North American display style (+1 (417) 804-3904)
     * when it matches a 10-digit or 11-digit NANP number, preserving custom strings otherwise.
     */
    public static function formatPhoneDisplay(?string $phone, string $default = '+1 (417) 804-3904'): string
    {
        $raw = trim((string) ($phone ?: $default));
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';

        if (strlen($digits) === 10) {
            return sprintf('+1 (%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6, 4));
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            return sprintf('+1 (%s) %s-%s', substr($digits, 1, 3), substr($digits, 4, 3), substr($digits, 7, 4));
        }

        return $raw !== '' ? $raw : $default;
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
