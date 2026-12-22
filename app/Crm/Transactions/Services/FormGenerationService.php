<?php

namespace App\Crm\Transactions\Services;

use App\Crm\Leasing\Services\MoveInCalculatorService;
use App\Core\Audit\CrmAuditService;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Models\CrmEsignField;
use App\Crm\Esign\Models\CrmEsignRecipient;
use App\Crm\Transactions\Models\CrmFormPacket;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FormGenerationService
{
    public const RECIPIENT_COLORS = [
        '#00AEEF',
        '#10B981',
        '#F59E0B',
        '#8B5CF6',
        '#EF4444',
    ];

    public function __construct(
        protected CrmAuditService $audit,
        protected MoveInCalculatorService $calculator,
    ) {}

    public function extractMergeContext(
        ?CrmTransaction $transaction = null,
        ?Lease $lease = null,
        ?Property $property = null,
        ?CrmContact $primaryContact = null
    ): array {
        $property ??= $lease?->property ?? $transaction?->property;
        $ownerPivot = $property?->owners()->first();
        $tenant = $lease?->tenants()->first() ?? $primaryContact ?? $transaction?->primaryContact;

        $address = $transaction?->property_address
            ?: trim(implode(', ', array_filter([$property?->address, $property?->city, $property?->state, $property?->postal_code])));

        $monthlyRent = (float) ($lease?->monthly_rent ?? $property?->price ?? 0);
        $startDate = $lease?->start_date ?? now()->startOfMonth()->addMonth();
        $secDeposit = (float) ($lease?->security_deposit ?? $monthlyRent);
        $petDeposit = (float) ($lease?->pet_deposit ?? 0);
        $moveInFee = (float) ($lease?->move_in_fee ?? 0);
        $moveInSummary = $this->calculator->calculateMoveInSummary($monthlyRent, $startDate, $secDeposit, $petDeposit, $moveInFee);
        $proratedRent = $lease?->prorated_rent !== null ? (float) $lease->prorated_rent : $moveInSummary['prorated_rent'];

        $vehiclesSummary = collect($lease?->vehicles ?? [])
            ->map(fn ($v) => trim(($v['make'] ?? '') . ' ' . ($v['model'] ?? '') . ' ' . ($v['color'] ?? '') . ' ' . ($v['plate'] ?? '')))
            ->filter()
            ->implode('; ');

        $petsSummary = collect($lease?->pets_details ?? [])
            ->map(fn ($p) => trim(($p['type'] ?? 'Pet') . ' - ' . ($p['breed'] ?? '')))
            ->filter()
            ->implode('; ');

        return [
            'today_date' => now()->format('M d, Y'),
            'brokerage_name' => 'Housing365 Inc.',
            'landlord_name' => $ownerPivot?->full_name ?? 'Property Owner / Landlord',
            'landlord_email' => $ownerPivot?->email ?? '',
            'tenant_name' => $tenant?->full_name ?? 'Client / Tenant',
            'tenant_email' => $tenant?->email ?? '',
            'property_title' => $property?->title ?? 'Subject Property',
            'property_address' => $address !== '' ? $address : ($property?->title ?? 'Subject Property'),
            'unit_number' => $lease?->unit?->unit_number ?? '',
            'monthly_rent' => number_format($monthlyRent, 2),
            'prorated_rent' => number_format($proratedRent, 2),
            'security_deposit' => number_format($secDeposit, 2),
            'pet_deposit' => number_format($petDeposit, 2),
            'move_in_fee' => number_format($moveInFee, 2),
            'total_move_in_due' => number_format($proratedRent + $secDeposit + $petDeposit + $moveInFee, 2),
            'vehicles_summary' => $vehiclesSummary !== '' ? $vehiclesSummary : 'None',
            'pets_summary' => $petsSummary !== '' ? $petsSummary : 'None',
            'start_date' => $startDate->format('M d, Y'),
            'end_date' => $lease?->end_date?->format('M d, Y') ?? $startDate->copy()->addYear()->subDay()->format('M d, Y'),
            'deal_value' => number_format((float) ($transaction?->deal_value ?? $property?->price ?? 0), 2),
            'closing_date' => $transaction?->closing_date?->format('M d, Y') ?? now()->addDays(30)->format('M d, Y'),
            'management_fee_percent' => (string) ($ownerPivot?->pivot?->management_fee_percent ?? '8.00'),
        ];
    }

    public function renderFormHtml(CrmFormTemplate $template, array $values): string
    {
        $html = (string) $template->body_html;
        foreach ($values as $key => $value) {
            $html = str_replace('{{' . $key . '}}', e((string) $value), $html);
        }

        return preg_replace('/\{\{[a-zA-Z0-9_]+\}\}/', '__________', $html) ?? $html;
    }

    public function substitutePlainTokens(string $text, array $values): string
    {
        foreach ($values as $key => $value) {
            $text = str_replace('{{' . $key . '}}', (string) $value, $text);
        }

        return $text;
    }

    public function createStudioEnvelope(array $payload, ?User $actor = null): CrmEsignEnvelope
    {
        return DB::transaction(function () use ($payload, $actor): CrmEsignEnvelope {
            $envelopeNumber = 'ENV-' . now()->format('Ym') . '-' . strtoupper(Str::random(5));
            $template = ! empty($payload['form_template_id']) ? CrmFormTemplate::find($payload['form_template_id']) : null;
            $transaction = ! empty($payload['transaction_id']) ? CrmTransaction::find($payload['transaction_id']) : null;
            $lease = ! empty($payload['lease_id']) ? Lease::find($payload['lease_id']) : null;
            $property = ! empty($payload['property_id']) ? Property::find($payload['property_id']) : ($lease?->property ?? $transaction?->property);

            $signable = $transaction ?? $lease ?? $property;
            $renderedHtml = null;
            $sourceDocumentId = $payload['source_document_id'] ?? null;

            $mergeContext = array_merge(
                $this->extractMergeContext($transaction, $lease, $property),
                $template?->static_prefills ?? [],
                $payload['merge_values'] ?? []
            );

            if ($template && $template->source_type === CrmFormTemplate::SOURCE_HTML_FORM && filled($template->body_html)) {
                $renderedHtml = $this->renderFormHtml($template, $mergeContext);
            }

            if (! $sourceDocumentId && ! empty($payload['uploaded_pdf_path'])) {
                $path = $payload['uploaded_pdf_path'];
                $size = Storage::disk('local')->exists($path) ? Storage::disk('local')->size($path) : 0;
                $doc = CrmDocument::create([
                    'documentable_type' => $signable ? $signable->getMorphClass() : CrmEsignEnvelope::class,
                    'documentable_id' => $signable ? $signable->getKey() : 0,
                    'checklist_item_id' => $payload['checklist_item_id'] ?? null,
                    'uploaded_by' => $actor?->id ?? auth()->id(),
                    'title' => $payload['title'],
                    'category' => 'contract',
                    'disk' => 'local',
                    'file_path' => $path,
                    'original_name' => basename($path),
                    'mime_type' => 'application/pdf',
                    'file_size' => $size,
                    'visibility' => CrmDocument::VISIBILITY_ALL_PARTIES,
                ]);
                $sourceDocumentId = $doc->id;
            } elseif (! $sourceDocumentId && $template && $template->source_type === CrmFormTemplate::SOURCE_PDF_LIBRARY && filled($template->pdf_path)) {
                $libPath = $template->pdf_path;
                $copiedPath = "crm-vault/forms/{$envelopeNumber}-" . basename($libPath);
                if (Storage::disk('local')->exists($libPath)) {
                    Storage::disk('local')->copy($libPath, $copiedPath);
                } else {
                    $copiedPath = $libPath;
                }
                $size = Storage::disk('local')->exists($copiedPath) ? Storage::disk('local')->size($copiedPath) : 0;
                $doc = CrmDocument::create([
                    'documentable_type' => $signable ? $signable->getMorphClass() : CrmEsignEnvelope::class,
                    'documentable_id' => $signable ? $signable->getKey() : 0,
                    'checklist_item_id' => $payload['checklist_item_id'] ?? null,
                    'uploaded_by' => $actor?->id ?? auth()->id(),
                    'title' => $payload['title'],
                    'category' => 'contract',
                    'disk' => 'local',
                    'file_path' => $copiedPath,
                    'original_name' => $template->original_pdf_name ?: basename($libPath),
                    'mime_type' => 'application/pdf',
                    'file_size' => $size,
                    'visibility' => CrmDocument::VISIBILITY_ALL_PARTIES,
                ]);
                $sourceDocumentId = $doc->id;
            } elseif (! $sourceDocumentId && $renderedHtml) {
                $pdfBytes = $this->renderPlainPdfFromHtml($payload['title'], $renderedHtml);
                $pdfPath = "crm-vault/forms/{$envelopeNumber}.pdf";
                Storage::disk('local')->put($pdfPath, $pdfBytes);

                $doc = CrmDocument::create([
                    'documentable_type' => $signable ? $signable->getMorphClass() : CrmEsignEnvelope::class,
                    'documentable_id' => $signable ? $signable->getKey() : 0,
                    'checklist_item_id' => $payload['checklist_item_id'] ?? null,
                    'uploaded_by' => $actor?->id ?? auth()->id(),
                    'title' => $payload['title'],
                    'category' => 'contract',
                    'disk' => 'local',
                    'file_path' => $pdfPath,
                    'original_name' => "{$envelopeNumber}.pdf",
                    'mime_type' => 'application/pdf',
                    'file_size' => strlen($pdfBytes),
                    'visibility' => CrmDocument::VISIBILITY_ALL_PARTIES,
                ]);
                $sourceDocumentId = $doc->id;
            }

            $recipientsData = array_values($payload['recipients'] ?? []);
            if (empty($recipientsData) && $template && ! empty($template->signer_roles)) {
                foreach ($template->signer_roles as $role) {
                    $recipientsData[] = [
                        'name' => $role['role_label'] ?? 'Signer',
                        'email' => $actor?->email ?? 'pending@example.com',
                        'role_label' => $role['role_label'] ?? 'Signer',
                        'signing_order' => (int) ($role['signing_order'] ?? 1),
                    ];
                }
            }

            $firstRecipient = $recipientsData[0] ?? ['name' => 'Signer', 'email' => ''];

            $envelope = CrmEsignEnvelope::create([
                'envelope_number' => $envelopeNumber,
                'signable_type' => $signable?->getMorphClass(),
                'signable_id' => $signable?->getKey(),
                'checklist_item_id' => $payload['checklist_item_id'] ?? null,
                'form_template_id' => $template?->id,
                'source_document_id' => $sourceDocumentId,
                'recipient_contact_id' => $firstRecipient['contact_id'] ?? null,
                'created_by' => $actor?->id ?? auth()->id(),
                'provider' => 'native',
                'external_envelope_id' => 'h365_' . $envelopeNumber,
                'signing_token' => Str::random(64),
                'title' => $payload['title'],
                'rendered_html' => $renderedHtml,
                'recipient_name' => $firstRecipient['name'],
                'recipient_email' => $firstRecipient['email'],
                'status' => CrmEsignEnvelope::STATUS_DRAFT,
                'signing_mode' => $payload['signing_mode'] ?? 'parallel',
                'email_subject' => $payload['email_subject'] ?? null,
                'email_message' => $payload['email_message'] ?? null,
            ]);

            if (isset($doc) && $doc->documentable_id === 0) {
                $doc->update([
                    'documentable_type' => CrmEsignEnvelope::class,
                    'documentable_id' => $envelope->id,
                ]);
            }

            $createdRecipients = [];
            foreach ($recipientsData as $idx => $rec) {
                $contact = ! empty($rec['contact_id']) ? CrmContact::find($rec['contact_id']) : null;
                $createdRecipients[] = CrmEsignRecipient::create([
                    'envelope_id' => $envelope->id,
                    'contact_id' => $contact?->id,
                    'role_label' => $rec['role_label'] ?? 'Signer',
                    'name' => $rec['name'] ?? $contact?->full_name ?? 'Signer',
                    'email' => $rec['email'] ?? $contact?->email ?? '',
                    'signing_order' => (int) ($rec['signing_order'] ?? ($idx + 1)),
                    'color' => self::RECIPIENT_COLORS[$idx % count(self::RECIPIENT_COLORS)],
                    'signing_token' => $idx === 0 ? $envelope->signing_token : Str::random(64),
                    'status' => 'pending',
                ]);
            }

            // Prefer full saved DigiSign template_fields over simple default_fields
            $fieldsToClone = ! empty($template?->template_fields)
                ? $template->template_fields
                : ($template?->default_fields ?? []);

            if (! empty($fieldsToClone) && ! empty($createdRecipients)) {
                foreach ($fieldsToClone as $def) {
                    $recIndex = (int) ($def['recipient_index'] ?? 0);
                    $targetRecipient = $createdRecipients[$recIndex] ?? $createdRecipients[0];
                    $type = $def['field_type'] ?? CrmEsignField::TYPE_SIGNATURE;

                    $rawValue = $def['value'] ?? null;
                    $resolvedValue = is_string($rawValue) ? $this->substitutePlainTokens($rawValue, $mergeContext) : $rawValue;

                    CrmEsignField::create([
                        'envelope_id' => $envelope->id,
                        'recipient_id' => $targetRecipient->id,
                        'field_type' => $type,
                        'label' => $def['label'] ?? ucfirst($type),
                        'value' => $resolvedValue,
                        'is_required' => (bool) ($def['is_required'] ?? true),
                        'is_prefilled' => (bool) ($def['is_prefilled'] ?? false),
                        'font_size' => (int) ($def['font_size'] ?? 11),
                        'page_number' => (int) ($def['page_number'] ?? 1),
                        'x_percent' => (float) ($def['x_percent'] ?? 12),
                        'y_percent' => (float) ($def['y_percent'] ?? 80),
                        'width_percent' => (float) ($def['width_percent'] ?? ($type === 'date' ? 14 : ($type === 'initials' ? 8 : 20))),
                        'height_percent' => (float) ($def['height_percent'] ?? ($type === 'checkbox' ? 2.4 : 4.5)),
                    ]);
                }
            }

            $this->audit->log($actor, $envelope, 'esign_studio_draft_created', [], [
                'title' => $envelope->title,
                'recipients_count' => count($createdRecipients),
            ]);

            return $envelope->fresh(['recipients', 'fields', 'sourceDocument']);
        });
    }

    /**
     * Save an envelope's current document, signer roles, and placed field coordinates as a reusable Library Template.
     */
    public function saveEnvelopeAsTemplate(
        CrmEsignEnvelope $envelope,
        array $meta,
        ?User $actor = null
    ): CrmFormTemplate {
        $envelope->loadMissing(['recipients', 'fields', 'sourceDocument']);

        $recipientIndexMap = [];
        $signerRoles = [];
        foreach ($envelope->recipients->values() as $idx => $rec) {
            $recipientIndexMap[$rec->id] = $idx;
            $signerRoles[] = [
                'role_label' => $rec->role_label,
                'signing_order' => $rec->signing_order,
                'color' => $rec->color,
            ];
        }

        $templateFields = $envelope->fields->map(function (CrmEsignField $f) use ($recipientIndexMap): array {
            return [
                'recipient_index' => $recipientIndexMap[$f->recipient_id] ?? 0,
                'field_type' => $f->field_type,
                'label' => $f->label,
                'value' => $f->value,
                'is_required' => $f->is_required,
                'is_prefilled' => $f->is_prefilled,
                'font_size' => $f->font_size,
                'page_number' => $f->page_number,
                'x_percent' => $f->x_percent,
                'y_percent' => $f->y_percent,
                'width_percent' => $f->width_percent,
                'height_percent' => $f->height_percent,
            ];
        })->values()->all();

        $sourceType = CrmFormTemplate::SOURCE_HTML_FORM;
        $pdfPath = null;
        $originalPdfName = null;

        if ($envelope->sourceDocument && Storage::disk($envelope->sourceDocument->disk ?: 'local')->exists($envelope->sourceDocument->file_path)) {
            if (! $envelope->rendered_html) {
                $sourceType = CrmFormTemplate::SOURCE_PDF_LIBRARY;
                $originalPdfName = $envelope->sourceDocument->original_name;
                $pdfPath = 'crm-vault/library-forms/' . Str::slug($meta['name']) . '-' . Str::random(6) . '.pdf';
                Storage::disk('local')->copy($envelope->sourceDocument->file_path, $pdfPath);
            }
        }

        $template = CrmFormTemplate::create([
            'name' => $meta['name'],
            'code' => strtoupper(Str::slug($meta['name'], '-')) . '-' . strtoupper(Str::random(4)),
            'category' => $meta['category'] ?? 'leasing',
            'source_type' => $sourceType,
            'pdf_path' => $pdfPath,
            'original_pdf_name' => $originalPdfName,
            'description' => $meta['description'] ?? 'Saved from DigiSign Studio',
            'body_html' => $envelope->rendered_html,
            'signer_roles' => $signerRoles,
            'template_fields' => $templateFields,
            'is_active' => true,
        ]);

        $this->audit->log($actor, $template, 'form_template_saved_from_studio', [], [
            'envelope_id' => $envelope->id,
            'fields_count' => count($templateFields),
        ]);

        return $template;
    }

    /**
     * Launch envelopes for all templates bundled in a Form Packet.
     *
     * @return array<int, CrmEsignEnvelope>
     */
    public function createFromPacket(CrmFormPacket $packet, array $payload, ?User $actor = null): array
    {
        $envelopes = [];
        foreach ($packet->templates as $template) {
            $itemPayload = array_merge($payload, [
                'form_template_id' => $template->id,
                'title' => ($payload['title_prefix'] ?? $packet->name) . ' — ' . $template->name,
            ]);
            $envelopes[] = $this->createStudioEnvelope($itemPayload, $actor);
        }

        return $envelopes;
    }

    /**
     * TenantTech-style "Print / Generate for Multiple Units": creates a pre-filled form/notice envelope per unit.
     *
     * @return array<int, CrmEsignEnvelope>
     */
    public function generateBatchForUnits(
        CrmFormTemplate $template,
        array $unitIds,
        array $extraPayload = [],
        ?User $actor = null
    ): array {
        $units = CrmUnit::with(['property', 'leases.tenants'])->whereIn('id', $unitIds)->get();
        $envelopes = [];

        foreach ($units as $unit) {
            $activeLease = $unit->leases()->where('status', Lease::STATUS_ACTIVE)->latest()->first();
            $recipients = [];

            if ($activeLease) {
                foreach ($activeLease->tenants as $idx => $tenant) {
                    if (filled($tenant->email)) {
                        $recipients[] = [
                            'contact_id' => $tenant->id,
                            'name' => $tenant->full_name,
                            'email' => $tenant->email,
                            'role_label' => 'Tenant',
                            'signing_order' => $idx + 1,
                        ];
                    }
                }
            }

            $envelopes[] = $this->createStudioEnvelope(array_merge($extraPayload, [
                'form_template_id' => $template->id,
                'property_id' => $unit->property_id,
                'lease_id' => $activeLease?->id,
                'title' => "{$template->name} — {$unit->property?->title} (Unit {$unit->unit_number})",
                'recipients' => $recipients,
                'merge_values' => [
                    'unit_number' => $unit->unit_number,
                ],
            ]), $actor);
        }

        return $envelopes;
    }

    public function renderPlainPdfFromHtml(string $title, string $html): string
    {
        $plain = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<hr>', '</h2>'], "\n", $html)));
        $rawLines = array_values(array_filter(array_map('trim', explode("\n", $plain))));

        $wrapped = [strtoupper($title), str_repeat('=', 74)];
        foreach ($rawLines as $line) {
            foreach (explode("\n", wordwrap($line, 82, "\n", true)) as $chunk) {
                $wrapped[] = $chunk;
            }
        }

        $streamLines = ['BT'];
        $y = 748;
        foreach (array_slice($wrapped, 0, 38) as $idx => $line) {
            $font = $idx === 0 ? '/F2 13 Tf' : '/F1 10 Tf';
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $line) ?: $line;
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
            $streamLines[] = "{$font} 1 0 0 1 45 {$y} Tm ({$escaped}) Tj";
            $y -= 17;
        }
        $streamLines[] = 'ET';
        $stream = implode("\n", $streamLines);

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
            "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }
}
