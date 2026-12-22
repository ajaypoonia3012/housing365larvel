<?php

namespace App\Cms\Services;

use App\Cms\Models\JobPosting;
use App\Core\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class LinkedInCompanyPublisher
{
    public const SETTING_ACCESS_TOKEN = 'linkedin_access_token';
    public const SETTING_TOKEN_EXPIRES_AT = 'linkedin_token_expires_at';
    public const SETTING_ORG_ID = 'linkedin_organization_id';
    public const SETTING_ORG_NAME = 'linkedin_organization_name';

    public function hasOAuthAppCredentials(): bool
    {
        return filled(config('services.linkedin.client_id'))
            && filled(config('services.linkedin.client_secret'));
    }

    public function accessToken(): ?string
    {
        if ($this->hasSettingsTable()) {
            $stored = Setting::get(self::SETTING_ACCESS_TOKEN);
            if (filled($stored)) {
                try {
                    return Crypt::decryptString((string) $stored);
                } catch (\Throwable) {
                    return (string) $stored;
                }
            }
        }

        $envToken = config('services.linkedin.access_token');

        return filled($envToken) ? (string) $envToken : null;
    }

    public function organizationId(): ?string
    {
        if ($this->hasSettingsTable()) {
            $stored = Setting::get(self::SETTING_ORG_ID);
            if (filled($stored)) {
                return preg_replace('/[^0-9]/', '', (string) $stored) ?: (string) $stored;
            }
        }

        $envOrg = config('services.linkedin.organization_id');

        return filled($envOrg) ? (preg_replace('/[^0-9]/', '', (string) $envOrg) ?: (string) $envOrg) : null;
    }

    public function organizationName(): ?string
    {
        if ($this->hasSettingsTable()) {
            $name = Setting::get(self::SETTING_ORG_NAME);
            if (filled($name)) {
                return (string) $name;
            }
        }

        return null;
    }

    public function isConfigured(): bool
    {
        return filled($this->accessToken()) && filled($this->organizationId());
    }

    public function buildAuthorizationUrl(string $state, string $redirectUri): string
    {
        $clientId = (string) config('services.linkedin.client_id');
        if ($clientId === '') {
            throw new RuntimeException('LINKEDIN_CLIENT_ID is not configured in .env.');
        }

        $scopes = ['w_organization_social'];
        if (! filled(config('services.linkedin.organization_id'))) {
            $scopes[] = 'rw_organization_admin';
        }

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'scope' => implode(' ', $scopes),
        ]);

        return "https://www.linkedin.com/oauth/v2/authorization?{$query}";
    }

    /**
     * Exchange OAuth authorization code for a LinkedIn access token.
     *
     * @return array{access_token: string, expires_in: int}
     */
    public function exchangeCodeForToken(string $code, string $redirectUri): array
    {
        $clientId = (string) config('services.linkedin.client_id');
        $clientSecret = (string) config('services.linkedin.client_secret');

        if ($clientId === '' || $clientSecret === '') {
            throw new RuntimeException('LINKEDIN_CLIENT_ID and LINKEDIN_CLIENT_SECRET must be set in .env.');
        }

        $response = Http::asForm()
            ->timeout(30)
            ->post('https://www.linkedin.com/oauth/v2/accessToken', [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
            ]);

        if (! $response->successful()) {
            $err = $response->json('error_description') ?? $response->json('error') ?? Str::limit($response->body(), 240);
            throw new RuntimeException("LinkedIn OAuth token exchange failed ({$response->status()}): {$err}");
        }

        $token = (string) ($response->json('access_token') ?? '');
        if ($token === '') {
            throw new RuntimeException('LinkedIn did not return an access_token.');
        }

        return [
            'access_token' => $token,
            'expires_in' => (int) ($response->json('expires_in') ?? 5184000),
        ];
    }

    /**
     * Resolve the first approved Company Page organization URN for the authorized admin user.
     *
     * @return array{id: string, name: ?string}|null
     */
    public function resolveAdministeredOrganization(string $accessToken): ?array
    {
        $version = (string) (config('services.linkedin.api_version') ?: '202601');

        $response = Http::timeout(20)
            ->withHeaders([
                'Authorization' => "Bearer {$accessToken}",
                'X-Restli-Protocol-Version' => '2.0.0',
                'Linkedin-Version' => $version,
            ])
            ->get('https://api.linkedin.com/rest/organizationAcls', [
                'q' => 'roleAssignee',
                'state' => 'APPROVED',
            ]);

        if (! $response->successful()) {
            return null;
        }

        foreach ((array) $response->json('elements', []) as $el) {
            $role = (string) ($el['role'] ?? '');
            if (! in_array($role, ['ADMINISTRATOR', 'DIRECT_SPONSORED_CONTENT_POSTER', 'CONTENT_ADMIN'], true)) {
                continue;
            }
            $urn = (string) ($el['organization'] ?? '');
            if (preg_match('/urn:li:organization:(\d+)/', $urn, $m)) {
                return [
                    'id' => $m[1],
                    'name' => null,
                ];
            }
        }

        return null;
    }

    public function storeConnection(string $accessToken, int $expiresIn, ?string $organizationId = null, ?string $organizationName = null): void
    {
        if (! $this->hasSettingsTable()) {
            throw new RuntimeException('Settings table is not available.');
        }

        Setting::set(
            self::SETTING_ACCESS_TOKEN,
            Crypt::encryptString($accessToken),
            'linkedin',
            'encrypted',
            'LinkedIn OAuth Access Token'
        );

        Setting::set(
            self::SETTING_TOKEN_EXPIRES_AT,
            now()->addSeconds(max(60, $expiresIn))->toIso8601String(),
            'linkedin',
            'text',
            'LinkedIn Token Expires At'
        );

        if (filled($organizationId)) {
            $cleanId = preg_replace('/[^0-9]/', '', (string) $organizationId) ?: (string) $organizationId;
            Setting::set(
                self::SETTING_ORG_ID,
                $cleanId,
                'linkedin',
                'text',
                'LinkedIn Company Page ID'
            );
        }

        if (filled($organizationName)) {
            Setting::set(
                self::SETTING_ORG_NAME,
                $organizationName,
                'linkedin',
                'text',
                'LinkedIn Company Page Name'
            );
        }
    }

    public function disconnect(): void
    {
        if (! $this->hasSettingsTable()) {
            return;
        }

        Setting::whereIn('key', [
            self::SETTING_ACCESS_TOKEN,
            self::SETTING_TOKEN_EXPIRES_AT,
            self::SETTING_ORG_ID,
            self::SETTING_ORG_NAME,
        ])->delete();
    }

    /**
     * Build clean LinkedIn Company Page post commentary for a JobPosting.
     */
    public function buildJobPostCommentary(JobPosting $job): string
    {
        if (filled($job->linkedin_caption)) {
            return trim((string) $job->linkedin_caption);
        }

        $url = route('careers.show', $job->slug);
        $lines = [
            "We're hiring: {$job->title}",
            "{$job->department} • {$job->location} ({$job->employment_type}, {$job->workplace_arrangement})",
        ];

        if (filled($job->salary_range)) {
            $lines[] = "Compensation: {$job->currency} {$job->salary_range}";
        }

        $excerpt = trim(strip_tags((string) ($job->summary ?: $job->description)));
        if ($excerpt !== '') {
            $lines[] = '';
            $lines[] = Str::limit($excerpt, 280);
        }

        $lines[] = '';
        $lines[] = "Apply directly on our Careers page: {$url}";
        $lines[] = '#Housing365 #Hiring #PropertyManagement #RealEstateCareers';

        return implode("\n", $lines);
    }

    /**
     * Publish a published, non-expired JobPosting to the configured LinkedIn Company Page (/rest/posts).
     *
     * @return array{ok: bool, status: string, urn: ?string, message: string}
     */
    public function publishJobPosting(JobPosting $job, bool $force = false): array
    {
        if (! $job->is_published) {
            $job->updateQuietly([
                'linkedin_status' => 'skipped',
                'linkedin_error' => 'Vacancy is currently unpublished.',
            ]);

            return [
                'ok' => false,
                'status' => 'skipped',
                'urn' => $job->linkedin_post_urn,
                'message' => 'Publish the job vacancy before posting to LinkedIn.',
            ];
        }

        if ($job->isExpired()) {
            $job->updateQuietly([
                'linkedin_status' => 'skipped',
                'linkedin_error' => 'Application deadline has passed.',
            ]);

            return [
                'ok' => false,
                'status' => 'skipped',
                'urn' => $job->linkedin_post_urn,
                'message' => 'Cannot auto-post an expired vacancy to LinkedIn.',
            ];
        }

        if (! $force && $job->linkedin_status === 'posted' && filled($job->linkedin_post_urn)) {
            return [
                'ok' => true,
                'status' => 'posted',
                'urn' => $job->linkedin_post_urn,
                'message' => 'Already published to LinkedIn Company Page.',
            ];
        }

        if (! $this->isConfigured()) {
            $msg = 'LinkedIn Company Page token or Organization ID is not configured. Connect LinkedIn in Admin first.';
            $job->updateQuietly([
                'linkedin_status' => 'skipped',
                'linkedin_error' => $msg,
            ]);

            return [
                'ok' => false,
                'status' => 'skipped',
                'urn' => null,
                'message' => $msg,
            ];
        }

        $token = (string) $this->accessToken();
        $orgId = (string) $this->organizationId();
        $version = (string) (config('services.linkedin.api_version') ?: '202601');
        $careerUrl = route('careers.show', $job->slug);
        $commentary = $this->buildJobPostCommentary($job);

        $payload = [
            'author' => "urn:li:organization:{$orgId}",
            'commentary' => $commentary,
            'visibility' => 'PUBLIC',
            'distribution' => [
                'feedDistribution' => 'MAIN_FEED',
                'targetEntities' => [],
                'thirdPartyDistributionChannels' => [],
            ],
            'content' => [
                'article' => [
                    'source' => $careerUrl,
                    'title' => "{$job->title} — Housing365 Careers",
                    'description' => Str::limit(strip_tags((string) ($job->summary ?: $job->description)), 200),
                ],
            ],
            'lifecycleState' => 'PUBLISHED',
            'isReshareDisabledByAuthor' => false,
        ];

        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => "Bearer {$token}",
                'Content-Type' => 'application/json',
                'X-Restli-Protocol-Version' => '2.0.0',
                'Linkedin-Version' => $version,
            ])
            ->post('https://api.linkedin.com/rest/posts', $payload);

        if (! $response->successful()) {
            $errorMsg = $response->json('message')
                ?? $response->json('errorDetail')
                ?? Str::limit($response->body(), 300);

            $job->updateQuietly([
                'linkedin_status' => 'failed',
                'linkedin_error' => "LinkedIn API ({$response->status()}): {$errorMsg}",
            ]);

            return [
                'ok' => false,
                'status' => 'failed',
                'urn' => $job->linkedin_post_urn,
                'message' => "LinkedIn API error ({$response->status()}): {$errorMsg}",
            ];
        }

        $urn = $response->header('x-restli-id')
            ?: ($response->json('id') ? (string) $response->json('id') : null)
            ?: 'posted';

        $job->updateQuietly([
            'linkedin_status' => 'posted',
            'linkedin_post_urn' => $urn,
            'linkedin_caption' => $commentary,
            'linkedin_posted_at' => now(),
            'linkedin_error' => null,
        ]);

        return [
            'ok' => true,
            'status' => 'posted',
            'urn' => $urn,
            'message' => 'Published hiring post to Housing365 LinkedIn Company Page.',
        ];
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
