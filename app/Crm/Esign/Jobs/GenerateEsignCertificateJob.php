<?php

namespace App\Crm\Esign\Jobs;

use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Services\EsignCertificatePdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class GenerateEsignCertificateJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(public int $envelopeId) {}

    public function handle(EsignCertificatePdfService $certificatePdf): void
    {
        $envelope = CrmEsignEnvelope::with(['recipients', 'sourceDocument', 'fields'])
            ->find($this->envelopeId);

        if (! $envelope || $envelope->status !== CrmEsignEnvelope::STATUS_COMPLETED) {
            return;
        }

        if ($envelope->certificate_document_id && $envelope->certificateDocument) {
            return;
        }

        $pdfBytes = $certificatePdf->render($envelope);
        $certPath = "crm-vault/esign-certificates/{$envelope->envelope_number}-certificate.pdf";
        Storage::disk('local')->put($certPath, $pdfBytes);

        $certDoc = CrmDocument::create([
            'documentable_type' => $envelope->signable_type ?? CrmEsignEnvelope::class,
            'documentable_id' => $envelope->signable_id ?? $envelope->id,
            'checklist_item_id' => $envelope->checklist_item_id,
            'uploaded_by' => $envelope->created_by,
            'title' => "Signed Certificate - {$envelope->title}",
            'category' => 'contract',
            'disk' => 'local',
            'file_path' => $certPath,
            'original_name' => "{$envelope->envelope_number}-certificate.pdf",
            'mime_type' => 'application/pdf',
            'file_size' => strlen($pdfBytes),
            'visibility' => CrmDocument::VISIBILITY_ALL_PARTIES,
        ]);

        $envelope->update(['certificate_document_id' => $certDoc->id]);
    }
}
