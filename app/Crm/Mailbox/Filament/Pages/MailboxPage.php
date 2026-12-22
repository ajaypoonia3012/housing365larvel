<?php

namespace App\Crm\Mailbox\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Crm\Models\CrmActivity;
use App\Crm\Transactions\Models\CrmClause;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Mailbox\Models\CrmMailAccount;
use App\Crm\Mailbox\Models\CrmMailMessage;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Contacts\Models\CrmTask;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Mailbox\Services\MailboxAiAssistantService;
use App\Core\Audit\CrmAuditService;
use App\Crm\Esign\Services\ESignatureService;
use App\Crm\Mailbox\Services\MailboxService;
use App\Core\Support\SqlSafe;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

class MailboxPage extends Page
{
    use ChecksPagePermission;
    use WithFileUploads;

    protected static function requiredModulePermission(): string
    {
        return 'crm.mailbox';
    }

    protected string $view = 'filament.crm.pages.mailbox';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Inbox;
    protected static \UnitEnum|string|null $navigationGroup = 'Pipeline & Comms';

    protected static ?string $navigationLabel = 'Mailbox';

    protected static ?string $title = 'CRM Mailbox & Synced Communications';

    protected static ?string $slug = 'mailbox';

    protected static ?int $navigationSort = 1;

    #[Url]
    public string $folder = 'inbox';

    #[Url]
    public string $roleFilter = 'all';

    #[Url]
    public string $triageFilter = 'all';

    #[Url]
    public string $accountFilter = 'all';

    #[Url]
    public ?int $selectedThreadId = null;

    public string $search = '';

    // Inline reply / internal note state
    public string $replyMode = 'reply'; // reply | note

    public string $replyBody = '';

    public string $replyCc = '';

    public bool $showReplyCc = false;

    public $replyAttachment = null;

    // Compose modal state
    public bool $showComposeModal = false;

    public ?int $composeAccountId = null;

    public ?int $composeContactId = null;

    public string $composeToEmail = '';

    public string $composeCc = '';

    public string $composeSubject = '';

    public string $composeBody = '';

    public ?int $composePropertyId = null;

    public ?int $composeLeaseId = null;

    public ?int $composeWorkOrderId = null;

    public ?int $composeTransactionId = null;

    public $composeAttachment = null;

    // 1-Click CRM Action Modals
    public bool $showTaskModal = false;

    public string $taskTitle = '';

    public string $taskPriority = 'normal';

    public ?string $taskDueAt = null;

    public ?int $taskAssignedTo = null;

    public string $taskNotes = '';

    public bool $showWorkOrderModal = false;

    public string $woTitle = '';

    public string $woCategory = 'general';

    public string $woPriority = 'normal';

    public ?int $woPropertyId = null;

    public ?int $woUnitId = null;

    public string $woDescription = '';

    public bool $showEsignModal = false;

    public ?int $esignContactId = null;

    public string $esignTitle = '';

    // Thread context linking state
    public ?int $linkContactId = null;

    public ?int $linkPropertyId = null;

    public ?int $linkUnitId = null;

    public ?int $linkLeaseId = null;

    public ?int $linkWorkOrderId = null;

    public ?int $linkTransactionId = null;

    // Gemini AI Assistant state
    public ?array $aiSummary = null;

    public ?string $aiInteractionId = null;

    public string $aiTone = 'professional';

    public string $aiInstructions = '';

    public string $composeAiInstructions = '';

    public string $composeAiTone = 'professional';

