<?php

namespace App\Crm\Mailbox\Services;

use App\Core\Audit\CrmAuditService;
use App\Crm\Models\CrmActivity;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Mailbox\Models\CrmMailAccount;
use App\Crm\Mailbox\Models\CrmMailMessage;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\PropertyOwner;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email as SymfonyEmail;

class MailboxService
{
    public function __construct(
        protected CrmAuditService $audit,
        protected ImapSyncClient $imap,
    ) {}

    public function resolveDefaultAccount(): ?CrmMailAccount
    {
        return CrmMailAccount::where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    /**
     * Resolve Contact, Property, Unit, Lease, WorkOrder, Application & Transaction context from email/subject/hints.
     *
     * @param  array<string, mixed>  $hints
     * @return array{contact_id: ?int, contact: ?CrmContact, property_id: ?int, unit_id: ?int, lease_id: ?int, work_order_id: ?int, application_id: ?int, transaction_id: ?int}
     */
    public function resolveContext(
        array $hints = [],
        string $participantEmail = '',
        string $subject = '',
        string $body = ''
    ): array {
        $contact = ! empty($hints['contact_id']) ? CrmContact::find($hints['contact_id']) : null;
        $email = strtolower(trim($participantEmail));

        if (! $contact && $email !== '') {
            $contact = CrmContact::whereRaw('LOWER(email) = ?', [$email])->first();
            if (! $contact) {
                $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
                $contact = $user?->contact;
            }
        }

        $combinedText = "{$subject}\n{$body}";

        $workOrder = ! empty($hints['work_order_id']) ? WorkOrder::find($hints['work_order_id']) : null;
        if (! $workOrder && preg_match('/\b(WO-[A-Z0-9-]+)\b/i', $combinedText, $m)) {
            $workOrder = WorkOrder::where('ticket_number', strtoupper($m[1]))->first();
        }
        if (! $workOrder && $contact) {
            $workOrder = WorkOrder::where(function ($q) use ($contact): void {
                $q->where('requested_by_contact_id', $contact->id)
                    ->orWhere('vendor_contact_id', $contact->id);
            })
                ->whereNotIn('status', [WorkOrder::STATUS_COMPLETED, WorkOrder::STATUS_CANCELLED])
                ->latest('id')
                ->first();
        }

        $lease = ! empty($hints['lease_id']) ? Lease::find($hints['lease_id']) : ($workOrder?->lease);
        if (! $lease && preg_match('/\b(LSE-[A-Z0-9-]+)\b/i', $combinedText, $m)) {
            $lease = Lease::where('lease_number', strtoupper($m[1]))->first();
        }
        if (! $lease && $contact && $contact->contact_type === CrmContact::TYPE_TENANT) {
            $lease = $contact->leases()->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")->latest('start_date')->first();
        }

        $transaction = ! empty($hints['transaction_id']) ? CrmTransaction::find($hints['transaction_id']) : null;
        if (! $transaction && preg_match('/\b(TX-[A-Z0-9-]+)\b/i', $combinedText, $m)) {
            $transaction = CrmTransaction::where('file_number', strtoupper($m[1]))->first();
        }
        if (! $transaction && $contact) {
            $transaction = CrmTransaction::where('primary_contact_id', $contact->id)->latest('id')->first();
        }

        $application = ! empty($hints['application_id']) ? RentalApplication::find($hints['application_id']) : ($lease?->application);
        if (! $application && $contact) {
            $application = RentalApplication::where('applicant_contact_id', $contact->id)->latest('id')->first();
        }

        $unitId = $hints['unit_id']
            ?? $workOrder?->unit_id
            ?? $lease?->unit_id
            ?? $transaction?->unit_id
            ?? $application?->unit_id;

        $propertyId = $hints['property_id']
            ?? $workOrder?->property_id
            ?? $lease?->property_id
            ?? $transaction?->property_id
            ?? $application?->property_id;

        if (! $propertyId && $contact && $contact->contact_type === CrmContact::TYPE_OWNER) {
            $propertyId = PropertyOwner::where('contact_id', $contact->id)->orderByDesc('is_primary')->value('property_id');
        }

        return [
            'contact_id' => $contact?->id,
            'contact' => $contact,
            'property_id' => $propertyId,
            'unit_id' => $unitId,
            'lease_id' => $lease?->id,
            'work_order_id' => $workOrder?->id,
            'application_id' => $application?->id,
            'transaction_id' => $transaction?->id,
        ];
    }

    /**
     * Send an outbound CRM email via configured SMTP account (or fallback mailer),
     * save inside Mailbox, and sync CrmActivity across linked modules.
     *
     * @param  array<string, mixed>  $payload
     */
    public function sendEmail(array $payload, ?User $actor = null): CrmMailMessage
    {
        return DB::transaction(function () use ($payload, $actor): CrmMailMessage {
            $account = ! empty($payload['mail_account_id'])
                ? CrmMailAccount::find($payload['mail_account_id'])
                : $this->resolveDefaultAccount();

            $toEmails = array_values(array_filter(array_map(
                fn ($e) => strtolower(trim((string) $e)),
                is_array($payload['to_emails'] ?? null) ? $payload['to_emails'] : [$payload['to_email'] ?? '']
            )));

            $ccEmails = array_values(array_filter(array_map(
                fn ($e) => strtolower(trim((string) $e)),
                is_array($payload['cc_emails'] ?? null)
                    ? $payload['cc_emails']
                    : (filled($payload['cc_emails'] ?? null) ? explode(',', (string) $payload['cc_emails']) : [])
            ), fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false));

            $primaryEmail = $toEmails[0] ?? '';
            $subject = trim((string) ($payload['subject'] ?? 'Housing365 Notification'));
            $bodyText = (string) ($payload['body_text'] ?? strip_tags((string) ($payload['body_html'] ?? '')));
            $bodyHtml = $payload['body_html'] ?? nl2br(e($bodyText));
            $fromEmail = $account?->email ?? (string) config('mail.from.address', 'noreply@housing365.com');
            $fromName = $account?->name ?? (string) config('mail.from.name', 'Housing365');

            $thread = ! empty($payload['thread_id']) ? CrmMailThread::find($payload['thread_id']) : null;
            $context = $this->resolveContext($payload, $primaryEmail, $subject, $bodyText);

            if (! $thread) {
                $thread = CrmMailThread::create([
                    'mail_account_id' => $account?->id,
                    'subject' => $subject,
                    'snippet' => Str::limit(preg_replace('/\s+/', ' ', trim($bodyText)), 220),
                    'participant_email' => $primaryEmail,
                    'participant_name' => $payload['to_name'] ?? $context['contact']?->full_name ?? $primaryEmail,
                    'contact_id' => $context['contact_id'],
                    'property_id' => $context['property_id'],
                    'unit_id' => $context['unit_id'],
                    'lease_id' => $context['lease_id'],
                    'work_order_id' => $context['work_order_id'],
                    'application_id' => $context['application_id'],
                    'transaction_id' => $context['transaction_id'],
                    'folder' => CrmMailThread::FOLDER_SENT,
                    'channel' => CrmMailThread::CHANNEL_EMAIL,
                    'is_read' => true,
                    'message_count' => 0,
                    'last_message_at' => now(),
                ]);
            }

            $isPortalThread = $thread && $thread->channel === CrmMailThread::CHANNEL_PORTAL;
            $messageChannel = $isPortalThread ? CrmMailThread::CHANNEL_PORTAL : CrmMailThread::CHANNEL_EMAIL;

            $messageIdHeader = '<h365-' . Str::uuid() . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'housing365.local') . '>';
            $attachments = $payload['attachments'] ?? [];
            $status = 'sent';
            $errorMsg = null;

            try {
                if ($account && $account->hasSmtpCredentials() && config('mail.default') !== 'array') {
                    $this->dispatchViaSmtpAccount($account, $toEmails, $subject, $bodyText, $bodyHtml, $messageIdHeader, $attachments, $ccEmails);
                } elseif ($primaryEmail !== '') {
                    Mail::html($bodyHtml, function ($mail) use ($toEmails, $ccEmails, $fromEmail, $fromName, $subject): void {
                        $mail->from($fromEmail, $fromName)->to($toEmails)->subject($subject);
                        if (! empty($ccEmails)) {
                            $mail->cc($ccEmails);
                        }
                    });
                }
            } catch (\Throwable $e) {
                $status = 'failed';
                $errorMsg = $e->getMessage();
            }

            $msg = CrmMailMessage::create([
                'thread_id' => $thread->id,
                'mail_account_id' => $account?->id,
                'user_id' => $actor?->id ?? auth()->id(),
                'contact_id' => $thread->contact_id ?? $context['contact_id'],
                'direction' => CrmMailMessage::DIRECTION_OUTBOUND,
                'channel' => $messageChannel,
                'message_id_header' => $messageIdHeader,
                'in_reply_to' => $thread->messages()->latest('id')->value('message_id_header'),
                'from_name' => $fromName,
                'from_email' => $fromEmail,
                'to_emails' => $toEmails,
                'cc_emails' => $ccEmails ?: null,
                'subject' => $subject,
                'body_text' => $bodyText,
                'body_html' => $bodyHtml,
                'attachments' => $attachments ?: null,
                'is_draft' => false,
                'is_read' => true,
                'status' => $status,
                'error_message' => $errorMsg,
                'sent_at' => now(),
            ]);

            $thread->update([
                'snippet' => Str::limit(preg_replace('/\s+/', ' ', trim($bodyText)), 220),
                'folder' => $thread->folder === CrmMailThread::FOLDER_INBOX ? CrmMailThread::FOLDER_INBOX : CrmMailThread::FOLDER_SENT,
                'message_count' => $thread->messages()->where('channel', '!=', CrmMailThread::CHANNEL_INTERNAL_NOTE)->count(),
                'last_message_at' => $msg->sent_at,
                'is_read' => true,
            ]);

            $this->syncActivity($thread, $msg, $actor);

            return $msg;
        });
    }

