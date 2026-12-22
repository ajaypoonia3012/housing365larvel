<?php

namespace App\Website\Ddf\Services;

use App\Website\Ddf\Models\DdfMedia;
use App\Website\Ddf\Models\DdfMember;
use App\Website\Ddf\Models\DdfOffice;
use App\Website\Ddf\Models\DdfProperty;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DdfPropertySyncService
{
    public function __construct(
        protected DdfReadinessService $readinessService
    ) {}

    /**
     * Process a batch of raw CREA RESO Property records into DDF tables.
     *
     * @param array $records Raw records from API 'value' array
     * @return array{processed: int, created: int, updated: int, failed: int}
     */
    public function syncBatch(array $records): array
    {
        $processed = 0;
        $created = 0;
        $updated = 0;
        $failed = 0;

        $canPublish = $this->readinessService->isPublicationAllowed();
        $readinessReport = $this->readinessService->getReadinessReport();
        $blockedReasons = $readinessReport['publication_readiness']['blocked_reasons'] ?? ['pre_approval_mode'];

        foreach ($records as $raw) {
            $listingKey = $raw['ListingKey'] ?? null;
            if (!$listingKey) {
                $failed++;
                continue;
            }

            try {
                DB::transaction(function () use (
                    $raw,
                    $listingKey,
                    $canPublish,
                    $blockedReasons,
                    &$created,
                    &$updated
                ) {
                    $attributes = $this->mapResoPropertyAttributes($raw, $canPublish, $blockedReasons);

                    $property = DdfProperty::where('listing_key', $listingKey)->first();

                    if ($property) {
                        $property->update($attributes);
                        $updated++;
                    } else {
                        $property = DdfProperty::create($attributes);
                        $created++;
                    }

                    // Process associated Media if present in payload
                    if (!empty($raw['Media']) && is_array($raw['Media'])) {
                        $this->syncMedia($listingKey, $raw['Media']);
                    }

                    // Process Agent / Office if present
                    $this->syncAgentAndOffice($raw);
                });

                $processed++;
            } catch (Exception $e) {
                $failed++;
                Log::error('Failed to sync individual DDF property', [
                    'listing_key' => $listingKey,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'processed' => $processed,
            'created' => $created,
            'updated' => $updated,
            'failed' => $failed,
        ];
    }

    /**
     * Map RESO Web API JSON fields to ddf_properties schema.
     */
    public function mapResoPropertyAttributes(array $raw, bool $canPublish, array $blockedReasons): array
    {
        $status = $raw['StandardStatus'] ?? 'Active';

        // Listing is only published if all readiness gates pass AND listing status is Active
        $isPublished = $canPublish && ($status === 'Active');

        $activeBlockedReasons = $blockedReasons;
        if ($status !== 'Active') {
            $activeBlockedReasons[] = "Standard status is {$status}";
        }

        $parseDate = function ($dateStr) {
            if (empty($dateStr)) {
                return null;
            }
            try {
                return Carbon::parse($dateStr);
            } catch (Exception) {
                return null;
            }
        };

        return [
            'listing_key' => (string) $raw['ListingKey'],
            'listing_id' => $raw['ListingId'] ?? null,
            'standard_status' => $status,
            'listing_contract_date' => $parseDate($raw['ListingContractDate'] ?? null),
            'modification_timestamp' => $parseDate($raw['ModificationTimestamp'] ?? null),
            'price' => isset($raw['ListPrice']) ? (float) $raw['ListPrice'] : null,
            'property_type' => $raw['PropertyType'] ?? $raw['CommonInterest'] ?? 'Residential',
            'property_sub_type' => $raw['PropertySubType'] ?? null,
            'bedrooms_total' => isset($raw['BedroomsTotal']) ? (int) $raw['BedroomsTotal'] : null,
            'bathrooms_total_integer' => isset($raw['BathroomsTotalInteger']) ? (float) $raw['BathroomsTotalInteger'] : null,
            'living_area' => isset($raw['LivingArea']) ? (float) $raw['LivingArea'] : null,
            'street_number' => $raw['StreetNumber'] ?? null,
            'street_name' => $raw['StreetName'] ?? null,
            'city' => $raw['City'] ?? null,
            'province_or_state' => $raw['StateOrProvince'] ?? null,
            'postal_code' => $raw['PostalCode'] ?? null,
            'country' => $raw['Country'] ?? 'CA',
            'latitude' => isset($raw['Latitude']) ? (float) $raw['Latitude'] : null,
            'longitude' => isset($raw['Longitude']) ? (float) $raw['Longitude'] : null,
            'public_remarks' => $raw['PublicRemarks'] ?? null,
            'list_agent_key' => $raw['ListAgentKey'] ?? null,
            'list_agent_name' => $raw['ListAgentFullName'] ?? null,
            'list_office_key' => $raw['ListOfficeKey'] ?? null,
            'list_office_name' => $raw['ListOfficeName'] ?? null,
            'source' => 'CREA_DDF',
            'source_system_name' => $raw['OriginatingSystemName'] ?? 'REALTOR.ca DDF',
            'is_published' => $isPublished,
            'publication_blocked_reasons' => $isPublished ? null : array_values(array_unique($activeBlockedReasons)),
            'raw_data' => $raw,
            'last_synced_at' => now(),
        ];
    }

    /**
     * Synchronize associated media items for a listing.
     */
    protected function syncMedia(string $listingKey, array $mediaItems): void
    {
        // Remove prior media records for clean refresh
        DdfMedia::where('listing_key', $listingKey)->delete();

        foreach ($mediaItems as $index => $item) {
            $url = $item['MediaURL'] ?? $item['media_url'] ?? null;
            if (!$url) {
                continue;
            }

            DdfMedia::create([
                'media_key' => $item['MediaKey'] ?? null,
                'listing_key' => $listingKey,
                'media_url' => $url,
                'media_category' => $item['MediaCategory'] ?? 'Photo',
                'order' => isset($item['Order']) ? (int) $item['Order'] : $index,
                'is_preferred' => (bool) ($item['PreferredPhotoYN'] ?? ($index === 0)),
                'modification_timestamp' => !empty($item['ModificationTimestamp'])
                    ? Carbon::parse($item['ModificationTimestamp'])
                    : null,
            ]);
        }
    }

    /**
     * Synchronize agent and office records if present in the listing payload.
     */
    protected function syncAgentAndOffice(array $raw): void
    {
        if (!empty($raw['ListOfficeKey']) && !empty($raw['ListOfficeName'])) {
            DdfOffice::updateOrCreate(
                ['office_key' => (string) $raw['ListOfficeKey']],
                [
                    'office_name' => $raw['ListOfficeName'],
                    'phone' => $raw['ListOfficePhone'] ?? null,
                ]
            );
        }

        if (!empty($raw['ListAgentKey']) && !empty($raw['ListAgentFullName'])) {
            DdfMember::updateOrCreate(
                ['member_key' => (string) $raw['ListAgentKey']],
                [
                    'full_name' => $raw['ListAgentFullName'],
                    'office_key' => $raw['ListOfficeKey'] ?? null,
                    'office_name' => $raw['ListOfficeName'] ?? null,
                    'email' => $raw['ListAgentEmail'] ?? null,
                    'phone' => $raw['ListAgentDirectPhone'] ?? null,
                ]
            );
        }
    }
}
