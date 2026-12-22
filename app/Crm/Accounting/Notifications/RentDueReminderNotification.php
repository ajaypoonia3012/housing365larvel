<?php

namespace App\Crm\Accounting\Notifications;

use App\Crm\Accounting\Models\CrmInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RentDueReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CrmInvoice $invoice,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $balance = number_format($this->invoice->balance_due, 2);

        return (new MailMessage)
            ->subject("Rent Invoice Reminder: {$this->invoice->invoice_number} (\${$balance} Due)")
            ->greeting("Hello {$this->invoice->contact?->full_name},")
            ->line("This is a friendly reminder regarding invoice {$this->invoice->invoice_number}: {$this->invoice->description}.")
            ->line("Amount Due: \${$balance} | Due Date: {$this->invoice->due_date->format('M d, Y')}")
            ->action('View & Pay in Portal', url('/portal/portal-invoices'));
    }
}