    /**
     * Post a staff-only internal note inside a Mailbox thread (hidden from Portal users and never emailed externally).
     */
    public function addInternalNote(CrmMailThread $thread, string $bodyText, ?User $actor = null): CrmMailMessage
    {
        return DB::transaction(function () use ($thread, $bodyText, $actor): CrmMailMessage {
            $author = $actor ?? auth()->user();
            $cleanBody = trim($bodyText);

            $msg = CrmMailMessage::create([
                'thread_id' => $thread->id,
                'mail_account_id' => $thread->mail_account_id,
                'user_id' => $author?->id,
                'contact_id' => $thread->contact_id,
                'direction' => CrmMailMessage::DIRECTION_OUTBOUND,
                'channel' => CrmMailThread::CHANNEL_INTERNAL_NOTE,
                'from_name' => $author?->name ?? 'CRM Staff',
                'from_email' => $author?->email ?? 'internal@housing365.local',
                'to_emails' => [],
                'subject' => "Internal Note: {$thread->subject}",
                'body_text' => $cleanBody,
                'body_html' => nl2br(e($cleanBody)),
                'is_draft' => false,
                'is_read' => true,
                'status' => 'internal',
                'sent_at' => now(),
            ]);

            CrmActivity::create([
                'subject_type' => $this->resolvePrimarySubject($thread)['type'],
                'subject_id' => $this->resolvePrimarySubject($thread)['id'],
                'contact_id' => $thread->contact_id,
                'user_id' => $author?->id,
                'activity_type' => 'note',
                'summary' => "[Internal Note] {$thread->subject}",
                'body' => Str::limit($cleanBody, 600),
                'occurred_at' => $msg->sent_at,
                'metadata' => [
                    'mail_thread_id' => $thread->id,
                    'mail_message_id' => $msg->id,
                    'is_internal' => true,
                ],
            ]);

            return $msg;
        });
    }