    public static function getNavigationBadge(): ?string
    {
        $unread = CrmMailThread::where('folder', CrmMailThread::FOLDER_INBOX)
            ->where('is_read', false)
            ->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public function mount(): void
    {
        if ($this->composeAccountId === null) {
            $this->composeAccountId = app(MailboxService::class)->resolveDefaultAccount()?->id;
        }

        if ($this->selectedThreadId) {
            $this->selectThread($this->selectedThreadId);
        } else {
            $first = $this->threads->first();
            if ($first) {
                $this->selectThread($first->id);
            }
        }
    }

    public function setFolder(string $folder): void
    {
        $this->folder = $folder;
        $first = $this->threads->first();
        if ($first) {
            $this->selectThread($first->id);
        } else {
            $this->selectedThreadId = null;
        }
    }

    public function setRoleFilter(string $role): void
    {
        $this->roleFilter = $role;
    }

    public function setTriageFilter(string $triage): void
    {
        $this->triageFilter = in_array($triage, ['all', 'unread', 'unlinked'], true) ? $triage : 'all';
    }

    public function setReplyMode(string $mode): void
    {
        $this->replyMode = in_array($mode, ['reply', 'note'], true) ? $mode : 'reply';
    }

    public function selectThread(int $threadId): void
    {
        $this->selectedThreadId = $threadId;
        $this->replyMode = 'reply';
        $this->replyCc = '';
        $this->showReplyCc = false;
        $this->aiSummary = null;
        $this->aiInteractionId = null;
        $this->aiInstructions = '';

        $thread = CrmMailThread::find($threadId);
        if ($thread) {
            if (! $thread->is_read) {
                $thread->update(['is_read' => true]);
                $thread->messages()->where('is_read', false)->update(['is_read' => true]);
            }
            $this->syncLinkPropertiesFromThread($thread);
        }
    }

    protected function syncLinkPropertiesFromThread(CrmMailThread $thread): void
    {
        $this->linkContactId = $thread->contact_id;
        $this->linkPropertyId = $thread->property_id;
        $this->linkUnitId = $thread->unit_id;
        $this->linkLeaseId = $thread->lease_id;
        $this->linkWorkOrderId = $thread->work_order_id;
        $this->linkTransactionId = $thread->transaction_id;
    }

    public function markUnread(int $threadId): void
    {
        $thread = CrmMailThread::find($threadId);
        if ($thread) {
            $thread->update(['is_read' => false]);
            Notification::make()->title('Marked as unread')->info()->send();
        }
    }

    public function toggleStar(int $threadId): void
    {
        $thread = CrmMailThread::find($threadId);
        if ($thread) {
            $thread->update(['is_starred' => ! $thread->is_starred]);
        }
    }

    public function moveToFolder(int $threadId, string $folder): void
    {
        $thread = CrmMailThread::find($threadId);
        if ($thread) {
            $thread->update(['folder' => $folder]);
            Notification::make()->title('Moved to ' . ucfirst($folder))->success()->send();
            if ($this->selectedThreadId === $threadId) {
                $next = $this->threads->first();
                if ($next) {
                    $this->selectThread($next->id);
                } else {
                    $this->selectedThreadId = null;
                }
            }
        }
    }

    public function insertClauseIntoReply(string $body): void
    {
        if (trim($body) === '') {
            return;
        }
        $this->replyBody = trim($this->replyBody) !== ''
            ? $this->replyBody . "\n\n" . $body
            : $body;
    }

    public function summarizeSelectedThread(MailboxAiAssistantService $ai): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        try {
            $result = $ai->summarizeThread($thread, $this->threadContextSummary ?? []);
            $this->aiSummary = $result;
            $this->aiInteractionId = $result['interaction_id'] ?? null;

            Notification::make()
                ->title('Gemini Thread Summary Ready')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gemini AI unavailable')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }

    public function dismissAiSummary(): void
    {
        $this->aiSummary = null;
    }

    public function runAiRecommendedAction(MailboxAiAssistantService $ai): void
    {
        $action = $this->aiSummary['recommended_next_action'] ?? 'reply';
        match ($action) {
            'create_task' => $this->openTaskModal(),
            'create_work_order' => $this->openWorkOrderModal(),
            'send_esign' => $this->openEsignModal(),
            default => $this->draftReplyWithAi($ai),
        };
    }

    public function draftReplyWithAi(MailboxAiAssistantService $ai): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        try {
            $result = $ai->draftReply(
                thread: $thread,
                tone: $this->aiTone,
                customInstructions: $this->aiInstructions,
                contextSummary: $this->threadContextSummary ?? [],
                mode: $this->replyMode,
                previousInteractionId: $this->aiInteractionId,
            );

            $this->replyBody = $result['draft_body'];
            $this->aiInteractionId = $result['interaction_id'] ?? $this->aiInteractionId;

            Notification::make()
                ->title($this->replyMode === 'note' ? 'AI internal note drafted for review' : 'AI reply drafted — review before sending')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gemini AI unavailable')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }

    public function draftComposeWithAi(MailboxAiAssistantService $ai): void
    {
        if (trim($this->composeAiInstructions) === '' && trim($this->composeSubject) === '') {
            Notification::make()
                ->title('Enter a short topic or instruction for Gemini first')
                ->warning()
                ->send();

            return;
        }

        $contact = $this->composeContactId ? CrmContact::find($this->composeContactId) : null;
        $lease = $this->composeLeaseId ? Lease::find($this->composeLeaseId) : null;
        $workOrder = $this->composeWorkOrderId ? WorkOrder::find($this->composeWorkOrderId) : null;

        try {
            $result = $ai->draftNewEmail(
                recipientRole: ucfirst((string) ($contact?->contact_type ?: 'Client')),
                recipientName: (string) ($contact?->full_name ?: $this->composeToEmail),
                subject: $this->composeSubject,
                instructions: trim($this->composeAiInstructions) !== '' ? $this->composeAiInstructions : $this->composeSubject,
                tone: $this->composeAiTone,
                linkedContext: [
                    'lease_number' => $lease?->lease_number,
                    'work_order' => $workOrder ? "{$workOrder->ticket_number} ({$workOrder->title})" : null,
                ],
            );

            if (trim($this->composeSubject) === '' && filled($result['subject'])) {
                $this->composeSubject = $result['subject'];
            }
            $this->composeBody = $result['body'];

            Notification::make()
                ->title('AI email draft generated — review before sending')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gemini AI unavailable')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }

    public function sendReply(MailboxService $mailbox): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        if ($this->replyMode === 'note') {
            $this->validate([
                'replyBody' => 'required|string|max:10000',
            ]);

            $mailbox->addInternalNote($thread, $this->replyBody, auth()->user());
            $this->reset(['replyBody', 'replyAttachment']);
            Notification::make()->title('Internal staff note saved (hidden from Portal)')->success()->send();

            return;
        }

        $this->validate([
            'replyBody' => 'required|string|max:10000',
            'replyCc' => 'nullable|string|max:500',
            'replyAttachment' => 'nullable|file|max:8192',
        ]);

        $attachments = [];
        if ($this->replyAttachment) {
            $path = Storage::disk('local')->putFile('crm-vault/mailbox', $this->replyAttachment);
            $attachments[] = [
                'disk' => 'local',
                'path' => $path,
                'name' => $this->replyAttachment->getClientOriginalName(),
                'mime' => $this->replyAttachment->getMimeType(),
            ];
        }

        $mailbox->sendEmail([
            'thread_id' => $thread->id,
            'mail_account_id' => $thread->mail_account_id ?: $this->composeAccountId,
            'to_email' => $thread->participant_email,
            'to_name' => $thread->participant_name,
            'cc_emails' => $this->replyCc,
            'subject' => str_starts_with(strtolower($thread->subject), 're:') ? $thread->subject : "Re: {$thread->subject}",
            'body_text' => $this->replyBody,
            'contact_id' => $thread->contact_id,
            'property_id' => $thread->property_id,
            'unit_id' => $thread->unit_id,
            'lease_id' => $thread->lease_id,
            'work_order_id' => $thread->work_order_id,
            'transaction_id' => $thread->transaction_id,
            'attachments' => $attachments,
        ], auth()->user());

        $this->reset(['replyBody', 'replyCc', 'showReplyCc', 'replyAttachment']);
        Notification::make()->title('Reply sent & synced across platform')->success()->send();
    }

    public function saveAttachmentToVault(int $messageId, int $index, MailboxService $mailbox): void
    {
        $message = CrmMailMessage::with('thread')->find($messageId);
        if (! $message) {
            return;
        }

        $doc = $mailbox->saveAttachmentToVault($message, $index, auth()->user());
        Notification::make()
            ->title("Saved \"{$doc->original_name}\" to Private Document Vault")
            ->success()
            ->send();
    }

    public function openTaskModal(): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        $this->taskTitle = "Follow up: {$thread->subject}";
        $this->taskPriority = 'normal';
        $this->taskDueAt = now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i');
        $this->taskAssignedTo = auth()->id();
        $this->taskNotes = (string) ($thread->snippet ?? '');
        $this->showTaskModal = true;
    }

    public function createTaskFromThread(CrmAuditService $audit): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        $this->validate([
            'taskTitle' => 'required|string|max:200',
            'taskPriority' => 'required|in:low,normal,high,urgent',
            'taskDueAt' => 'nullable|date',
            'taskAssignedTo' => 'nullable|exists:users,id',
            'taskNotes' => 'nullable|string|max:3000',
        ]);

        [$taskableType, $taskableId] = $this->resolveThreadTarget($thread);

        $task = CrmTask::create([
            'title' => $this->taskTitle,
            'taskable_type' => $taskableType ?? CrmMailThread::class,
            'taskable_id' => $taskableId ?? $thread->id,
            'assigned_to' => $this->taskAssignedTo ?: auth()->id(),
            'created_by' => auth()->id(),
            'priority' => $this->taskPriority,
            'status' => 'open',
            'due_at' => $this->taskDueAt ? Carbon::parse($this->taskDueAt) : null,
            'description' => $this->taskNotes,
        ]);

        CrmActivity::create([
            'subject_type' => $taskableType,
            'subject_id' => $taskableId,
            'contact_id' => $thread->contact_id,
            'user_id' => auth()->id(),
            'activity_type' => 'task',
            'summary' => "Task created from Mailbox: {$task->title}",
            'occurred_at' => now(),
            'metadata' => ['task_id' => $task->id, 'mail_thread_id' => $thread->id],
        ]);

        $audit->log(auth()->user(), $task, 'task_created_from_mailbox', [], [
            'mail_thread_id' => $thread->id,
            'title' => $task->title,
        ]);

        $this->showTaskModal = false;
        Notification::make()->title("Task \"{$task->title}\" created")->success()->send();
    }

    public function openWorkOrderModal(): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        $latestMsg = $thread->messages
            ->where('channel', '!=', CrmMailThread::CHANNEL_INTERNAL_NOTE)
            ->last();

        $this->woTitle = Str::limit($thread->subject, 160, '');
        $this->woCategory = 'general';
        $this->woPriority = 'normal';
        $this->woPropertyId = $thread->property_id ?? $thread->lease?->property_id;
        $this->woUnitId = $thread->unit_id ?? $thread->lease?->unit_id;
        $this->woDescription = trim((string) ($latestMsg?->body_text ?? $thread->snippet ?? $thread->subject));
        $this->showWorkOrderModal = true;
    }

    public function createWorkOrderFromThread(CrmAuditService $audit): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        $this->validate([
            'woTitle' => 'required|string|max:200',
            'woCategory' => 'required|string|max:50',
            'woPriority' => 'required|in:low,normal,high,emergency',
            'woPropertyId' => 'required|exists:properties,id',
            'woUnitId' => 'nullable|exists:crm_units,id',
            'woDescription' => 'required|string|max:5000',
        ]);

        $wo = WorkOrder::create([
            'ticket_number' => 'WO-' . now()->format('Ym') . '-' . strtoupper(Str::random(4)),
            'property_id' => $this->woPropertyId,
            'unit_id' => $this->woUnitId,
            'lease_id' => $thread->lease_id,
            'requested_by_contact_id' => $thread->contact_id,
            'assigned_to' => auth()->id(),
            'title' => $this->woTitle,
            'category' => $this->woCategory,
            'priority' => $this->woPriority,
            'status' => WorkOrder::STATUS_NEW,
            'description' => $this->woDescription,
        ]);

        $thread->update([
            'property_id' => $this->woPropertyId,
            'unit_id' => $this->woUnitId ?? $thread->unit_id,
            'work_order_id' => $wo->id,
        ]);
        $this->syncLinkPropertiesFromThread($thread->fresh());

        CrmActivity::create([
            'subject_type' => WorkOrder::class,
            'subject_id' => $wo->id,
            'contact_id' => $thread->contact_id,
            'user_id' => auth()->id(),
            'activity_type' => 'system',
            'summary' => "Work Order {$wo->ticket_number} created from Mailbox",
            'occurred_at' => now(),
            'metadata' => ['mail_thread_id' => $thread->id],
        ]);

        $audit->log(auth()->user(), $wo, 'work_order_created_from_mailbox', [], [
            'mail_thread_id' => $thread->id,
            'ticket_number' => $wo->ticket_number,
        ]);

        $this->showWorkOrderModal = false;
        Notification::make()->title("Work Order {$wo->ticket_number} created & linked")->success()->send();
    }

