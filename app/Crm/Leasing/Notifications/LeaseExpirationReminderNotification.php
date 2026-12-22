<?php

namespace App\Crm\Leasing\Notifications;

use App\Crm\Leasing\Models\Lease;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaseExpirationReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Lease $lease,
        public int $daysRemaining,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Lease Renewal Notice: {$this->lease->lease_number} expires in {$this->daysRemaining} days")
            ->greeting('Lease Renewal Reminder')
            ->line("Lease {$this->lease->lease_number} for {$this->lease->property?->title} is scheduled to end on {$this->lease->end_date?->format('M d, Y')}.")
            ->action('Review Lease in Portal', url('/portal/portal-leases'));
    }
}
