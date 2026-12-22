<?php

namespace App\Website\Console\Commands;

use App\Cms\Models\JobPosting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateDraftJobDescriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'careers:update-descriptions {--dry-run : Inspect proposed content updates without writing to the database} {--verify : Query and verify stored database records}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Complete the 10 existing draft job postings with full role descriptions, qualifications, and benefits';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('=== Housing365 Complete Draft Job Postings ===');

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
            $this->info('--- Verifying Stored Database Records ---');
            $records = JobPosting::orderBy('id')->get();
            $verificationTable = [];

            foreach ($records as $r) {
                $verificationTable[] = [
                    'id' => $r->id,
                    'title' => $r->title,
                    'slug' => $r->slug,
                    'pub' => $r->is_published ? 'YES (ERROR)' : 'Draft (false)',
                    'pub_at' => $r->published_at ? $r->published_at->toDateTimeString() : 'null',
                    'feat' => $r->is_featured ? 'YES (ERROR)' : 'false',
                    'desc_len' => strlen($r->description ?? ''),
                    'req_len' => strlen($r->requirements ?? ''),
                    'ben_len' => strlen($r->benefits ?? ''),
                    'desc_sample' => substr($r->description ?? '', 0, 35) . '...',
                ];
            }

            $this->table(['ID', 'Title', 'Slug', 'Published', 'Published At', 'Featured', 'Desc Len', 'Req Len', 'Ben Len', 'Description Sample'], $verificationTable);
            $this->line("Total records: <comment>{$records->count()}</comment>");
            $this->line("Draft records: <comment>" . $records->where('is_published', false)->count() . "</comment>");
            $this->line("Published records: <comment>" . $records->where('is_published', true)->count() . "</comment>");
            return self::SUCCESS;
        }

        $expectedRoles = $this->getCompleteRoleData();
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('Running in --dry-run mode. No changes will be written to the database.');
        }

        $recordsToUpdate = [];
        $skipped = 0;
        $discrepancies = [];

        // 2. Pre-check all 10 records
        foreach ($expectedRoles as $expected) {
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
                'content' => $expected,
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
                $content = $item['content'];
                $tableData[] = [
                    'id' => $record->id,
                    'title' => $record->title,
                    'slug' => $record->slug,
                    'desc_len' => strlen($content['description']),
                    'req_len' => strlen($content['requirements']),
                    'ben_len' => strlen($content['benefits']),
                    'status' => 'Would Update (Draft preserved)',
                ];
                $updatedCount++;
            }
        } else {
            DB::transaction(function () use ($recordsToUpdate, &$tableData, &$updatedCount) {
                foreach ($recordsToUpdate as $item) {
                    /** @var JobPosting $record */
                    $record = $item['model'];
                    $content = $item['content'];

                    // Update ONLY the three content fields, keeping publication invariants strictly false/null
                    $record->description = $content['description'];
                    $record->requirements = $content['requirements'];
                    $record->benefits = $content['benefits'];
                    $record->is_published = false;
                    $record->published_at = null;
                    $record->is_featured = false;
                    $record->save();

                    $tableData[] = [
                        'id' => $record->id,
                        'title' => $record->title,
                        'slug' => $record->slug,
                        'desc_len' => strlen($record->description),
                        'req_len' => strlen($record->requirements),
                        'ben_len' => strlen($record->benefits),
                        'status' => 'Updated (Remains Draft)',
                    ];
                    $updatedCount++;
                }
            });
        }

        $this->table(['ID', 'Title', 'Slug', 'Desc Length', 'Req Length', 'Ben Length', 'Status'], $tableData);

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
     * Complete professional descriptions, qualifications, and benefits for all 10 roles.
     */
    protected function getCompleteRoleData(): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'senior-property-manager',
                'description' => "Housing365 is seeking an experienced, proactive Senior Property Manager to oversee a premier portfolio of multifamily residential communities across the Greater Toronto Area. In this role, you will be the operational backbone of our urban properties, bridging on-site facilities management, financial performance, and high-touch tenant relations through our modern PropTech workflows.\n\nKey Responsibilities:\n• Direct all day-to-day operations across assigned residential properties, ensuring adherence to Ontario Residential Tenancies Act (RTA) regulations and municipal property standards.\n• Oversee tenant leasing cycles, lease renewals, rent collections, and arrears resolution while maintaining high occupancy and retention rates.\n• Manage on-site maintenance coordinators, external trade contractors, and capital improvement projects to ensure timely unit turns and preventative building care.\n• Prepare monthly operational and financial property performance reports, monitoring variance against annual budgets and collaborating with the asset accounting team.\n• Lead and mentor junior property management staff, cultivating a collaborative and service-driven team culture.\n• Act as the senior point of escalation for complex resident inquiries, tenant disputes, and emergency building incidents.\n\nWe value an analytical, hands-on leadership approach. You should excel in fast-paced real estate environments, embrace technology-enabled property management platforms, and take genuine pride in building thriving, safe residential communities.",
                'requirements' => "Required Qualifications:\n• 5+ years of progressive residential property management experience, with a proven track record managing multifamily portfolios in Ontario.\n• Comprehensive understanding of the Ontario Residential Tenancies Act (RTA), Landlord and Tenant Board (LTB) processes, and building codes.\n• Demonstrated financial acumen in operational budgeting, rent roll administration, and operating expense reconciliations.\n• Strong crisis management, problem-solving, and de-escalation skills with both residents and building stakeholders.\n• Valid driver's licence and reliable vehicle for routine regional site inspections across Toronto and the GTA.\n\nPreferred Qualifications:\n• Professional designation such as RPR (Registered Property Manager), CPM (Certified Property Manager), or equivalent accreditation.\n• Experience utilizing modern property management software (such as Yardi, RealPage, or proprietary PropTech platforms).\n• Post-secondary education in Real Estate, Business Administration, Urban Studies, or a related discipline.",
                'benefits' => "• Competitive base salary: $85,000 - $105,000 CAD per annum, commensurate with portfolio management experience.\n• Flexible hybrid work arrangement balancing remote administrative time with purposeful on-site property presence.\n• Comprehensive group benefits plan, including extended health, dental, and vision coverage (subject to standard eligibility waiting period).\n• Generous annual professional development stipend for continuing education and property management licensing.\n• Company-provided business laptop, smartphone allowance, and mileage reimbursement for scheduled property visits.",
            ],
            [
                'id' => 2,
                'slug' => 'bilingual-leasing-specialist',
                'description' => "Housing365 is looking for a dynamic, bilingual Leasing Specialist to drive residential leasing and resident onboarding across our growing portfolio in the Montreal metropolitan area. As the frontline ambassador for our brand, you will connect prospective tenants with their ideal homes while delivering a seamless, technology-forward leasing experience in both French and English.\n\nKey Responsibilities:\n• Conduct personalized, high-converting property showings (both in-person and via virtual guided tours) across designated Montreal residential developments.\n• Facilitate prospective tenant inquiries promptly via phone, email, WhatsApp, and the Housing365 resident portal.\n• Review and evaluate rental applications, conducting background checks, credit evaluations, employment verifications, and landlord references in compliance with Quebec housing laws (Tribunal administratif du logement - TAL).\n• Prepare, execute, and archive official Quebec standard residential leases and building bylaws.\n• Coordinate seamless move-in logistics with property maintenance teams to ensure welcoming unit handovers.\n• Analyze neighborhood rental trends and local market vacancy data to advise the leasing director on competitive positioning.\n\nYou thrive in an energetic, customer-centric setting and take pride in clear communication, empathy, and organizational excellence. You enjoy closing leases while upholding the highest ethical and fair housing standards.",
                'requirements' => "Required Qualifications:\n• Full professional bilingual fluency in both French and English (written and verbal communication).\n• 2+ years of residential leasing, real estate sales, or hospitality experience in the Greater Montreal market.\n• In-depth familiarity with Quebec leasing regulations and Tribunal administratif du logement (TAL) standard lease requirements.\n• Exceptional interpersonal, negotiation, and relationship-building abilities.\n• Valid Quebec driver's licence and regular access to a reliable vehicle for scheduled property tours.\n\nPreferred Qualifications:\n• Real estate broker licence or certified leasing consultant credentials in Quebec.\n• Prior experience with digital lease execution, CRM systems, and tenant screening software.\n• College diploma or university degree in Communications, Marketing, Commerce, or related fields.",
                'benefits' => "• Competitive base compensation: $60,000 - $75,000 CAD per annum plus performance-based leasing incentive opportunities.\n• Hybrid work model offering schedule flexibility between remote administrative hours and on-site showings.\n• Comprehensive health and dental coverage plan (subject to standard company probation policies).\n• Dedicated monthly mobile phone allowance and travel mileage reimbursement for client showings.\n• Collaborative team environment with direct pathways for advancement into leasing management and asset operations.",
            ],
            [
                'id' => 3,
                'slug' => 'lead-full-stack-engineer',
                'description' => "Housing365 is looking for a Lead Full-Stack Engineer to guide the architecture, development, and scaling of our next-generation PropTech platform. In this pivotal technical leadership role, you will architect core platform features across our Laravel backend and modern frontend interfaces, powering listing syndication, automated leasing workflows, CRM pipelines, and real-time CREA DDF integrations.\n\nKey Responsibilities:\n• Lead the architectural design and implementation of scalable web applications using modern Laravel, PHP 8.x, and interactive frontend frameworks.\n• Build, optimize, and maintain resilient RESTful APIs, background queue workers, and integration connectors for property syndication feeds (including CREA DDF and MLS systems).\n• Champion high engineering standards through thorough code reviews, architectural RFCs, CI/CD pipeline automation, and automated test coverage (Pest/PHPUnit).\n• Collaborate closely with product managers, UX designers, and operational stakeholders to translate complex real estate workflows into clean, intuitive software.\n• Monitor platform performance, query efficiency, and error tracking, proactively diagnosing bottlenecks and ensuring system reliability.\n• Mentor and elevate intermediate and junior engineers through technical guidance, pair programming, and engineering best practices.\n\nYou are a pragmatic software craftsman who balances architectural elegance with rapid value delivery. You care deeply about clean code, maintainability, robust automated testing, and developer experience.",
                'requirements' => "Required Qualifications:\n• 6+ years of professional full-stack web application development experience, including at least 2 years in a senior or lead engineering capacity.\n• Advanced proficiency in Laravel, PHP 8+, Eloquent ORM, and modern MySQL/PostgreSQL/SQLite architecture.\n• Strong hands-on experience designing and integrating complex APIs, webhook architectures, and third-party feeds.\n• Proven track record with relational database optimization, index tuning, query analysis, and background queue management.\n• Expertise in test-driven development (TDD), automated feature testing, and continuous integration workflows.\n• Demonstrated ability to communicate technical trade-offs clearly to both engineering and non-technical teammates.\n\nPreferred Qualifications:\n• Experience with Filament Admin, Alpine.js, Tailwind CSS, or Livewire.\n• Background in PropTech, real estate listing syndication (RETS/RESM/DDF), or fintech platforms.\n• Experience with containerization (Docker), Redis caching, and cloud infrastructure (AWS/GCP/DigitalOcean).",
                'benefits' => "• Competitive compensation package aligned with North American senior engineering benchmarks (base salary to be determined based on experience and location).\n• Fully remote work flexibility across North American time zones (Eastern/Central/Pacific preferred).\n• Generous home-office setup stipend and annual technical equipment refresh budget.\n• Continuous learning budget for engineering conferences, specialized technical courses, and certifications.\n• Flexible paid time off and collaborative, async-friendly engineering culture with minimal unnecessary meetings.",
            ],
            [
                'id' => 4,
                'slug' => 'operations-associate',
                'description' => "Housing365 is looking for a detail-oriented, highly organized Operations Associate to join our central business operations team in Toronto. This role supports the operational engine of our property management and client onboarding ecosystem, ensuring our vendor networks, property records, documentation, and day-to-day office workflows run with maximum efficiency.\n\nKey Responsibilities:\n• Coordinate vendor management operations, verifying contractor compliance, insurance certificates, and service level agreements.\n• Audit and organize property data files, lease records, and municipal compliance filings within our central document management system.\n• Support the leasing and property management teams with operational logistics, access key management, and utility account transfers.\n• Assist in triaging incoming operational inquiries and routing urgent service tickets to appropriate regional field coordinators.\n• Generate operational reports and KPI trackers tracking maintenance resolution times, move-in checklists, and customer satisfaction scores.\n• Identify process bottlenecks and propose workflow automations to enhance cross-departmental productivity.\n\nWe seek an inquisitive problem-solver with a strong administrative aptitude and a passion for operational excellence. You should be comfortable balancing multiple concurrent tasks while maintaining meticulous attention to detail.",
                'requirements' => "Required Qualifications:\n• 2+ years of professional experience in business operations, property administration, or operational coordination.\n• High proficiency with modern cloud productivity suites (Google Workspace, Microsoft Excel/365) and CRM/ERP software.\n• Exceptional organizational skills with proven ability to maintain rigorous documentation and tracking systems.\n• Clear, professional verbal and written communication skills across cross-functional teams.\n• Strong problem-solving mindset and ability to work independently under minimal supervision.\n\nPreferred Qualifications:\n• Previous experience in the real estate, property management, or PropTech sectors.\n• Familiarity with basic contract administration, vendor invoicing, or accounts payable workflows.\n• Bachelor's degree or diploma in Business Administration, Operations Management, or related field.",
                'benefits' => "• Competitive salary commensurate with experience in Toronto corporate operations.\n• Hybrid work flexibility combining Toronto office collaboration with remote work convenience.\n• Group health, dental, and wellness benefits (subject to standard company waiting periods).\n• Opportunities for professional growth with structured mentorship from senior operational leaders.\n• Modern downtown Toronto workspace with subsidized public transit access and collaborative team events.",
            ],
            [
                'id' => 5,
                'slug' => 'property-inspector',
                'description' => "Housing365 is seeking a meticulous, dependable Property Inspector to conduct thorough property and unit condition assessments across our residential rental portfolio. In this role, you will be the eyes and ears on the ground, ensuring all residential units meet our strict quality, safety, and habitability standards before, during, and after tenant occupancies.\n\nKey Responsibilities:\n• Conduct scheduled move-in, move-out, routine preventative, and periodic municipal compliance inspections across assigned properties.\n• Document unit conditions with high-resolution digital photography, standardized deficiency checklists, and detailed condition narratives via our mobile inspection app.\n• Identify building maintenance issues, safety hazards, building code violations, and tenant-caused damages, categorizing priority and recommended repairs.\n• Collaborate with property managers and maintenance supervisors to generate clear work orders and scope-of-work estimates for trade contractors.\n• Perform quality assurance inspections following turnover work to certify that units are 100% turnkey ready for incoming residents.\n• Conduct professional, objective walk-throughs with vacating tenants, explaining inspection findings constructively.\n\nYou are thorough, objective, and communicative, bringing a sharp eye for construction and maintenance details. You represent Housing365 with professionalism during all on-site inspections and take ownership of property quality.",
                'requirements' => "Required Qualifications:\n• 2+ years of experience conducting residential property inspections, building condition assessments, or maintenance coordination.\n• Sound knowledge of residential building systems (HVAC, plumbing, electrical, structural, fire safety) and municipal property standards.\n• Ability to draft detailed, objective written inspection reports with clear photographic documentation.\n• Valid Ontario driver's licence and clean driving abstract, with daily access to a reliable vehicle.\n• Physical capability to perform on-site inspections, including walking properties, ascending stairs, and inspecting common mechanical areas.\n\nPreferred Qualifications:\n• Certified Home Inspector (CHI), RHI, or equivalent building inspection accreditation.\n• Familiarity with mobile property inspection platforms and digital cloud reporting tools.\n• Background in residential construction, carpentry, or facilities maintenance.",
                'benefits' => "• Competitive hourly or salaried compensation package based on inspection qualifications.\n• Comprehensive vehicle mileage reimbursement program or monthly car allowance for field travel.\n• Company-provided inspection tablet, safety equipment, and digital measurement tools.\n• Full health and dental benefits package after completion of standard probationary period.\n• Structured training and continuing education support for relevant building and safety certifications.",
            ],
            [
                'id' => 6,
                'slug' => 'financial-analyst',
                'description' => "Housing365 is seeking an analytical, detail-driven Financial Analyst to join our real estate finance and advisory team. In this position, you will perform sophisticated financial modeling, property portfolio underwriting, revenue optimization analysis, and executive reporting to drive strategic decisions across our property management and PropTech operations.\n\nKey Responsibilities:\n• Build and maintain comprehensive financial models (DCF, IRR, cash flow forecasts, debt service models) for residential property portfolios and new management acquisitions.\n• Analyze property-level operating statements, identifying variances between budgeted figures and actual revenues, operating expenses, and net operating income (NOI).\n• Track key real estate metrics including effective gross income (EGI), physical/economic vacancy, lease concession impacts, and capital expenditure amortization.\n• Prepare monthly and quarterly executive financial briefing packages, visual dashboards, and board presentations.\n• Partner with operational leaders to analyze pricing strategies, seasonal leasing patterns, and vendor cost structures.\n• Assist in evaluating PropTech capital investments, software ROI, and corporate financial planning.\n\nYou bring strong analytical horsepower combined with clear communication skills. You can distill complex datasets into actionable business insights that guide high-stakes real estate investments.",
                'requirements' => "Required Qualifications:\n• 2–4 years of experience in financial analysis, corporate finance, or real estate investment banking/underwriting.\n• Advanced financial modeling skills in Microsoft Excel (complex formulas, sensitivity tables, scenario modeling, macros).\n• Strong understanding of real estate financial metrics (NOI, Cap Rates, IRR, Cash-on-Cash Return, Debt Coverage Ratios).\n• Proven ability to synthesize complex quantitative data into executive-level summary presentations.\n• High attention to detail and rigorous commitment to data integrity and error-checking.\n\nPreferred Qualifications:\n• Bachelor's degree in Finance, Accounting, Economics, or Real Estate Commerce.\n• Enrollment in or completion of the CFA, CPA, or equivalent professional financial credential.\n• Experience with PowerBI, Tableau, SQL, or real estate financial systems (e.g., Argus Enterprise, Yardi).",
                'benefits' => "• Competitive base salary reflecting Toronto financial analyst standards, with annual performance bonus eligibility.\n• Hybrid work model offering balanced in-office collaboration in Toronto with remote work days.\n• Comprehensive medical, dental, and vision insurance coverage (subject to standard eligibility policies).\n• Dedicated professional development allowance supporting CFA/CPA exam fees and prep materials.\n• Collaborative, data-driven environment with direct visibility to C-suite and investment executives.",
            ],
            [
                'id' => 7,
                'slug' => 'client-experience-representative',
                'description' => "Housing365 is looking for an empathetic, proactive Client Experience Representative to provide world-class support to our residents, property owners, and prospective tenants. As the primary voice of our company, you will handle inquiries, resolve concerns, and ensure that every interaction reflects our commitment to exceptional service and modern residential living.\n\nKey Responsibilities:\n• Respond promptly and professionally to tenant and landlord inquiries across multiple channels (phone, email, live chat, and resident portal tickets).\n• Assist prospective renters with listing details, viewing appointments, application requirements, and platform navigation.\n• Log, triage, and route maintenance requests and property inquiries to appropriate field and operations teams, monitoring resolution milestones.\n• Coordinate move-in orientation information, welcome packages, and digital onboarding for new residents.\n• Collect resident feedback, identify recurring service pain points, and collaborate with operations to improve tenant satisfaction scores.\n• Handle sensitive situations and tenant concerns with patience, diplomacy, and de-escalation expertise.\n\nYou are genuinely energized by helping people, possess outstanding communication skills, and stay calm under pressure. You approach every interaction with empathy, active listening, and a dedication to swift resolution.",
                'requirements' => "Required Qualifications:\n• 2+ years of customer service, hospitality, client success, or property support experience.\n• Exceptional verbal and written English communication skills, with an empathetic and professional tone.\n• Strong digital fluency and experience navigating modern ticketing systems, CRMs, and communication tools.\n• Proven problem-solving ability with a track record of resolving customer complaints and conflicts effectively.\n• Ability to multitask and maintain meticulous records in a fast-paced environment.\n\nPreferred Qualifications:\n• Prior experience in property management, hospitality, or residential leasing customer support.\n• Additional language skills (French, Mandarin, Spanish, etc.) are a valuable asset in our diverse communities.\n• Post-secondary education in Communications, Hospitality, Business, or related fields.",
                'benefits' => "• Competitive hourly or salaried compensation package based on customer experience credentials.\n• Hybrid work options with flexible scheduling and remote work flexibility.\n• Comprehensive group medical, dental, and wellness insurance coverage.\n• Continuous training and career progression pathways into leasing, property management, or operations.\n• Welcoming, inclusive team culture with regular social events, wellness initiatives, and employee recognition.",
            ],
            [
                'id' => 8,
                'slug' => 'marketing-manager',
                'description' => "Housing365 is seeking an innovative, results-driven Marketing Manager to lead our growth marketing, brand strategy, and multi-channel property advertising campaigns. In this role, you will elevate our PropTech brand visibility, drive high-intent tenant lead generation, and market residential portfolios across digital channels, social media, and industry partnerships.\n\nKey Responsibilities:\n• Develop and execute comprehensive marketing strategies to promote residential property portfolios and drive qualified tenant and landlord leads.\n• Oversee digital advertising campaigns across Google Ads, Meta Ads, LinkedIn, and real estate listing syndication portals, continuously optimizing CAC and ROAS.\n• Lead content creation and creative asset production, including photography, video tours, copy, email newsletters, and landing pages.\n• Manage social media presence, community engagement, and brand storytelling across Instagram, LinkedIn, and YouTube.\n• Partner with the technology and analytics teams to monitor conversion funnels, SEO rankings, and website traffic performance.\n• Plan and coordinate promotional leasing events, open houses, and broker networking opportunities.\n\nYou are a creative strategist with a quantitative mindset who understands modern digital marketing, brand design, and real estate consumer psychology. You thrive on turning data into compelling campaigns that deliver measurable growth.",
                'requirements' => "Required Qualifications:\n• 4+ years of professional marketing experience, with a proven track record managing digital campaigns and brand initiatives.\n• Demonstrated hands-on expertise with paid search (Google Ads), paid social (Meta Ads Manager), SEO, and email marketing automation.\n• Strong analytical capabilities in Google Analytics 4, conversion rate optimization (CRO), and campaign reporting.\n• Excellent copywriting, storytelling, and visual creative direction skills.\n• Strong project management skills, with ability to oversee external creative agencies, photographers, and vendors.\n\nPreferred Qualifications:\n• Experience marketing in the real estate, PropTech, property development, or urban hospitality sectors.\n• Proficiency with design and video tools (Figma, Adobe Creative Suite, Canva).\n• Bachelor's degree in Marketing, Communications, Digital Media, or Business Administration.",
                'benefits' => "• Competitive salary package reflecting Toronto marketing leadership standards, with annual performance incentive potential.\n• Flexible hybrid work environment offering creative balance between office collaboration and remote focused work.\n• Comprehensive health, dental, and vision insurance coverage (subject to standard eligibility period).\n• Generous annual budget for professional development, marketing conferences, and creative tool subscriptions.\n• Modern creative workstation, including choice of Mac/PC hardware and software licenses.",
            ],
            [
                'id' => 9,
                'slug' => 'property-accountant',
                'description' => "Housing365 is looking for a meticulous, reliable Property Accountant to manage the full-cycle property accounting and financial reporting for our residential portfolio. In this role, you will be responsible for general ledger accuracy, monthly financial statement close, tenant ledger management, bank reconciliations, and property expense audits.\n\nKey Responsibilities:\n• Maintain accurate full-cycle accounting records for assigned residential properties, including journal entries, accruals, and reconciliations.\n• Prepare monthly financial statements, balance sheets, income statements, and budget variance analyses for property owners and management.\n• Oversee tenant accounts receivable (A/R), posting rent receipts, processing security deposit refunds, and coordinating collection actions.\n• Process accounts payable (A/P), verifying vendor invoices against purchase orders and ensuring timely contractor payments.\n• Perform monthly bank reconciliations across multiple operating and trust accounts, ensuring strict regulatory compliance.\n• Assist external auditors during year-end financial audits and prepare annual operating cost and tax reconciliations.\n\nYou take pride in mathematical precision, possess a solid grasp of GAAP/ASPE accounting principles, and maintain the highest ethical standards. You are organized, communicative, and methodical in your approach to financial data.",
                'requirements' => "Required Qualifications:\n• 3+ years of dedicated property accounting or real estate accounting experience.\n• Solid understanding of full-cycle accounting principles, general ledger reconciliation, and revenue recognition.\n• High proficiency in property management accounting software (such as Yardi Voyager, RealPage, AppFolio, or equivalent) and advanced Excel.\n• Experience managing trust bank reconciliations and residential tenant ledgers.\n• Strong analytical and problem-solving skills with meticulous attention to detail.\n\nPreferred Qualifications:\n• Bachelor's degree in Accounting, Finance, or Commerce.\n• Pursuing or holding a recognized accounting designation (CPA or equivalent).\n• Familiarity with Ontario residential tenancy financial regulations and HST filing requirements.",
                'benefits' => "• Competitive salary commensurate with property accounting experience in the Greater Toronto Area.\n• Predictable hybrid work schedule combining central office days with remote work flexibility.\n• Comprehensive group medical, dental, and paramedical benefits package.\n• Financial support and paid study leave for CPA professional development and credential maintenance.\n• Supportive, collaborative accounting department with well-documented procedures and modern cloud tools.",
            ],
            [
                'id' => 10,
                'slug' => 'regional-leasing-director',
                'description' => "Housing365 is seeking an accomplished, visionary Regional Leasing Director to lead and scale our residential leasing operations across the Greater Toronto Area. In this executive leadership role, you will oversee our regional leasing teams, establish performance benchmarks, optimize portfolio occupancy, and implement innovative PropTech leasing strategies that accelerate tenant acquisition.\n\nKey Responsibilities:\n• Lead, mentor, and grow a high-performing team of leasing specialists, leasing managers, and showing coordinators across the region.\n• Develop and execute regional leasing plans to achieve ambitious occupancy, average rent per square foot, and lease-up velocity targets.\n• Design standardized leasing SOPs, digital tour workflows, and applicant screening standards across all managed assets.\n• Analyze regional market trends, competitive property pricing, and macroeconomic conditions to guide strategic rent setting and concessions.\n• Collaborate with marketing leadership to ensure optimal lead flow, conversion efficiency, and listing distribution across major channels.\n• Establish high-touch landlord and asset owner reporting, presenting monthly leasing performance metrics and portfolio insights.\n\nYou are an inspiring leader with deep expertise in multifamily residential leasing. You combine strategic vision with operational rigor, inspiring teams to achieve peak performance while upholding exemplary client satisfaction.",
                'requirements' => "Required Qualifications:\n• 7+ years of progressive residential leasing experience, with at least 3 years in a regional director or senior management capacity.\n• Demonstrated track record of leading multi-site leasing teams and executing high-velocity lease-ups for residential portfolios.\n• Deep understanding of Canadian residential real estate markets, tenancy legislation, and fair housing practices.\n• Exceptional executive presentation, negotiation, and strategic leadership capabilities.\n• Proven ability to leverage data analytics, CRM platforms, and PropTech tools to drive leasing conversion and team productivity.\n\nPreferred Qualifications:\n• Valid provincial real estate broker licence or recognized property management credential (CPM, ARM, or equivalent).\n• Master's degree in Real Estate, Business Administration (MBA), or Commerce.\n• Experience scaling leasing operations within high-growth PropTech or institutional residential asset management firms.",
                'benefits' => "• Executive-tier compensation package, including competitive base salary and significant performance-based bonus structure.\n• Flexible executive hybrid working arrangement.\n• Premium health, dental, vision, and executive wellness coverage.\n• Comprehensive vehicle allowance, executive travel reimbursement, and corporate hardware package.\n• Direct partnership with executive leadership and strategic influence over company expansion into new metropolitan markets.",
            ],
        ];
    }
}
