<?php

namespace Tests\Feature\Crm;

use App\Portal\Filament\Pages\Auth\PortalRegister;
use App\Portal\Filament\Resources\PortalDocuments\PortalDocumentResource;
use App\Portal\Filament\Resources\PortalEsignEnvelopes\PortalEsignEnvelopeResource;
use App\Portal\Filament\Resources\PortalInvoices\PortalInvoiceResource;
use App\Portal\Filament\Resources\PortalLeases\PortalLeaseResource;
use App\Portal\Filament\Resources\PortalOwnerStatements\PortalOwnerStatementResource;
use App\Portal\Filament\Resources\PortalWorkOrders\PortalWorkOrderResource;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Contacts\Services\PortalInviteService;
use Filament\Auth\Notifications\ResetPassword as FilamentResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class AuthAndPasswordFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_signup_and_password_reset_pages_render_with_revealable_password_controls(): void
    {
        $adminLogin = $this->get('/admin/login')->assertOk()->getContent();
        $crmLogin = $this->get('/crm/login')->assertOk()->getContent();
        $portalLogin = $this->get('/portal/login')->assertOk()->getContent();
        $portalRegister = $this->get('/portal/register')->assertOk()->getContent();

        $this->get('/admin/password-reset/request')->assertOk();
        $this->get('/crm/password-reset/request')->assertOk();
        $this->get('/portal/password-reset/request')->assertOk();

        // Internal staff panels must NOT expose public self-registration
        $this->get('/admin/register')->assertStatus(404);
        $this->get('/crm/register')->assertStatus(404);

        // Forgot password links & revealable password toggles present on all logins
        foreach ([$adminLogin, $crmLogin, $portalLogin] as $html) {
            $this->assertStringContainsString('password-reset/request', $html);
            $this->assertStringContainsString('isPasswordRevealed', $html);
            $this->assertStringContainsString("isPasswordRevealed ? 'text' : 'password'", $html);
        }

        // Portal login links to registration; registration has revealable password + confirmation
        $this->assertStringContainsString('/portal/register', $portalLogin);
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($portalRegister, "isPasswordRevealed ? 'text' : 'password'")
        );

        // Portal invite activation form also includes accessible password & confirmation toggles
        $contact = CrmContact::create([
            'first_name' => 'Sam',
            'last_name' => 'Tenant',
            'email' => 'sam.invite@example.test',
            'contact_type' => CrmContact::TYPE_TENANT,
        ]);
        $inviteUrl = app(PortalInviteService::class)->sendInvite($contact);
        $inviteHtml = $this->get($inviteUrl)->assertOk()->getContent();

        $this->assertStringContainsString('data-password-toggle="invite-password"', $inviteHtml);
        $this->assertStringContainsString('data-password-toggle="invite-password-confirmation"', $inviteHtml);
        $this->assertStringContainsString('aria-pressed="false"', $inviteHtml);
        $this->assertStringContainsString('/portal/password-reset/request', $inviteHtml);
    }

    public function test_portal_registration_creates_portal_user_and_contact_without_privilege_escalation(): void
    {
        Filament::setCurrentPanel('portal');

        Livewire::test(PortalRegister::class)
            ->fillForm([
                'name' => 'Morgan Owner',
                'email' => 'morgan.signup@example.test',
                'account_type' => User::ROLE_OWNER,
                'password' => 'StrongPass!2027',
                'passwordConfirmation' => 'StrongPass!2027',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'morgan.signup@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_OWNER, $user->role);
        $this->assertTrue((bool) $user->is_active);
        $this->assertTrue(Hash::check('StrongPass!2027', $user->password));
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('crm_contacts', [
            'user_id' => $user->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'email' => 'morgan.signup@example.test',
        ]);
    }

    public function test_portal_registration_matches_unlinked_same_role_contact_ignores_soft_deleted_and_never_hijacks_linked_contact(): void
    {
        Filament::setCurrentPanel('portal');

        // 1. Soft-deleted owner contact, mismatched tenant contact, and active unlinked owner contact share email
        $deletedOwner = CrmContact::create([
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'OldDeleted',
            'email' => 'match.owner@example.test',
        ]);
        $deletedOwner->delete();

        $mismatchedTenant = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'MismatchTenant',
            'email' => 'match.owner@example.test',
        ]);

        $targetOwner = CrmContact::create([
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Target',
            'last_name' => 'Owner',
            'email' => 'Match.Owner@Example.Test',
        ]);

        Livewire::test(PortalRegister::class)
            ->fillForm([
                'name' => 'Target Owner',
                'email' => 'MATCH.OWNER@example.test',
                'account_type' => User::ROLE_OWNER,
                'password' => 'StrongPass!2027',
                'passwordConfirmation' => 'StrongPass!2027',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $registeredOwner = User::where('email', 'match.owner@example.test')->firstOrFail();
        $this->assertSame($registeredOwner->id, $targetOwner->fresh()->user_id);
        $this->assertNull($mismatchedTenant->fresh()->user_id);
        $this->assertNull($deletedOwner->fresh()->user_id);
        $this->assertSame(1, CrmContact::where('contact_type', CrmContact::TYPE_OWNER)
            ->whereRaw('LOWER(email) = ?', ['match.owner@example.test'])
            ->count());

        auth()->logout();
        $this->flushSession();

        // 2. Contact already linked to a different user_id is NEVER hijacked; a fresh contact is created instead
        $otherUser = User::factory()->tenant()->create(['email' => 'other.linked@example.test']);
        $linkedContact = CrmContact::create([
            'user_id' => $otherUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Existing',
            'last_name' => 'Linked',
            'email' => 'shared.tenant@example.test',
        ]);

        Livewire::test(PortalRegister::class)
            ->fillForm([
                'name' => 'Fresh Tenant',
                'email' => 'shared.tenant@example.test',
                'account_type' => User::ROLE_TENANT,
                'password' => 'StrongPass!2027',
                'passwordConfirmation' => 'StrongPass!2027',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $freshUser = User::where('email', 'shared.tenant@example.test')->firstOrFail();
        $this->assertSame($otherUser->id, $linkedContact->fresh()->user_id);
        $this->assertDatabaseHas('crm_contacts', [
            'user_id' => $freshUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'email' => 'shared.tenant@example.test',
        ]);
        $this->assertSame(2, CrmContact::where('contact_type', CrmContact::TYPE_TENANT)
            ->whereRaw('LOWER(email) = ?', ['shared.tenant@example.test'])
            ->count());
    }

    public function test_portal_registration_rejects_duplicate_user_and_active_pending_invite(): void
    {
        Notification::fake();
        Filament::setCurrentPanel('portal');

        // Seed existing data belonging to another owner & tenant
        $otherTenantUser = User::factory()->tenant()->create(['email' => 'existing.tenant@example.test']);
        $otherOwnerUser = User::factory()->owner()->create(['email' => 'existing.owner@example.test']);

        $otherTenantContact = CrmContact::create([
            'user_id' => $otherTenantUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Existing',
            'last_name' => 'Tenant',
            'email' => 'existing.tenant@example.test',
        ]);
        $otherOwnerContact = CrmContact::create([
            'user_id' => $otherOwnerUser->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Existing',
            'last_name' => 'Owner',
            'email' => 'existing.owner@example.test',
        ]);
        $property = Property::create([
            'title' => 'Harbour Suite 900',
            'slug' => 'harbour-suite-900',
            'city' => 'Toronto',
            'price' => 2800,
            'status' => 'Available',
        ]);
        $property->owners()->attach($otherOwnerContact->id, ['ownership_percentage' => 100.00]);

        $lease = Lease::create([
            'lease_number' => 'LSE-ISO-900',
            'property_id' => $property->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(11)->toDateString(),
            'monthly_rent' => 2800,
        ]);
        $lease->tenants()->attach($otherTenantContact->id, ['role' => 'primary', 'responsibility_percent' => 100]);

        CrmInvoice::create([
            'invoice_number' => 'INV-ISO-900',
            'property_id' => $property->id,
            'lease_id' => $lease->id,
            'contact_id' => $otherTenantContact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Private Rent',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'subtotal' => 2800,
            'total_amount' => 2800,
            'status' => CrmInvoice::STATUS_OPEN,
        ]);
        WorkOrder::create([
            'ticket_number' => 'WO-ISO-900',
            'property_id' => $property->id,
            'lease_id' => $lease->id,
            'requested_by_contact_id' => $otherTenantContact->id,
            'title' => 'Confidential Repair',
            'description' => 'Details',
            'priority' => 'normal',
            'status' => WorkOrder::STATUS_NEW,
        ]);
        OwnerStatement::create([
            'statement_number' => 'STMT-ISO-900',
            'owner_contact_id' => $otherOwnerContact->id,
            'property_id' => $property->id,
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'gross_income' => 2800,
            'total_expenses' => 0,
            'management_fee' => 280,
            'net_payout' => 2520,
            'status' => OwnerStatement::STATUS_PUBLISHED,
        ]);
        CrmDocument::create([
            'documentable_type' => Lease::class,
            'documentable_id' => $lease->id,
            'title' => 'Confidential Lease PDF',
            'category' => 'contract',
            'disk' => 'local',
            'file_path' => 'crm-vault/iso/lease.pdf',
            'original_name' => 'lease.pdf',
            'visibility' => CrmDocument::VISIBILITY_ALL_PARTIES,
        ]);
        CrmEsignEnvelope::create([
            'envelope_number' => 'ENV-ISO-900',
            'signable_type' => Lease::class,
            'signable_id' => $lease->id,
            'recipient_contact_id' => $otherTenantContact->id,
            'provider' => 'native',
            'signing_token' => 'tok_iso_900',
            'title' => 'Confidential Envelope',
            'recipient_name' => 'Existing Tenant',
            'recipient_email' => 'existing.tenant@example.test',
            'status' => CrmEsignEnvelope::STATUS_SENT,
        ]);

        // 1. Duplicate User email (case-insensitive) is rejected cleanly
        Livewire::test(PortalRegister::class)
            ->fillForm([
                'name' => 'Duplicate Check',
                'email' => 'EXISTING.TENANT@example.test',
                'account_type' => User::ROLE_TENANT,
                'password' => 'StrongPass!2027',
                'passwordConfirmation' => 'StrongPass!2027',
            ])
            ->call('register')
            ->assertHasFormErrors(['email']);

        // 2. Contact with active pending invite is rejected gracefully with invite instruction
        $invitedContact = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Invited',
            'last_name' => 'Resident',
            'email' => 'invited.resident@example.test',
        ]);
        app(PortalInviteService::class)->sendInvite($invitedContact);

        Livewire::test(PortalRegister::class)
            ->fillForm([
                'name' => 'Invited Resident',
                'email' => 'invited.resident@example.test',
                'account_type' => User::ROLE_TENANT,
                'password' => 'StrongPass!2027',
                'passwordConfirmation' => 'StrongPass!2027',
            ])
            ->call('register')
            ->assertHasFormErrors(['email']);
    }

    public function test_newly_self_registered_portal_user_sees_zero_cross_party_records(): void
    {
        Filament::setCurrentPanel('portal');

        // Seed records belonging to another owner and tenant
        $otherTenantUser = User::factory()->tenant()->create(['email' => 'other.tenant.iso@example.test']);
        $otherOwnerUser = User::factory()->owner()->create(['email' => 'other.owner.iso@example.test']);

        $otherTenantContact = CrmContact::create([
            'user_id' => $otherTenantUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Other',
            'last_name' => 'Tenant',
            'email' => 'other.tenant.iso@example.test',
        ]);
        $otherOwnerContact = CrmContact::create([
            'user_id' => $otherOwnerUser->id,
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Other',
            'last_name' => 'Owner',
            'email' => 'other.owner.iso@example.test',
        ]);
        $property = Property::create([
            'title' => 'Waterfront Condo 1200',
            'slug' => 'waterfront-condo-1200',
            'city' => 'Toronto',
            'price' => 3100,
            'status' => 'Available',
        ]);
        $property->owners()->attach($otherOwnerContact->id, ['ownership_percentage' => 100.00]);

        $lease = Lease::create([
            'lease_number' => 'LSE-ISO-1200',
            'property_id' => $property->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(11)->toDateString(),
            'monthly_rent' => 3100,
        ]);
        $lease->tenants()->attach($otherTenantContact->id, ['role' => 'primary', 'responsibility_percent' => 100]);

        CrmInvoice::create([
            'invoice_number' => 'INV-ISO-1200',
            'property_id' => $property->id,
            'lease_id' => $lease->id,
            'contact_id' => $otherTenantContact->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Confidential Rent',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'subtotal' => 3100,
            'total_amount' => 3100,
            'status' => CrmInvoice::STATUS_OPEN,
        ]);

        Livewire::test(PortalRegister::class)
            ->fillForm([
                'name' => 'Brand New Resident',
                'email' => 'brand.new.resident@example.test',
                'account_type' => User::ROLE_TENANT,
                'password' => 'StrongPass!2027',
                'passwordConfirmation' => 'StrongPass!2027',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $newUser = User::where('email', 'brand.new.resident@example.test')->firstOrFail();
        $this->actingAs($newUser)->get('/portal')->assertOk();

        $this->assertSame(0, PortalLeaseResource::getEloquentQuery()->count());
        $this->assertSame(0, PortalInvoiceResource::getEloquentQuery()->count());
        $this->assertSame(0, PortalWorkOrderResource::getEloquentQuery()->count());
        $this->assertSame(0, PortalOwnerStatementResource::getEloquentQuery()->count());
        $this->assertSame(0, PortalDocumentResource::getEloquentQuery()->count());
        $this->assertSame(0, PortalEsignEnvelopeResource::getEloquentQuery()->count());
    }

    public function test_crm_password_reset_blocks_non_staff_and_sends_to_broker(): void
    {
        Notification::fake();

        $tenant = User::factory()->tenant()->create([
            'email' => 'tenant.blocked@example.test',
        ]);
        $broker = User::factory()->broker()->create([
            'email' => 'broker.reset@example.test',
        ]);

        Filament::setCurrentPanel('crm');

        // Tenant cannot trigger password reset email on CRM staff panel
        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $tenant->email])
            ->call('request');
        Notification::assertNotSentTo($tenant, FilamentResetPasswordNotification::class);

        // Broker receives signed CRM reset URL
        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $broker->email])
            ->call('request');
        Notification::assertSentTo($broker, FilamentResetPasswordNotification::class, function ($notification) {
            return str_contains($notification->url, '/crm/password-reset/reset');
        });
    }

    public function test_portal_password_reset_flow_sends_valid_signed_app_url_and_updates_password(): void
    {
        Notification::fake();

        $tenant = User::factory()->tenant()->create([
            'email' => 'tenant.reset@example.test',
            'password' => Hash::make('OldSecret!123'),
        ]);

        Filament::setCurrentPanel('portal');
        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $tenant->email])
            ->call('request');

        $capturedUrl = null;
        Notification::assertSentTo($tenant, FilamentResetPasswordNotification::class, function ($notification) use (&$capturedUrl) {
            $capturedUrl = $notification->url;

            return str_contains($capturedUrl, '/portal/password-reset/reset');
        });
        $this->assertNotNull($capturedUrl);
        $this->assertTrue(URL::hasValidSignature(Request::create($capturedUrl)));

        // Visit signed reset page and confirm revealable password + confirmation inputs render
        $resetPageHtml = $this->get($capturedUrl)->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($resetPageHtml, "isPasswordRevealed ? 'text' : 'password'")
        );

        $parsedQuery = [];
        parse_str((string) parse_url($capturedUrl, PHP_URL_QUERY), $parsedQuery);
        $pathSegments = explode('/', trim((string) parse_url($capturedUrl, PHP_URL_PATH), '/'));
        $token = $parsedQuery['token'] ?? end($pathSegments);
        $email = $parsedQuery['email'] ?? $tenant->email;

        Livewire::test(ResetPassword::class, [
            'email' => $email,
            'token' => $token,
        ])
            ->fillForm([
                'email' => $email,
                'password' => 'NewTenantPass!999',
                'passwordConfirmation' => 'NewTenantPass!999',
            ])
            ->call('resetPassword')
            ->assertHasNoFormErrors();

        $tenant->refresh();
        $this->assertTrue(Hash::check('NewTenantPass!999', $tenant->password));
        $this->assertFalse(Auth::attempt(['email' => $tenant->email, 'password' => 'OldSecret!123']));
        $this->assertTrue(Auth::attempt(['email' => $tenant->email, 'password' => 'NewTenantPass!999']));

        // Verify signed password-reset URL generation respects configured APP_URL root & scheme
        config(['app.url' => 'https://portal.housing365.example']);
        URL::forceRootUrl('https://portal.housing365.example');
        URL::forceScheme('https');
        try {
            $appUrlSigned = Filament::getResetPasswordUrl('sample-token-123', $tenant);
            $this->assertStringStartsWith('https://portal.housing365.example/portal/password-reset/reset', $appUrlSigned);
            $this->assertTrue(URL::hasValidSignature(Request::create($appUrlSigned)));
        } finally {
            URL::forceScheme(null);
            URL::forceRootUrl(null);
        }
    }
}
