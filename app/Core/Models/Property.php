<?php

namespace App\Core\Models;

use App\Core\Concerns\HasAutoSlug;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\PropertyOwner;
use App\Crm\Leasing\Models\WorkOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Property extends Model
{
    use HasAutoSlug;

    protected $guarded = [];

    protected $casts = [
        'gallery' => 'array',
        'amenities' => 'array',
        'details' => 'array',
        'featured' => 'boolean',
        'price' => 'decimal:2',
        'bathrooms' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /**
     * Standard Housing365 placeholder image path.
     */
    public const DEFAULT_PLACEHOLDER = '/city-placeholder-c.svg';

    /**
     * Check whether a path contains directory traversal, null bytes,
     * or absolute filesystem paths outside of public web scope.
     */
    public static function isUnsafePath(?string $path): bool
    {
        if (empty($path) || !is_string($path)) {
            return false;
        }

        // Null bytes or control characters
        if (str_contains($path, "\0") || preg_match('/[\x00-\x1F\x7F]/', $path)) {
            return true;
        }

        // Directory traversal
        if (str_contains($path, '..') || str_contains($path, './')) {
            return true;
        }

        // Windows drive letters e.g. C:\ or D:/
        if (preg_match('/^[a-zA-Z]:[\\\\\/]/', $path)) {
            return true;
        }

        // Dangerous absolute Unix paths
        if (preg_match('#^/(etc|var|usr|bin|root|tmp|windows|proc|sys)[/\\\\]#i', $path)) {
            return true;
        }

        return false;
    }

    /**
     * Normalize any stored path or legacy URL into a storage disk-relative path if applicable.
     */
    public static function normalizeStoragePath(?string $path): ?string
    {
        if (empty($path) || !is_string($path)) {
            return null;
        }

        $path = trim($path);
        if ($path === '' || self::isUnsafePath($path)) {
            return null;
        }

        // Normalize backslashes to forward slashes
        $path = str_replace('\\', '/', $path);

        // Handle legacy full URLs containing /storage/
        if (preg_match('#^https?://[^/]+/storage/(.+)$#i', $path, $matches)) {
            return ltrim($matches[1], '/');
        }

        // Handle protocol-relative //.../storage/
        if (preg_match('#^//[^/]+/storage/(.+)$#i', $path, $matches)) {
            return ltrim($matches[1], '/');
        }

        // If it is another external URL without /storage/, it's an external URL, not a storage path
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return null;
        }

        // Root relative /storage/...
        if (str_starts_with($path, '/storage/')) {
            return substr($path, 9);
        }

        // Relative storage/...
        if (str_starts_with($path, 'storage/')) {
            return substr($path, 8);
        }

        // Root public asset e.g. /city-placeholder-c.svg
        if (str_starts_with($path, '/')) {
            return null;
        }

        // Already a disk-relative path e.g. properties/covers/xyz.jpg
        return ltrim($path, '/');
    }

    /**
     * Check if a path is a valid external URL (e.g., Unsplash, S3 external CDN).
     */
    public static function isExternalUrl(?string $path): bool
    {
        if (empty($path) || !is_string($path)) {
            return false;
        }

        $trimmed = trim($path);
        if (self::isUnsafePath($trimmed)) {
            return false;
        }

        // If it has local /storage/ it's a normalized storage path, not an external asset
        if (preg_match('#^https?://(localhost|127\.0\.0\.1|0\.0\.0\.0)(:\d+)?/storage/#i', $trimmed)) {
            return false;
        }

        return str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '//');
    }

    /**
     * Check if a referenced file exists on disk where practical.
     */
    public static function imageExistsOnDisk(?string $path): bool
    {
        if (empty($path) || !is_string($path)) {
            return false;
        }

        if (self::isExternalUrl($path)) {
            return true;
        }

        $trimmed = trim($path);
        if (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '/storage/')) {
            return file_exists(public_path(ltrim($trimmed, '/')));
        }

        $diskPath = self::normalizeStoragePath($path);
        if (!$diskPath) {
            return false;
        }

        try {
            if (Storage::disk('public')->exists($diskPath)) {
                return true;
            }
            if (file_exists(public_path('storage/' . $diskPath))) {
                return true;
            }
            if (file_exists(storage_path('app/public/' . $diskPath))) {
                return true;
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    /**
     * Check if an image candidate is valid.
     */
    public static function isImageValid(?string $path, bool $requireFileExists = false): bool
    {
        if (empty($path) || !is_string($path)) {
            return false;
        }

        $trimmed = trim($path);
        if ($trimmed === '' || $trimmed === self::DEFAULT_PLACEHOLDER || $trimmed === '/city-placeholder-b.svg') {
            return false;
        }

        if (self::isUnsafePath($trimmed)) {
            return false;
        }

        if (self::isExternalUrl($trimmed)) {
            return filter_var($trimmed, FILTER_VALIDATE_URL) !== false || str_starts_with($trimmed, '//');
        }

        if ($requireFileExists) {
            return self::imageExistsOnDisk($trimmed);
        }

        $diskPath = self::normalizeStoragePath($trimmed);
        return !empty($diskPath);
    }

    /**
     * Resolve any image string into a displayable web URL.
     */
    public static function resolveImageUrl(?string $path, string $fallback = self::DEFAULT_PLACEHOLDER): string
    {
        if (empty($path) || !is_string($path)) {
            return $fallback;
        }

        $path = trim($path);
        if ($path === '' || self::isUnsafePath($path)) {
            return $fallback;
        }

        // External URLs that are not local storage URLs
        if (self::isExternalUrl($path)) {
            return $path;
        }

        // Root public assets (e.g. /city-placeholder-c.svg)
        if (str_starts_with($path, '/') && !str_starts_with($path, '/storage/')) {
            return $path;
        }

        // Normalize to storage disk-relative path
        $diskPath = self::normalizeStoragePath($path);
        if (!$diskPath) {
            return $fallback;
        }

        $publicDisk = Storage::disk('public');
        $driver = $publicDisk->getConfig()['driver'] ?? 'local';

        if ($driver === 'local') {
            // Generates URL matching active origin and port dynamically
            return asset('storage/' . ltrim($diskPath, '/'));
        }

        return $publicDisk->url($diskPath);
    }

    /**
     * Primary display image URL.
     * Chooses valid cover image first, then first valid gallery image, then placeholder.
     */
    public function getPrimaryImageUrlAttribute(): string
    {
        $checkDisk = !app()->runningUnitTests();

        // 1. Check if cover image exists on disk and is valid
        if (!empty($this->image) && self::isImageValid($this->image, requireFileExists: $checkDisk)) {
            return self::resolveImageUrl($this->image);
        }

        // 2. If cover image is invalid/missing, check gallery for the first existing image
        $gallery = (array) ($this->gallery ?? []);
        foreach ($gallery as $img) {
            if (!empty($img) && self::isImageValid($img, requireFileExists: $checkDisk)) {
                return self::resolveImageUrl($img);
            }
        }

        // 3. Fallback for tests or when files are in seeding/mock states:
        // Try structurally valid cover image first
        if (!empty($this->image) && self::isImageValid($this->image, requireFileExists: false)) {
            return self::resolveImageUrl($this->image);
        }

        // 4. Try structurally valid gallery first item
        foreach ($gallery as $img) {
            if (!empty($img) && self::isImageValid($img, requireFileExists: false)) {
                return self::resolveImageUrl($img);
            }
        }

        return self::DEFAULT_PLACEHOLDER;
    }

    /**
     * Array of resolved URLs for all gallery items (capped at 15).
     */
    public function getGalleryUrlsAttribute(): array
    {
        $gallery = (array) ($this->gallery ?? []);
        $urls = [];
        $checkDisk = !app()->runningUnitTests();

        foreach (array_slice($gallery, 0, 15) as $img) {
            if (!empty($img) && self::isImageValid($img, requireFileExists: $checkDisk)) {
                $urls[] = self::resolveImageUrl($img);
            }
        }

        // Fallback for tests or missing physical files
        if (empty($urls) && !empty($gallery)) {
            foreach (array_slice($gallery, 0, 15) as $img) {
                if (!empty($img) && self::isImageValid($img, requireFileExists: false)) {
                    $urls[] = self::resolveImageUrl($img);
                }
            }
        }

        return $urls;
    }

    /**
     * All approved public images for the gallery showcase (up to 15).
     */
    public function getAllPublicImagesAttribute(): array
    {
        $all = [];
        $gallery = (array) ($this->gallery ?? []);
        $checkDisk = !app()->runningUnitTests();

        $candidates = [];
        if (!empty($this->image)) {
            $candidates[] = $this->image;
        }
        foreach ($gallery as $img) {
            if (!empty($img)) {
                $candidates[] = $img;
            }
        }

        if ($checkDisk) {
            foreach ($candidates as $cand) {
                if (self::isImageValid($cand, requireFileExists: true)) {
                    $url = self::resolveImageUrl($cand);
                    if (!in_array($url, $all, true)) {
                        $all[] = $url;
                    }
                    if (count($all) >= 15) {
                        break;
                    }
                }
            }
        }

        if (empty($all)) {
            foreach ($candidates as $cand) {
                if (self::isImageValid($cand, requireFileExists: false)) {
                    $url = self::resolveImageUrl($cand);
                    if (!in_array($url, $all, true)) {
                        $all[] = $url;
                    }
                    if (count($all) >= 15) {
                        break;
                    }
                }
            }
        }

        if (empty($all)) {
            $all[] = self::DEFAULT_PLACEHOLDER;
        }

        return $all;
    }

    /**
     * Helper to read a nested key from the details array.
     */
    public function getDetail(string $key, mixed $default = null): mixed
    {
        return data_get($this->details, $key, $default);
    }

    public function units(): HasMany
    {
        return $this->hasMany(CrmUnit::class, 'property_id');
    }

    public function propertyOwners(): HasMany
    {
        return $this->hasMany(PropertyOwner::class, 'property_id');
    }

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(CrmContact::class, 'property_owners', 'property_id', 'contact_id')
            ->withPivot(['ownership_percentage', 'management_fee_percent', 'is_primary', 'payout_method'])
            ->withTimestamps();
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class, 'property_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'property_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CrmTransaction::class, 'property_id');
    }

    public function mailThreads(): HasMany
    {
        return $this->hasMany(\App\Crm\Mailbox\Models\CrmMailThread::class, 'property_id')->latest('last_message_at');
    }
}
