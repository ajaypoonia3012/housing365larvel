<?php

namespace App\Crm\Esign\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Transactions\Models\CrmClause;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Models\CrmEsignField;
use App\Crm\Esign\Models\CrmEsignRecipient;
use App\Core\Services\BrandLogoService;
use App\Crm\Esign\Services\ESignatureService;
use App\Crm\Transactions\Services\FormGenerationService;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EsignStudioController extends Controller
{
    public function show(CrmEsignEnvelope $envelope)
    {
        $user = auth()->user();
        if (! $user || ! $user->hasModulePermission('crm.esign')) {
            abort(403, 'CRM E-Signature access required.');
        }

        $envelope->load(['recipients', 'fields', 'sourceDocument', 'formTemplate']);
        $crmContacts = CrmContact::whereNotNull('email')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'email', 'contact_type']);
        $clauses = CrmClause::where('is_active', true)->orderBy('category')->orderBy('title')->get();
        $brandLogoService = app(BrandLogoService::class);
        $brandLogos = $brandLogoService->allLogos();
        $activeBrandLogo = $brandLogoService->resolveLogo(false);

        return view('crm.esign-studio', compact('envelope', 'crmContacts', 'clauses', 'brandLogos', 'activeBrandLogo'));
    }

    public function sourcePdf(CrmEsignEnvelope $envelope)
    {
        $user = auth()->user();
        if (! $user || ! $user->hasModulePermission('crm.esign')) {
            abort(403);
        }

        $doc = $envelope->sourceDocument;
        if (! $doc || str_contains((string) $doc->file_path, '..') || ! Storage::disk($doc->disk ?: 'local')->exists($doc->file_path)) {
            abort(404);
        }

        $safeName = str_replace(['"', "\r", "\n"], '', basename((string) ($doc->original_name ?: 'document.pdf')));

        return response(Storage::disk($doc->disk ?: 'local')->get($doc->file_path), 200, [
            'Content-Type' => $doc->mime_type ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function saveRecipients(Request $request, CrmEsignEnvelope $envelope): JsonResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasModulePermission('crm.esign')) {
            abort(403);
        }

        $validated = $request->validate([
            'signing_mode' => 'required|in:parallel,sequential',
            'email_subject' => 'nullable|string|max:255',
            'email_message' => 'nullable|string|max:5000',
            'recipients' => 'required|array|min:1',
            'recipients.*.id' => 'nullable|integer',
            'recipients.*.contact_id' => 'nullable|integer|exists:crm_contacts,id',
            'recipients.*.name' => 'required|string|max:150',
            'recipients.*.email' => 'required|email|max:255',
            'recipients.*.role_label' => 'required|string|max:60',
            'recipients.*.signing_order' => 'required|integer|min:1|max:50',
        ]);

        $savedRecipients = DB::transaction(function () use ($envelope, $validated) {
            $envelope->update([
                'signing_mode' => $validated['signing_mode'],
                'email_subject' => $validated['email_subject'] ?? null,
                'email_message' => $validated['email_message'] ?? null,
            ]);

            $keptIds = [];
            $colors = FormGenerationService::RECIPIENT_COLORS;

            foreach (array_values($validated['recipients']) as $idx => $rec) {
                $existing = ! empty($rec['id'])
                    ? $envelope->recipients()->where('id', $rec['id'])->first()
                    : null;

                $color = $colors[$idx % count($colors)];

                if ($existing) {
                    $existing->update([
                        'contact_id' => $rec['contact_id'] ?? $existing->contact_id,
                        'name' => $rec['name'],
                        'email' => $rec['email'],
                        'role_label' => $rec['role_label'],
                        'signing_order' => (int) $rec['signing_order'],
                        'color' => $color,
                    ]);
                    $keptIds[] = $existing->id;
                } else {
                    $created = CrmEsignRecipient::create([
                        'envelope_id' => $envelope->id,
                        'contact_id' => $rec['contact_id'] ?? null,
                        'name' => $rec['name'],
                        'email' => $rec['email'],
                        'role_label' => $rec['role_label'],
                        'signing_order' => (int) $rec['signing_order'],
                        'color' => $color,
                        'signing_token' => Str::random(64),
                        'status' => 'pending',
                    ]);
                    $keptIds[] = $created->id;
                }
            }

            // Remove deleted recipients (cascades their orphaned fields cleanly)
            $envelope->recipients()->whereNotIn('id', $keptIds)->delete();

            $first = $envelope->recipients()->orderBy('signing_order')->first();
            if ($first) {
                $envelope->update([
                    'recipient_name' => $first->name,
                    'recipient_email' => $first->email,
                    'recipient_contact_id' => $first->contact_id,
                ]);
            }

            return $envelope->recipients()->orderBy('signing_order')->get();
        });

        return response()->json([
            'saved' => true,
            'recipients' => $savedRecipients,
        ]);
    }

    public function saveFields(Request $request, CrmEsignEnvelope $envelope): JsonResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasModulePermission('crm.esign')) {
            abort(403);
        }

        $validated = $request->validate([
            'email_subject' => 'nullable|string|max:255',
            'email_message' => 'nullable|string|max:5000',
            'signing_mode' => 'nullable|in:parallel,sequential',
            'show_header_logo' => 'nullable|boolean',
            'header_logo_id' => 'nullable|string|max:80',
            'fields' => 'present|array',
            'fields.*.recipient_id' => 'required|integer|exists:crm_esign_recipients,id',
            'fields.*.field_type' => 'required|in:signature,initials,date,text,checkbox,logo',
            'fields.*.label' => 'nullable|string|max:100',
            'fields.*.value' => 'nullable|string|max:1000',
            'fields.*.is_required' => 'nullable|boolean',
            'fields.*.is_prefilled' => 'nullable|boolean',
            'fields.*.font_size' => 'nullable|integer|min:7|max:28',
            'fields.*.page_number' => 'required|integer|min:1|max:200',
            'fields.*.x_percent' => 'required|numeric|min:0|max:98',
            'fields.*.y_percent' => 'required|numeric|min:0|max:98',
            'fields.*.width_percent' => 'nullable|numeric|min:2|max:90',
            'fields.*.height_percent' => 'nullable|numeric|min:1.5|max:40',
        ]);

        $validRecipientIds = $envelope->recipients()->pluck('id')->all();

        DB::transaction(function () use ($envelope, $validated, $validRecipientIds): void {
            $updates = [];
            if (array_key_exists('email_subject', $validated)) {
                $updates['email_subject'] = $validated['email_subject'];
            }
            if (array_key_exists('email_message', $validated)) {
                $updates['email_message'] = $validated['email_message'];
            }
            if (! empty($validated['signing_mode'])) {
                $updates['signing_mode'] = $validated['signing_mode'];
            }
            if (array_key_exists('show_header_logo', $validated) || array_key_exists('header_logo_id', $validated)) {
                $meta = $envelope->metadata ?? [];
                if (array_key_exists('show_header_logo', $validated)) {
                    $meta['show_header_logo'] = (bool) $validated['show_header_logo'];
                }
                if (array_key_exists('header_logo_id', $validated)) {
                    $meta['header_logo_id'] = $validated['header_logo_id'];
                }
                $updates['metadata'] = $meta;
            }
            if (! empty($updates)) {
                $envelope->update($updates);
            }

            $envelope->fields()->delete();

            foreach ($validated['fields'] as $field) {
                if (! in_array((int) $field['recipient_id'], $validRecipientIds, true)) {
                    continue;
                }

                $type = $field['field_type'];
                $defaultWidth = match ($type) {
                    'checkbox' => 2.8,
                    'initials' => 8.0,
                    'date' => 14.0,
                    'text', 'logo' => 18.0,
                    default => 20.0,
                };
                $defaultHeight = match ($type) {
                    'checkbox' => 2.4,
                    'text', 'date' => 3.2,
                    'initials' => 4.0,
                    'logo' => 7.5,
                    default => 4.8,
                };

                CrmEsignField::create([
                    'envelope_id' => $envelope->id,
                    'recipient_id' => $field['recipient_id'],
                    'field_type' => $type,
                    'label' => $field['label'] ?? ucfirst($type),
                    'value' => $field['value'] ?? null,
                    'is_required' => (bool) ($field['is_required'] ?? true),
                    'is_prefilled' => (bool) ($field['is_prefilled'] ?? false),
                    'font_size' => (int) ($field['font_size'] ?? 11),
                    'page_number' => $field['page_number'],
                    'x_percent' => $field['x_percent'],
                    'y_percent' => $field['y_percent'],
                    'width_percent' => $field['width_percent'] ?? $defaultWidth,
                    'height_percent' => $field['height_percent'] ?? $defaultHeight,
                ]);
            }
        });

        return response()->json([
            'saved' => true,
            'count' => $envelope->fields()->count(),
        ]);
    }

    public function send(Request $request, CrmEsignEnvelope $envelope, ESignatureService $esign)
    {
        $user = auth()->user();
        if (! $user || ! $user->hasModulePermission('crm.esign')) {
            abort(403);
        }

        if ($request->filled('email_subject') || $request->filled('email_message') || $request->filled('signing_mode')) {
            $envelope->update([
                'email_subject' => $request->input('email_subject', $envelope->email_subject),
                'email_message' => $request->input('email_message', $envelope->email_message),
                'signing_mode' => $request->input('signing_mode', $envelope->signing_mode),
            ]);
        }

        if ($request->has('fields')) {
            $this->saveFields($request, $envelope);
        }

        $sentEnvelope = $esign->sendStudioEnvelope($envelope, $user);
        $notifiedEmails = $sentEnvelope->recipients
            ->where('status', 'sent')
            ->pluck('email')
            ->filter()
            ->implode(', ');

        Notification::make()
            ->title("Envelope {$sentEnvelope->envelope_number} sent")
            ->body($notifiedEmails !== '' ? "Email dispatched to: {$notifiedEmails}" : 'Signing links are active.')
            ->success()
            ->send();

        return redirect('/crm/crm-esign-envelopes');
    }

    public function saveAsTemplate(Request $request, CrmEsignEnvelope $envelope, FormGenerationService $forms): JsonResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasModulePermission('crm.esign')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:180',
            'category' => 'required|string|max:40',
            'description' => 'nullable|string|max:500',
        ]);

        $template = $forms->saveEnvelopeAsTemplate($envelope, $validated, $user);

        return response()->json([
            'saved' => true,
            'template_id' => $template->id,
            'code' => $template->code,
            'name' => $template->name,
        ]);
    }

    public function uploadQuickLogo(Request $request, CrmEsignEnvelope $envelope, BrandLogoService $brandLogos): JsonResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasModulePermission('crm.esign')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'logo_file' => 'required|file|mimes:png,jpg,jpeg,svg,webp|max:4096',
            'activate' => 'nullable|boolean',
        ]);

        $entry = $brandLogos->addUploadedLogo(
            $validated['name'],
            $request->file('logo_file'),
            (bool) ($validated['activate'] ?? false)
        );

        return response()->json([
            'uploaded' => true,
            'logo' => $entry,
            'logos' => $brandLogos->allLogos(),
        ]);
    }
}
