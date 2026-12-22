<?php

namespace App\Crm\Esign\Notifications;

use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Models\CrmEsignRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EsignRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CrmEsignEnvelope $envelope,
        public ?CrmEsignRecipient $recipient = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $token = $this->recipient?->signing_token ?? $this->envelope->signing_token;
        $name = $this->recipient?->name ?? $this->envelope->recipient_name;
        $signingUrl = route('esign.sign.show', $token);

        $subject = filled($this->envelope->email_subject)
            ? $this->envelope->email_subject
            : "Signature Requested: {$this->envelope->title} ({$this->envelope->envelope_number})";

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$name},");

        if (filled($this->envelope->email_message)) {
            foreach (preg_split('/\r\n|\r|\n/', trim((string) $this->envelope->email_message)) as $line) {
                if (trim($line) !== '') {
                    $mail->line(trim($line));
                }
            }
        } else {
            $mail->line("Housing365 has sent you a document to review and sign electronically: {$this->envelope->title}.");
        }

        return $mail
            ->line("Envelope Reference: {$this->envelope->envelope_number}")
            ->action('Review & Sign Document', $signingUrl)
            ->line('No account or third-party subscription is required—just open the secure link above to sign.');
    }
}
