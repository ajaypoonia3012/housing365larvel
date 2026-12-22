<?php

namespace App\Crm\Contacts\Notifications;

use App\Crm\Contacts\Models\CrmContact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PortalInviteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CrmContact $contact,
        public string $inviteUrl,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $roleLabel = $this->contact->contact_type === CrmContact::TYPE_OWNER ? 'Property Owner' : 'Resident / Tenant';

        return (new MailMessage)
            ->subject("You're Invited to the Housing365 {$roleLabel} Portal")
            ->greeting("Hello {$this->contact->full_name},")
            ->line("Housing365 has set up your {$roleLabel} Portal account so you can access your leases, documents, statements, and maintenance requests online.")
            ->action('Activate Portal Access', $this->inviteUrl)
            ->line('This invitation link expires in 7 days.');
    }
}
