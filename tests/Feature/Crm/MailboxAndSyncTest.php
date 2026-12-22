<?php

namespace Tests\Feature\Crm;

use App\Crm\Mailbox\Filament\Pages\MailboxPage;
use App\Portal\Filament\Pages\PortalMailboxPage;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Mailbox\Models\CrmMailAccount;
use App\Crm\Mailbox\Models\CrmMailMessage;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Contacts\Models\CrmTask;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\User;
use App\Crm\Mailbox\Services\ImapSyncClient;
use App\Crm\Mailbox\Services\MailboxService;
use Database\Seeders\CrmDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MailboxAndSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_mailbox_routes_and_portal_messages_rbac(): void
    {
        $this->seed(CrmDemoSeeder::class);

        $broker = User::where('email', 'broker@housing365.com')->firstOrFail();
        $agent = User::where('email', 'agent@housing365.com')->firstOrFail();
        $tenant = User::where('email', 'tenant.demo@housing365.com')->firstOrFail();

        $this->actingAs($broker)->get('/crm/mailbox')->assertStatus(200);
        $this->actingAs($broker)->get('/crm/crm-mail-accounts')->assertStatus(200);
        $this->flushSession();

        // Non-broker staff can use Mailbox, but account configuration is restricted to brokers/admins
        $this->actingAs($agent)->get('/crm/mailbox')->assertStatus(200);
        $this->actingAs($agent)->get('/crm/crm-mail-accounts')->assertStatus(403);
        $this->actingAs($agent)->get('/portal/messages')->assertStatus(403);
        $this->flushSession();

        // Tenants & owners can use Portal Messages, blocked from CRM Mailbox
        $this->actingAs($tenant)->get('/portal/messages')->assertStatus(200);
        $this->actingAs($tenant)->get('/crm/mailbox')->assertStatus(403);
    }

    public function test_outbound_and_inbound_emails_auto_sync_to_contact_lease_and_work_order(): void
    {
        $this->seed(CrmDemoSeeder::class);

        $pm = User::where('email', 'pm@housing365.com')->firstOrFail();
        $vendor = CrmContact::where('email', 'dispatch@northstarhvac.example.com')->firstOrFail();
        $workOrder = WorkOrder::where('ticket_number', 'WO-DEMO-1002')->firstOrFail();
        $mailbox = app(MailboxService::class);

        $outbound = $mailbox->sendEmail([
            'to_email' => $vendor->email,
            'subject' => 'Follow-up on WO-DEMO-1002 Capacitor Spec',
            'body_text' => 'Please confirm warranty duration for the replacement compressor capacitor.',
        ], $pm);

        $thread = $outbound->thread->fresh();
        $this->assertEquals($vendor->id, $thread->contact_id);
        $this->assertEquals($workOrder->id, $thread->work_order_id);
        $this->assertEquals($workOrder->property_id, $thread->property_id);
        $this->assertEquals(CrmMailThread::FOLDER_SENT, $thread->folder);

        $this->assertDatabaseHas('crm_activities', [
            'subject_type' => WorkOrder::class,
            'subject_id' => $workOrder->id,
            'contact_id' => $vendor->id,
            'activity_type' => 'email',
        ]);

        // Simulate IMAP inbound reply referencing Message-ID header
        $inbound = $mailbox->ingestInboundEmail([
            'message_id_header' => '<vendor-reply-1002@northstar.test>',
            'in_reply_to' => $outbound->message_id_header,
            'from_name' => $vendor->full_name,
            'from_email' => $vendor->email,
            'subject' => 'Re: Follow-up on WO-DEMO-1002 Capacitor Spec',
            'body_text' => 'Includes 5-year parts warranty and 1-year labour guarantee.',
        ], CrmMailAccount::first());

        $this->assertEquals($thread->id, $inbound->thread_id);
        $this->assertEquals(CrmMailThread::FOLDER_INBOX, $thread->fresh()->folder);
        $this->assertFalse($thread->fresh()->is_read);
        $this->assertEquals(2, $thread->fresh()->message_count);

        // Idempotency on duplicate Message-ID
        $dup = $mailbox->ingestInboundEmail([
            'message_id_header' => '<vendor-reply-1002@northstar.test>',
            'from_email' => $vendor->email,
            'subject' => 'Re: Follow-up on WO-DEMO-1002 Capacitor Spec',
            'body_text' => 'Duplicate should be ignored.',
        ]);
        $this->assertEquals($inbound->id, $dup->id);
        $this->assertEquals(2, $thread->fresh()->message_count);
    }

    public function test_portal_two_way_messages_sync_to_crm_and_isolate_tenants(): void
    {
        $this->seed(CrmDemoSeeder::class);

        $tenantUser = User::where('email', 'tenant.demo@housing365.com')->firstOrFail();
        $lease = Lease::where('lease_number', 'LSE-DEMO-101')->firstOrFail();

        $otherTenant = User::factory()->tenant()->create();
        CrmContact::create([
            'user_id' => $otherTenant->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Isolated',
            'last_name' => 'Resident',
            'email' => $otherTenant->email,
        ]);

        $msg = app(MailboxService::class)->sendPortalMessage($tenantUser, [
            'subject' => 'Parking Stall Question for LSE-DEMO-101',
            'body_text' => 'Can we swap visitor pass #12 at the concierge desk?',
        ]);

        $this->assertEquals($lease->id, $msg->thread->lease_id);
        $this->assertEquals(CrmMailThread::CHANNEL_PORTAL, $msg->channel);
        $this->assertEquals(CrmMailThread::FOLDER_INBOX, $msg->thread->folder);

        $tenantPortalHtml = $this->actingAs($tenantUser)->get('/portal/messages')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Parking Stall Question for LSE-DEMO-101', $tenantPortalHtml);

        $this->flushSession();
        $otherPortalHtml = $this->actingAs($otherTenant)->get('/portal/messages')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('Parking Stall Question for LSE-DEMO-101', $otherPortalHtml);
    }

    public function test_imap_rfc822_parser_encrypted_credentials_and_sync_command(): void
    {
        $raw = implode("\r\n", [
            'From: "Jordan Mercer" <tenant.demo@housing365.com>',
            'To: leasing@housing365.com',
            'Subject: Lease LSE-DEMO-101 Insurance Certificate',
            'Message-ID: <ins-cert-101@example.com>',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: quoted-printable',
            '',
            'Attached is our updated $2M policy=20confirming Unit 101.',
        ]);

        $parsed = app(ImapSyncClient::class)->parseRfc822($raw);
        $this->assertEquals('tenant.demo@housing365.com', $parsed['from_email']);
        $this->assertEquals('<ins-cert-101@example.com>', $parsed['message_id_header']);
        $this->assertStringContainsString('updated $2M policy confirming Unit 101.', $parsed['body_text']);

        $account = CrmMailAccount::create([
            'name' => 'Gmail Test Account',
            'email' => 'gmail-test@housing365.com',
            'provider_preset' => CrmMailAccount::PRESET_GMAIL,
            'smtp_host' => 'smtp.gmail.com',
            'smtp_username' => 'gmail-test@housing365.com',
            'smtp_password' => 'abcd efgh ijkl mnop',
            'imap_host' => 'imap.gmail.com',
            'imap_username' => 'gmail-test@housing365.com',
            'imap_password' => 'abcd efgh ijkl mnop',
            'is_active' => true,
            'sync_enabled' => false,
        ]);

        // Stored encrypted in DB raw column
        $rawDbRow = \DB::table('crm_mail_accounts')->where('id', $account->id)->first();
        $this->assertNotEquals('abcd efgh ijkl mnop', $rawDbRow->smtp_password);
        $this->assertEquals('abcd efgh ijkl mnop', $account->fresh()->smtp_password);

        $this->artisan('crm:sync-mailbox')->assertExitCode(0);
    }

    public function test_mailbox_internal_notes_triage_crm_actions_cc_and_attachments(): void
    {
        Storage::fake('local');
        Notification::fake();
        $this->seed(CrmDemoSeeder::class);

        $broker = User::where('email', 'broker@housing365.com')->firstOrFail();
        $tenantUser = User::where('email', 'tenant.demo@housing365.com')->firstOrFail();
        $lease = Lease::where('lease_number', 'LSE-DEMO-101')->firstOrFail();

        // Create a portal thread from tenant
        $portalMsg = app(MailboxService::class)->sendPortalMessage($tenantUser, [
            'subject' => 'Balcony Door Latch Sticking',
            'body_text' => 'The sliding door handle feels loose on Unit 101.',
        ]);
        $thread = $portalMsg->thread->fresh();

        // Create an unlinked thread to test the Unlinked triage filter
        CrmMailThread::create([
            'subject' => 'Unknown Prospect Inquiry',
            'snippet' => 'Do you have parking available?',
            'participant_email' => 'stranger@example.test',
            'participant_name' => 'Unknown Prospect',
            'folder' => CrmMailThread::FOLDER_INBOX,
            'channel' => CrmMailThread::CHANNEL_EMAIL,
            'is_read' => false,
            'last_message_at' => now(),
        ]);

        // 1. Triage filters: Unlinked shows stranger thread, excludes linked tenant thread
        $unlinkedTest = Livewire::actingAs($broker)
            ->test(MailboxPage::class)
            ->call('setTriageFilter', 'unlinked');
        $this->assertTrue($unlinkedTest->get('threads')->contains('subject', 'Unknown Prospect Inquiry'));
        $this->assertFalse($unlinkedTest->get('threads')->contains('subject', 'Balcony Door Latch Sticking'));

        // 2. Staff adds Internal Note (must be saved in CRM, hidden from Tenant in /portal/messages)
        $mailboxTest = Livewire::actingAs($broker)
            ->test(MailboxPage::class)
            ->call('selectThread', $thread->id)
            ->call('setReplyMode', 'note')
            ->set('replyBody', 'Internal team note: check warranty coverage before dispatching.')
            ->call('sendReply')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('crm_mail_messages', [
            'thread_id' => $thread->id,
            'channel' => CrmMailThread::CHANNEL_INTERNAL_NOTE,
            'body_text' => 'Internal team note: check warranty coverage before dispatching.',
        ]);

        // Verify Tenant in /portal/messages CANNOT see the internal note
        $portalPage = Livewire::actingAs($tenantUser)
            ->test(PortalMailboxPage::class)
            ->call('selectThread', $thread->id)
            ->assertDontSee('Internal team note: check warranty coverage before dispatching.');
        $this->assertFalse(
            $portalPage->get('selectedThread')->messages->contains('channel', CrmMailThread::CHANNEL_INTERNAL_NOTE)
        );

        // 3. Staff sends Reply with CC, Saved Clause insertion, and Attachment
        $pdfUpload = UploadedFile::fake()->create('latch-notice.pdf', 12, 'application/pdf');
        Livewire::actingAs($broker)
            ->test(MailboxPage::class)
            ->call('selectThread', $thread->id)
            ->call('setReplyMode', 'reply')
            ->call('insertClauseIntoReply', 'Technician arrival window is 9AM-12PM.')
            ->set('replyCc', 'maintenance-cc@housing365.com, invalid-email')
            ->set('replyAttachment', $pdfUpload)
            ->call('sendReply')
            ->assertHasNoErrors();

        $replyMsg = CrmMailMessage::where('thread_id', $thread->id)
            ->where('direction', CrmMailMessage::DIRECTION_OUTBOUND)
            ->where('channel', CrmMailThread::CHANNEL_PORTAL)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(['maintenance-cc@housing365.com'], $replyMsg->cc_emails);
        $this->assertNotEmpty($replyMsg->attachments);

        // Staff replies on portal thread ARE visible to tenant in /portal/messages
        Livewire::actingAs($tenantUser)
            ->test(PortalMailboxPage::class)
            ->call('selectThread', $thread->id)
            ->assertSee('Technician arrival window is 9AM-12PM.');

        // 4. Secure Attachment Download + Save to Vault + 403 for non-staff
        $this->actingAs($tenantUser)
            ->get(route('crm.mailbox.attachment.download', ['message' => $replyMsg->id, 'index' => 0]))
            ->assertStatus(403);
        $this->flushSession();

        $this->actingAs($broker)
            ->get(route('crm.mailbox.attachment.download', ['message' => $replyMsg->id, 'index' => 0]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        Livewire::actingAs($broker)
            ->test(MailboxPage::class)
            ->call('selectThread', $thread->id)
            ->call('saveAttachmentToVault', $replyMsg->id, 0);

        $this->assertDatabaseHas('crm_documents', [
            'original_name' => 'latch-notice.pdf',
            'category' => 'correspondence',
            'visibility' => CrmDocument::VISIBILITY_STAFF_ONLY,
        ]);

        // 5. 1-Click + Task, + Work Order, Send E-Sign, Mark Unread, and Unit Sync Link + Context Summary
        $unit = CrmUnit::first();
        Livewire::actingAs($broker)
            ->test(MailboxPage::class)
            ->call('selectThread', $thread->id)
            ->set('linkUnitId', $unit?->id)
            ->call('saveThreadLinks')
            ->call('openTaskModal')
            ->set('taskPriority', 'high')
            ->call('createTaskFromThread')
            ->call('openWorkOrderModal')
            ->set('woPropertyId', $lease->property_id)
            ->set('woPriority', 'high')
            ->call('createWorkOrderFromThread')
            ->call('openEsignModal')
            ->call('sendEsignFromThread')
            ->call('markUnread', $thread->id)
            ->assertHasNoErrors();

        $thread->refresh();
        $this->assertFalse($thread->is_read);
        $this->assertNotNull($thread->work_order_id);
        if ($unit) {
            $this->assertSame($unit->id, $thread->unit_id);
        }
        $this->assertSame(1, CrmTask::where('title', "Follow up: {$thread->subject}")->count());
        $this->assertSame(1, WorkOrder::where('id', $thread->work_order_id)->count());
        $this->assertTrue(CrmEsignEnvelope::where('title', "Agreement: {$thread->subject}")->exists());

        $summary = Livewire::actingAs($broker)
            ->test(MailboxPage::class)
            ->call('selectThread', $thread->id)
            ->get('threadContextSummary');
        $this->assertNotNull($summary);
        $this->assertArrayHasKey('balance_due', $summary);
        $this->assertGreaterThanOrEqual(1, $summary['open_work_orders']);
    }
}
