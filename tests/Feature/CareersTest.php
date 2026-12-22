<?php

namespace Tests\Feature;

use App\Cms\Models\JobApplication;
use App\Cms\Models\JobApplicationNote;
use App\Cms\Models\JobPosting;
use App\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CareersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_careers_index_returns_http_200_with_empty_state_when_no_vacancies_exist(): void
    {
        $response = $this->get(route('careers.index'));

        $response->assertStatus(200);
        $response->assertViewIs('careers.index');
        $response->assertSee('Build the Future of');
        $response->assertSee('No Current Openings Found');
    }

    public function test_published_vacancies_appear_publicly_on_careers_index(): void
    {
        $job = JobPosting::create([
            'title' => 'Senior Property Manager',
            'slug' => 'senior-property-manager',
            'department' => 'Leasing & Property Management',
            'employment_type' => 'Full-time',
            'workplace_arrangement' => 'Hybrid',
            'location' => 'Toronto, ON',
            'salary_range' => '$85,000 - $105,000 / year',
            'currency' => 'CAD',
            'summary' => 'Oversee premium multifamily properties across downtown Toronto.',
            'description' => 'Full description of senior property manager duties.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get(route('careers.index'));

        $response->assertStatus(200);
        $response->assertSee('Senior Property Manager');
        $response->assertSee('Leasing & Property Management');
        $response->assertSee('Toronto, ON');
        $response->assertSee('CAD $85,000 - $105,000 / year');
    }

    public function test_draft_and_unpublished_vacancies_do_not_appear_on_careers_index(): void
    {
        $draftJob = JobPosting::create([
            'title' => 'Confidential Executive Director',
            'slug' => 'confidential-executive-director',
            'department' => 'Corporate & Legal',
            'employment_type' => 'Full-time',
            'workplace_arrangement' => 'Onsite',
            'location' => 'Toronto, ON',
            'description' => 'Unpublished internal role draft.',
            'is_published' => false,
        ]);

        $response = $this->get(route('careers.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Confidential Executive Director');
    }

    public function test_expired_vacancies_do_not_appear_as_open_on_careers_index(): void
    {
        $expiredJob = JobPosting::create([
            'title' => 'Past Summer Intern',
            'slug' => 'past-summer-intern',
            'department' => 'Technology, Product & Engineering',
            'employment_type' => 'Internship',
            'workplace_arrangement' => 'Remote',
            'location' => 'Remote - Canada',
            'description' => 'Expired position.',
            'is_published' => true,
            'deadline_at' => now()->subDays(5),
        ]);

        $response = $this->get(route('careers.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Past Summer Intern');
    }

    public function test_valid_vacancy_slug_renders_correct_job_details(): void
    {
        $job = JobPosting::create([
            'title' => 'Bilingual Leasing Specialist',
            'slug' => 'bilingual-leasing-specialist',
            'department' => 'Operations & Customer Experience',
            'employment_type' => 'Full-time',
            'workplace_arrangement' => 'Hybrid',
            'location' => 'Montreal, QC',
            'salary_range' => '$60,000 - $75,000 / year',
            'currency' => 'CAD',
            'summary' => 'Manage tenant placements in English and French.',
            'description' => 'Detailed job description for bilingual leasing specialist.',
            'responsibilities' => "• Coordinate tenant showings\n• Review background verifications",
            'requirements' => "• Fluent English and French\n• 2+ years real estate experience",
            'benefits' => "• Comprehensive health benefits\n• Cell phone allowance",
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get(route('careers.show', $job->slug));

        $response->assertStatus(200);
        $response->assertViewIs('careers.show');
        $response->assertSee('Bilingual Leasing Specialist');
        $response->assertSee('Operations & Customer Experience');
        $response->assertSee('Montreal, QC');
        $response->assertSee('Coordinate tenant showings');
        $response->assertSee('Fluent English and French');
        $response->assertSee('Apply for this Role');
    }

    public function test_invalid_or_unpublished_slug_returns_404(): void
    {
        // Invalid slug
        $responseInvalid = $this->get(route('careers.show', 'non-existent-vacancy-slug'));
        $responseInvalid->assertStatus(404);

        // Unpublished slug
        $draft = JobPosting::create([
            'title' => 'Secret Marketing Lead',
            'slug' => 'secret-marketing-lead',
            'department' => 'Marketing & Growth',
            'description' => 'Draft role.',
            'is_published' => false,
        ]);

        $responseDraft = $this->get(route('careers.show', $draft->slug));
        $responseDraft->assertStatus(404);
    }

    public function test_expired_vacancy_displays_closed_status_and_rejects_application(): void
    {
        $expiredJob = JobPosting::create([
            'title' => 'Closed Position',
            'slug' => 'closed-position',
            'department' => 'Corporate & Legal',
            'description' => 'Role with expired deadline.',
            'is_published' => true,
            'deadline_at' => now()->subDay(),
        ]);

        $response = $this->get(route('careers.show', $expiredJob->slug));
        $response->assertStatus(200);
        $response->assertSee('Applications Closed');
        $response->assertDontSee('Submit Application');

        $applyResponse = $this->post(route('careers.apply', $expiredJob->slug), [
            'first_name' => 'John',
            'last_name' => 'Applicant',
            'email' => 'john@example.com',
            'resume' => UploadedFile::fake()->create('resume.pdf', 200, 'application/pdf'),
        ]);

        $applyResponse->assertSessionHasErrors(['deadline']);
        $this->assertDatabaseMissing('job_applications', [
            'email' => 'john@example.com',
        ]);
    }

    public function test_valid_application_can_be_submitted_with_resume(): void
    {
        $job = JobPosting::create([
            'title' => 'Lead Full-Stack Engineer',
            'slug' => 'lead-full-stack-engineer',
            'department' => 'Technology, Product & Engineering',
            'employment_type' => 'Full-time',
            'workplace_arrangement' => 'Remote',
            'location' => 'Remote - North America',
            'description' => 'Build high-volume PropTech platform.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $file = UploadedFile::fake()->create('Jane_Doe_Resume.pdf', 300, 'application/pdf');

        $response = $this->post(route('careers.apply', $job->slug), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'jane.doe@example.com',
            'phone' => '+1 416 555 0199',
            'linkedin_url' => 'https://linkedin.com/in/janedoe',
            'portfolio_url' => 'https://github.com/janedoe',
            'cover_letter' => 'I would love to help scale Housing365.',
            'resume' => $file,
        ]);

        $response->assertRedirect(route('careers.show', $job->slug));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('job_applications', [
            'job_posting_id' => $job->id,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'jane.doe@example.com',
            'phone' => '+1 416 555 0199',
            'resume_original_name' => 'Jane_Doe_Resume.pdf',
            'status' => 'applied',
        ]);

        $application = JobApplication::where('email', 'jane.doe@example.com')->first();
        $this->assertNotNull($application);
        $this->assertTrue(Storage::disk('local')->exists($application->resume_path));

        // Verify system activity note was logged
        $this->assertDatabaseHas('job_application_notes', [
            'job_application_id' => $application->id,
            'author_name' => 'System',
            'status_at_time' => 'applied',
        ]);
    }

    public function test_invalid_form_submissions_are_rejected(): void
    {
        $job = JobPosting::create([
            'title' => 'Operations Associate',
            'slug' => 'operations-associate',
            'department' => 'Operations & Customer Experience',
            'description' => 'Operations role.',
            'is_published' => true,
        ]);

        $response = $this->post(route('careers.apply', $job->slug), [
            'first_name' => '',
            'last_name' => '',
            'email' => 'invalid-email-address',
            'resume' => null,
        ]);

        $response->assertSessionHasErrors(['first_name', 'last_name', 'email', 'resume']);
        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_disallowed_file_types_for_resume_are_rejected(): void
    {
        $job = JobPosting::create([
            'title' => 'Property Inspector',
            'slug' => 'property-inspector',
            'department' => 'Leasing & Property Management',
            'description' => 'Inspection role.',
            'is_published' => true,
        ]);

        $maliciousFile = UploadedFile::fake()->create('malware.exe', 50, 'application/x-msdownload');

        $response = $this->post(route('careers.apply', $job->slug), [
            'first_name' => 'Bad',
            'last_name' => 'Actor',
            'email' => 'bad@example.com',
            'resume' => $maliciousFile,
        ]);

        $response->assertSessionHasErrors(['resume']);
        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_oversized_resumes_exceeding_10mb_are_rejected(): void
    {
        $job = JobPosting::create([
            'title' => 'Financial Analyst',
            'slug' => 'financial-analyst',
            'department' => 'Finance, Accounting & Advisory',
            'description' => 'Finance role.',
            'is_published' => true,
        ]);

        // 11MB file exceeds 10240KB
        $oversizedFile = UploadedFile::fake()->create('huge_portfolio.pdf', 11500, 'application/pdf');

        $response = $this->post(route('careers.apply', $job->slug), [
            'first_name' => 'Alex',
            'last_name' => 'Finance',
            'email' => 'alex@example.com',
            'resume' => $oversizedFile,
        ]);

        $response->assertSessionHasErrors(['resume']);
        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_resumes_are_not_in_public_storage(): void
    {
        $job = JobPosting::create([
            'title' => 'Client Experience Representative',
            'slug' => 'client-experience-representative',
            'department' => 'Operations & Customer Experience',
            'description' => 'Customer success role.',
            'is_published' => true,
        ]);

        $file = UploadedFile::fake()->create('Confidential_Resume.pdf', 150, 'application/pdf');

        $this->post(route('careers.apply', $job->slug), [
            'first_name' => 'Sam',
            'last_name' => 'Candidate',
            'email' => 'sam@example.com',
            'resume' => $file,
        ]);

        $application = JobApplication::where('email', 'sam@example.com')->first();
        $this->assertNotNull($application);

        // Resume MUST be in private 'local' disk
        $this->assertTrue(Storage::disk('local')->exists($application->resume_path));

        // Resume MUST NOT be in public disk
        $this->assertFalse(Storage::disk('public')->exists($application->resume_path));
    }

    public function test_honeypot_silently_discards_bot_submissions(): void
    {
        $job = JobPosting::create([
            'title' => 'Bot Target Role',
            'slug' => 'bot-target-role',
            'department' => 'Marketing & Growth',
            'description' => 'Role.',
            'is_published' => true,
        ]);

        $response = $this->post(route('careers.apply', $job->slug), [
            'first_name' => 'Bot',
            'last_name' => 'Spammer',
            'email' => 'bot@spammer.com',
            'website_url_hp' => 'http://spam-link.ru',
            'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_duplicate_submission_prevention_within_24_hours(): void
    {
        $job = JobPosting::create([
            'title' => 'Marketing Manager',
            'slug' => 'marketing-manager',
            'department' => 'Marketing & Growth',
            'description' => 'Marketing role.',
            'is_published' => true,
        ]);

        JobApplication::create([
            'job_posting_id' => $job->id,
            'first_name' => 'Sarah',
            'last_name' => 'Miller',
            'email' => 'sarah@example.com',
            'resume_path' => 'resumes/sarah.pdf',
            'resume_original_name' => 'sarah.pdf',
            'status' => 'applied',
            'created_at' => now()->subHours(2),
        ]);

        $response = $this->post(route('careers.apply', $job->slug), [
            'first_name' => 'Sarah',
            'last_name' => 'Miller',
            'email' => 'sarah@example.com',
            'resume' => UploadedFile::fake()->create('sarah2.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHas('info');
        $this->assertEquals(1, JobApplication::where('email', 'sarah@example.com')->count());
    }

    public function test_authorized_administrator_can_download_applicant_resume(): void
    {
        $admin = User::factory()->create([
            'email' => 'recruiter@housing365.com',
        ]);

        $job = JobPosting::create([
            'title' => 'Property Accountant',
            'slug' => 'property-accountant',
            'department' => 'Finance, Accounting & Advisory',
            'description' => 'Finance role.',
            'is_published' => true,
        ]);

        Storage::disk('local')->put('resumes/test_resume.pdf', 'dummy pdf binary content');

        $application = JobApplication::create([
            'job_posting_id' => $job->id,
            'first_name' => 'Robert',
            'last_name' => 'Finance',
            'email' => 'robert@example.com',
            'resume_path' => 'resumes/test_resume.pdf',
            'resume_original_name' => 'Robert_Resume.pdf',
            'status' => 'applied',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.recruitment.applications.resume', $application));

        $response->assertStatus(200);
        $response->assertHeader('content-disposition', 'attachment; filename=Robert_Resume.pdf');
    }

    public function test_unauthorized_guest_cannot_download_applicant_resume(): void
    {
        $job = JobPosting::create([
            'title' => 'Secret Role',
            'slug' => 'secret-role',
            'department' => 'Corporate & Legal',
            'description' => 'Description',
            'is_published' => true,
        ]);

        $application = JobApplication::create([
            'job_posting_id' => $job->id,
            'first_name' => 'Private',
            'last_name' => 'Candidate',
            'email' => 'private@example.com',
            'resume_path' => 'resumes/private.pdf',
            'resume_original_name' => 'private.pdf',
            'status' => 'applied',
        ]);

        $response = $this->get(route('admin.recruitment.applications.resume', $application));

        // Guest is forbidden from accessing private resumes
        $response->assertStatus(403);
    }

    public function test_candidate_details_and_internal_notes_never_leak_to_public_pages(): void
    {
        $job = JobPosting::create([
            'title' => 'Regional Leasing Director',
            'slug' => 'regional-leasing-director',
            'department' => 'Leasing & Property Management',
            'description' => 'Executive leasing position.',
            'is_published' => true,
        ]);

        $application = JobApplication::create([
            'job_posting_id' => $job->id,
            'first_name' => 'SecretCandidateFirst',
            'last_name' => 'SecretCandidateLast',
            'email' => 'confidential.applicant@personalmail.com',
            'phone' => '+1 416 999 8877',
            'cover_letter' => 'My secret salary expectation is $250k.',
            'resume_path' => 'resumes/confidential.pdf',
            'resume_original_name' => 'confidential.pdf',
            'status' => 'interview',
            'internal_notes' => 'DO NOT DISCLOSE: Recommended for $140k base offer.',
        ]);

        $response = $this->get(route('careers.show', $job->slug));
        $response->assertStatus(200);
        $response->assertDontSee('SecretCandidateFirst');
        $response->assertDontSee('confidential.applicant@personalmail.com');
        $response->assertDontSee('+1 416 999 8877');
        $response->assertDontSee('$250k');
        $response->assertDontSee('DO NOT DISCLOSE');

        $indexResponse = $this->get(route('careers.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertDontSee('SecretCandidateFirst');
        $indexResponse->assertDontSee('confidential.applicant@personalmail.com');
    }

    public function test_application_status_transitions_preserve_workflow_integrity(): void
    {
        $job = JobPosting::create([
            'title' => 'Junior Property Manager',
            'slug' => 'junior-property-manager',
            'department' => 'Leasing & Property Management',
            'description' => 'Junior role.',
            'is_published' => true,
        ]);

        $app = JobApplication::create([
            'job_posting_id' => $job->id,
            'first_name' => 'Taylor',
            'last_name' => 'Swift',
            'email' => 'taylor@example.com',
            'resume_path' => 'resumes/taylor.pdf',
            'resume_original_name' => 'taylor.pdf',
            'status' => 'applied',
        ]);

        $this->assertEquals('Applied', $app->status_label);
        $this->assertEquals('info', $app->status_color);

        $app->update(['status' => 'under_review']);
        $this->assertEquals('Under Review', $app->fresh()->status_label);
        $this->assertEquals('warning', $app->fresh()->status_color);

        $app->update(['status' => 'interview']);
        $this->assertEquals('Interview', $app->fresh()->status_label);

        $app->update(['status' => 'offer']);
        $this->assertEquals('Offer Extended', $app->fresh()->status_label);
        $this->assertEquals('success', $app->fresh()->status_color);

        $app->update(['status' => 'hired']);
        $this->assertEquals('Hired', $app->fresh()->status_label);

        $app->update(['status' => 'rejected']);
        $this->assertEquals('Rejected', $app->fresh()->status_label);
        $this->assertEquals('danger', $app->fresh()->status_color);
    }

    public function test_careers_is_absent_from_header_and_mobile_drawer_but_present_in_footer(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);

        $content = $response->getContent();

        // Extract header HTML (which contains both desktop nav and mobile drawer)
        preg_match('/<header[\s\S]*?<\/header>/i', $content, $headerMatches);
        $headerHtml = $headerMatches[0] ?? '';

        // Assert Careers is completely absent from header (desktop nav and mobile drawer)
        $this->assertStringNotContainsString(route('careers.index'), $headerHtml);
        $this->assertStringNotContainsString('>Careers<', $headerHtml);

        // Extract footer HTML
        preg_match('/<footer[\s\S]*?<\/footer>/i', $content, $footerMatches);
        $footerHtml = $footerMatches[0] ?? '';

        // Assert Careers is present in footer Company column
        $this->assertStringContainsString(route('careers.index'), $footerHtml);
        $this->assertStringContainsString('>Careers<', $footerHtml);
    }

    public function test_about_page_links_to_careers(): void
    {
        \App\Cms\Models\TeamMember::create([
            'name' => 'Jordan Lee',
            'role' => 'Managing Broker',
            'order' => 1,
        ]);

        $response = $this->get(route('about'));
        $response->assertStatus(200);
        $response->assertSee(route('careers.index'));
        $response->assertSee('Explore Careers');
    }

    public function test_authorized_administrator_can_access_filament_recruitment_resources(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@housing365.com',
        ]);

        $jobResponse = $this->actingAs($admin)->get('/admin/job-postings');
        $jobResponse->assertStatus(200);

        $appResponse = $this->actingAs($admin)->get('/admin/job-applications');
        $appResponse->assertStatus(200);
    }
}

