<?php

namespace App\Crm\Transactions\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Transactions\Models\CrmDocument;
use App\Core\Audit\CrmAuditService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class CrmDocumentController extends Controller
{
    public function download(CrmDocument $document, CrmAuditService $audit)
    {
        if (! auth()->check()) {
            abort(403, 'Authentication required.');
        }

        Gate::authorize('download', $document);

        $disk = $document->disk ?: 'local';
        if (
            empty($document->file_path)
            || str_contains($document->file_path, '..')
            || ! Storage::disk($disk)->exists($document->file_path)
        ) {
            abort(404, 'Document file not found.');
        }

        $audit->log(auth()->user(), $document, 'document_downloaded', [], [
            'document_id' => $document->id,
            'title' => $document->title,
        ]);

        $safeFilename = str_replace(
            ['"', "\r", "\n"],
            '',
            basename((string) ($document->original_name ?: ($document->title . '.pdf')))
        );

        return Storage::disk($disk)->download(
            $document->file_path,
            $safeFilename,
            [
                'Content-Type' => $document->mime_type ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }
}
