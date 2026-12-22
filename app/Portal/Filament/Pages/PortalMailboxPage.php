<?php

namespace App\Portal\Filament\Pages;

use App\Crm\Mailbox\Models\CrmMailThread;
use App\Website\Services\PropertyContentAiService;
use App\Crm\Mailbox\Services\MailboxService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class PortalMailboxPage extends Page
{
    protected string $view = 'filament.portal.pages.portal-mailbox';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Messages';

    protected static ?string $title = 'Messages & Communications';

    protected static ?string $slug = 'messages';

    protected static ?int $navigationSort = 6;

    public ?int $selectedThreadId = null;

    public string $replyBody = '';

    public string $newSubject = '';

    public string $newBody = '';

    public bool $showNewModal = false;

    public string $portalAiQuestion = '';

    public string $portalAiAnswer = '';

    public ?string $portalAiInteractionId = null;

    public function mount(): void
    {
        $first = $this->threads->first();
        if ($first) {
            $this->selectedThreadId = $first->id;
        }
    }

    public function selectThread(int $threadId): void
    {
        $exists = $this->threads->contains('id', $threadId);
        if ($exists) {
            $this->selectedThreadId = $threadId;
        }
    }

    public function sendReply(MailboxService $mailbox): void
    {
        $thread = $this->selectedThread;
        $user = auth()->user();
        if (! $thread || ! $user) {
            return;
        }

        $this->validate(['replyBody' => 'required|string|max:5000']);

        $mailbox->sendPortalMessage($user, [
            'thread_id' => $thread->id,
            'subject' => $thread->subject,
            'body_text' => $this->replyBody,
            'property_id' => $thread->property_id,
            'lease_id' => $thread->lease_id,
            'work_order_id' => $thread->work_order_id,
        ]);

        $this->reset('replyBody');
        Notification::make()->title('Message sent to Housing365 management')->success()->send();
    }

    public function createMessage(MailboxService $mailbox): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $this->validate([
            'newSubject' => 'required|string|max:200',
            'newBody' => 'required|string|max:5000',
        ]);

        $msg = $mailbox->sendPortalMessage($user, [
            'subject' => $this->newSubject,
            'body_text' => $this->newBody,
        ]);

        $this->showNewModal = false;
        $this->reset(['newSubject', 'newBody']);
        $this->selectedThreadId = $msg->thread_id;

        Notification::make()->title('Message sent & synced to CRM Mailbox')->success()->send();
    }

    public function askPortalAi(PropertyContentAiService $ai): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $this->validate([
            'portalAiQuestion' => 'required|string|min:3|max:400',
        ]);

        try {
            $res = $ai->answerPortalInquiry(
                user: $user,
                question: trim($this->portalAiQuestion),
                previousInteractionId: $this->portalAiInteractionId,
            );

            $this->portalAiAnswer = $res['answer'];
            $this->portalAiInteractionId = $res['interaction_id'] ?? $this->portalAiInteractionId;
        } catch (\Throwable $e) {
            Notification::make()
                ->title('AI Concierge unavailable')
                ->body('Please use "+ Message Management" to reach our team directly.')
                ->warning()
                ->send();
        }
    }

    public function getThreadsProperty()
    {
        $user = auth()->user();
        $contact = $user?->contact;

        if (! $user) {
            return collect();
        }

        if ($user->isBrokerOrAdmin()) {
            return CrmMailThread::where('folder', '!=', CrmMailThread::FOLDER_TRASH)
                ->orderByDesc('last_message_at')
                ->limit(40)
                ->get();
        }

        if (! $contact) {
            return collect();
        }

        return CrmMailThread::query()
            ->where('folder', '!=', CrmMailThread::FOLDER_TRASH)
            ->where(function ($q) use ($user, $contact): void {
                $q->where('contact_id', $contact->id);
                if ($user->isOwner()) {
                    $propIds = $contact->ownedProperties()->pluck('properties.id');
                    if ($propIds->isNotEmpty()) {
                        $q->orWhereIn('property_id', $propIds);
                    }
                } else {
                    $leaseIds = $contact->leases()->pluck('leases.id');
                    if ($leaseIds->isNotEmpty()) {
                        $q->orWhereIn('lease_id', $leaseIds);
                    }
                }
            })
            ->orderByDesc('last_message_at')
            ->limit(40)
            ->get();
    }

    public function getSelectedThreadProperty(): ?CrmMailThread
    {
        if (! $this->selectedThreadId) {
            return null;
        }

        return $this->threads->firstWhere('id', $this->selectedThreadId)
            ? CrmMailThread::with([
                'messages' => fn ($q) => $q->where('channel', '!=', CrmMailThread::CHANNEL_INTERNAL_NOTE)->with(['user', 'contact']),
                'property',
                'lease',
                'workOrder',
            ])->find($this->selectedThreadId)
            : null;
    }
}
