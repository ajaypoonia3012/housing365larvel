<?php

namespace App\Crm\Transactions\Notifications;

use App\Crm\Transactions\Models\TransactionChecklistItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ComplianceRevisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public TransactionChecklistItem $item,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $tx = $this->item->transaction;

        return (new MailMessage)
            ->subject("Compliance Revision Required: {$tx->file_number} ({$this->item->title})")
            ->greeting("Hello {$notifiable->name},")
            ->line("Managing Broker requested a revision on checklist item \"{$this->item->title}\" for transaction {$tx->file_number} ({$tx->title}).")
            ->line("Broker Comment: {$this->item->review_comment}")
            ->action('Open Transaction File', url("/crm/crm-transactions/{$tx->id}/edit"));
    }
}
