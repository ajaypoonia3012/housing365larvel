<?php

namespace Tests\Feature\Crm;

use App\Crm\Mailbox\Filament\Pages\MailboxPage;
use App\Crm\Contacts\Filament\Resources\CrmContacts\Pages\ListCrmContacts;
use App\Crm\Accounting\Filament\Resources\CrmInvoices\Pages\ListCrmInvoices;
use App\Portal\Filament\Pages\Auth\PortalRegister;
use App\Cms\Models\CityLocation;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Cms\Models\JobPosting;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Mailbox\Services\MailboxService;
use App\Core\Support\SqlSafe;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class SqlInjectionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_sql_safe_helper_escapes_wildcards_and_enforces_allowlists(): void
    {
        $this->assertSame('100!% ready!_test!!', SqlSafe::escapeLike('100% ready_test!'));

        $this->assertNull(SqlSafe::stringInput(['sqli' => '1=1']));
        $this->assertNull(SqlSafe::stringInput('   '));
        $this->assertSame("' OR 1=1--", SqlSafe::stringInput("  ' OR 1=1--  "));

        $allowlist = [
            'price_asc' => 'price',
            'newest' => 'created_at',
        ];
        $this->assertSame('created_at', SqlSafe::allowlistedSortColumn("price; DROP TABLE users--", $allowlist, 'newest'));
        $this->assertSame('price', SqlSafe::allowlistedSortColumn('price_asc', $allowlist, 'newest'));
        $this->assertSame('asc', SqlSafe::sortDirection('ASC'));
        $this->assertSame('asc', SqlSafe::sortDirection("desc; DROP TABLE users--"));

        $this->expectException(InvalidArgumentException::class);
        SqlSafe::allowlistedSortColumn('bad', ['bad' => 'price; DROP TABLE users'], 'bad');
    }

    public function test_public_routes_treat_sqli_wildcards_and_array_params_safely(): void
    {
        CityLocation::create([
            'name' => 'Toronto',
            'slug' => 'toronto',
            'province_or_state' => 'Ontario',
            'country' => 'CA',
        ]);

        Property::create([
            'title' => 'Harbourfront Executive Loft',
            'slug' => 'harbourfront-executive-loft',
            'city' => 'Toronto',
            'price' => 2900,
            'status' => 'Available',
        ]);

        JobPosting::create([
            'title' => 'Senior Leasing Specialist',
            'slug' => 'senior-leasing-specialist',
            'department' => 'Leasing',
            'employment_type' => 'Full-time',
            'location' => 'Toronto',
            'summary' => 'Manage residential leasing.',
            'description' => '<p>Full role description.</p>',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $payloads = [
            "' OR '1'='1",
            "'; DROP TABLE properties; --",
            "1' UNION SELECT id, email, password FROM users --",
            '%',
            '______',
        ];

        foreach ($payloads as $payload) {
            $encoded = urlencode($payload);
            $this->get("/properties?city={$encoded}&status={$encoded}")->assertOk();

            $mapResp = $this->get("/map?q={$encoded}")->assertOk();
            $this->assertStringNotContainsString('Harbourfront Executive Loft', $mapResp->getContent());

            $careersResp = $this->get("/careers?q={$encoded}")->assertOk();
            $this->assertStringNotContainsString('Senior Leasing Specialist', $careersResp->getContent());

            $this->get("/locations/{$encoded}")->assertStatus(404);
        }

        // Literal search still matches legitimately, and literal % in data matches only if searched cleanly
        $this->get('/map?q=Harbourfront')
            ->assertOk()
            ->assertSee('Harbourfront Executive Loft');

        $this->get('/careers?q=Leasing')
            ->assertOk()
            ->assertSee('Senior Leasing Specialist');

        // Array query injection probes do not trigger TypeErrors or 500s
        $this->get('/properties?city[]=Toronto&bedrooms[]=bad&max_price[]=100')->assertOk();
        $this->get('/map?q[]=Harbourfront')->assertOk();
        $this->get('/careers?q[]=Leasing&department[]=Leasing&type[]=Full-time')->assertOk();
        $this->get('/property-discovery?sort[]=price&city[]=Toronto&bedrooms[]=bad')->assertOk();

        $this->assertTrue(Schema::hasTable('properties'));
        $this->assertTrue(Schema::hasTable('users'));
    }

    public function test_crm_mailbox_filament_tables_and_portal_auth_prevent_sqli_and_wildcard_matching(): void
    {
        $broker = User::factory()->broker()->create();
        $tenantContact = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Jordan',
            'last_name' => 'Mercer',
            'email' => 'jordan.sqli@example.test',
        ]);

        // Existing mail thread with ordinary subject
        $existingThread = CrmMailThread::create([
            'subject' => 'Lease Renewal Notice',
            'snippet' => 'Please review your renewal.',
            'participant_email' => 'jordan.sqli@example.test',
            'participant_name' => 'Jordan Mercer',
            'contact_id' => $tenantContact->id,
            'channel' => CrmMailThread::CHANNEL_EMAIL,
            'folder' => CrmMailThread::FOLDER_INBOX,
            'last_message_at' => now()->subHour(),
        ]);

        // Inbound email with wildcard Subject "%" MUST NOT match the existing thread!
        $inboundMsg = app(MailboxService::class)->ingestInboundEmail([
            'from_email' => 'jordan.sqli@example.test',
            'from_name' => 'Jordan Mercer',
            'subject' => '%',
            'body_text' => 'Wildcard subject probe',
        ]);
        $this->assertNotSame($existingThread->id, $inboundMsg->thread_id);

        // Livewire MailboxPage search & filters treat SQLi/wildcard strings strictly as literals
        $mailboxSqlTest = Livewire::actingAs($broker)
            ->test(MailboxPage::class)
            ->set('folder', "inbox' OR '1'='1")
            ->set('roleFilter', "tenant' UNION SELECT 1--")
            ->set('search', "'; DROP TABLE crm_mail_threads; --")
            ->assertOk();
        $this->assertCount(0, $mailboxSqlTest->get('threads'));

        $mailboxWildcardTest = Livewire::actingAs($broker)
            ->test(MailboxPage::class)
            ->set('search', '______')
            ->assertOk();
        $this->assertCount(0, $mailboxWildcardTest->get('threads'));

        // Filament List table search & tableSortColumn resist SQLi inputs cleanly
        Filament::setCurrentPanel('crm');
        Livewire::actingAs($broker)
            ->test(ListCrmContacts::class)
            ->set('tableSearch', "' OR 1=1 --")
            ->assertOk()
            ->assertDontSee('jordan.sqli@example.test');

        Livewire::actingAs($broker)
            ->test(ListCrmContacts::class)
            ->call('sortTable', 'email; DROP TABLE users--')
            ->assertOk();

        Livewire::actingAs($broker)
            ->test(ListCrmInvoices::class)
            ->set('tableSearch', '"; DROP TABLE crm_invoices; --')
            ->assertOk();

        // PortalRegister handles SQLi payloads in email/name without SQL syntax errors or role escalation
        auth()->logout();
        $this->flushSession();
        Filament::setCurrentPanel('portal');
        Livewire::test(PortalRegister::class)
            ->fillForm([
                'name' => "Bob'; DROP TABLE users;--",
                'email' => "bad' OR 1=1--",
                'account_type' => User::ROLE_TENANT,
                'password' => 'StrongPass!2027',
                'passwordConfirmation' => 'StrongPass!2027',
            ])
            ->call('register')
            ->assertHasFormErrors(['email']);

        Livewire::test(PortalRegister::class)
            ->fillForm([
                'name' => "Bob'; DROP TABLE users;--",
                'email' => 'literal.sqli.name@example.test',
                'account_type' => User::ROLE_TENANT,
                'password' => 'StrongPass!2027',
                'passwordConfirmation' => 'StrongPass!2027',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'literal.sqli.name@example.test',
            'name' => "Bob'; DROP TABLE users;--",
            'role' => User::ROLE_TENANT,
        ]);

        $this->assertTrue(Schema::hasTable('crm_mail_threads'));
        $this->assertTrue(Schema::hasTable('crm_invoices'));
        $this->assertTrue(Schema::hasTable('users'));
    }
}
