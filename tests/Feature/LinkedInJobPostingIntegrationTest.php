<?php

namespace Tests\Feature;

use App\Cms\Filament\Resources\JobPostings\Pages\EditJobPosting;
use App\Cms\Jobs\PublishJobPostingToLinkedIn;
use App\Cms\Models\JobPosting;
use App\Cms\Services\LinkedInCompanyPublisher;
use App\Core\Models\Setting;
use App\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class LinkedInJobPostingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_careers_detail_renders_job_posting_json_ld_and_feed_xml_includes_only_active_roles(): void
    {
        $remoteRole = JobPosting::create([
            'title' => 'Senior Leasing Operations Manager',
            'slug' => 'senior-leasing-ops-manager',
            'department' => 'Leasing & Property Management',
            'employment_type' => 'Full-time',
            'workplace_arrangement' => 'Remote',
            'location' => 'Toronto, ON',
            'salary_range' => '$85,000 - $105,000 / year',
            'currency' => 'CAD',
            'summary' => 'Lead portfolio lease-ups across Ontario.',
            'description' => 'Manage marketing, showings, screening, and lease closings.',
            'is_published' => true,
            'auto_post_linkedin' => false,
            'deadline_at' => now()->addWeeks(3),
        ]);

        JobPosting::create([
            'title' => 'Draft Hidden Role',
            'slug' => 'draft-hidden-feed-role',
            'department' => 'Operations & Customer Experience',
            'location' => 'Toronto, ON',
            'employment_type' => 'Full-time',
            'summary' => 'Draft.',
            'description' => 'Draft.',
            'is_published' => false,
            'auto_post_linkedin' => false,
        ]);

        JobPosting::create([
            'title' => 'Expired Closed Role',
            'slug' => 'expired-closed-feed-role',
            'department' => 'Operations & Customer Experience',
            'location' => 'Toronto, ON',
            'employment_type' => 'Full-time',
            'summary' => 'Expired.',
            'description' => 'Expired.',
            'is_published' => true,
            'auto_post_linkedin' => false,
            'deadline_at' => now()->subDay(),
        ]);

        $showResp = $this->get(route('careers.show', $remoteRole->slug));
        $showResp->assertStatus(200);
        $html = $showResp->getContent();
        $this->assertStringContainsString('"@type": "JobPosting"', $html);
        $this->assertStringContainsString('"jobLocationType": "TELECOMMUTE"', $html);
        $this->assertStringContainsString('"directApply": true', $html);
        $this->assertStringContainsString('"minValue": 85000', $html);
        $this->assertStringContainsString('"maxValue": 105000', $html);

        $feedResp = $this->get(route('careers.feed'));
        $feedResp->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $feedResp->headers->get('Content-Type'));
        $xml = $feedResp->getContent();
        $this->assertStringContainsString('<publisher>Housing365</publisher>', $xml);
        $this->assertStringContainsString('Senior Leasing Operations Manager', $xml);
        $this->assertStringContainsString(route('careers.show', $remoteRole->slug), $xml);
        $this->assertStringNotContainsString('Draft Hidden Role', $xml);
        $this->assertStringNotContainsString('Expired Closed Role', $xml);
    }

    public function test_publishing_job_dispatches_linkedin_job_and_publishes_to_company_page_idempotently(): void
    {
        Queue::fake();

        $job = JobPosting::create([
            'title' => 'Licensed Leasing Agent',
            'slug' => 'licensed-leasing-agent',
            'department' => 'Leasing & Property Management',
            'employment_type' => 'Full-time',
            'workplace_arrangement' => 'Hybrid',
            'location' => 'Toronto, ON',
            'salary_range' => '$70,000 - $90,000',
            'currency' => 'CAD',
            'summary' => 'Run tours and close leases across the GTA.',
            'description' => 'Full-cycle leasing specialist.',
            'is_published' => false,
            'auto_post_linkedin' => true,
        ]);

        Queue::assertNothingPushed();

        $job->update(['is_published' => true]);

        Queue::assertPushed(PublishJobPostingToLinkedIn::class, fn ($queued) => $queued->jobPostingId === $job->id);
        $this->assertSame('queued', $job->fresh()->linkedin_status);

        // Configure LinkedIn Company Page credentials and fake LinkedIn /rest/posts API
        config()->set('services.linkedin.organization_id', '98765432');
        config()->set('services.linkedin.access_token', 'test-li-access-token');
        config()->set('services.linkedin.api_version', '202601');

        Http::fake([
            'https://api.linkedin.com/rest/posts' => Http::response([], 201, [
                'x-restli-id' => 'urn:li:share:7199999999999999999',
            ]),
        ]);

        app()->call([new PublishJobPostingToLinkedIn($job->id), 'handle']);

        $fresh = $job->fresh();
        $this->assertSame('posted', $fresh->linkedin_status);
        $this->assertSame('urn:li:share:7199999999999999999', $fresh->linkedin_post_urn);
        $this->assertNotNull($fresh->linkedin_posted_at);
        $this->assertStringContainsString(route('careers.show', $job->slug), (string) $fresh->linkedin_caption);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.linkedin.com/rest/posts'
                && $request->hasHeader('Authorization', 'Bearer test-li-access-token')
                && $request->hasHeader('X-Restli-Protocol-Version', '2.0.0')
                && $request->hasHeader('Linkedin-Version', '202601')
                && $request['author'] === 'urn:li:organization:98765432'
                && $request['lifecycleState'] === 'PUBLISHED';
        });

        // Second non-forced run must be idempotent (0 additional HTTP calls)
        Http::fake();
        app()->call([new PublishJobPostingToLinkedIn($job->id, false), 'handle']);
        Http::assertNothingSent();
    }

    public function test_admin_manual_post_to_linkedin_action_works_and_handles_missing_config(): void
    {
        $admin = User::factory()->create();

        $job = JobPosting::create([
            'title' => 'Property Coordinator',
            'slug' => 'property-coordinator-li',
            'department' => 'Operations & Customer Experience',
            'employment_type' => 'Full-time',
            'workplace_arrangement' => 'Onsite',
            'location' => 'Ottawa, ON',
            'description' => 'Coordinate unit turnovers and tenant onboarding.',
            'is_published' => true,
            'auto_post_linkedin' => false,
        ]);

        // Unconfigured LinkedIn safely marks skipped instead of failing
        config()->set('services.linkedin.organization_id', '');
        config()->set('services.linkedin.access_token', '');

        $res = app(LinkedInCompanyPublisher::class)->publishJobPosting($job);
        $this->assertFalse($res['ok']);
        $this->assertSame('skipped', $res['status']);
        $this->assertSame('skipped', $job->fresh()->linkedin_status);

        // Now configure & trigger manual Filament action on EditJobPosting
        config()->set('services.linkedin.organization_id', '55443322');
        config()->set('services.linkedin.access_token', 'li-manual-token');

        Http::fake([
            'https://api.linkedin.com/rest/posts' => Http::response(['id' => 'urn:li:share:8888'], 201),
        ]);

        $this->actingAs($admin);

        Livewire::test(EditJobPosting::class, ['record' => $job->getKey()])
            ->callAction('post_to_linkedin', [
                'linkedin_caption' => 'Join Housing365 in Ottawa as Property Coordinator! Apply now.',
                'force' => true,
            ]);

        $fresh = $job->fresh();
        $this->assertSame('posted', $fresh->linkedin_status);
        $this->assertSame('urn:li:share:8888', $fresh->linkedin_post_urn);
        $this->assertSame('Join Housing365 in Ottawa as Property Coordinator! Apply now.', $fresh->linkedin_caption);
    }

    public function test_admin_linkedin_oauth_connect_callback_stores_encrypted_token_and_enforces_rbac(): void
    {
        config()->set('services.linkedin.client_id', 'li-client-id');
        config()->set('services.linkedin.client_secret', 'li-client-secret');

        // Unauthenticated guests redirected to login; non-careers agent gets 403
        $this->get(route('admin.linkedin.connect'))->assertRedirect();

        $agent = User::factory()->agent()->create();
        $this->actingAs($agent)->get(route('admin.linkedin.connect'))->assertStatus(403);
        $this->flushSession();

        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Redirect initiates OAuth with session CSRF state
        $redirect = $this->get(route('admin.linkedin.connect'));
        $redirect->assertRedirect();
        $location = (string) $redirect->headers->get('Location');
        $this->assertStringStartsWith('https://www.linkedin.com/oauth/v2/authorization?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $params);
        $state = $params['state'] ?? '';
        $this->assertNotEmpty($state);

        // Invalid state is rejected safely
        $this->get(route('admin.linkedin.callback', ['code' => 'bad', 'state' => 'wrong-state']))
            ->assertRedirect('/admin/job-postings')
            ->assertSessionHas('linkedin_oauth_error');

        // Valid callback exchanges code, discovers company org ID, and encrypts token at rest
        Http::fake([
            'https://www.linkedin.com/oauth/v2/accessToken' => Http::response([
                'access_token' => 'secret-oauth-token-xyz',
                'expires_in' => 5184000,
            ], 200),
            'https://api.linkedin.com/rest/organizationAcls*' => Http::response([
                'elements' => [
                    ['role' => 'ADMINISTRATOR', 'organization' => 'urn:li:organization:11223344'],
                ],
            ], 200),
        ]);

        $callback = $this->get(route('admin.linkedin.callback', ['code' => 'auth-code-123', 'state' => $state]));
        $callback->assertRedirect('/admin/job-postings')
            ->assertSessionHas('linkedin_oauth_success');

        $rawStored = Setting::get(LinkedInCompanyPublisher::SETTING_ACCESS_TOKEN);
        $this->assertNotEmpty($rawStored);
        $this->assertNotSame('secret-oauth-token-xyz', $rawStored); // Encrypted at rest

        $publisher = app(LinkedInCompanyPublisher::class);
        $this->assertTrue($publisher->isConfigured());
        $this->assertSame('secret-oauth-token-xyz', $publisher->accessToken());
        $this->assertSame('11223344', $publisher->organizationId());

        // Disconnect clears stored tokens
        $this->post(route('admin.linkedin.disconnect'))->assertRedirect('/admin/job-postings');
        $this->assertFalse($publisher->isConfigured());
    }
}
