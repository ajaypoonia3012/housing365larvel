<?php

namespace App\Cms\Services;

use App\Core\Models\Property;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PropertyCsvImporter
{
    public const MAX_ROWS = 1000;

    /**
     * Canonical header aliases mapped to normalized column names.
     *
     * @var array<string, string>
     */
    protected const HEADER_ALIASES = [
        'title' => 'title',
        'name' => 'title',
        'listing_title' => 'title',
        'property_title' => 'title',
        'slug' => 'slug',
        'address' => 'address',
        'street_address' => 'address',
        'city' => 'city',
        'state' => 'state',
        'province' => 'state',
        'province_or_state' => 'state',
        'country' => 'country',
        'postal_code' => 'postal_code',
        'zip' => 'postal_code',
        'zip_code' => 'postal_code',
        'price' => 'price',
        'rent' => 'price',
        'monthly_rent' => 'price',
        'price_frequency' => 'price_frequency',
        'frequency' => 'price_frequency',
        'bedrooms' => 'bedrooms',
        'beds' => 'bedrooms',
        'bathrooms' => 'bathrooms',
        'baths' => 'bathrooms',
        'sqft' => 'sqft',
        'square_feet' => 'sqft',
        'property_type' => 'property_type',
        'unit_type' => 'property_type',
        'type' => 'property_type',
        'status' => 'status',
        'featured' => 'featured',
        'is_featured' => 'featured',
        'latitude' => 'latitude',
        'lat' => 'latitude',
        'longitude' => 'longitude',
        'lng' => 'longitude',
        'lon' => 'longitude',
        'image' => 'image',
        'cover_image' => 'image',
        'primary_image' => 'image',
        'gallery' => 'gallery',
        'gallery_images' => 'gallery',
        'images' => 'gallery',
        'amenities' => 'amenities',
        'description' => 'description',
        'summary' => 'description',
        // Structured details JSON columns (matching PropertyForm keys)
        'show_on_website' => 'details.show_on_website',
        'published' => 'details.show_on_website',
        'incentives' => 'details.incentives',
        'available_date' => 'details.available_date',
        'unit_number' => 'details.unit_number',
        'suite' => 'details.unit_number',
        'neighbourhood' => 'details.neighbourhood',
        'neighborhood' => 'details.neighbourhood',
        'furnished' => 'details.furnished',
        'parking_spaces' => 'details.parking_spaces',
        'parking_details' => 'details.parking_details',
        'laundry_type' => 'details.laundry_type',
        'balcony_type' => 'details.balcony_type',
        'view' => 'details.view',
        'virtual_tour_url' => 'details.virtual_tour_url',
        'youtube_url' => 'details.youtube_url',
        'currency' => 'details.currency',
        'heat_included' => 'details.heat_included',
        'water_included' => 'details.water_included',
        'electricity_included' => 'details.electricity_included',
        'ac_included' => 'details.ac_included',
        'internet_included' => 'details.internet_included',
        'ad_title' => 'details.ad_title',
        'meta_description' => 'details.meta_description',
    ];

    /**
     * Generate a clean sample CSV string for download.
     */
    public static function generateTemplateCsv(): string
    {
        $headers = [
            'title',
            'slug',
            'property_type',
            'address',
            'city',
            'state',
            'country',
            'postal_code',
            'price',
            'price_frequency',
            'bedrooms',
            'bathrooms',
            'sqft',
            'status',
            'featured',
            'latitude',
            'longitude',
            'image',
            'gallery',
            'amenities',
            'description',
            'show_on_website',
            'available_date',
            'furnished',
            'parking_spaces',
            'heat_included',
            'water_included',
            'electricity_included',
            'incentives',
            'virtual_tour_url',
        ];

        $sampleRow = [
            'Harbourfront 2BR Executive Condo',
            'harbourfront-2br-executive-condo',
            'Condo',
            '250 Queens Quay West, Unit 1404',
            'Toronto',
            'Ontario',
            'CA',
            'M5J 2N8',
            '3150',
            'month',
            '2',
            '2',
            '980',
            'Available',
            'true',
            '43.6387',
            '-79.3832',
            'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=1200&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=1200|https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=1200',
            'In-Suite Laundry|Balcony|Concierge 24/7|Fitness Centre',
            'Sun-filled corner 2-bedroom waterfront suite featuring floor-to-ceiling windows, quartz kitchen island, and underground parking.',
            'true',
            date('Y-m-d', strtotime('+14 days')),
            'Unfurnished',
            '1',
            'true',
            'true',
            'false',
            '1 Month Free on 13-Month Lease',
            '',
        ];

        $stream = fopen('php://temp', 'r+');
        // UTF-8 BOM for clean Excel opening
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers);
        fputcsv($stream, $sampleRow);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return (string) $csv;
    }

    /**
     * Import properties from an uploaded CSV file path.
     *
     * @param  string  $filePath  Absolute path to CSV file on disk
     * @param  string  $duplicateMode  'skip' | 'update' | 'create_unique'
     * @param  bool  $publishOnWebsite  Default show_on_website value when CSV column omitted
     * @return array{created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importFromPath(string $filePath, string $duplicateMode = 'skip', bool $publishOnWebsite = true): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => ['Uploaded CSV file could not be read.'],
            ];
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => ['Unable to open CSV file stream.'],
            ];
        }

        $stats = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        try {
            $rawHeaders = fgetcsv($handle);
            if (!is_array($rawHeaders) || empty($rawHeaders)) {
                $stats['errors'][] = 'CSV file is empty or missing header row.';
                return $stats;
            }

            $columnMap = $this->mapHeaders($rawHeaders);

            if (!in_array('title', $columnMap, true) || !in_array('city', $columnMap, true) || !in_array('price', $columnMap, true)) {
                $stats['errors'][] = 'CSV must include at least "title", "city", and "price" columns.';
                return $stats;
            }

            $rowNumber = 1;
            $processedCount = 0;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                if ($this->isBlankRow($row)) {
                    continue;
                }

                $processedCount++;
                if ($processedCount > self::MAX_ROWS) {
                    $stats['errors'][] = 'Import stopped at maximum limit of ' . self::MAX_ROWS . ' rows per file.';
                    break;
                }

                $rowAssoc = $this->extractRowData($columnMap, $row);
                $this->processRow($rowAssoc, $rowNumber, $duplicateMode, $publishOnWebsite, $stats);
            }
        } finally {
            fclose($handle);
        }

        return $stats;
    }

    /**
     * Map raw CSV headers to canonical field names.
     *
     * @param  array<int, string|null>  $rawHeaders
     * @return array<int, string|null>
     */
    protected function mapHeaders(array $rawHeaders): array
    {
        $mapped = [];
        foreach ($rawHeaders as $index => $header) {
            $clean = (string) $header;
            if ($index === 0) {
                // Strip UTF-8 BOM if present
                $clean = preg_replace('/^\xEF\xBB\xBF/', '', $clean) ?? $clean;
            }
            $normalized = strtolower(trim(str_replace([' ', '-'], '_', $clean)));
            $mapped[$index] = self::HEADER_ALIASES[$normalized] ?? null;
        }

        return $mapped;
    }

    protected function isBlankRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }
        return true;
    }

    /**
     * Combine mapped headers with row cell values.
     *
     * @param  array<int, string|null>  $columnMap
     * @param  array<int, string|null>  $row
     * @return array<string, string>
     */
    protected function extractRowData(array $columnMap, array $row): array
    {
        $data = [];
        foreach ($columnMap as $index => $target) {
            if ($target === null) {
                continue;
            }
            $data[$target] = trim((string) ($row[$index] ?? ''));
        }
        return $data;
    }

    protected function processRow(array $data, int $rowNumber, string $duplicateMode, bool $publishOnWebsite, array &$stats): void
    {
        $title = $data['title'] ?? '';
        $city = $data['city'] ?? '';
        $rawPrice = $data['price'] ?? '';

        if ($title === '' || $city === '' || $rawPrice === '') {
            $stats['errors'][] = "Row {$rowNumber}: Missing required title, city, or price.";
            return;
        }

        $numericPrice = preg_replace('/[^0-9.\-]/', '', $rawPrice);
        if ($numericPrice === '' || !is_numeric($numericPrice) || (float) $numericPrice < 0) {
            $stats['errors'][] = "Row {$rowNumber}: Invalid price '{$rawPrice}'.";
            return;
        }

        $baseSlug = !empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($title . '-' . $city);
        if ($baseSlug === '') {
            $baseSlug = 'property-' . Str::lower(Str::random(6));
        }

        $existing = Property::where('slug', $baseSlug)->first();
        if ($existing && $duplicateMode === 'skip') {
            $stats['skipped']++;
            return;
        }

        $slug = $baseSlug;
        if ($existing && $duplicateMode === 'create_unique') {
            $slug = $this->makeUniqueSlug($baseSlug);
            $existing = null;
        }

        $attributes = $this->buildPropertyAttributes($data, $slug, (float) $numericPrice, $publishOnWebsite, $existing, $rowNumber, $stats);
        if ($attributes === null) {
            return;
        }

        DB::transaction(function () use ($existing, $attributes, &$stats) {
            if ($existing) {
                $existing->update($attributes);
                $stats['updated']++;
            } else {
                Property::create($attributes);
                $stats['created']++;
            }
        });
    }

    protected function makeUniqueSlug(string $baseSlug): string
    {
        $counter = 2;
        $candidate = "{$baseSlug}-{$counter}";
        while (Property::where('slug', $candidate)->exists()) {
            $counter++;
            $candidate = "{$baseSlug}-{$counter}";
        }
        return $candidate;
    }

    protected function buildPropertyAttributes(
        array $data,
        string $slug,
        float $price,
        bool $publishOnWebsite,
        ?Property $existing,
        int $rowNumber,
        array &$stats
    ): ?array {
        $image = null;
        if (array_key_exists('image', $data) && $data['image'] !== '') {
            if (Property::isUnsafePath($data['image'])) {
                $stats['errors'][] = "Row {$rowNumber}: Unsafe cover image path rejected.";
                return null;
            }
            $image = $data['image'];
        } elseif ($existing) {
            $image = $existing->image;
        }

        $gallery = $existing ? (array) ($existing->gallery ?? []) : [];
        if (array_key_exists('gallery', $data) && $data['gallery'] !== '') {
            $parsedGallery = $this->parseListField($data['gallery']);
            $cleanGallery = [];
            foreach ($parsedGallery as $item) {
                if (Property::isUnsafePath($item)) {
                    $stats['errors'][] = "Row {$rowNumber}: Unsafe gallery image path rejected.";
                    return null;
                }
                $cleanGallery[] = $item;
                if (count($cleanGallery) >= 15) {
                    break;
                }
            }
            $gallery = $cleanGallery;
        }

        $amenities = $existing ? (array) ($existing->amenities ?? []) : [];
        if (array_key_exists('amenities', $data) && $data['amenities'] !== '') {
            $amenities = $this->parseListField($data['amenities']);
        }

        $latitude = $this->parseCoordinate($data['latitude'] ?? null, -90.0, 90.0);
        $longitude = $this->parseCoordinate($data['longitude'] ?? null, -180.0, 180.0);

        $details = $existing ? (array) ($existing->details ?? []) : [];
        $booleanDetailKeys = ['show_on_website', 'heat_included', 'water_included', 'electricity_included', 'ac_included', 'internet_included'];
        $intDetailKeys = ['parking_spaces'];

        foreach ($data as $key => $val) {
            if (!str_starts_with($key, 'details.') || $val === '') {
                continue;
            }
            $subKey = substr($key, strlen('details.'));
            if (in_array($subKey, $booleanDetailKeys, true)) {
                $details[$subKey] = $this->parseBoolean($val, true);
            } elseif (in_array($subKey, $intDetailKeys, true)) {
                $details[$subKey] = max(0, (int) $val);
            } elseif (in_array($subKey, ['virtual_tour_url', 'youtube_url'], true)) {
                if (filter_var($val, FILTER_VALIDATE_URL) !== false) {
                    $details[$subKey] = $val;
                }
            } else {
                $details[$subKey] = $val;
            }
        }

        if (!array_key_exists('show_on_website', $details)) {
            $details['show_on_website'] = $publishOnWebsite;
        }

        $bedrooms = isset($data['bedrooms']) && $data['bedrooms'] !== ''
            ? max(0, (int) $data['bedrooms'])
            : ($existing ? (int) $existing->bedrooms : 1);

        $bathrooms = isset($data['bathrooms']) && $data['bathrooms'] !== ''
            ? max(0.0, (float) $data['bathrooms'])
            : ($existing ? (float) $existing->bathrooms : 1.0);

        $sqft = isset($data['sqft']) && $data['sqft'] !== ''
            ? max(0, (int) preg_replace('/[^0-9]/', '', $data['sqft']))
            : ($existing ? $existing->sqft : null);

        $status = !empty($data['status'])
            ? $this->normalizeStatus($data['status'])
            : ($existing ? $existing->status : 'Available');

        $featured = isset($data['featured']) && $data['featured'] !== ''
            ? $this->parseBoolean($data['featured'], false)
            : ($existing ? (bool) $existing->featured : false);

        return [
            'title' => $data['title'],
            'slug' => $slug,
            'address' => ($data['address'] ?? '') !== '' ? $data['address'] : ($existing?->address),
            'city' => $data['city'],
            'state' => ($data['state'] ?? '') !== '' ? $data['state'] : ($existing?->state),
            'country' => ($data['country'] ?? '') !== '' ? strtoupper(substr($data['country'], 0, 2)) : ($existing?->country ?? 'CA'),
            'postal_code' => ($data['postal_code'] ?? '') !== '' ? strtoupper($data['postal_code']) : ($existing?->postal_code),
            'price' => $price,
            'price_frequency' => ($data['price_frequency'] ?? '') !== '' ? strtolower($data['price_frequency']) : ($existing?->price_frequency ?? 'month'),
            'bedrooms' => $bedrooms,
            'bathrooms' => $bathrooms,
            'sqft' => $sqft,
            'property_type' => ($data['property_type'] ?? '') !== '' ? $data['property_type'] : ($existing?->property_type ?? 'Apartment'),
            'status' => $status,
            'featured' => $featured,
            'latitude' => $latitude ?? $existing?->latitude,
            'longitude' => $longitude ?? $existing?->longitude,
            'image' => $image,
            'gallery' => $gallery,
            'amenities' => $amenities,
            'description' => ($data['description'] ?? '') !== '' ? $data['description'] : ($existing?->description),
            'details' => $details,
        ];
    }

    /**
     * Parse JSON array or pipe/semicolon/newline/comma-delimited list cleanly.
     *
     * @return array<int, string>
     */
    protected function parseListField(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map(fn ($v) => trim((string) $v), $decoded), fn ($v) => $v !== ''));
            }
        }

        $separator = str_contains($trimmed, '|') ? '|' : (str_contains($trimmed, ';') ? ';' : (str_contains($trimmed, "\n") ? "\n" : ','));
        return array_values(array_filter(array_map('trim', explode($separator, $trimmed)), fn ($v) => $v !== ''));
    }

    protected function parseBoolean(string $raw, bool $default = false): bool
    {
        $val = strtolower(trim($raw));
        if (in_array($val, ['1', 'true', 'yes', 'y', 'on'], true)) {
            return true;
        }
        if (in_array($val, ['0', 'false', 'no', 'n', 'off'], true)) {
            return false;
        }
        return $default;
    }

    protected function parseCoordinate(?string $raw, float $min, float $max): ?float
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        if (!is_numeric($raw)) {
            return null;
        }
        $num = (float) $raw;
        if ($num < $min || $num > $max) {
            return null;
        }
        return $num;
    }

    protected function normalizeStatus(string $raw): string
    {
        $lower = strtolower(trim($raw));
        return match ($lower) {
            'available', 'active', 'open' => 'Available',
            'rented', 'leased', 'unavailable' => 'Rented',
            'pending', 'reserved' => 'Pending',
            default => ucfirst(trim($raw)),
        };
    }
}
