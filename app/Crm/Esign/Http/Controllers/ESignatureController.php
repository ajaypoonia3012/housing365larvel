<?php

namespace App\Crm\Esign\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Esign\Jobs\GenerateEsignCertificateJob;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Models\CrmEsignRecipient;
use App\Core\Services\BrandLogoService;
use App\Crm\Esign\Services\ESignatureService;
use App\Crm\Esign\Services\EsignCertificatePdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ESignatureController extends Controller
{
    /**
     * @return array{0: CrmEsignEnvelope, 1: ?CrmEsignRecipient}
     */
    protected function resolveEnvelopeAndRecipient(string $token): array
    {
        $recipient = CrmEsignRecipient::with('envelope')->where('signing_token', $token)->first();
        if ($recipient && $recipient->envelope) {
            return [$recipient->envelope, $recipient];
        }

        $envelope = CrmEsignEnvelope::where('signing_token', $token)->firstOrFail();

        return [$envelope, $envelope->recipients()->first()];
    }

    public function show(Request $request, string $token, ESignatureService $service)
    {
        [$envelope, $recipient] = $this->resolveEnvelopeAndRecipient($token);
        $envelope->load(['sourceDocument', 'certificateDocument', 'recipients', 'fields']);

        $isExpired = $envelope->isExpired() || ($recipient?->isExpired() ?? false);

        $waitingForPrevious = false;
        if ($recipient && $envelope->signing_mode === 'sequential') {
            $waitingForPrevious = $envelope->recipients()
                ->where('signing_order', '<', $recipient->signing_order)
                ->where('status', '!=', 'completed')
                ->exists();
        }

        if (! $waitingForPrevious && ! $isExpired) {
            $service->recordViewed($envelope, $request->ip(), $request->userAgent(), $recipient);
        }

        $recipientFields = $recipient
            ? $envelope->fields->filter(fn ($f) => (int) $f->recipient_id === (int) $recipient->id || $f->field_type === 'logo')->values()
            : $envelope->fields->where('field_type', 'logo')->values();

        $allDisplayFields = $envelope->fields
            ->sortBy(['page_number', 'id'])
            ->values()
            ->map(function ($field) use ($envelope, $recipient, $token, $isExpired, $waitingForPrevious): array {
                $ownerRecipient = $envelope->recipients->firstWhere('id', (int) $field->recipient_id);
                $ownerCompleted = ($ownerRecipient?->status === 'completed') || ($envelope->status === CrmEsignEnvelope::STATUS_COMPLETED);
                $isFilled = $field->filled_at !== null || $ownerCompleted;

                $canEdit = $envelope->status !== CrmEsignEnvelope::STATUS_COMPLETED
                    && ! in_array($envelope->status, [CrmEsignEnvelope::STATUS_DECLINED, CrmEsignEnvelope::STATUS_VOIDED], true)
                    && ! $isExpired
                    && ! $waitingForPrevious
                    && $field->field_type !== 'logo'
                    && $recipient !== null
                    && $recipient->status !== 'completed'
                    && (int) $field->recipient_id === (int) $recipient->id;

                $sigImgUrl = ($field->field_type === 'signature' && $ownerCompleted && filled($ownerRecipient?->signature_image_path))
                    ? route('esign.sign.signature-image', ['token' => $token, 'recipient' => $ownerRecipient->id])
                    : null;

                $resolvedValue = $field->value;
                if ($ownerCompleted && blank($resolvedValue) && $field->field_type !== 'logo') {
                    $resolvedValue = match ($field->field_type) {
                        'signature' => $ownerRecipient?->signature_text ?? $envelope->signature_text ?? $ownerRecipient?->name,
                        'date' => ($field->filled_at ?? $ownerRecipient?->signed_at ?? $envelope->completed_at)?->format('M d, Y'),
                        'checkbox' => 'checked',
                        default => $ownerRecipient?->signature_text ?? $envelope->signature_text,
                    };
                }

                return [
                    'id' => (int) $field->id,
                    'recipient_id' => $field->recipient_id ? (int) $field->recipient_id : null,
                    'recipient_name' => $ownerRecipient?->name ?? $envelope->recipient_name,
                    'recipient_color' => $ownerRecipient?->color ?? '#00AEEF',
                    'field_type' => (string) $field->field_type,
                    'label' => (string) ($field->label ?? ucfirst((string) $field->field_type)),
                    'value' => $resolvedValue,
                    'is_prefilled' => (bool) $field->is_prefilled,
                    'is_required' => (bool) $field->is_required,
                    'font_size' => (int) ($field->font_size ?: 11),
                    'page_number' => (int) ($field->page_number ?: 1),
                    'x_percent' => (float) $field->x_percent,
                    'y_percent' => (float) $field->y_percent,
                    'width_percent' => (float) $field->width_percent,
                    'height_percent' => (float) $field->height_percent,
                    'can_edit' => $canEdit,
                    'is_completed_stamp' => $field->field_type !== 'logo' && $isFilled && ! $canEdit,
                    'signature_image_url' => $sigImgUrl,
                    'signed_at_display' => ($field->filled_at ?? $ownerRecipient?->signed_at)?->format('M d, Y'),
                ];
            })
            ->all();

        $signerSummaries = $envelope->recipients->isNotEmpty()
            ? $envelope->recipients->sortBy('signing_order')->values()->map(fn (CrmEsignRecipient $rec): array => [
                'id' => (int) $rec->id,
                'order' => (int) $rec->signing_order,
                'name' => (string) $rec->name,
                'email' => (string) $rec->email,
                'role_label' => (string) $rec->role_label,
                'status' => (string) $rec->status,
                'color' => (string) ($rec->color ?: '#00AEEF'),
                'signature_text' => $rec->signature_text,
                'signed_at' => $rec->signed_at?->format('M d, Y g:i A T'),
                'signed_at_iso' => $rec->signed_at?->utc()->toIso8601String(),
                'signed_ip' => $rec->signed_ip,
                'signature_image_url' => ($rec->status === 'completed' && filled($rec->signature_image_path))
                    ? route('esign.sign.signature-image', ['token' => $token, 'recipient' => $rec->id])
                    : null,
            ])->all()
            : [[
                'id' => 0,
                'order' => 1,
                'name' => (string) $envelope->recipient_name,
                'email' => (string) $envelope->recipient_email,
                'role_label' => 'Signer',
                'status' => (string) $envelope->status,
                'color' => '#00AEEF',
                'signature_text' => $envelope->signature_text,
                'signed_at' => $envelope->completed_at?->format('M d, Y g:i A T'),
                'signed_at_iso' => $envelope->completed_at?->utc()->toIso8601String(),
                'signed_ip' => $envelope->signed_ip,
                'signature_image_url' => ($envelope->status === CrmEsignEnvelope::STATUS_COMPLETED && filled($envelope->signature_image_path))
                    ? route('esign.sign.signature-image', ['token' => $token, 'recipient' => 0])
                    : null,
            ]];

        $headerLogoUrl = null;
        if (($envelope->metadata['show_header_logo'] ?? false)) {
            $brandLogoService = app(BrandLogoService::class);
            $headerLogoId = $envelope->metadata['header_logo_id'] ?? null;
            $matched = collect($brandLogoService->allLogos())->firstWhere('id', $headerLogoId);
            $headerLogoUrl = $matched['url'] ?? ($brandLogoService->resolveLogo(false)['url'] ?? null);
        }

        return view('esign.sign', compact(
            'envelope',
            'recipient',
            'recipientFields',
            'allDisplayFields',
            'signerSummaries',
            'waitingForPrevious',
            'isExpired',
            'token',
            'headerLogoUrl'
        ));
    }

    public function sign(Request $request, string $token, ESignatureService $service)
    {
        [$envelope, $recipient] = $this->resolveEnvelopeAndRecipient($token);

        if ($envelope->status === CrmEsignEnvelope::STATUS_COMPLETED || $recipient?->status === 'completed') {
            return redirect()->route('esign.sign.show', $token);
        }

        if (in_array($envelope->status, [CrmEsignEnvelope::STATUS_DECLINED, CrmEsignEnvelope::STATUS_VOIDED], true)) {
            abort(403, 'This signature request is no longer active.');
        }

        if ($envelope->isExpired() || ($recipient?->isExpired() ?? false)) {
            abort(410, 'This signature link has expired.');
        }

        if ($recipient && $envelope->signing_mode === 'sequential') {
            $waitingForPrevious = $envelope->recipients()
                ->where('signing_order', '<', $recipient->signing_order)
                ->where('status', '!=', 'completed')
                ->exists();
            if ($waitingForPrevious) {
                abort(403, 'Sequential signing requires previous signers to complete first.');
            }
        }

        $validated = $request->validate([
            'signature_text' => 'required|string|min:2|max:150',
            'signature_data_url' => 'nullable|string',
            'field_values' => 'nullable|array',
            'agree_terms' => 'accepted',
        ]);

        $service->completeRecipientSigning(
            $envelope,
            $recipient,
            $validated['signature_text'],
            $validated['field_values'] ?? [],
            $request->ip(),
            $request->userAgent(),
            $validated['signature_data_url'] ?? null
        );

        return redirect()->route('esign.sign.show', $token)
            ->with('success', 'Your electronic signature has been recorded.');
    }

    public function decline(Request $request, string $token, ESignatureService $service)
    {
        [$envelope, $recipient] = $this->resolveEnvelopeAndRecipient($token);

        if (in_array($envelope->status, [CrmEsignEnvelope::STATUS_COMPLETED, CrmEsignEnvelope::STATUS_VOIDED], true)) {
            return redirect()->route('esign.sign.show', $token);
        }

        if ($envelope->isExpired() || ($recipient?->isExpired() ?? false)) {
            abort(410, 'This signature link has expired.');
        }

        $validated = $request->validate([
            'decline_reason' => 'required|string|min:3|max:1000',
        ]);

        $service->declineEnvelope($envelope, $validated['decline_reason'], $request->ip(), $request->userAgent(), $recipient);

        return redirect()->route('esign.sign.show', $token)
            ->with('success', 'You have declined this signature request.');
    }

    public function downloadSourceDocument(string $token)
    {
        [$envelope] = $this->resolveEnvelopeAndRecipient($token);
        $envelope->load('sourceDocument');
        $doc = $envelope->sourceDocument;

        $securityHeaders = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ];

        $safeName = str_replace(['"', "\r", "\n"], '', basename((string) ($doc?->original_name ?: ($envelope->envelope_number . '-document.pdf'))));

        if (
            filled($envelope->locked_snapshot_path)
            && ! str_contains($envelope->locked_snapshot_path, '..')
            && Storage::disk('local')->exists($envelope->locked_snapshot_path)
        ) {
            return Storage::disk('local')->download(
                $envelope->locked_snapshot_path,
                $safeName,
                $securityHeaders
            );
        }

        if (! $doc || str_contains((string) $doc->file_path, '..') || ! Storage::disk($doc->disk ?: 'local')->exists($doc->file_path)) {
            abort(404, 'Attached document not found.');
        }

        return Storage::disk($doc->disk ?: 'local')->download($doc->file_path, $safeName, $securityHeaders);
    }

    public function downloadCertificate(string $token, EsignCertificatePdfService $certificatePdf)
    {
        [$envelope] = $this->resolveEnvelopeAndRecipient($token);
        $envelope->load('certificateDocument');

        if ($envelope->status !== CrmEsignEnvelope::STATUS_COMPLETED) {
            abort(403, 'Certificate is available only after all required signers complete.');
        }

        if (! $envelope->certificateDocument) {
            GenerateEsignCertificateJob::dispatchSync($envelope->id);
            $envelope->refresh()->load('certificateDocument');
        }

        $securityHeaders = [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ];

        $certDoc = $envelope->certificateDocument;
        if (
            $certDoc
            && ! str_contains((string) $certDoc->file_path, '..')
            && Storage::disk($certDoc->disk ?: 'local')->exists($certDoc->file_path)
        ) {
            $safeName = str_replace(['"', "\r", "\n"], '', basename((string) ($certDoc->original_name ?: "{$envelope->envelope_number}-certificate.pdf")));

            return Storage::disk($certDoc->disk ?: 'local')->download(
                $certDoc->file_path,
                $safeName,
                $securityHeaders
            );
        }

        $pdfBytes = $certificatePdf->render($envelope);

        return response($pdfBytes, 200, array_merge($securityHeaders, [
            'Content-Disposition' => 'attachment; filename="' . basename((string) $envelope->envelope_number) . '-certificate.pdf"',
        ]));
    }

    public function signatureImage(string $token, int $recipient)
    {
        [$envelope] = $this->resolveEnvelopeAndRecipient($token);

        $path = null;
        if ($recipient > 0) {
            $rec = $envelope->recipients()->whereKey($recipient)->first();
            if (! $rec || $rec->status !== 'completed') {
                abort(404, 'Signature image not found.');
            }
            $path = $rec->signature_image_path;
        } elseif ($envelope->status === CrmEsignEnvelope::STATUS_COMPLETED) {
            $path = $envelope->signature_image_path;
        }

        if (blank($path) || str_contains((string) $path, '..') || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Signature image not found.');
        }

        return response(Storage::disk('local')->get($path), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="signature.png"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
