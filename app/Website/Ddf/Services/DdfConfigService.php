<?php

namespace App\Website\Ddf\Services;

use App\Website\Ddf\Models\DdfSyncRun;
use App\Core\Models\Setting;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class DdfConfigService
{
    public const ENV_TEST = 'test';
    public const ENV_PRODUCTION = 'production';

    // Approved, validated official CREA DDF endpoints (No arbitrary user inputs allowed)
    public const OFFICIAL_IDENTITY_URL = 'https://identity.crea.ca/connect/token';
    public const OFFICIAL_API_BASE_URL = 'https://ddfapi.realtor.ca/odata/v1/';
    public const OFFICIAL_SCOPE = 'DDFApi_Read';

    /**
     * Master integration enabled flag.
     */
    public function isEnabled(): bool
    {
        $db = Setting::get('ddf_enabled');
        if ($db !== null) {
            return filter_var($db, FILTER_VALIDATE_BOOLEAN);
        }
        return (bool) Config::get('ddf.enabled', false);
    }

    /**
     * Public listing publication enabled flag.
     */
    public function isPublicationEnabled(): bool
    {
        $db = Setting::get('ddf_publication_enabled');
        if ($db !== null) {
            return filter_var($db, FILTER_VALIDATE_BOOLEAN);
        }
        return (bool) Config::get('ddf.publication_enabled', false);
    }

    /**
     * Lead routing / forwarding enabled flag.
     */
    public function isLeadsEnabled(): bool
    {
        $db = Setting::get('ddf_leads_enabled');
        if ($db !== null) {
            return filter_var($db, FILTER_VALIDATE_BOOLEAN);
        }
        return (bool) Config::get('ddf.leads_enabled', false);
    }

    /**
     * CREA analytics event submission enabled flag.
     */
    public function isAnalyticsEnabled(): bool
    {
        $db = Setting::get('ddf_analytics_enabled');
        if ($db !== null) {
            return filter_var($db, FILTER_VALIDATE_BOOLEAN);
        }
        return (bool) Config::get('ddf.analytics_enabled', false);
    }

    /**
     * Automatic scheduled synchronization enabled flag.
     */
    public function isAutoSyncEnabled(): bool
    {
        $db = Setting::get('ddf_auto_sync_enabled');
        if ($db !== null) {
            return filter_var($db, FILTER_VALIDATE_BOOLEAN);
        }
        return (bool) Config::get('ddf.sync_enabled', false);
    }

    /**
     * Manual administrator-triggered synchronization allowed flag.
     */
    public function isManualSyncAllowed(): bool
    {
        $db = Setting::get('ddf_manual_sync_allowed');
        if ($db !== null) {
            return filter_var($db, FILTER_VALIDATE_BOOLEAN);
        }
        return (bool) Config::get('ddf.sync_enabled', false);
    }

    /**
     * Feed reconciliation enabled flag.
     */
    public function isReconciliationEnabled(): bool
    {
        $db = Setting::get('ddf_reconciliation_enabled');
        if ($db !== null) {
            return filter_var($db, FILTER_VALIDATE_BOOLEAN);
        }
        return (bool) Config::get('ddf.sync_enabled', false);
    }

    /**
     * Active environment: 'test' or 'production'. Defaults to 'test'.
     */
    public function getEnvironment(): string
    {
        $env = Setting::get('ddf_environment', self::ENV_TEST);
        return in_array($env, [self::ENV_PRODUCTION, self::ENV_TEST], true) ? $env : self::ENV_TEST;
    }

    /**
     * Check if CREA legal agreement has been formally confirmed on file.
     */
    public function isAgreementConfirmed(): bool
    {
        return filter_var(Setting::get('ddf_agreement_confirmed', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Check if CREA feed access has been verified for this account category.
     */
    public function isFeedAccessConfirmed(): bool
    {
        return filter_var(Setting::get('ddf_feed_access_confirmed', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Get CREA official approval reference / license number on file.
     */
    public function getApprovalReference(): ?string
    {
        $ref = Setting::get('ddf_approval_reference');
        return !empty($ref) ? trim((string) $ref) : null;
    }

    /**
     * Get CREA verification officer or signatory on file.
     */
    public function getApprovedBy(): ?string
    {
        $val = Setting::get('ddf_approved_by');
        return !empty($val) ? trim((string) $val) : null;
    }

    /**
     * Get official approval date on file.
     */
    public function getApprovedAt(): ?string
    {
        $val = Setting::get('ddf_approved_at');
        return !empty($val) ? trim((string) $val) : null;
    }

    /**
     * Check if an official, verified CREA approval record exists on file.
     * Checkboxes alone do NOT constitute proof of approval without the verified record.
     */
    public function hasVerifiedApprovalRecord(): bool
    {
        $ref = $this->getApprovalReference();
        $confirmed = $this->isAgreementConfirmed() && $this->isFeedAccessConfirmed();

        if ($this->getEnvironment() === self::ENV_PRODUCTION) {
            return $confirmed && !empty($ref);
        }

        return $confirmed && (!empty($ref) || app()->runningUnitTests());
    }

    /**
     * Store or clear official approval record details.
     */
    public function saveApprovalRecord(?string $reference, ?string $approvedBy = null, ?string $approvedAt = null): void
    {
        if (!empty($reference) && trim($reference) !== '') {
            Setting::set('ddf_approval_reference', trim($reference), 'ddf_governance', 'text', 'CREA Approval Reference');
        } else {
            Setting::where('key', 'ddf_approval_reference')->delete();
        }

        if (!empty($approvedBy) && trim($approvedBy) !== '') {
            Setting::set('ddf_approved_by', trim($approvedBy), 'ddf_governance', 'text', 'CREA Approved By / Signatory');
        } else {
            Setting::where('key', 'ddf_approved_by')->delete();
        }

        if (!empty($approvedAt) && trim($approvedAt) !== '') {
            Setting::set('ddf_approved_at', trim($approvedAt), 'ddf_governance', 'text', 'CREA Approval Date');
        } else {
            Setting::where('key', 'ddf_approved_at')->delete();
        }
    }

    /**
     * Get Client ID for active or specified environment.
     */
    public function getClientId(?string $env = null): string
    {
        $env = $env ?? $this->getEnvironment();
        $key = ($env === self::ENV_PRODUCTION) ? 'ddf_prod_client_id' : 'ddf_test_client_id';

        $dbVal = Setting::get($key);
        if (!empty($dbVal)) {
            return trim((string) $dbVal);
        }

        return (string) Config::get('ddf.client_id', '');
    }

    /**
     * Get decrypted Client Secret for active or specified environment.
     * Never returns plain secrets to frontend/forms.
     */
    public function getClientSecret(?string $env = null): string
    {
        $env = $env ?? $this->getEnvironment();
        $key = ($env === self::ENV_PRODUCTION) ? 'ddf_prod_client_secret_enc' : 'ddf_test_client_secret_enc';

        $enc = Setting::get($key);
        if (!empty($enc)) {
            try {
                return Crypt::decryptString($enc);
            } catch (Exception $e) {
                Log::error('Failed to decrypt DDF client secret: ' . $e->getMessage());
                return '';
            }
        }

        return (string) Config::get('ddf.client_secret', '');
    }

    /**
     * Check if credentials exist for active or specified environment.
     */
    public function hasCredentials(?string $env = null): bool
    {
        $id = $this->getClientId($env);
        $secret = $this->getClientSecret($env);
        return !empty($id) && !empty($secret);
    }

    /**
     * Masked secret indicator for display in admin UI (never returns actual secret).
     */
    public function getSecretMasked(?string $env = null): ?string
    {
        $env = $env ?? $this->getEnvironment();
        $key = ($env === self::ENV_PRODUCTION) ? 'ddf_prod_client_secret_enc' : 'ddf_test_client_secret_enc';
        $setting = Setting::where('key', $key)->first();

        if ($setting && !empty($setting->value)) {
            $updated = $setting->updated_at ? $setting->updated_at->format('Y-m-d H:i') : 'recently';
            return "•••••••••••••••• (Encrypted & Saved {$updated})";
        }

        if (!empty(Config::get('ddf.client_secret'))) {
            return '•••••••••••••••• (Configured via Environment / config)';
        }

        return null;
    }

    /**
     * Save credentials securely at rest.
     */
    public function saveCredentials(string $clientId, ?string $secret, string $env = self::ENV_TEST): void
    {
        $validEnv = ($env === self::ENV_PRODUCTION) ? self::ENV_PRODUCTION : self::ENV_TEST;

        $idKey = ($validEnv === self::ENV_PRODUCTION) ? 'ddf_prod_client_id' : 'ddf_test_client_id';
        $secKey = ($validEnv === self::ENV_PRODUCTION) ? 'ddf_prod_client_secret_enc' : 'ddf_test_client_secret_enc';

        Setting::set($idKey, trim($clientId), 'ddf_credentials', 'text', "DDF {$validEnv} Client ID");

        if (!empty($secret) && trim($secret) !== '') {
            $encrypted = Crypt::encryptString(trim($secret));
            Setting::set($secKey, $encrypted, 'ddf_credentials', 'password', "DDF {$validEnv} Client Secret (Encrypted)");
        }

        $this->logAdminAction('credentials_saved', [
            'environment' => $validEnv,
            'client_id_suffix' => substr(trim($clientId), -4),
            'secret_updated' => !empty($secret),
        ]);
    }

    /**
     * Clear credentials for specified environment.
     */
    public function clearCredentials(string $env = self::ENV_TEST): void
    {
        $validEnv = ($env === self::ENV_PRODUCTION) ? self::ENV_PRODUCTION : self::ENV_TEST;

        $idKey = ($validEnv === self::ENV_PRODUCTION) ? 'ddf_prod_client_id' : 'ddf_test_client_id';
        $secKey = ($validEnv === self::ENV_PRODUCTION) ? 'ddf_prod_client_secret_enc' : 'ddf_test_client_secret_enc';

        Setting::where('key', $idKey)->delete();
        Setting::where('key', $secKey)->delete();

        $this->logAdminAction('credentials_cleared', [
            'environment' => $validEnv,
        ]);
    }

    /**
     * Get validated API base URL.
     */
    public function getApiBaseUrl(): string
    {
        return self::OFFICIAL_API_BASE_URL;
    }

    /**
     * Get validated Identity token endpoint.
     */
    public function getIdentityUrl(): string
    {
        return self::OFFICIAL_IDENTITY_URL;
    }

    /**
     * Get validated OAuth scope.
     */
    public function getScope(): string
    {
        return self::OFFICIAL_SCOPE;
    }

    /**
     * Internal reconciliation anomaly thresholds.
     */
    public function getReconcileMinRecords(): int
    {
        $val = Setting::get('ddf_reconcile_min_records');
        return $val !== null ? (int) $val : (int) Config::get('ddf.reconciliation.min_records_for_anomaly_check', 10);
    }

    public function getReconcileMaxDropRatio(): float
    {
        $val = Setting::get('ddf_reconcile_max_drop_ratio');
        return $val !== null ? (float) $val : (float) Config::get('ddf.reconciliation.max_allowed_drop_ratio', 0.50);
    }

    public function getSyncIntervalHours(): int
    {
        $val = Setting::get('ddf_sync_interval_hours');
        return $val !== null ? (int) $val : 4;
    }

    /**
     * Record an audit action into ddf_sync_runs.
     */
    public function logAdminAction(string $action, array $details = []): DdfSyncRun
    {
        return DdfSyncRun::create([
            'operation_type' => 'admin_audit',
            'status' => 'completed',
            'started_at' => now(),
            'completed_at' => now(),
            'metadata' => [
                'action' => $action,
                'admin_name' => auth()->user()?->name ?? 'Console/System',
                'admin_email' => auth()->user()?->email ?? 'system@housing365.ca',
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'details' => $details,
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    }
}
