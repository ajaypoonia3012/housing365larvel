<?php

namespace App\Core\Services;

use App\Core\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BrandLogoService
{
    public const DEFAULT_LOGO_ID = 'stacked-emblem';

    public const SETTING_LIBRARY = 'brand_logos';

    public const SETTING_ACTIVE_INTERNAL = 'brand_active_logo_id';

    public const SETTING_ACTIVE_LOGIN = 'brand_login_logo_id';

    /**
     * Built-in Housing365 logo library shipped in /public.
     *
     * @return array<int, array{id: string, name: string, subtitle: string, disk: string, path: string, url: string, is_builtin: bool}>
     */
    public function defaultPresets(): array
    {
        $presets = [
            [
                'id' => 'stacked-emblem',
                'name' => 'Housing365 Stacked Emblem',
                'subtitle' => 'Square stacked house & infinity mark (Default)',
                'disk' => 'public_root',
                'path' => 'images/housing365-internal-logo.jpg',
                'is_builtin' => true,
            ],
            [
                'id' => 'horizontal-wordmark',
                'name' => 'Housing365 Horizontal Wordmark',
                'subtitle' => 'Wide banner wordmark with tagline',
                'disk' => 'public_root',
                'path' => 'logo.png',
                'is_builtin' => true,
            ],
            [
                'id' => 'circle-icon',
                'name' => 'Housing365 Compact Circle Icon',
                'subtitle' => 'Clean circular emblem without text',
                'disk' => 'public_root',
                'path' => 'logo-icon.png',
                'is_builtin' => true,
            ],
            [
                'id' => 'classic-stacked',
                'name' => 'Housing365 Classic Stacked Badge',
                'subtitle' => 'Alternate stacked light badge mark',
                'disk' => 'public_root',
                'path' => 'logo-stacked.png',
                'is_builtin' => true,
            ],
        ];

        return array_map(fn (array $item) => $this->hydrateUrl($item), $presets);
    }

    /**
     * Return all stored logos (built-in presets + custom uploaded logos).
     *
     * @return array<int, array<string, mixed>>
     */
    public function allLogos(): array
    {
        $logos = $this->defaultPresets();

        if (! $this->hasSettingsTable()) {
            return $logos;
        }

        $raw = Setting::get(self::SETTING_LIBRARY);
        if (blank($raw)) {
            return $logos;
        }

        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (! is_array($decoded)) {
            return $logos;
        }

        foreach ($decoded as $item) {
            if (! is_array($item) || empty($item['id']) || empty($item['path'])) {
                continue;
            }
            $item['is_builtin'] = false;
            $logos[] = $this->hydrateUrl($item);
        }

        return $logos;
    }

    public function getActiveLogoId(bool $isLogin = false): string
    {
        if (! $this->hasSettingsTable()) {
            return self::DEFAULT_LOGO_ID;
        }

        $availableIds = array_column($this->allLogos(), 'id');

        if ($isLogin) {
            $loginId = trim((string) Setting::get(self::SETTING_ACTIVE_LOGIN, ''));
            if ($loginId !== '' && in_array($loginId, $availableIds, true)) {
                return $loginId;
            }
        }

        $internalId = trim((string) Setting::get(self::SETTING_ACTIVE_INTERNAL, self::DEFAULT_LOGO_ID));

        return in_array($internalId, $availableIds, true) ? $internalId : self::DEFAULT_LOGO_ID;
    }

    public function getLoginOverrideId(): string
    {
        if (! $this->hasSettingsTable()) {
            return '';
        }

        $loginId = trim((string) Setting::get(self::SETTING_ACTIVE_LOGIN, ''));
        $availableIds = array_column($this->allLogos(), 'id');

        return in_array($loginId, $availableIds, true) ? $loginId : '';
    }

    /**
     * Resolve the active logo array for rendering.
     *
     * @return array{id: string, name: string, subtitle: string, disk: string, path: string, url: string, is_builtin: bool}
     */
    public function resolveLogo(bool $isLogin = false): array
    {
        $targetId = $this->getActiveLogoId($isLogin);
        foreach ($this->allLogos() as $logo) {
            if ($logo['id'] === $targetId) {
                return $logo;
            }
        }

        return $this->defaultPresets()[0];
    }

    public function setActiveLogo(string $logoId, string $surface = 'internal'): void
    {
        $exists = collect($this->allLogos())->contains(fn (array $logo) => $logo['id'] === $logoId);
        if (! $exists) {
            throw new InvalidArgumentException("Unknown brand logo ID: {$logoId}");
        }

        if ($surface === 'login') {
            Setting::set(self::SETTING_ACTIVE_LOGIN, $logoId, 'branding', 'text', 'Active Login Screen Logo');
        } else {
            Setting::set(self::SETTING_ACTIVE_INTERNAL, $logoId, 'branding', 'text', 'Active Internal Panel Logo');
        }
    }

    public function clearLoginOverride(): void
    {
        Setting::set(self::SETTING_ACTIVE_LOGIN, '', 'branding', 'text', 'Active Login Screen Logo');
    }

    /**
     * Store a newly uploaded custom logo file on the public disk and save to library.
     *
     * @return array<string, mixed>
     */
    public function addUploadedLogo(string $name, UploadedFile $file, bool $activate = true): array
    {
        $storedPath = Storage::disk('public')->putFile('brand-logos', $file);
        $entry = $this->hydrateUrl([
            'id' => 'custom-' . Str::lower(Str::random(8)),
            'name' => trim($name) !== '' ? trim($name) : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'subtitle' => 'Uploaded ' . strtoupper($file->getClientOriginalExtension() ?: 'image'),
            'disk' => 'public',
            'path' => $storedPath,
            'is_builtin' => false,
            'created_at' => now()->toIso8601String(),
        ]);

        $customLogos = $this->getCustomLogos();
        $customLogos[] = $entry;
        Setting::set(self::SETTING_LIBRARY, json_encode(array_values($customLogos)), 'branding', 'json', 'Stored Brand Logos');

        if ($activate) {
            $this->setActiveLogo($entry['id'], 'internal');
        }

        return $entry;
    }

    public function deleteCustomLogo(string $logoId): bool
    {
        $customLogos = $this->getCustomLogos();
        $target = collect($customLogos)->firstWhere('id', $logoId);

        if (! $target) {
            return false;
        }

        if (($target['disk'] ?? '') === 'public' && ! empty($target['path'])) {
            Storage::disk('public')->delete($target['path']);
        }

        $remaining = array_values(array_filter($customLogos, fn (array $item) => ($item['id'] ?? '') !== $logoId));
        Setting::set(self::SETTING_LIBRARY, json_encode($remaining), 'branding', 'json', 'Stored Brand Logos');

        if ($this->getActiveLogoId(false) === $logoId) {
            Setting::set(self::SETTING_ACTIVE_INTERNAL, self::DEFAULT_LOGO_ID, 'branding', 'text', 'Active Internal Panel Logo');
        }
        if ($this->getLoginOverrideId() === $logoId) {
            $this->clearLoginOverride();
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function getCustomLogos(): array
    {
        if (! $this->hasSettingsTable()) {
            return [];
        }

        $raw = Setting::get(self::SETTING_LIBRARY);
        if (blank($raw)) {
            return [];
        }

        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function hydrateUrl(array $item): array
    {
        $disk = $item['disk'] ?? 'public_root';
        $path = ltrim((string) ($item['path'] ?? ''), '/');

        $item['url'] = $disk === 'public'
            ? asset('storage/' . $path)
            : asset($path);

        return $item;
    }

    protected function hasSettingsTable(): bool
    {
        try {
            return Schema::hasTable('settings');
        } catch (\Throwable) {
            return false;
        }
    }
}
