<?php

namespace App\Crm\Mailbox\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Mailbox\Models\CrmMailMessage;
use App\Core\Audit\CrmAuditService;
use Illuminate\Support\Facades\Storage;

class CrmMailboxAttachmentController extends Controller
{
    public function download(CrmMailMessage $message, int $index, CrmAuditService $audit)
    {
        $user = auth()->user();
        if (! $user || ! $user->hasModulePermission('crm.mailbox')) {
            abort(403, 'Mailbox access permission required.');
        }

        $attachments = array_values((array) ($message->attachments ?? []));
        if (! isset($attachments[$index])) {
            abort(404, 'Attachment not found.');
        }

        $att = $attachments[$index];
        $disk = (string) ($att['disk'] ?? 'local');
        $path = (string) ($att['path'] ?? '');

        if ($path === '' || str_contains($path, '..') || ! Storage::disk($disk)->exists($path)) {
            abort(404, 'Attachment file not found.');
        }

        $audit->log($user, $message, 'mailbox_attachment_downloaded', [], [
            'mail_message_id' => $message->id,
            'attachment_name' => $att['name'] ?? basename($path),
        ]);

        $safeName = str_replace(
            ['"', "\r", "\n"],
            '',
            basename((string) ($att['name'] ?? basename($path)))
        );

        return Storage::disk($disk)->download($path, $safeName, [
            'Content-Type' => (string) ($att['mime'] ?? 'application/octet-stream'),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
