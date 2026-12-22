<?php

namespace App\Crm\Esign\Services;

use App\Crm\Leasing\Services\LeaseLifecycleService;
use App\Crm\Mailbox\Services\MailboxService;
use App\Crm\Transactions\Services\TransactionComplianceService;
use App\Core\Audit\CrmAuditService;
use App\Crm\Esign\Jobs\GenerateEsignCertificateJob;
use App\Crm\Models\CrmActivity;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Models\CrmEsignField;
use App\Crm\Esign\Models\CrmEsignRecipient;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Core\Models\User;
use App\Crm\Esign\Notifications\EsignRequestNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ESignatureService
{
    public function __construct(
        protected CrmAuditService $audit,
        protected TransactionComplianceService $compliance,
        protected LeaseLifecycleService $leaseLifecycle,
        protected EsignCertificatePdfService $certificatePdf,
    ) {}

    public function activeDriver(): string
    {
        return (string) config('services.esign.driver', 'native');
    }

    public function sendEnvelope(
        Model $signable,
        CrmContact $recipient,
        string $title,
        ?TransactionChecklistItem $checklistItem = null,
        ?User $actor = null,
        ?CrmDocument $sourceDocument = null
    ): CrmEsignEnvelope {
        if (blank($recipient->email)) {
            throw new InvalidArgumentException('Recipient contact must have an email address to send an e-signature envelope.');
        }

        $driver = $this->activeDriver();
        $signingToken = Str::random(64);
        $envelopeNumber = 'ENV-' . now()->format('Ym') . '-' . strtoupper(Str::random(5));

        $envelope = CrmEsignEnvelope::create([
            'envelope_number' => $envelopeNumber,
            'signable_type' => $signable->getMorphClass(),
            'signable_id' => $signable->getKey(),
            'checklist_item_id' => $checklistItem?->id,
            'source_document_id' => $sourceDocument?->id,
            'recipient_contact_id' => $recipient->id,
            'created_by' => $actor?->id ?? auth()->id(),
            'provider' => $driver,
            'external_envelope_id' => 'h365_' . $envelopeNumber,
            'signing_token' => $signingToken,
            'title' => $title,
            'recipient_name' => $recipient->full_name,
            'recipient_email' => $recipient->email,
            'status' => CrmEsignEnvelope::STATUS_SENT,
            'sent_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $this->lockEnvelopeSnapshot($envelope);

        $rec = CrmEsignRecipient::create([
            'envelope_id' => $envelope->id,
            'contact_id' => $recipient->id,
            'role_label' => ucfirst((string) ($recipient->contact_type ?? 'Signer')),
            'name' => $recipient->full_name,
            'email' => $recipient->email,
            'signing_order' => 1,
            'color' => '#00AEEF',
            'signing_token' => $signingToken,
            'status' => 'sent',
            'sent_at' => now(),
            'expires_at' => $envelope->expires_at,
        ]);

        Notification::route('mail', $recipient->email)
            ->notify(new EsignRequestNotification($envelope, $rec));

        $signableKey = $signable instanceof Lease ? 'lease_id' : ($signable instanceof CrmTransaction ? 'transaction_id' : null);
        app(MailboxService::class)->logSystemEmail(
            $recipient->email,
            $recipient->full_name,
            $envelope->email_subject ?: "Signature Requested: {$envelope->title}",
            $envelope->email_message ?: "Please review and sign {$envelope->title} ({$envelope->envelope_number}).",
            array_filter([
                'contact_id' => $recipient->id,
                $signableKey => $signable?->getKey(),
            ]),
            $actor
        );

        $this->audit->log($actor, $envelope, 'esign_envelope_sent', [], [
            'provider' => $driver,
            'recipient_email' => $recipient->email,
        ]);

        return $envelope;
    }

    public function lockEnvelopeSnapshot(CrmEsignEnvelope $envelope, bool $force = false): void
    {
        if (
            ! $force
            && filled($envelope->locked_snapshot_path)
            && filled($envelope->source_document_hash)
            && Storage::disk('local')->exists($envelope->locked_snapshot_path)
        ) {
            return;
        }

        $envelope->loadMissing('sourceDocument');
        $bytes = null;
        $ext = 'json';

        if ($envelope->sourceDocument) {
            $disk = $envelope->sourceDocument->disk ?: 'local';
            $filePath = $envelope->sourceDocument->file_path;
            if ($filePath && Storage::disk($disk)->exists($filePath)) {
                $bytes = (string) Storage::disk($disk)->get($filePath);
                $ext = pathinfo($filePath, PATHINFO_EXTENSION) ?: 'pdf';
            }
        }

        if ($bytes === null && filled($envelope->rendered_html)) {
            $bytes = (string) $envelope->rendered_html;
            $ext = 'html';
        }

        if ($bytes === null) {
            $bytes = (string) json_encode([
                'envelope_number' => $envelope->envelope_number,
                'title' => $envelope->title,
                'created_at' => $envelope->created_at?->utc()->toIso8601String(),
            ], JSON_THROW_ON_ERROR);
            $ext = 'json';
        }

        $snapshotPath = "crm-vault/esign-snapshots/{$envelope->envelope_number}-snapshot.{$ext}";
        Storage::disk('local')->put($snapshotPath, $bytes);
        $sourceHash = hash('sha256', $bytes);

        $envelope->update([
            'locked_snapshot_path' => $snapshotPath,
            'source_document_hash' => $sourceHash,
            'expires_at' => $envelope->expires_at ?? now()->addDays(30),
        ]);
    }

    public function sendStudioEnvelope(CrmEsignEnvelope $envelope, ?User $actor = null): CrmEsignEnvelope
    {
        $recipients = $envelope->recipients()->orderBy('signing_order')->get();
        if ($recipients->isEmpty()) {
            throw new InvalidArgumentException('Add at least one recipient before sending this envelope.');
        }

        $this->lockEnvelopeSnapshot($envelope, force: true);
        $envelope->refresh();

        $targets = $envelope->signing_mode === 'sequential'
            ? $recipients->where('status', 'pending')->take(1)
            : $recipients->whereIn('status', ['pending', 'sent']);

        foreach ($targets as $recipient) {
            if (filled($recipient->email)) {
                Notification::route('mail', $recipient->email)
                    ->notify(new EsignRequestNotification($envelope, $recipient));

                $signableKey = $envelope->signable_type === Lease::class ? 'lease_id' : ($envelope->signable_type === CrmTransaction::class ? 'transaction_id' : null);
                app(MailboxService::class)->logSystemEmail(
                    $recipient->email,
                    $recipient->name,
                    $envelope->email_subject ?: "Signature Requested: {$envelope->title}",
                    $envelope->email_message ?: "Please review and sign {$envelope->title} ({$envelope->envelope_number}).",
                    array_filter([
                        'contact_id' => $recipient->contact_id,
                        $signableKey => $envelope->signable_id,
                    ]),
                    $actor
                );
            }
            $recipient->update([
                'status' => 'sent',
                'sent_at' => $recipient->sent_at ?? now(),
                'expires_at' => $recipient->expires_at ?? $envelope->expires_at ?? now()->addDays(30),
            ]);
        }

        $envelope->update([
            'status' => CrmEsignEnvelope::STATUS_SENT,
            'sent_at' => $envelope->sent_at ?? now(),
            'expires_at' => $envelope->expires_at ?? now()->addDays(30),
        ]);

        $this->audit->log($actor, $envelope, 'esign_studio_envelope_sent', [], [
            'signing_mode' => $envelope->signing_mode,
            'recipients_notified' => $targets->count(),
        ]);

        return $envelope->fresh(['recipients', 'fields']);
    }

    public function resendEnvelope(CrmEsignEnvelope $envelope, ?User $actor = null): void
    {
        $recipients = $envelope->recipients()->whereIn('status', ['pending', 'sent', 'viewed'])->get();
        if ($recipients->isEmpty()) {
            Notification::route('mail', $envelope->recipient_email)
                ->notify(new EsignRequestNotification($envelope));
        } else {
            foreach ($recipients as $recipient) {
                if (filled($recipient->email)) {
                    Notification::route('mail', $recipient->email)
                        ->notify(new EsignRequestNotification($envelope, $recipient));
                }
            }
        }

        $this->audit->log($actor, $envelope, 'esign_envelope_resent', [], [
            'recipient_email' => $envelope->recipient_email,
        ]);
    }

    public function recordViewed(
        CrmEsignEnvelope $envelope,
        ?string $ip = null,
        ?string $userAgent = null,
        ?CrmEsignRecipient $recipient = null
    ): void {
        if ($recipient && in_array($recipient->status, ['pending', 'sent'], true)) {
            $recipient->update([
                'status' => 'viewed',
                'viewed_at' => $recipient->viewed_at ?? now(),
            ]);
        }

        if ($envelope->status === CrmEsignEnvelope::STATUS_SENT) {
            $envelope->update([
                'status' => CrmEsignEnvelope::STATUS_VIEWED,
                'viewed_at' => $envelope->viewed_at ?? now(),
            ]);

            $this->audit->log(null, $envelope, 'esign_envelope_viewed', [], [
                'ip' => $ip,
                'user_agent' => $userAgent,
                'recipient_id' => $recipient?->id,
            ]);
        }
    }

    public function completeRecipientSigning(
        CrmEsignEnvelope $envelope,
        ?CrmEsignRecipient $recipient,
        ?string $signatureText = null,
        array $fieldValues = [],
        ?string $ip = null,
        ?string $userAgent = null,
        ?string $signatureDataUrl = null
    ): CrmEsignEnvelope {
        if (! $recipient) {
            return $this->completeEnvelope($envelope, $signatureText, $ip, $userAgent, $signatureDataUrl);
        }

        $result = Cache::lock("crm:esign-sign:{$envelope->id}", 15)->block(10, function () use (
            $envelope,
            $recipient,
            $signatureText,
            $fieldValues,
            $ip,
            $userAgent,
            $signatureDataUrl
        ): CrmEsignEnvelope {
            return DB::transaction(function () use ($envelope, $recipient, $signatureText, $fieldValues, $ip, $userAgent, $signatureDataUrl): CrmEsignEnvelope {
                $envelope = CrmEsignEnvelope::whereKey($envelope->id)->lockForUpdate()->firstOrFail();
                $recipient = CrmEsignRecipient::whereKey($recipient->id)
                    ->where('envelope_id', $envelope->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array($envelope->status, [CrmEsignEnvelope::STATUS_DECLINED, CrmEsignEnvelope::STATUS_VOIDED], true)) {
                    throw new AuthorizationException('This signature envelope is no longer active.');
                }

                if ($envelope->isExpired() || $recipient->isExpired()) {
                    throw new AuthorizationException('This signature request link has expired.');
                }

                if ($envelope->status === CrmEsignEnvelope::STATUS_COMPLETED || $recipient->status === 'completed') {
                    return $envelope->fresh(['recipients', 'fields']);
                }

                if ($envelope->signing_mode === 'sequential') {
                    $pendingBefore = $envelope->recipients()
                        ->where('signing_order', '<', $recipient->signing_order)
                        ->where('status', '!=', 'completed')
                        ->exists();
                    if ($pendingBefore) {
                        throw new AuthorizationException('Sequential signing requires previous signers to complete first.');
                    }
                }

                $now = now();
                $adoptedName = trim((string) ($signatureText ?: $recipient->name));
                $suffix = "r{$recipient->id}";
                $signatureImagePath = $this->storeDrawnSignature($envelope, $signatureDataUrl, $suffix);

                // Populate all fields assigned to this recipient (skip logo elements & locked prefilled text)
                $recipientFields = $envelope->fields()->where('recipient_id', $recipient->id)->get();
                foreach ($recipientFields as $field) {
                    if ($field->field_type === 'logo') {
                        continue;
                    }

                    if ($field->is_prefilled && filled($field->value)) {
                        $val = $field->value;
                    } elseif (array_key_exists($field->id, $fieldValues)) {
                        $val = $fieldValues[$field->id];
                    } else {
                        $val = match ($field->field_type) {
                            CrmEsignField::TYPE_DATE => $now->format('M d, Y'),
                            CrmEsignField::TYPE_INITIALS => $this->deriveInitials($adoptedName),
                            CrmEsignField::TYPE_CHECKBOX => 'checked',
                            CrmEsignField::TYPE_TEXT => $field->value ?? $adoptedName,
                            default => $adoptedName,
                        };
                    }

                    $field->update([
                        'value' => $val,
                        'filled_at' => $now,
                    ]);
                }

                $recipient->update([
                    'status' => 'completed',
                    'viewed_at' => $recipient->viewed_at ?? $now,
                    'signed_at' => $now,
                    'signature_text' => $adoptedName,
                    'signature_image_path' => $signatureImagePath,
                    'signed_ip' => $ip,
                    'signed_user_agent' => $userAgent,
                ]);

                $remaining = $envelope->recipients()->where('status', '!=', 'completed')->orderBy('signing_order')->get();
                if ($remaining->isNotEmpty()) {
                    if ($envelope->signing_mode === 'sequential') {
                        $next = $remaining->first();
                        if ($next && is_null($next->sent_at) && filled($next->email)) {
                            Notification::route('mail', $next->email)
                                ->notify(new EsignRequestNotification($envelope, $next));
                            $next->update([
                                'status' => 'sent',
                                'sent_at' => $now,
                                'expires_at' => $next->expires_at ?? $envelope->expires_at ?? $now->copy()->addDays(30),
                            ]);
                        }
                    }

                    $this->audit->log(null, $envelope, 'esign_recipient_signed', [], [
                        'recipient_id' => $recipient->id,
                        'remaining_signers' => $remaining->count(),
                    ]);

                    return $envelope->fresh(['recipients', 'fields']);
                }

                return $this->finalizeEnvelopeCompletion($envelope, $adoptedName, $signatureImagePath, $ip, $userAgent);
            });
        });

        if ($result->status === CrmEsignEnvelope::STATUS_COMPLETED && blank($result->certificate_document_id)) {
            GenerateEsignCertificateJob::dispatch($result->id);
            $result = $result->fresh(['certificateDocument', 'sourceDocument', 'recipients', 'fields']);
        }

        return $result;
    }

    public function completeEnvelope(
        CrmEsignEnvelope $envelope,
        ?string $signatureText = null,
        ?string $ip = null,
        ?string $userAgent = null,
        ?string $signatureDataUrl = null
    ): CrmEsignEnvelope {
        $result = Cache::lock("crm:esign-sign:{$envelope->id}", 15)->block(10, function () use (
            $envelope,
            $signatureText,
            $ip,
            $userAgent,
            $signatureDataUrl
        ): CrmEsignEnvelope {
            return DB::transaction(function () use ($envelope, $signatureText, $ip, $userAgent, $signatureDataUrl): CrmEsignEnvelope {
                $envelope = CrmEsignEnvelope::whereKey($envelope->id)->lockForUpdate()->firstOrFail();

                if (in_array($envelope->status, [CrmEsignEnvelope::STATUS_DECLINED, CrmEsignEnvelope::STATUS_VOIDED], true)) {
                    throw new AuthorizationException('This signature envelope is no longer active.');
                }

                if ($envelope->isExpired()) {
                    throw new AuthorizationException('This signature request link has expired.');
                }

                if ($envelope->status === CrmEsignEnvelope::STATUS_COMPLETED) {
                    return $envelope->fresh(['certificateDocument', 'sourceDocument', 'recipients', 'fields']);
                }

                $now = now();
                $adoptedName = trim((string) ($signatureText ?: $envelope->recipient_name));
                $signatureImagePath = $this->storeDrawnSignature($envelope, $signatureDataUrl);

                foreach ($envelope->fields()->get() as $field) {
                    if ($field->field_type === 'logo') {
                        continue;
                    }

                    if ($field->is_prefilled && filled($field->value)) {
                        $val = $field->value;
                    } else {
                        $val = match ($field->field_type) {
                            CrmEsignField::TYPE_DATE => $now->format('M d, Y'),
                            CrmEsignField::TYPE_INITIALS => $this->deriveInitials($adoptedName),
                            CrmEsignField::TYPE_CHECKBOX => 'checked',
                            CrmEsignField::TYPE_TEXT => $field->value ?? $adoptedName,
                            default => $adoptedName,
                        };
                    }

                    $field->update([
                        'value' => $val,
                        'filled_at' => $now,
                    ]);
                }

                $envelope->recipients()->update([
                    'status' => 'completed',
                    'signed_at' => $now,
                    'signature_text' => $adoptedName,
                    'signature_image_path' => $signatureImagePath,
                    'signed_ip' => $ip,
                    'signed_user_agent' => $userAgent,
                ]);

                return $this->finalizeEnvelopeCompletion($envelope, $adoptedName, $signatureImagePath, $ip, $userAgent);
            });
        });

        if ($result->status === CrmEsignEnvelope::STATUS_COMPLETED && blank($result->certificate_document_id)) {
            GenerateEsignCertificateJob::dispatch($result->id);
            $result = $result->fresh(['certificateDocument', 'sourceDocument', 'recipients', 'fields']);
        }

        return $result;
    }

    protected function finalizeEnvelopeCompletion(
        CrmEsignEnvelope $envelope,
        string $adoptedName,
        ?string $signatureImagePath,
        ?string $ip,
        ?string $userAgent
    ): CrmEsignEnvelope {
        $completedAt = now();

        $this->lockEnvelopeSnapshot($envelope);
        $envelope->refresh();

        $sourceHash = (string) ($envelope->source_document_hash ?: 'none');
        if ($envelope->locked_snapshot_path && Storage::disk('local')->exists($envelope->locked_snapshot_path)) {
            $actualSnapshotHash = hash('sha256', (string) Storage::disk('local')->get($envelope->locked_snapshot_path));
            if ($sourceHash !== 'none' && ! hash_equals($sourceHash, $actualSnapshotHash)) {
                throw new RuntimeException('Locked document snapshot integrity check failed.');
            }
            $sourceHash = $actualSnapshotHash;
        }

        $orderedRecipients = $envelope->recipients()
            ->orderBy('signing_order')
            ->orderBy('id')
            ->get()
            ->map(fn (CrmEsignRecipient $r): array => [
                'order' => (int) $r->signing_order,
                'name' => (string) $r->name,
                'email' => (string) $r->email,
                'signed_at' => $r->signed_at?->utc()->toIso8601String(),
                'signed_ip' => (string) $r->signed_ip,
                'signed_user_agent' => (string) $r->signed_user_agent,
                'signature_text' => (string) $r->signature_text,
                'signature_image_sha256' => ($r->signature_image_path && Storage::disk('local')->exists($r->signature_image_path))
                    ? hash('sha256', (string) Storage::disk('local')->get($r->signature_image_path))
                    : 'typed',
            ])
            ->values()
            ->all();

        $orderedFields = $envelope->fields()
            ->orderBy('page_number')
            ->orderBy('id')
            ->get()
            ->map(fn (CrmEsignField $f): array => [
                'id' => (int) $f->id,
                'page' => (int) $f->page_number,
                'type' => (string) $f->field_type,
                'recipient_id' => $f->recipient_id ? (int) $f->recipient_id : null,
                'label' => (string) $f->label,
                'value' => (string) $f->value,
                'filled_at' => $f->filled_at?->utc()->toIso8601String(),
            ])
            ->values()
            ->all();

        $canonicalPayload = json_encode([
            'envelope_number' => $envelope->envelope_number,
            'title' => $envelope->title,
            'signing_mode' => $envelope->signing_mode,
            'source_snapshot_sha256' => $sourceHash,
            'completed_at_utc' => $completedAt->utc()->toIso8601String(),
            'recipients' => $orderedRecipients,
            'fields' => $orderedFields,
            'final_adopted_name' => $adoptedName,
            'final_ip' => (string) $ip,
            'final_user_agent' => (string) $userAgent,
            'final_signature_sha256' => ($signatureImagePath && Storage::disk('local')->exists($signatureImagePath))
                ? hash('sha256', (string) Storage::disk('local')->get($signatureImagePath))
                : 'typed',
        ], JSON_THROW_ON_ERROR);

        $documentHash = hash('sha256', $canonicalPayload);

        $envelope->update([
            'status' => CrmEsignEnvelope::STATUS_COMPLETED,
            'viewed_at' => $envelope->viewed_at ?? $completedAt,
            'completed_at' => $completedAt,
            'signature_text' => $adoptedName,
            'signature_image_path' => $signatureImagePath ?? $envelope->signature_image_path,
            'signed_ip' => $ip,
            'signed_user_agent' => $userAgent,
            'source_document_hash' => $sourceHash,
            'document_hash' => $documentHash,
        ]);

        if ($envelope->checklistItem) {
            $this->compliance->markItemSubmitted($envelope->checklistItem);
        }

        if (
            $envelope->signable instanceof Lease
            && in_array($envelope->signable->status, [Lease::STATUS_DRAFT, Lease::STATUS_PENDING_SIGNATURE], true)
        ) {
            $this->leaseLifecycle->activateLease($envelope->signable);
        }

        CrmActivity::create([
            'subject_type' => $envelope->signable_type ?? CrmEsignEnvelope::class,
            'subject_id' => $envelope->signable_id ?? $envelope->id,
            'contact_id' => $envelope->recipient_contact_id,
            'activity_type' => 'system',
            'summary' => "Document signed electronically by {$adoptedName} ({$envelope->envelope_number})",
            'occurred_at' => $completedAt,
        ]);

        $this->audit->log(null, $envelope, 'esign_envelope_completed', [], [
            'envelope_number' => $envelope->envelope_number,
            'signed_ip' => $ip,
            'source_document_hash' => $sourceHash,
            'document_hash' => $documentHash,
        ]);

        return $envelope->fresh(['certificateDocument', 'sourceDocument', 'recipients', 'fields']);
    }

    public function declineEnvelope(
        CrmEsignEnvelope $envelope,
        string $reason,
        ?string $ip = null,
        ?string $userAgent = null,
        ?CrmEsignRecipient $recipient = null
    ): CrmEsignEnvelope {
        if ($recipient) {
            $recipient->update(['status' => 'declined']);
        }

        $envelope->update([
            'status' => CrmEsignEnvelope::STATUS_DECLINED,
            'declined_at' => now(),
            'decline_reason' => $reason,
            'signed_ip' => $ip,
            'signed_user_agent' => $userAgent,
        ]);

        CrmActivity::create([
            'subject_type' => $envelope->signable_type ?? CrmEsignEnvelope::class,
            'subject_id' => $envelope->signable_id ?? $envelope->id,
            'contact_id' => $recipient?->contact_id ?? $envelope->recipient_contact_id,
            'activity_type' => 'system',
            'summary' => "E-Sign envelope {$envelope->envelope_number} declined: {$reason}",
            'occurred_at' => now(),
        ]);

        $this->audit->log(null, $envelope, 'esign_envelope_declined', [], ['reason' => $reason]);

        return $envelope->fresh();
    }

    public function voidEnvelope(CrmEsignEnvelope $envelope, ?User $actor = null): void
    {
        $envelope->update(['status' => CrmEsignEnvelope::STATUS_VOIDED]);
        $this->audit->log($actor, $envelope, 'esign_envelope_voided');
    }

    protected function deriveInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';
        foreach ($parts as $p) {
            if ($p !== '') {
                $initials .= strtoupper(mb_substr($p, 0, 1));
            }
        }

        return $initials !== '' ? $initials : 'S';
    }

    protected function storeDrawnSignature(CrmEsignEnvelope $envelope, ?string $dataUrl, string $suffix = ''): ?string
    {
        if (blank($dataUrl) || ! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return null;
        }

        $encoded = substr($dataUrl, strlen('data:image/png;base64,'));
        $binary = base64_decode($encoded, true);
        if ($binary === false || strlen($binary) === 0 || strlen($binary) > 2 * 1024 * 1024) {
            return null;
        }

        if (! str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            return null;
        }

        $fileSuffix = $suffix !== '' ? "-{$suffix}" : '';
        $path = "crm-vault/signatures/{$envelope->envelope_number}{$fileSuffix}.png";
        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}
