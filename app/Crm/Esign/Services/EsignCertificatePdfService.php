<?php

namespace App\Crm\Esign\Services;

use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Models\CrmEsignField;
use Illuminate\Support\Facades\Storage;

class EsignCertificatePdfService
{
    /**
     * Render a self-contained PDF-1.4 Electronic Signature Execution Certificate
     * including embedded drawn signature PNGs, filled field audit records, and SHA-256 seal.
     */
    public function render(CrmEsignEnvelope $envelope): string
    {
        $envelope->loadMissing(['sourceDocument', 'recipient', 'recipients', 'fields.recipient']);

        $method = filled($envelope->signature_image_path)
            ? 'Hand-Drawn Canvas Signature + Typed Legal Name'
            : 'Typed Electronic Signature + ESIGN Consent';

        /** @var array<int, array<string, mixed>> $items */
        $items = [
            ['type' => 'text', 'text' => 'HOUSING365 ELECTRONIC SIGNATURE CERTIFICATE', 'size' => 14, 'bold' => true, 'gap' => 22],
            ['type' => 'text', 'text' => "Envelope #: {$envelope->envelope_number}   |   Status: " . strtoupper((string) $envelope->status) . '   |   Mode: ' . strtoupper((string) ($envelope->signing_mode ?: 'sequential')), 'size' => 9, 'bold' => false, 'gap' => 15],
            ['type' => 'text', 'text' => 'Document Title: ' . mb_strimwidth((string) $envelope->title, 0, 74, '...'), 'size' => 9, 'bold' => false, 'gap' => 15],
            ['type' => 'text', 'text' => 'Engine: Housing365 Native DigiSign (Built-in)', 'size' => 9, 'bold' => false, 'gap' => 16],
            ['type' => 'text', 'text' => str_repeat('-', 86), 'size' => 9, 'bold' => false, 'gap' => 16],
            ['type' => 'text', 'text' => 'SIGNER & EXECUTION AUDIT TRAIL', 'size' => 11, 'bold' => true, 'gap' => 18],
        ];

        $recipients = $envelope->recipients->sortBy('signing_order');
        if ($recipients->isEmpty()) {
            $items[] = ['type' => 'text', 'text' => "1. {$envelope->recipient_name} <{$envelope->recipient_email}>", 'size' => 9, 'bold' => true, 'gap' => 14];
            $items[] = ['type' => 'text', 'text' => '   Adopted: ' . ($envelope->signature_text ?? $envelope->recipient_name) . " | Method: {$method}", 'size' => 8, 'bold' => false, 'gap' => 12];
            $items[] = ['type' => 'text', 'text' => '   Signed (UTC): ' . ($envelope->completed_at?->utc()->toIso8601String() ?? 'N/A') . ' | IP: ' . ($envelope->signed_ip ?? 'N/A'), 'size' => 8, 'bold' => false, 'gap' => 12];
            $items[] = ['type' => 'text', 'text' => '   UA: ' . mb_strimwidth((string) ($envelope->signed_user_agent ?? 'N/A'), 0, 78, '...'), 'size' => 8, 'bold' => false, 'gap' => 14];
            if ($img = $this->loadSignaturePng($envelope->signature_image_path)) {
                $items[] = ['type' => 'image', 'image' => $img, 'height' => 42, 'gap' => 12];
            }
        } else {
            foreach ($recipients as $rec) {
                $recMethod = filled($rec->signature_image_path) ? 'Canvas + Typed' : 'Typed + Consent';
                $items[] = ['type' => 'text', 'text' => "#{$rec->signing_order} {$rec->name} <{$rec->email}> [" . strtoupper((string) $rec->status) . ']', 'size' => 9, 'bold' => true, 'gap' => 14];
                $items[] = ['type' => 'text', 'text' => '   Adopted: ' . ($rec->signature_text ?? $rec->name) . " | Method: {$recMethod}", 'size' => 8, 'bold' => false, 'gap' => 12];
                $items[] = ['type' => 'text', 'text' => '   Viewed: ' . ($rec->viewed_at?->utc()->toIso8601String() ?? 'N/A') . ' | Signed: ' . ($rec->signed_at?->utc()->toIso8601String() ?? 'N/A') . ' | IP: ' . ($rec->signed_ip ?? 'N/A'), 'size' => 8, 'bold' => false, 'gap' => 12];
                $items[] = ['type' => 'text', 'text' => '   User-Agent: ' . mb_strimwidth((string) ($rec->signed_user_agent ?? 'N/A'), 0, 74, '...'), 'size' => 8, 'bold' => false, 'gap' => 14];
                if ($img = $this->loadSignaturePng($rec->signature_image_path)) {
                    $items[] = ['type' => 'image', 'image' => $img, 'height' => 42, 'gap' => 12];
                }
            }
        }

        // Executed Field Values placed in DigiSign Studio
        $fields = $envelope->fields->where('field_type', '!=', 'logo')->sortBy(['page_number', 'id']);
        if ($fields->isNotEmpty()) {
            $items[] = ['type' => 'text', 'text' => str_repeat('-', 86), 'size' => 9, 'bold' => false, 'gap' => 16];
            $items[] = ['type' => 'text', 'text' => 'EXECUTED DOCUMENT FIELDS & SIGNATURES (' . $fields->count() . ')', 'size' => 11, 'bold' => true, 'gap' => 18];

            foreach ($fields as $field) {
                /** @var CrmEsignField $field */
                $signerName = $field->recipient?->name ?? $envelope->recipient_name ?? 'Signer';
                $displayVal = $field->field_type === CrmEsignField::TYPE_CHECKBOX
                    ? ($field->value === 'checked' ? '[X] Checked' : '[ ] Unchecked')
                    : (filled($field->value) ? (string) $field->value : '(Signed)');
                $line = sprintf(
                    '   Page %d | %-9s | %s | Signer: %s | Value: %s',
                    (int) $field->page_number,
                    strtoupper((string) $field->field_type),
                    mb_strimwidth((string) ($field->label ?: ucfirst((string) $field->field_type)), 0, 22, '...'),
                    mb_strimwidth($signerName, 0, 20, '...'),
                    mb_strimwidth($displayVal, 0, 36, '...')
                );
                $items[] = ['type' => 'text', 'text' => $line, 'size' => 8, 'bold' => false, 'gap' => 12];
            }
            $items[] = ['type' => 'text', 'text' => '', 'size' => 8, 'bold' => false, 'gap' => 6];
        }

        // Executed HTML Document Content if generated from a Form Template
        if (filled($envelope->rendered_html)) {
            $items[] = ['type' => 'text', 'text' => str_repeat('-', 86), 'size' => 9, 'bold' => false, 'gap' => 16];
            $items[] = ['type' => 'text', 'text' => 'EXECUTED FORM AGREEMENT TEXT', 'size' => 11, 'bold' => true, 'gap' => 18];
            $plainText = html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/div|\/h[1-6]|\/li|\/tr)[^>]*>/i', "\n", (string) $envelope->rendered_html) ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            foreach (preg_split('/\r?\n/', $plainText) ?: [] as $rawLine) {
                $clean = trim(preg_replace('/\s+/', ' ', $rawLine) ?? '');
                if ($clean === '') {
                    continue;
                }
                foreach (explode("\n", wordwrap($clean, 86, "\n", true)) as $wrapped) {
                    $items[] = ['type' => 'text', 'text' => $wrapped, 'size' => 8, 'bold' => false, 'gap' => 11];
                }
            }
            $items[] = ['type' => 'text', 'text' => '', 'size' => 8, 'bold' => false, 'gap' => 6];
        }

        $items[] = ['type' => 'text', 'text' => str_repeat('-', 86), 'size' => 9, 'bold' => false, 'gap' => 16];
        $items[] = ['type' => 'text', 'text' => 'ENVELOPE LIFECYCLE & SOURCE INTEGRITY', 'size' => 11, 'bold' => true, 'gap' => 18];
        $items[] = ['type' => 'text', 'text' => 'Sent Timestamp (UTC):      ' . ($envelope->sent_at?->utc()->toIso8601String() ?? 'N/A'), 'size' => 9, 'bold' => false, 'gap' => 14];
        $items[] = ['type' => 'text', 'text' => 'Completed Timestamp (UTC): ' . ($envelope->completed_at?->utc()->toIso8601String() ?? 'N/A'), 'size' => 9, 'bold' => false, 'gap' => 14];
        $items[] = ['type' => 'text', 'text' => 'Attached Source Document:  ' . ($envelope->sourceDocument?->original_name ?? 'Generated Envelope Body'), 'size' => 9, 'bold' => false, 'gap' => 14];
        $items[] = ['type' => 'text', 'text' => 'Locked Snapshot SHA-256:   ' . ($envelope->source_document_hash ?? 'N/A'), 'size' => 8, 'bold' => false, 'gap' => 16];
        $items[] = ['type' => 'text', 'text' => str_repeat('-', 86), 'size' => 9, 'bold' => false, 'gap' => 16];
        $items[] = ['type' => 'text', 'text' => 'TAMPER-EVIDENT ENVELOPE SHA-256 INTEGRITY SEAL', 'size' => 11, 'bold' => true, 'gap' => 18];
        $items[] = ['type' => 'text', 'text' => (string) ($envelope->document_hash ?? 'PENDING'), 'size' => 9, 'bold' => true, 'gap' => 22];
        $items[] = ['type' => 'text', 'text' => 'This electronic record was executed in accordance with electronic transaction laws', 'size' => 8, 'bold' => false, 'gap' => 12];
        $items[] = ['type' => 'text', 'text' => 'and sealed inside the Housing365 private compliance vault.', 'size' => 8, 'bold' => false, 'gap' => 12];

        return $this->assemblePaginatedPdf($items);
    }

    /**
     * Decode a stored PNG signature via GD onto a white RGB buffer and compress with FlateDecode.
     *
     * @return array{width: int, height: int, data: string}|null
     */
    protected function loadSignaturePng(?string $path): ?array
    {
        if (blank($path) || str_contains((string) $path, '..') || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        if (! function_exists('imagecreatefromstring') || ! function_exists('gzcompress')) {
            return null;
        }

        $raw = Storage::disk('local')->get($path);
        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);

            return null;
        }

        $canvas = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagealphablending($canvas, true);
        imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);
        imagedestroy($src);

        $rgb = '';
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $color = imagecolorat($canvas, $x, $y);
                $rgb .= chr(($color >> 16) & 0xFF) . chr(($color >> 8) & 0xFF) . chr($color & 0xFF);
            }
        }
        imagedestroy($canvas);

        $compressed = gzcompress($rgb, 6);
        if ($compressed === false) {
            return null;
        }

        return [
            'width' => $w,
            'height' => $h,
            'data' => $compressed,
        ];
    }

    protected function escapePdfText(string $text): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function assemblePaginatedPdf(array $items): string
    {
        $pages = [];
        $currentCommands = [];
        $currentImages = [];
        $y = 755;

        $imageXObjects = [];
        $nextImageIndex = 1;

        foreach ($items as $item) {
            if (($item['type'] ?? 'text') === 'image') {
                /** @var array{width: int, height: int, data: string} $img */
                $img = $item['image'];
                $drawH = (float) ($item['height'] ?? 40);
                $drawW = min(220.0, $drawH * ($img['width'] / max(1, $img['height'])));
                $needed = $drawH + (float) ($item['gap'] ?? 12);

                if ($y - $needed < 55) {
                    $pages[] = ['commands' => $currentCommands, 'images' => $currentImages];
                    $currentCommands = [];
                    $currentImages = [];
                    $y = 755;
                }

                $imgName = 'Im' . $nextImageIndex++;
                $imageXObjects[$imgName] = $img;
                $currentImages[] = $imgName;

                $bottomY = $y - $drawH;
                // Light signature box border + embedded drawn signature image
                $currentCommands[] = sprintf('0.85 0.89 0.94 RG 0.6 w 55 %.2F %.2F %.2F re S', $bottomY - 2, $drawW + 12, $drawH + 4);
                $currentCommands[] = sprintf('q %.2F 0 0 %.2F 61 %.2F cm /%s Do Q', $drawW, $drawH, $bottomY, $imgName);
                $y -= $needed;

                continue;
            }

            if ($y < 55) {
                $pages[] = ['commands' => $currentCommands, 'images' => $currentImages];
                $currentCommands = [];
                $currentImages = [];
                $y = 755;
            }

            $font = ! empty($item['bold']) ? '/F2' : '/F1';
            $size = (int) ($item['size'] ?? 9);
            $gap = (int) ($item['gap'] ?? 14);
            $escaped = $this->escapePdfText((string) ($item['text'] ?? ''));

            if ($escaped !== '') {
                $currentCommands[] = "BT {$font} {$size} Tf 1 0 0 1 45 {$y} Tm ({$escaped}) Tj ET";
            }
            $y -= $gap;
        }

        $pages[] = ['commands' => $currentCommands, 'images' => $currentImages];

        $objects = [];
        // Object IDs: 1 = Catalog, 2 = Pages, 3 = F1 Font, 4 = F2 Font
        $nextObjId = 5;

        $imageObjIds = [];
        foreach ($imageXObjects as $imgName => $img) {
            $imageObjIds[$imgName] = $nextObjId++;
        }

        $pageObjectIds = [];
        $pageSpecs = [];
        foreach ($pages as $pageData) {
            $pageId = $nextObjId++;
            $contentId = $nextObjId++;
            $pageObjectIds[] = $pageId;
            $pageSpecs[] = [
                'pageId' => $pageId,
                'contentId' => $contentId,
                'stream' => implode("\n", $pageData['commands']),
                'images' => $pageData['images'],
            ];
        }

        $kidsStr = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageObjectIds));
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [{$kidsStr}] /Count " . count($pageObjectIds) . " >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";

        foreach ($imageXObjects as $imgName => $img) {
            $objId = $imageObjIds[$imgName];
            $len = strlen($img['data']);
            $objects[] = "{$objId} 0 obj\n<< /Type /XObject /Subtype /Image /Width {$img['width']} /Height {$img['height']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length {$len} >>\nstream\n{$img['data']}\nendstream\nendobj\n";
        }

        foreach ($pageSpecs as $ps) {
            $xobjDict = '';
            if (! empty($ps['images'])) {
                $pairs = array_map(fn ($name) => "/{$name} {$imageObjIds[$name]} 0 R", array_unique($ps['images']));
                $xobjDict = ' /XObject << ' . implode(' ', $pairs) . ' >>';
            }

            $objects[] = "{$ps['pageId']} 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents {$ps['contentId']} 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >>{$xobjDict} >> >>\nendobj\n";
            $objects[] = "{$ps['contentId']} 0 obj\n<< /Length " . strlen($ps['stream']) . " >>\nstream\n{$ps['stream']}\nendstream\nendobj\n";
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
