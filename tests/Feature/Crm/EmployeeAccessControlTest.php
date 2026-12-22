<?php

namespace Tests\Feature\Crm;

use App\Crm\Filament\Resources\StaffUsers\Pages\CreateStaffUser;
use App\Crm\Filament\Resources\StaffUsers\Pages\EditStaffUser;
use App\Crm\Filament\Resources\StaffUsers\StaffUserResource;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Mailbox\Models\CrmMailAccount;
use App\Crm\Mailbox\Models\CrmMailMessage;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Cms\Models\JobApplication;
use App\Cms\Models\JobPosting;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Core\Access\StaffAccessService;
use App\Crm\Transactions\Services\TransactionComplianceService;
use App\Core\Access\ModulePermissionRegistry;
use Filament\Auth\Notifications\ResetPassword as FilamentResetPasswordNotification;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_broker_can_add_employee_with_custom_crm_and_admin_permissions_and_send_invite(): void
    {
        Notification::fake();

        $broker = User::factory()->broker()->create();
        $this->actingAs($broker);
        Filament::setCurrentPanel('crm');

        $this->get('/crm/staff-users')->assertOk();
        $this->get('/crm/staff-users/create')->assertOk();

        Livewire::test(CreateStaffUser::class)
            ->fillForm([
                'name' => 'Elena Rostova',
                'email' => 'elena.staff@housing365.test',
                'phone' => '416-555-0199',
                'role' => User::ROLE_AGENT,
                'is_active' => true,
                'send_invite' => true,
                'access_mode' => 'custom',
                'perm_crm_pipeline' => ['crm.contacts', 'crm.pipeline_kanban'],
                'perm_crm_operations' => ['crm.leases'],
                'perm_crm_accounting' => [],
                'perm_crm_transactions' => [],
                'perm_crm_administration' => [],
                'perm_cms_admin' => ['admin.properties'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $employee = User::where('email', 'elena.staff@housing365.test')->firstOrFail();

        $this->assertSame(User::ROLE_AGENT, $employee->role);
        $this->assertTrue((bool) $employee->is_active);
        $this->assertNotNull($employee->invited_at);
        $this->assertEqualsCanonicalizing(
            ['crm.contacts', 'crm.pipeline_kanban', 'crm.leases', 'admin.properties'],
            $employee->permissions
        );

        Notification::assertSentTo($employee, FilamentResetPasswordNotification::class, function ($notification) {
            return str_contains((string) $notification->url, '/crm/password-reset/reset');
        });

        $this->assertDatabaseHas('crm_audit_logs', [
            'user_id' => $broker->id,
            'auditable_type' => User::class,
            'auditable_id' => $employee->id,
            'event' => 'employee_created',
        ]);
    }

    public function test_granular_permissions_isolate_crm_and_admin_modules_routes_and_controllers(): void
    {
        Storage::fake('local');

        $broker = User::factory()->broker()->create();

        $selectiveEmployee = app(StaffAccessService::class)->createEmployee($broker, [
            'name' => 'Leasing Coordinator',
            'email' => 'leasing.coord@housing365.test',
            'role' => User::ROLE_AGENT,
            'password' => 'SecurePass123!',
            'access_mode' => 'custom',
            'permissions' => ['crm.contacts', 'crm.leases', 'admin.properties'],
        ], false);

        // Allowed CRM & Admin routes
        $this->actingAs($selectiveEmployee)->get('/crm')->assertOk();
        $this->actingAs($selectiveEmployee)->get('/crm/crm-contacts')->assertOk();
        $this->actingAs($selectiveEmployee)->get('/crm/crm-contacts/create')->assertOk();
        $this->actingAs($selectiveEmployee)->get('/crm/leases')->assertOk();
        $this->actingAs($selectiveEmployee)->get('/admin')->assertOk();
        $this->actingAs($selectiveEmployee)->get('/admin/properties')->assertOk();
        $this->actingAs($selectiveEmployee)->get('/admin/properties/create')->assertOk();

        // Denied CRM & Admin routes
        $this->actingAs($selectiveEmployee)->get('/crm/crm-invoices')->assertStatus(403);
        $this->actingAs($selectiveEmployee)->get('/crm/crm-payments')->assertStatus(403);
        $this->actingAs($selectiveEmployee)->get('/crm/owner-statements')->assertStatus(403);
        $this->actingAs($selectiveEmployee)->get('/crm/mailbox')->assertStatus(403);
        $this->actingAs($selectiveEmployee)->get('/crm/staff-users')->assertStatus(403);
        $this->actingAs($selectiveEmployee)->get('/crm/staff-users/create')->assertStatus(403);
        $this->actingAs($selectiveEmployee)->get('/admin/inquiries')->assertStatus(403);
        $this->actingAs($selectiveEmployee)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($selectiveEmployee)->get('/admin/ddf-settings-page')->assertStatus(403);

        // Controller-level checks for DigiSign Studio, Mailbox attachment, and Candidate Resume
        $contact = CrmContact::create([
            'first_name' => 'Pat',
            'last_name' => 'Sample',
            'email' => 'pat.sample@housing365.test',
            'contact_type' => CrmContact::TYPE_TENANT,
        ]);
        $envelope = CrmEsignEnvelope::create([
            'envelope_number' => 'ENV-ACC-001',
            'signable_type' => CrmContact::class,
            'signable_id' => $contact->id,
            'created_by' => $broker->id,
            'provider' => 'native',
            'signing_token' => 'tok_acc_001',
            'title' => 'Access Test Agreement',
            'recipient_name' => 'Pat Sample',
            'recipient_email' => 'pat.sample@housing365.test',
            'status' => CrmEsignEnvelope::STATUS_DRAFT,
        ]);
        $this->actingAs($selectiveEmployee)->get("/crm/esign-studio/{$envelope->id}")->assertStatus(403);

        Storage::disk('local')->put('mailbox/sample.pdf', 'PDF');
        $mailAccount = CrmMailAccount::create([
            'name' => 'Desk',
            'email' => 'desk@housing365.test',
            'provider_preset' => CrmMailAccount::PRESET_CUSTOM,
            'is_active' => true,
        ]);
        $thread = CrmMailThread::create([
            'mail_account_id' => $mailAccount->id,
            'subject' => 'Access Test Thread',
            'participant_email' => 'pat.sample@housing365.test',
            'folder' => CrmMailThread::FOLDER_INBOX,
            'channel' => CrmMailThread::CHANNEL_EMAIL,
            'last_message_at' => now(),
        ]);
        $message = CrmMailMessage::create([
            'thread_id' => $thread->id,
            'direction' => 'inbound',
            'from_email' => 'pat.sample@housing365.test',
            'to_emails' => ['desk@housing365.test'],
            'subject' => 'Access Test Thread',
            'body_text' => 'Hello',
            'attachments' => [[
                'name' => 'sample.pdf',
                'disk' => 'local',
                'path' => 'mailbox/sample.pdf',
                'mime' => 'application/pdf',
            ]],
            'sent_at' => now(),
        ]);
        $this->actingAs($selectiveEmployee)->get("/crm/mailbox/messages/{$message->id}/attachments/0")->assertStatus(403);

        Storage::disk('local')->put('resumes/cand.pdf', 'RESUME');
        $job = JobPosting::create([
            'title' => 'Coordinator',
            'slug' => 'coordinator-test',
            'department' => 'Operations',
            'description' => 'Test',
            'is_published' => true,
        ]);
        $app = JobApplication::create([
            'job_posting_id' => $job->id,
            'first_name' => 'Alex',
            'last_name' => 'Candidate',
            'email' => 'alex.cand@housing365.test',
            'resume_path' => 'resumes/cand.pdf',
            'resume_original_name' => 'cand.pdf',
            'status' => 'applied',
        ]);
        $this->actingAs($selectiveEmployee)->get(route('admin.recruitment.applications.resume', $app))->assertStatus(403);

        // Admin-only employee is allowed in /admin Properties and blocked from /crm
        $this->flushSession();
        $cmsOnlyEmployee = app(StaffAccessService::class)->createEmployee($broker, [
            'name' => 'Content Editor',
            'email' => 'cms.only@housing365.test',
            'role' => User::ROLE_AGENT,
            'password' => 'SecurePass123!',
            'access_mode' => 'custom',
            'permissions' => ['admin.blog_posts', 'admin.careers'],
        ], false);

        $this->actingAs($cmsOnlyEmployee)->get('/admin')->assertOk();
        $this->actingAs($cmsOnlyEmployee)->get('/admin/blog-posts')->assertOk();
        $this->actingAs($cmsOnlyEmployee)->get(route('admin.recruitment.applications.resume', $app))->assertOk();
        $this->actingAs($cmsOnlyEmployee)->get('/crm')->assertStatus(403);

        // CRM-only employee is allowed in /crm and blocked from /admin
        $this->flushSession();
        $crmOnlyEmployee = app(StaffAccessService::class)->createEmployee($broker, [
            'name' => 'CRM Agent',
            'email' => 'crm.only@housing365.test',
            'role' => User::ROLE_AGENT,
            'password' => 'SecurePass123!',
            'access_mode' => 'custom',
            'permissions' => ['crm.contacts'],
        ], false);

        $this->actingAs($crmOnlyEmployee)->get('/crm')->assertOk();
        $this->actingAs($crmOnlyEmployee)->get('/admin')->assertStatus(403);
    }

    public function test_compliance_approval_permission_works_with_separation_of_duties(): void
    {
        $broker = User::factory()->broker()->create();
        $agent = User::factory()->agent()->create();

        $seniorReviewer = app(StaffAccessService::class)->createEmployee($broker, [
            'name' => 'Compliance Officer',
            'email' => 'compliance.officer@housing365.test',
            'role' => User::ROLE_PROPERTY_MANAGER,
            'password' => 'SecurePass123!',
            'access_mode' => 'custom',
            'permissions' => ['crm.transactions', 'crm.transactions_approve'],
        ], false);

        $tx = CrmTransaction::create([
            'file_number' => 'TX-PERM-001',
            'title' => 'Agent File Review',
            'transaction_type' => CrmTransaction::TYPE_PURCHASE,
            'stage' => 'under_contract',
            'compliance_status' => CrmTransaction::COMPLIANCE_PENDING_REVIEW,
            'lead_agent_id' => $agent->id,
        ]);
        $item = $tx->checklistItems()->create([
            'title' => 'Agency Disclosure',
            'category' => 'disclosure',
            'status' => 'submitted',
        ]);

        // Plain agent lacks crm.transactions_approve
        $this->assertFalse($agent->can('reviewCompliance', $tx));

        // Granted compliance officer can approve another agent's checklist item
        app(TransactionComplianceService::class)->reviewChecklistItem($item, $seniorReviewer, 'approved');
        $this->assertSame('approved', $item->fresh()->status);

        // Separation of duties still blocks reviewing one's own transaction even with permission
        $ownTx = CrmTransaction::create([
            'file_number' => 'TX-PERM-002',
            'title' => 'Own File',
            'transaction_type' => CrmTransaction::TYPE_PURCHASE,
            'stage' => 'under_contract',
            'compliance_status' => CrmTransaction::COMPLIANCE_PENDING_REVIEW,
            'lead_agent_id' => $seniorReviewer->id,
        ]);
        $ownItem = $ownTx->checklistItems()->create([
            'title' => 'Disclosure',
            'category' => 'disclosure',
            'status' => 'submitted',
        ]);

        $this->expectException(AuthorizationException::class);
        app(TransactionComplianceService::class)->reviewChecklistItem($ownItem, $seniorReviewer, 'approved');
    }

    public function test_privilege_escalation_and_self_lockout_are_strictly_blocked(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $broker = User::factory()->broker()->create();
        $agent = User::factory()->agent()->create();

        $service = app(StaffAccessService::class);

        // Broker cannot create a Super Admin
        $blockedCreate = false;
        try {
            $service->createEmployee($broker, [
                'name' => 'Rogue Super',
                'email' => 'rogue.super@housing365.test',
                'role' => User::ROLE_SUPER_ADMIN,
            ], false);
        } catch (AuthorizationException) {
            $blockedCreate = true;
        }
        $this->assertTrue($blockedCreate);

        // Broker cannot edit or escalate an agent to Super Admin, nor manage Super Admin
        $this->assertFalse($service->canManageTarget($broker, $superAdmin));

        $blockedEdit = false;
        try {
            $service->updateEmployeeAccess($broker, $superAdmin, ['name' => 'Hacked']);
        } catch (AuthorizationException) {
            $blockedEdit = true;
        }
        $this->assertTrue($blockedEdit);

        $blockedEscalate = false;
        try {
            $service->updateEmployeeAccess($broker, $agent, ['role' => User::ROLE_SUPER_ADMIN]);
        } catch (AuthorizationException) {
            $blockedEscalate = true;
        }
        $this->assertTrue($blockedEscalate);

        // Broker cannot deactivate Super Admin or self
        $blockedDeactivateSuper = false;
        try {
            $service->deactivateEmployee($broker, $superAdmin);
        } catch (AuthorizationException) {
            $blockedDeactivateSuper = true;
        }
        $this->assertTrue($blockedDeactivateSuper);

        $blockedSelfDeactivate = false;
        try {
            $service->deactivateEmployee($broker, $broker);
        } catch (AuthorizationException) {
            $blockedSelfDeactivate = true;
        }
        $this->assertTrue($blockedSelfDeactivate);

        // Broker cannot strip crm.staff_access from themselves
        $blockedSelfStrip = false;
        try {
            $service->updateEmployeeAccess($broker, $broker, [
                'access_mode' => 'custom',
                'permissions' => ['crm.contacts'],
            ]);
        } catch (ValidationException) {
            $blockedSelfStrip = true;
        }
        $this->assertTrue($blockedSelfStrip);

        // Non-privileged staff cannot manage employees
        $this->assertFalse($service->canManageStaff($agent));
        $this->actingAs($agent)->get('/crm/staff-users')->assertStatus(403);
    }

    public function test_edit_employee_access_and_immediate_deactivation_with_reactivation(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $employee = User::factory()->agent()->create(['email' => 'mark.agent@housing365.test']);

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel('crm');

        // Edit via Filament EditStaffUser page
        Livewire::test(EditStaffUser::class, ['record' => $employee->getKey()])
            ->fillForm([
                'name' => 'Mark Updated',
                'role' => User::ROLE_ACCOUNTANT,
                'access_mode' => 'custom',
                'perm_crm_pipeline' => ['crm.contacts'],
                'perm_crm_operations' => [],
                'perm_crm_accounting' => ['crm.invoices', 'crm.owner_statements'],
                'perm_crm_transactions' => [],
                'perm_crm_administration' => [],
                'perm_cms_admin' => [],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $employee->refresh();
        $this->assertSame('Mark Updated', $employee->name);
        $this->assertSame(User::ROLE_ACCOUNTANT, $employee->role);
        $this->assertTrue($employee->hasModulePermission('crm.owner_statements'));
        $this->assertFalse($employee->hasModulePermission('crm.leases'));

        // Seed an active DB session row for the employee
        DB::table('sessions')->insert([
            'id' => 'sess_emp_active_001',
            'user_id' => $employee->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => time(),
        ]);

        // Deactivate employee
        app(StaffAccessService::class)->deactivateEmployee($superAdmin, $employee, 'Offboarded at end of contract');
        $employee->refresh();

        $this->assertFalse((bool) $employee->is_active);
        $this->assertNotNull($employee->deactivated_at);
        $this->assertSame($superAdmin->id, $employee->deactivated_by_user_id);
        $this->assertDatabaseMissing('sessions', ['user_id' => $employee->id]);
        $this->assertDatabaseHas('crm_audit_logs', [
            'auditable_type' => User::class,
            'auditable_id' => $employee->id,
            'event' => 'employee_deactivated',
        ]);

        // Deactivated employee trying to use CRM or Admin gets immediately logged out and redirected to login
        $this->actingAs($employee)
            ->get('/crm')
            ->assertRedirect(route('filament.crm.auth.login'));
        $this->assertGuest();

        $this->actingAs($employee)
            ->get('/admin')
            ->assertRedirect(route('filament.admin.auth.login'));
        $this->assertGuest();

        // Reactivate employee restores access cleanly
        app(StaffAccessService::class)->reactivateEmployee($superAdmin, $employee);
        $employee->refresh();
        $this->assertTrue((bool) $employee->is_active);
        $this->assertNull($employee->deactivated_at);
        $this->assertNull($employee->deactivated_by_user_id);
        $this->actingAs($employee)->get('/crm/owner-statements')->assertOk();
    }

    public function test_role_defaults_helper_covers_all_staff_roles_and_registry_integrity(): void
    {
        $allKeys = ModulePermissionRegistry::allKeys();
        $this->assertNotEmpty($allKeys);
        $this->assertContains('crm.staff_access', $allKeys);
        $this->assertContains('admin.properties', $allKeys);

        $brokerDefaults = ModulePermissionRegistry::defaultPermissionsForRole(User::ROLE_BROKER);
        $this->assertEqualsCanonicalizing($allKeys, $brokerDefaults);

        $agentDefaults = ModulePermissionRegistry::defaultPermissionsForRole(User::ROLE_AGENT);
        $this->assertContains('crm.contacts', $agentDefaults);
        $this->assertNotContains('crm.invoices', $agentDefaults);
        $this->assertNotContains('crm.staff_access', $agentDefaults);
        $this->assertNotContains('admin.properties', $agentDefaults);

        $this->assertSame([], ModulePermissionRegistry::defaultPermissionsForRole(User::ROLE_TENANT));
        $this->assertSame('crm.staff_access', StaffUserResource::PERMISSION_GROUP_FIELDS ? 'crm.staff_access' : '');
    }
}