    public function openEsignModal(): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        $this->esignContactId = $thread->contact_id;
        $this->esignTitle = "Agreement: {$thread->subject}";
        $this->showEsignModal = true;
    }

    public function sendEsignFromThread(ESignatureService $esign): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        $this->validate([
            'esignContactId' => 'required|exists:crm_contacts,id',
            'esignTitle' => 'required|string|max:200',
        ]);

        $recipient = CrmContact::findOrFail($this->esignContactId);
        $signable = $thread->lease ?? $thread->transaction ?? $recipient;

        $envelope = $esign->sendEnvelope(
            $signable,
            $recipient,
            $this->esignTitle,
            null,
            auth()->user()
        );

        $this->showEsignModal = false;
        Notification::make()
            ->title("E-Sign Envelope {$envelope->envelope_number} sent to {$recipient->full_name}")
            ->success()
            ->send();
    }

    public function openCompose(?int $contactId = null): void
    {
        $this->reset([
            'composeToEmail',
            'composeCc',
            'composeSubject',
            'composeBody',
            'composeLeaseId',
            'composeWorkOrderId',
            'composeTransactionId',
            'composePropertyId',
            'composeAttachment',
            'composeAiInstructions',
        ]);
        $this->composeAiTone = 'professional';
        $this->composeAccountId = app(MailboxService::class)->resolveDefaultAccount()?->id;
        if ($contactId) {
            $this->composeContactId = $contactId;
            $this->updatedComposeContactId($contactId);
        }
        $this->showComposeModal = true;
    }

    public function updatedComposeContactId($value): void
    {
        if (! $value) {
            return;
        }
        $contact = CrmContact::find($value);
        if ($contact && filled($contact->email)) {
            $this->composeToEmail = $contact->email;
        }
    }

    public function insertClauseIntoCompose(string $body): void
    {
        if ($body === '') {
            return;
        }
        $this->composeBody = trim($this->composeBody) !== ''
            ? $this->composeBody . "\n\n" . $body
            : $body;
    }

    public function sendNewEmail(MailboxService $mailbox): void
    {
        $this->validate([
            'composeToEmail' => 'required|email|max:255',
            'composeCc' => 'nullable|string|max:500',
            'composeSubject' => 'required|string|max:255',
            'composeBody' => 'required|string|max:15000',
            'composeAttachment' => 'nullable|file|max:8192',
        ]);

        $attachments = [];
        if ($this->composeAttachment) {
            $path = Storage::disk('local')->putFile('crm-vault/mailbox', $this->composeAttachment);
            $attachments[] = [
                'disk' => 'local',
                'path' => $path,
                'name' => $this->composeAttachment->getClientOriginalName(),
                'mime' => $this->composeAttachment->getMimeType(),
            ];
        }

        $msg = $mailbox->sendEmail([
            'mail_account_id' => $this->composeAccountId,
            'contact_id' => $this->composeContactId,
            'to_email' => $this->composeToEmail,
            'cc_emails' => $this->composeCc,
            'subject' => $this->composeSubject,
            'body_text' => $this->composeBody,
            'property_id' => $this->composePropertyId,
            'lease_id' => $this->composeLeaseId,
            'work_order_id' => $this->composeWorkOrderId,
            'transaction_id' => $this->composeTransactionId,
            'attachments' => $attachments,
        ], auth()->user());

        $this->showComposeModal = false;
        $this->folder = CrmMailThread::FOLDER_SENT;
        $this->selectThread($msg->thread_id);

        Notification::make()->title("Email sent to {$this->composeToEmail}")->success()->send();
    }

    public function saveThreadLinks(): void
    {
        $thread = $this->selectedThread;
        if (! $thread) {
            return;
        }

        $thread->update([
            'contact_id' => $this->linkContactId,
            'property_id' => $this->linkPropertyId,
            'unit_id' => $this->linkUnitId,
            'lease_id' => $this->linkLeaseId,
            'work_order_id' => $this->linkWorkOrderId,
            'transaction_id' => $this->linkTransactionId,
        ]);

        Notification::make()->title('Conversation sync links updated')->success()->send();
    }

    public function syncAllAccounts(MailboxService $mailbox): void
    {
        $accounts = CrmMailAccount::where('is_active', true)->where('sync_enabled', true)->get();
        $synced = 0;
        $errors = [];

        foreach ($accounts as $account) {
            $res = $mailbox->syncAccount($account);
            $synced += $res['synced'];
            if ($res['error']) {
                $errors[] = "{$account->email}: {$res['error']}";
            }
        }

        if (! empty($errors)) {
            Notification::make()
                ->title("Synced {$synced} email(s) with notices")
                ->body(implode(' | ', $errors))
                ->warning()
                ->send();
        } else {
            Notification::make()
                ->title("Mailbox synced ({$synced} new email(s))")
                ->success()
                ->send();
        }
    }

    public function getThreadsProperty()
    {
        $allowedFolders = [
            CrmMailThread::FOLDER_INBOX,
            CrmMailThread::FOLDER_SENT,
            CrmMailThread::FOLDER_ARCHIVED,
            CrmMailThread::FOLDER_TRASH,
            'starred',
            'portal',
        ];
        $folder = in_array($this->folder, $allowedFolders, true) ? $this->folder : CrmMailThread::FOLDER_INBOX;
        $allowedRoles = array_merge(['all'], array_keys(CrmContact::contactTypes()));
        $roleFilter = in_array($this->roleFilter, $allowedRoles, true) ? $this->roleFilter : 'all';
        $searchTerm = SqlSafe::stringInput($this->search, 120);

        return CrmMailThread::query()
            ->with(['contact', 'property', 'unit', 'lease', 'workOrder', 'transaction', 'account'])
            ->when($folder === 'starred', fn ($q) => $q->where('is_starred', true))
            ->when($folder === 'portal', fn ($q) => $q->where('channel', CrmMailThread::CHANNEL_PORTAL)->where('folder', '!=', CrmMailThread::FOLDER_TRASH))
            ->when(! in_array($folder, ['starred', 'portal'], true), fn ($q) => $q->where('folder', $folder))
            ->when($this->accountFilter !== 'all', fn ($q) => $q->where('mail_account_id', (int) $this->accountFilter))
            ->when($roleFilter !== 'all', function ($q) use ($roleFilter): void {
                $q->whereHas('contact', fn ($cq) => $cq->where('contact_type', $roleFilter));
            })
            ->when($this->triageFilter === 'unread', fn ($q) => $q->where('is_read', false))
            ->when($this->triageFilter === 'unlinked', fn ($q) => $q->whereNull('contact_id'))
            ->when($searchTerm !== null, function ($q) use ($searchTerm): void {
                SqlSafe::whereLike($q, ['subject', 'snippet', 'participant_email', 'participant_name'], $searchTerm);
            })
            ->orderByDesc('last_message_at')
            ->limit(80)
            ->get();
    }

    public function getSelectedThreadProperty(): ?CrmMailThread
    {
        if (! $this->selectedThreadId) {
            return null;
        }

        return CrmMailThread::with([
            'messages.user',
            'messages.contact',
            'contact',
            'property',
            'unit',
            'lease',
            'workOrder',
            'application',
            'transaction',
            'account',
        ])->find($this->selectedThreadId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getThreadContextSummaryProperty(): ?array
    {
        $thread = $this->selectedThread;
        if (! $thread || ! $thread->contact) {
            return null;
        }

        $contact = $thread->contact;
        $activeLease = $thread->lease
            ?? $contact->leases()->where('status', Lease::STATUS_ACTIVE)->latest('start_date')->first();

        $balanceDue = (float) CrmInvoice::where('contact_id', $contact->id)
            ->where('direction', CrmInvoice::DIRECTION_RECEIVABLE)
            ->whereIn('status', [CrmInvoice::STATUS_OPEN, CrmInvoice::STATUS_PARTIAL, CrmInvoice::STATUS_OVERDUE])
            ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as balance')
            ->value('balance');

        $openWorkOrders = WorkOrder::where(function ($q) use ($contact, $activeLease): void {
            $q->where('requested_by_contact_id', $contact->id)
                ->orWhere('vendor_contact_id', $contact->id);
            if ($activeLease) {
                $q->orWhere('lease_id', $activeLease->id);
            }
        })
            ->whereNotIn('status', [WorkOrder::STATUS_COMPLETED, WorkOrder::STATUS_CANCELLED])
            ->count();

        return [
            'contact_type' => ucfirst((string) $contact->contact_type),
            'phone' => $contact->phone,
            'lease_number' => $activeLease?->lease_number,
            'monthly_rent' => $activeLease ? (float) $activeLease->monthly_rent : null,
            'balance_due' => $balanceDue,
            'open_work_orders' => $openWorkOrders,
        ];
    }

    public function getAccountsProperty()
    {
        return CrmMailAccount::orderByDesc('is_default')->orderBy('name')->get();
    }

    public function getFolderCountsProperty(): array
    {
        return [
            'inbox_unread' => CrmMailThread::where('folder', CrmMailThread::FOLDER_INBOX)->where('is_read', false)->count(),
            'inbox' => CrmMailThread::where('folder', CrmMailThread::FOLDER_INBOX)->count(),
            'portal' => CrmMailThread::where('channel', CrmMailThread::CHANNEL_PORTAL)->where('folder', '!=', CrmMailThread::FOLDER_TRASH)->count(),
            'sent' => CrmMailThread::where('folder', CrmMailThread::FOLDER_SENT)->count(),
            'starred' => CrmMailThread::where('is_starred', true)->count(),
            'archived' => CrmMailThread::where('folder', CrmMailThread::FOLDER_ARCHIVED)->count(),
            'trash' => CrmMailThread::where('folder', CrmMailThread::FOLDER_TRASH)->count(),
        ];
    }

    public function getContactsListProperty()
    {
        return CrmContact::orderBy('first_name')->get();
    }

    public function getPropertiesListProperty()
    {
        return Property::orderBy('title')->get(['id', 'title']);
    }

    public function getUnitsListProperty()
    {
        return CrmUnit::with('property:id,title')->orderBy('unit_number')->get();
    }

    public function getLeasesListProperty()
    {
        return Lease::orderByDesc('id')->get(['id', 'lease_number']);
    }

    public function getWorkOrdersListProperty()
    {
        return WorkOrder::orderByDesc('id')->get(['id', 'ticket_number', 'title']);
    }

    public function getTransactionsListProperty()
    {
        return CrmTransaction::orderByDesc('id')->get(['id', 'file_number', 'title']);
    }

    public function getClausesListProperty()
    {
        return CrmClause::where('is_active', true)->orderBy('title')->get(['id', 'title', 'body']);
    }

    public function getStaffListProperty()
    {
        return User::whereIn('role', User::STAFF_ROLES)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return array<string, string>
     */
    public function getAiTonesProperty(): array
    {
        return MailboxAiAssistantService::tones();
    }

    /**
     * @return array{0: ?string, 1: ?int}
     */
    protected function resolveThreadTarget(CrmMailThread $thread): array
    {
        if ($thread->work_order_id) {
            return [WorkOrder::class, $thread->work_order_id];
        }
        if ($thread->transaction_id) {
            return [CrmTransaction::class, $thread->transaction_id];
        }
        if ($thread->lease_id) {
            return [Lease::class, $thread->lease_id];
        }
        if ($thread->property_id) {
            return [Property::class, $thread->property_id];
        }
        if ($thread->contact_id) {
            return [CrmContact::class, $thread->contact_id];
        }

        return [null, null];
    }
}