    /**
     * Save a mailbox message attachment into the CRM Private Document Vault linked to the thread's record.
     */
    public function saveAttachmentToVault(CrmMailMessage $message, int $index, ?User $actor = null): CrmDocument
    {
        $attachments = array_values((array) ($message->attachments ?? []));
        if (! isset($attachments[$index])) {
            throw new \InvalidArgumentException('Mailbox attachment not found.');
        }

        $att = $attachments[$index];
        $disk = $att['disk'] ?? 'local';
        $sourcePath = (string) ($att['path'] ?? '');
        if ($sourcePath === '' || str_contains($sourcePath, '..') || ! \Illuminate\Support\Facades\Storage::disk($disk)->exists($sourcePath)) {
            throw new \RuntimeException('Attachment binary file could not be located on storage.');
        }

        $thread = $message->thread;
        $subject = $thread ? $this->resolvePrimarySubject($thread) : ['type' => null, 'id' => null];

        $bytes = \Illuminate\Support\Facades\Storage::disk($disk)->get($sourcePath);
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string) ($att['name'] ?? basename($sourcePath))));
        $vaultPath = 'crm-vault/documents/' . now()->format('Ym') . '-' . Str::random(8) . '-' . $safeName;
        \Illuminate\Support\Facades\Storage::disk('local')->put($vaultPath, $bytes);

        $doc = CrmDocument::create([
            'documentable_type' => $subject['type'] ?? CrmMailThread::class,
            'documentable_id' => $subject['id'] ?? ($thread?->id ?? $message->id),
            'uploaded_by' => $actor?->id ?? auth()->id(),
            'title' => (string) ($att['name'] ?? $safeName),
            'category' => 'correspondence',
            'disk' => 'local',
            'file_path' => $vaultPath,
            'original_name' => (string) ($att['name'] ?? $safeName),
            'mime_type' => (string) ($att['mime'] ?? 'application/octet-stream'),
            'file_size' => strlen($bytes),
            'visibility' => CrmDocument::VISIBILITY_STAFF_ONLY,
        ]);

        app(CrmAuditService::class)->log($actor, $doc, 'mailbox_attachment_saved_to_vault', [], [
            'mail_message_id' => $message->id,
            'document_id' => $doc->id,
            'original_name' => $doc->original_name,
        ]);

        return $doc;
    }

    /**
     * Ingest an inbound email (from IMAP sync or webhook) idempotently, link to thread & records, and sync CrmActivity.
     *
     * @param  array<string, mixed>  $raw
     */
    public function ingestInboundEmail(array $raw, ?CrmMailAccount $account = null): CrmMailMessage
    {
        $messageIdHeader = trim((string) ($raw['message_id_header'] ?? ''));
        if ($messageIdHeader !== '') {
            $existing = CrmMailMessage::where('message_id_header', $messageIdHeader)->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($raw, $account, $messageIdHeader): CrmMailMessage {
            $fromEmail = strtolower(trim((string) ($raw['from_email'] ?? 'unknown@example.com')));
            $fromName = trim((string) ($raw['from_name'] ?? $fromEmail));
            $subject = trim((string) ($raw['subject'] ?? '(No Subject)'));
            $bodyText = trim((string) ($raw['body_text'] ?? ''));
            $bodyHtml = $raw['body_html'] ?? ($bodyText !== '' ? nl2br(e($bodyText)) : null);
            $receivedAt = $raw['received_at'] ?? now();
            $inReplyTo = $raw['in_reply_to'] ?? null;

            $thread = null;
            if ($inReplyTo) {
                $parentMsg = CrmMailMessage::where('message_id_header', $inReplyTo)->first();
                $thread = $parentMsg?->thread;
            }

            if (! $thread) {
                $normalizedSubject = (string) preg_replace('/^(re|fwd|fw):\s*/i', '', $subject);
                $escapedSubject = \App\Core\Support\SqlSafe::escapeLike(mb_strtolower(trim($normalizedSubject)));
                if ($escapedSubject !== '') {
                    $thread = CrmMailThread::where('participant_email', $fromEmail)
                        ->whereRaw("LOWER(subject) LIKE ? ESCAPE '!'", ['%' . $escapedSubject])
                        ->latest('last_message_at')
                        ->first();
                }
            }

            $context = $this->resolveContext($raw, $fromEmail, $subject, $bodyText);

            if (! $thread) {
                $thread = CrmMailThread::create([
                    'mail_account_id' => $account?->id,
                    'subject' => $subject,
                    'snippet' => Str::limit(preg_replace('/\s+/', ' ', $bodyText), 220),
                    'participant_email' => $fromEmail,
                    'participant_name' => $context['contact']?->full_name ?? $fromName,
                    'contact_id' => $context['contact_id'],
                    'property_id' => $context['property_id'],
                    'unit_id' => $context['unit_id'],
                    'lease_id' => $context['lease_id'],
                    'work_order_id' => $context['work_order_id'],
                    'application_id' => $context['application_id'],
                    'transaction_id' => $context['transaction_id'],
                    'folder' => CrmMailThread::FOLDER_INBOX,
                    'channel' => CrmMailThread::CHANNEL_EMAIL,
                    'is_read' => false,
                    'message_count' => 0,
                    'last_message_at' => $receivedAt,
                ]);
            }

            $msg = CrmMailMessage::create([
                'thread_id' => $thread->id,
                'mail_account_id' => $account?->id ?? $thread->mail_account_id,
                'contact_id' => $thread->contact_id ?? $context['contact_id'],
                'direction' => CrmMailMessage::DIRECTION_INBOUND,
                'channel' => CrmMailThread::CHANNEL_EMAIL,
                'message_id_header' => $messageIdHeader !== '' ? $messageIdHeader : ('in-' . Str::uuid()),
                'in_reply_to' => $inReplyTo,
                'from_name' => $fromName,
                'from_email' => $fromEmail,
                'to_emails' => $raw['to_emails'] ?? ($account ? [$account->email] : []),
                'subject' => $subject,
                'body_text' => $bodyText,
                'body_html' => $bodyHtml,
                'is_draft' => false,
                'is_read' => false,
                'status' => 'received',
                'received_at' => $receivedAt,
            ]);

            $thread->update([
                'folder' => CrmMailThread::FOLDER_INBOX,
                'snippet' => Str::limit(preg_replace('/\s+/', ' ', $bodyText), 220),
                'is_read' => false,
                'message_count' => $thread->messages()->count(),
                'last_message_at' => $receivedAt,
            ]);

            $this->syncActivity($thread, $msg);

            return $msg;
        });
    }

    /**
     * Log system-sent emails (Portal Invite, E-Sign, Compliance, Reminders) directly into Mailbox Sent + CrmActivity.
     *
     * @param  array<string, mixed>  $context
     */
    public function logSystemEmail(
        string $toEmail,
        string $toName,
        string $subject,
        string $bodyText,
        array $context = [],
        ?User $actor = null
    ): CrmMailMessage {
        return DB::transaction(function () use ($toEmail, $toName, $subject, $bodyText, $context, $actor): CrmMailMessage {
            $account = $this->resolveDefaultAccount();
            $email = strtolower(trim($toEmail));
            $resolved = $this->resolveContext($context, $email, $subject, $bodyText);

            $thread = CrmMailThread::create([
                'mail_account_id' => $account?->id,
                'subject' => $subject,
                'snippet' => Str::limit(preg_replace('/\s+/', ' ', trim($bodyText)), 220),
                'participant_email' => $email,
                'participant_name' => $resolved['contact']?->full_name ?? $toName,
                'contact_id' => $resolved['contact_id'],
                'property_id' => $resolved['property_id'],
                'unit_id' => $resolved['unit_id'],
                'lease_id' => $resolved['lease_id'],
                'work_order_id' => $resolved['work_order_id'],
                'application_id' => $resolved['application_id'],
                'transaction_id' => $resolved['transaction_id'],
                'folder' => CrmMailThread::FOLDER_SENT,
                'channel' => CrmMailThread::CHANNEL_SYSTEM,
                'is_read' => true,
                'message_count' => 1,
                'last_message_at' => now(),
            ]);

            $msg = CrmMailMessage::create([
                'thread_id' => $thread->id,
                'mail_account_id' => $account?->id,
                'user_id' => $actor?->id ?? auth()->id(),
                'contact_id' => $resolved['contact_id'],
                'direction' => CrmMailMessage::DIRECTION_OUTBOUND,
                'channel' => CrmMailThread::CHANNEL_SYSTEM,
                'message_id_header' => '<sys-' . Str::uuid() . '@housing365.local>',
                'from_name' => $account?->name ?? 'Housing365 Automated Desk',
                'from_email' => $account?->email ?? (string) config('mail.from.address', 'noreply@housing365.com'),
                'to_emails' => [$email],
                'subject' => $subject,
                'body_text' => $bodyText,
                'body_html' => nl2br(e($bodyText)),
                'is_read' => true,
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            $this->syncActivity($thread, $msg, $actor);

            return $msg;
        });
    }

    /**
     * Allow a signed-in Tenant or Owner in /portal to send a direct message into CRM Mailbox Inbox.
     *
     * @param  array<string, mixed>  $payload
     */
    public function sendPortalMessage(User $sender, array $payload): CrmMailMessage
    {
        return DB::transaction(function () use ($sender, $payload): CrmMailMessage {
            $contact = $sender->contact;
            $account = $this->resolveDefaultAccount();
            $subject = trim((string) ($payload['subject'] ?? 'Message from Resident / Owner Portal'));
            $bodyText = trim((string) ($payload['body_text'] ?? ''));

            $thread = ! empty($payload['thread_id']) ? CrmMailThread::find($payload['thread_id']) : null;
            $resolved = $this->resolveContext(
                array_merge($payload, ['contact_id' => $contact?->id]),
                $sender->email,
                $subject,
                $bodyText
            );

            if (! $thread) {
                $thread = CrmMailThread::create([
                    'mail_account_id' => $account?->id,
                    'subject' => $subject,
                    'snippet' => Str::limit(preg_replace('/\s+/', ' ', $bodyText), 220),
                    'participant_email' => strtolower($sender->email),
                    'participant_name' => $contact?->full_name ?? $sender->name,
                    'contact_id' => $resolved['contact_id'],
                    'property_id' => $resolved['property_id'],
                    'unit_id' => $resolved['unit_id'],
                    'lease_id' => $resolved['lease_id'],
                    'work_order_id' => $resolved['work_order_id'],
                    'application_id' => $resolved['application_id'],
                    'transaction_id' => $resolved['transaction_id'],
                    'folder' => CrmMailThread::FOLDER_INBOX,
                    'channel' => CrmMailThread::CHANNEL_PORTAL,
                    'is_read' => false,
                    'message_count' => 0,
                    'last_message_at' => now(),
                ]);
            }

            $msg = CrmMailMessage::create([
                'thread_id' => $thread->id,
                'mail_account_id' => $account?->id ?? $thread->mail_account_id,
                'user_id' => $sender->id,
                'contact_id' => $contact?->id ?? $thread->contact_id,
                'direction' => CrmMailMessage::DIRECTION_INBOUND,
                'channel' => CrmMailThread::CHANNEL_PORTAL,
                'message_id_header' => '<portal-' . Str::uuid() . '@housing365.local>',
                'from_name' => $contact?->full_name ?? $sender->name,
                'from_email' => strtolower($sender->email),
                'to_emails' => [$account?->email ?? 'support@housing365.com'],
                'subject' => $thread->subject,
                'body_text' => $bodyText,
                'body_html' => nl2br(e($bodyText)),
                'is_read' => false,
                'status' => 'received',
                'received_at' => now(),
            ]);

            $thread->update([
                'folder' => CrmMailThread::FOLDER_INBOX,
                'snippet' => Str::limit(preg_replace('/\s+/', ' ', $bodyText), 220),
                'is_read' => false,
                'message_count' => $thread->messages()->count(),
                'last_message_at' => $msg->received_at,
            ]);

            $this->syncActivity($thread, $msg, $sender);

            return $msg;
        });
    }

    /**
     * Pull new messages from a connected IMAP mailbox account and ingest into CRM.
     *
     * @return array{synced: int, last_uid: int, error: ?string}
     */
    public function syncAccount(CrmMailAccount $account): array
    {
        if (! $account->is_active || ! $account->sync_enabled || ! $account->hasImapCredentials()) {
            return ['synced' => 0, 'last_uid' => (int) $account->last_uid, 'error' => null];
        }

        try {
            $fetched = $this->imap->fetchMessagesSinceUid($account, (int) $account->last_uid);
            $count = 0;
            $maxUid = (int) $account->last_uid;

            foreach ($fetched as $raw) {
                $this->ingestInboundEmail($raw, $account);
                $count++;
                $maxUid = max($maxUid, (int) ($raw['uid'] ?? 0));
            }

            $account->update([
                'last_uid' => $maxUid,
                'last_synced_at' => now(),
                'last_error' => null,
            ]);

            return ['synced' => $count, 'last_uid' => $maxUid, 'error' => null];
        } catch (\Throwable $e) {
            $account->update(['last_error' => $e->getMessage()]);

            return ['synced' => 0, 'last_uid' => (int) $account->last_uid, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{type: ?string, id: ?int}
     */
    protected function resolvePrimarySubject(CrmMailThread $thread): array
    {
        if ($thread->work_order_id) {
            return ['type' => WorkOrder::class, 'id' => $thread->work_order_id];
        }
        if ($thread->transaction_id) {
            return ['type' => CrmTransaction::class, 'id' => $thread->transaction_id];
        }
        if ($thread->lease_id) {
            return ['type' => Lease::class, 'id' => $thread->lease_id];
        }
        if ($thread->application_id) {
            return ['type' => RentalApplication::class, 'id' => $thread->application_id];
        }
        if ($thread->property_id) {
            return ['type' => Property::class, 'id' => $thread->property_id];
        }
        if ($thread->contact_id) {
            return ['type' => CrmContact::class, 'id' => $thread->contact_id];
        }

        return ['type' => null, 'id' => null];
    }

    public function syncActivity(CrmMailThread $thread, CrmMailMessage $message, ?User $actor = null): void
    {
        $subject = $this->resolvePrimarySubject($thread);
        $subjectType = $subject['type'];
        $subjectId = $subject['id'];

        $prefix = $message->direction === CrmMailMessage::DIRECTION_INBOUND ? 'Inbound' : 'Sent';
        $channelLabel = $message->channel === CrmMailThread::CHANNEL_PORTAL ? 'Portal Msg' : 'Email';

        CrmActivity::create([
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'contact_id' => $thread->contact_id,
            'user_id' => $actor?->id ?? $message->user_id,
            'activity_type' => 'email',
            'summary' => "[{$channelLabel} · {$prefix}] {$message->subject}",
            'body' => Str::limit((string) $message->body_text, 600),
            'occurred_at' => $message->sent_at ?? $message->received_at ?? now(),
            'metadata' => [
                'mail_thread_id' => $thread->id,
                'mail_message_id' => $message->id,
                'direction' => $message->direction,
            ],
        ]);
    }

    /**
     * @param  array<int, string>  $toEmails
     * @param  array<int, array<string, mixed>>  $attachments
     * @param  array<int, string>  $ccEmails
     */
    protected function dispatchViaSmtpAccount(
        CrmMailAccount $account,
        array $toEmails,
        string $subject,
        string $bodyText,
        string $bodyHtml,
        string $messageIdHeader,
        array $attachments = [],
        array $ccEmails = []
    ): void {
        $scheme = strtolower((string) $account->smtp_encryption) === 'ssl' ? 'smtps' : 'smtp';
        $user = rawurlencode((string) $account->smtp_username);
        $pass = rawurlencode((string) $account->smtp_password);
        $port = $account->smtp_port ?: ($scheme === 'smtps' ? 465 : 587);

        $dsn = "{$scheme}://{$user}:{$pass}@{$account->smtp_host}:{$port}";
        $mailer = new SymfonyMailer(Transport::fromDsn($dsn));

        $email = (new SymfonyEmail())
            ->from(new Address($account->email, $account->name))
            ->to(...$toEmails)
            ->subject($subject)
            ->text($bodyText)
            ->html($bodyHtml);

        if (! empty($ccEmails)) {
            $email->cc(...$ccEmails);
        }

        $email->getHeaders()->addIdHeader('Message-ID', trim($messageIdHeader, '<>'));

        foreach ($attachments as $att) {
            if (! empty($att['path']) && \Illuminate\Support\Facades\Storage::disk($att['disk'] ?? 'local')->exists($att['path'])) {
                $email->attach(
                    \Illuminate\Support\Facades\Storage::disk($att['disk'] ?? 'local')->get($att['path']),
                    $att['name'] ?? basename($att['path']),
                    $att['mime'] ?? 'application/octet-stream'
                );
            }
        }

        $mailer->send($email);
    }
}
