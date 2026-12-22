<?php

namespace App\Website\Console\Commands;

use App\Cms\Models\JobPosting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateDraftJobSummaries extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'careers:update-summaries {--dry-run : Inspect proposed summaries without writing to the database} {--verify : Query and verify stored summaries}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update the Short Summary (Overview Card) for all 10 existing draft job postings';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('=== Housing365 Update Draft Job Summaries ===');

        // 1. Mandatory Environment & DB Verification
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

        if ($this->option('verify')) {
            $this->info('--- Verifying Stored Short Summaries ---');
            $records = JobPosting::orderBy('id')->get();
            $verificationTable = [];

            foreach ($records as $r) {
                $wordCount = str_word_count(strip_tags($r->summary ?? ''));
                $verificationTable[] = [
                    'id' => $r->id,
                    'title' => $r->title,
                    'slug' => $r->slug,
                    'words' => $wordCount,
                    'chars' => strlen($r->summary ?? ''),
                    'draft' => $r->is_published ? 'Published (ERROR)' : 'Draft (true)',
                    'summary' => $r->summary ?? '(empty)',
                ];
            }

            $this->table(['ID', 'Title', 'Slug', 'Words', 'Chars', 'Draft Status', 'Short Summary'], $verificationTable);
            $this->line("Total records: <comment>{$records->count()}</comment>");
            $this->line("Draft records: <comment>" . $records->where('is_published', false)->count() . "</comment>");
            $this->line("Published records: <comment>" . $records->where('is_published', true)->count() . "</comment>");
            return self::SUCCESS;
        }

        $expectedSummaries = $this->getCompleteSummaries();
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('Running in --dry-run mode. No changes will be written to the database.');
        }

        $recordsToUpdate = [];
        $skipped = 0;
        $discrepancies = [];

        // 2. Pre-check all 10 records
        foreach ($expectedSummaries as $expected) {
            $record = JobPosting::find($expected['id']);

            if (! $record) {
                $this->error("Record ID {$expected['id']} not found in database.");
                $skipped++;
                $discrepancies[] = "Record ID {$expected['id']} missing";
                continue;
            }

            if ($record->slug !== $expected['slug']) {
                $this->error("Record ID {$expected['id']} slug mismatch: expected '{$expected['slug']}', found '{$record->slug}'.");
                $skipped++;
                $discrepancies[] = "Record ID {$expected['id']} slug mismatch";
                continue;
            }

            if ($record->is_published) {
                $this->warn("Record ID {$expected['id']} is currently published. Invariant violation: drafts only.");
                $skipped++;
                $discrepancies[] = "Record ID {$expected['id']} already published";
                continue;
            }

            $recordsToUpdate[] = [
                'model' => $record,
                'summary' => $expected['summary'],
            ];
        }

        if (! empty($discrepancies)) {
            $this->error('Aborting: Pre-check detected discrepancies in existing records: ' . implode(', ', $discrepancies));
            return self::FAILURE;
        }

        $updatedCount = 0;
        $tableData = [];

        if ($isDryRun) {
            foreach ($recordsToUpdate as $item) {
                $record = $item['model'];
                $summary = $item['summary'];
                $words = str_word_count($summary);
                $tableData[] = [
                    'id' => $record->id,
                    'title' => $record->title,
                    'slug' => $record->slug,
                    'words' => $words,
                    'chars' => strlen($summary),
                    'status' => 'Would Update (Draft preserved)',
                    'summary' => $summary,
                ];
                $updatedCount++;
            }
        } else {
            DB::transaction(function () use ($recordsToUpdate, &$tableData, &$updatedCount) {
                foreach ($recordsToUpdate as $item) {
                    /** @var JobPosting $record */
                    $record = $item['model'];
                    $summary = $item['summary'];

                    // Update ONLY the summary field, keeping publication invariants strictly false/null
                    $record->summary = $summary;
                    $record->is_published = false;
                    $record->published_at = null;
                    $record->is_featured = false;
                    $record->save();

                    $words = str_word_count($record->summary);
                    $tableData[] = [
                        'id' => $record->id,
                        'title' => $record->title,
                        'slug' => $record->slug,
                        'words' => $words,
                        'chars' => strlen($record->summary),
                        'status' => 'Updated (Remains Draft)',
                        'summary' => $record->summary,
                    ];
                    $updatedCount++;
                }
            });
        }

        $this->table(['ID', 'Title', 'Slug', 'Words', 'Chars', 'Status', 'Proposed Summary'], $tableData);

        // Verification query
        $totalRecords = JobPosting::count();
        $totalDrafts = JobPosting::where('is_published', false)->count();
        $totalPublished = JobPosting::where('is_published', true)->count();

        $this->newLine();
        $this->info('=== Summary ===');
        $this->line("Existing records updated: <comment>{$updatedCount}</comment>");
        $this->line("Records skipped: <comment>{$skipped}</comment>");
        $this->line("Total records in DB: <comment>{$totalRecords}</comment>");
        $this->line("Draft records in DB: <comment>{$totalDrafts}</comment>");
        $this->line("Published records in DB: <comment>{$totalPublished}</comment>");

        return self::SUCCESS;
    }

    /**
     * Unique, professionally written Short Summaries for all 10 roles.
     * Strictly between 35 and 55 words, formatted for overview cards.
     */
    protected function getCompleteSummaries(): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'senior-property-manager',
                'summary' => "Lead the operational oversight and financial performance of Housing365's premium multifamily residential portfolio across Toronto. You will direct on-site facilities maintenance, ensure regulatory compliance with Ontario tenancy standards, and foster positive resident and owner relationships to maintain exceptional building standards and high portfolio retention.",
            ],
            [
                'id' => 2,
                'slug' => 'bilingual-leasing-specialist',
                'summary' => "Drive residential leasing and tenant placements across our Montreal portfolio, delivering an engaging, customer-centric experience in both English and French. You will conduct property showings, evaluate rental applications under Quebec tenancy standards, and coordinate seamless resident move-ins to support occupancy goals across our urban communities.",
            ],
            [
                'id' => 3,
                'slug' => 'lead-full-stack-engineer',
                'summary' => "Architect and scale core features of Housing365's modern PropTech platform using Laravel and modern web technologies. You will engineer resilient APIs, automate real-time property syndication feeds, and elevate engineering standards through automated testing and collaborative technical leadership to power our high-volume residential ecosystem.",
            ],
            [
                'id' => 4,
                'slug' => 'operations-associate',
                'summary' => "Coordinate central business operations and administrative workflows supporting Housing365's property management teams. You will manage vendor compliance documentation, audit lease and municipal records, track maintenance resolution metrics, and streamline cross-departmental processes to ensure our residential operations run with rigorous accuracy and consistency.",
            ],
            [
                'id' => 5,
                'slug' => 'property-inspector',
                'summary' => "Safeguard property quality and safety across Housing365's rental portfolio through comprehensive on-site inspections in Toronto. You will document unit conditions, identify maintenance needs, perform turnover quality checks, and produce detailed digital condition reports that ensure our residential units consistently meet exacting habitability and building standards.",
            ],
            [
                'id' => 6,
                'slug' => 'financial-analyst',
                'summary' => "Deliver sophisticated financial modeling, property underwriting, and operational analysis to support Housing365's residential portfolio strategy. You will evaluate net operating income trends, monitor budget variances, analyze revenue performance, and prepare executive briefing packages that empower senior leadership to make confident, data-driven real estate investment decisions.",
            ],
            [
                'id' => 7,
                'slug' => 'client-experience-representative',
                'summary' => "Serve as the primary voice and advocate for Housing365's residents and property owners across digital and direct communication channels. You will triage service inquiries, guide prospective renters through application steps, and resolve tenant concerns with empathy and professionalism to deliver an exceptional, welcoming community living experience.",
            ],
            [
                'id' => 8,
                'slug' => 'marketing-manager',
                'summary' => "Lead growth marketing and brand strategy for Housing365's residential portfolios and leasing platform. You will direct multi-channel digital advertising campaigns, optimize tenant acquisition funnels, oversee creative storytelling, and leverage marketing analytics to elevate brand visibility and generate high-intent renter inquiries across key urban markets.",
            ],
            [
                'id' => 9,
                'slug' => 'property-accountant',
                'summary' => "Manage full-cycle property accounting and financial reporting for Housing365's multifamily residential properties in Toronto. You will maintain general ledger accuracy, reconcile operating and trust bank accounts, oversee accounts payable and receivable, and prepare timely monthly financial statements that provide property owners with complete fiscal clarity.",
            ],
            [
                'id' => 10,
                'slug' => 'regional-leasing-director',
                'summary' => "Direct and inspire regional residential leasing operations across Housing365's portfolio in the Greater Toronto Area. You will mentor high-performing leasing teams, develop competitive pricing and lease-up strategies, optimize portfolio occupancy rates, and introduce innovative leasing workflows that drive measurable growth and client satisfaction across managed properties.",
            ],
        ];
    }
}
