<?php

namespace App\Website\Console\Commands;

use App\Cms\Models\JobPosting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PopulateDraftJobPostings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'careers:populate-drafts {--dry-run : Inspect and report proposed records without writing to the database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate draft job postings from reviewed test fixtures for administrative review';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('=== Housing365 Draft Vacancy Population ===');

        // 1. Safety Checks
        $activeConnection = config('database.default');
        $databasePath = config("database.connections.{$activeConnection}.database");

        $this->line("Active DB Connection: <comment>{$activeConnection}</comment>");
        $this->line("Database Path: <comment>{$databasePath}</comment>");

        if ($activeConnection !== 'sqlite' || ! str_contains(str_replace('\\', '/', $databasePath), 'housing365-laravel/database/database.sqlite')) {
            $this->error('Aborting: Active database is not the expected local SQLite database.');
            return self::FAILURE;
        }

        if (! Schema::hasTable('job_postings')) {
            $this->error('Aborting: Table `job_postings` does not exist.');
            return self::FAILURE;
        }

        $countBefore = JobPosting::count();
        $this->line("Existing job postings in database: <comment>{$countBefore}</comment>");

        $fixtures = $this->getReviewedFixtures();
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('Running in --dry-run mode. No changes will be written to the database.');
        }

        $created = 0;
        $skipped = 0;
        $conflicts = 0;
        $results = [];

        foreach ($fixtures as $index => $fixture) {
            $existing = JobPosting::where('slug', $fixture['slug'])
                ->orWhere('title', $fixture['title'])
                ->first();

            if ($existing) {
                // If it already exists, verify whether it matches
                if ($existing->slug === $fixture['slug'] && $existing->title === $fixture['title']) {
                    $this->line("[-] Skipped existing record: {$fixture['title']} (ID: {$existing->id}, Slug: {$existing->slug})");
                    $skipped++;
                    $results[] = [
                        'id' => $existing->id,
                        'title' => $existing->title,
                        'slug' => $existing->slug,
                        'department' => $existing->department,
                        'status' => $existing->is_published ? 'Published' : 'Draft',
                        'outcome' => 'Skipped (Already Exists)',
                    ];
                } else {
                    $this->warn("[!] Conflict detected for: {$fixture['title']} (conflicts with existing ID: {$existing->id}, Title: {$existing->title}, Slug: {$existing->slug})");
                    $conflicts++;
                    $results[] = [
                        'id' => $existing->id,
                        'title' => $fixture['title'],
                        'slug' => $fixture['slug'],
                        'department' => $fixture['department'],
                        'status' => 'N/A',
                        'outcome' => "Conflict with ID {$existing->id}",
                    ];
                }
                continue;
            }

            // Prepare record strictly as an unpublished draft
            $data = array_merge($fixture, [
                'is_published' => false,
                'published_at' => null,
                'is_featured' => false,
                'sort_order' => $index + 1,
            ]);

            if ($isDryRun) {
                $created++;
                $results[] = [
                    'id' => 'DRY-RUN',
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'department' => $data['department'],
                    'status' => 'Draft (Unpublished)',
                    'outcome' => 'Would Create',
                ];
            } else {
                $record = JobPosting::create($data);
                $created++;
                $results[] = [
                    'id' => $record->id,
                    'title' => $record->title,
                    'slug' => $record->slug,
                    'department' => $record->department,
                    'status' => $record->is_published ? 'Published' : 'Draft (Unpublished)',
                    'outcome' => 'Created',
                ];
                $this->info("[+] Created draft: {$record->title} (ID: {$record->id}, Slug: {$record->slug})");
            }
        }

        $this->table(['ID', 'Title', 'Slug', 'Department', 'Status', 'Outcome'], $results);

        $countAfter = JobPosting::count();
        $draftsAfter = JobPosting::where('is_published', false)->count();
        $publishedAfter = JobPosting::where('is_published', true)->count();

        $this->newLine();
        $this->info('=== Summary ===');
        $this->line("Records before: <comment>{$countBefore}</comment>");
        $this->line("Records created: <comment>{$created}</comment>");
        $this->line("Records skipped: <comment>{$skipped}</comment>");
        $this->line("Conflicts: <comment>{$conflicts}</comment>");
        $this->line("Total records after: <comment>{$countAfter}</comment>");
        $this->line("Draft records after: <comment>{$draftsAfter}</comment>");
        $this->line("Published records after: <comment>{$publishedAfter}</comment>");

        return self::SUCCESS;
    }

    /**
     * Source fixtures extracted from tests/Feature/CareersTest.php.
     * Preserves source data and does not fabricate missing qualifications or salaries.
     */
    protected function getReviewedFixtures(): array
    {
        return [
            [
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
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
            [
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
                'deadline_at' => null,
            ],
            [
                'title' => 'Lead Full-Stack Engineer',
                'slug' => 'lead-full-stack-engineer',
                'department' => 'Technology, Product & Engineering',
                'employment_type' => 'Full-time',
                'workplace_arrangement' => 'Remote',
                'location' => 'Remote - North America',
                'salary_range' => null,
                'currency' => 'CAD',
                'summary' => null,
                'description' => 'Build high-volume PropTech platform.',
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
            [
                'title' => 'Operations Associate',
                'slug' => 'operations-associate',
                'department' => 'Operations & Customer Experience',
                'employment_type' => 'Full-time',
                'workplace_arrangement' => 'Hybrid',
                'location' => 'Toronto, ON',
                'salary_range' => null,
                'currency' => 'CAD',
                'summary' => null,
                'description' => 'Operations role.',
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
            [
                'title' => 'Property Inspector',
                'slug' => 'property-inspector',
                'department' => 'Leasing & Property Management',
                'employment_type' => 'Full-time',
                'workplace_arrangement' => 'Hybrid',
                'location' => 'Toronto, ON',
                'salary_range' => null,
                'currency' => 'CAD',
                'summary' => null,
                'description' => 'Inspection role.',
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
            [
                'title' => 'Financial Analyst',
                'slug' => 'financial-analyst',
                'department' => 'Finance, Accounting & Advisory',
                'employment_type' => 'Full-time',
                'workplace_arrangement' => 'Hybrid',
                'location' => 'Toronto, ON',
                'salary_range' => null,
                'currency' => 'CAD',
                'summary' => null,
                'description' => 'Finance role.',
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
            [
                'title' => 'Client Experience Representative',
                'slug' => 'client-experience-representative',
                'department' => 'Operations & Customer Experience',
                'employment_type' => 'Full-time',
                'workplace_arrangement' => 'Hybrid',
                'location' => 'Toronto, ON',
                'salary_range' => null,
                'currency' => 'CAD',
                'summary' => null,
                'description' => 'Customer success role.',
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
            [
                'title' => 'Marketing Manager',
                'slug' => 'marketing-manager',
                'department' => 'Marketing & Growth',
                'employment_type' => 'Full-time',
                'workplace_arrangement' => 'Hybrid',
                'location' => 'Toronto, ON',
                'salary_range' => null,
                'currency' => 'CAD',
                'summary' => null,
                'description' => 'Marketing role.',
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
            [
                'title' => 'Property Accountant',
                'slug' => 'property-accountant',
                'department' => 'Finance, Accounting & Advisory',
                'employment_type' => 'Full-time',
                'workplace_arrangement' => 'Hybrid',
                'location' => 'Toronto, ON',
                'salary_range' => null,
                'currency' => 'CAD',
                'summary' => null,
                'description' => 'Finance role.',
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
            [
                'title' => 'Regional Leasing Director',
                'slug' => 'regional-leasing-director',
                'department' => 'Leasing & Property Management',
                'employment_type' => 'Full-time',
                'workplace_arrangement' => 'Hybrid',
                'location' => 'Toronto, ON',
                'salary_range' => null,
                'currency' => 'CAD',
                'summary' => null,
                'description' => 'Executive leasing position.',
                'responsibilities' => null,
                'requirements' => null,
                'benefits' => null,
                'deadline_at' => null,
            ],
        ];
    }
}
