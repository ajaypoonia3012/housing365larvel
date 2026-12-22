<?php

namespace App\Crm\Mailbox\Services;

use App\Core\Ai\GeminiClient;
use App\Crm\Mailbox\Models\CrmMailMessage;
use App\Crm\Mailbox\Models\CrmMailThread;
use Illuminate\Support\Str;

class MailboxAiAssistantService
{
    public function __construct(
        protected GeminiClient $gemini,
    ) {}

    /**
     * Supported drafting tones for CRM staff.
     *
     * @return array<string, string>
     */
    public static function tones(): array
    {
        return [
            'professional' => 'Professional & Clear',
            'warm' => 'Warm & Hospitality-Focused',
            'firm' => 'Firm Notice / Policy Compliance',
            'dispatch' => 'Maintenance & Vendor Dispatch',
        ];
    }

    /**
     * Summarize a CRM mail/portal thread and recommend the best next operational action.
     *
     * @param  array<string, mixed>  $contextSummary
     * @return array{summary: string, sentiment: string, key_points: list<string>, recommended_next_action: string, action_reason: string, interaction_id: ?string}
     */
    public function summarizeThread(CrmMailThread $thread, array $contextSummary = []): array
    {
        $thread->loadMissing([
            'messages',
            'contact',
            'property',
            'unit',
            'lease',
            'workOrder',
            'transaction',
        ]);

        $contextBlock = $this->buildThreadContextBlock($thread, $contextSummary, includeInternalNotes: true);

        $schema = [
            'type' => 'object',
            'properties' => [
                'summary' => ['type' => 'string', 'description' => 'Concise 2-3 sentence summary of the conversation and current status.'],
                'sentiment' => ['type' => 'string', 'enum' => ['positive', 'neutral', 'urgent', 'frustrated']],
                'key_points' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'description' => '2 to 4 concise bullet points covering facts, dates, amounts, or requests.',
                ],
                'recommended_next_action' => [
                    'type' => 'string',
                    'enum' => ['reply', 'create_task', 'create_work_order', 'send_esign', 'escalate'],
                ],
                'action_reason' => ['type' => 'string', 'description' => 'One sentence explaining why this next step is recommended.'],
            ],
            'required' => ['summary', 'sentiment', 'key_points', 'recommended_next_action', 'action_reason'],
        ];

        $system = <<<'PROMPT'
You are the Housing365 CRM Operations AI Assistant helping property managers, leasing agents, and accountants triage conversations with Tenants, Property Owners, Vendors, and Brokerage clients.
Summarize accurately using ONLY the facts provided in the thread and linked CRM context. Do not invent dollar balances, lease dates, or legal promises.
PROMPT;

        $response = $this->gemini->generateStructuredJson(
            input: "Summarize the following CRM conversation thread and recommend the next operational action:\n\n{$contextBlock}",
            schema: $schema,
            systemInstruction: $system,
            generationConfig: ['thinking_level' => 'medium', 'temperature' => 0.2],
        );

        $data = $response['data'];

        return [
            'summary' => trim((string) ($data['summary'] ?? '')),
            'sentiment' => in_array($data['sentiment'] ?? 'neutral', ['positive', 'neutral', 'urgent', 'frustrated'], true)
                ? (string) $data['sentiment']
                : 'neutral',
            'key_points' => array_values(array_filter(array_map('strval', (array) ($data['key_points'] ?? [])))),
            'recommended_next_action' => (string) ($data['recommended_next_action'] ?? 'reply'),
            'action_reason' => trim((string) ($data['action_reason'] ?? '')),
            'interaction_id' => $response['interaction_id'],
        ];
    }

    /**
     * Draft a reply (or internal staff note) for an active CRM mailbox thread.
     *
     * @param  array<string, mixed>  $contextSummary
     * @return array{draft_body: string, subject_suggestion: string, interaction_id: ?string}
     */
    public function draftReply(
        CrmMailThread $thread,
        string $tone = 'professional',
        string $customInstructions = '',
        array $contextSummary = [],
        string $mode = 'reply',
        ?string $previousInteractionId = null,
    ): array {
        $thread->loadMissing([
            'messages',
            'contact',
            'property',
            'unit',
            'lease',
            'workOrder',
            'transaction',
        ]);

        $toneLabel = self::tones()[$tone] ?? self::tones()['professional'];
        $contextBlock = $this->buildThreadContextBlock($thread, $contextSummary, includeInternalNotes: true);
        $role = ucfirst((string) ($thread->contact?->contact_type ?: 'Contact'));
        $isNote = $mode === 'note';

        $schema = [
            'type' => 'object',
            'properties' => [
                'subject_suggestion' => ['type' => 'string'],
                'draft_body' => ['type' => 'string', 'description' => 'Ready-to-review message body with proper greeting and Housing365 sign-off when replying externally.'],
            ],
            'required' => ['subject_suggestion', 'draft_body'],
        ];

        $system = $isNote
            ? 'You are drafting a concise, factual INTERNAL STAFF NOTE inside Housing365 CRM. Never address the external contact directly; summarize status, risks, and internal action items for teammates.'
            : "You are a senior Housing365 property management & brokerage coordinator writing directly to a {$role}. Use ONLY verified numbers, ticket numbers, lease numbers, and facts from the thread/CRM context. Never reveal confidential [Internal Staff Note] comments verbatim as if the recipient wrote or knows them. Adopt tone: {$toneLabel}.";

        $prompt = "Draft a {$mode} in the '{$toneLabel}' tone for the thread below.\n";
        if (trim($customInstructions) !== '') {
            $prompt .= "Staff guidance for this draft: " . trim($customInstructions) . "\n";
        }
        $prompt .= "\n{$contextBlock}";

        $response = $this->gemini->generateStructuredJson(
            input: $prompt,
            schema: $schema,
            systemInstruction: $system,
            previousInteractionId: $previousInteractionId,
            generationConfig: ['thinking_level' => 'medium', 'temperature' => 0.4],
        );

        $data = $response['data'];

        return [
            'subject_suggestion' => trim((string) ($data['subject_suggestion'] ?? $thread->subject)),
            'draft_body' => trim((string) ($data['draft_body'] ?? '')),
            'interaction_id' => $response['interaction_id'],
        ];
    }

    /**
     * Draft a brand-new email from the Compose Email modal.
     *
     * @param  array<string, mixed>  $linkedContext
     * @return array{subject: string, body: string, interaction_id: ?string}
     */
    public function draftNewEmail(
        string $recipientRole,
        string $recipientName,
        string $subject,
        string $instructions,
        string $tone = 'professional',
        array $linkedContext = [],
    ): array {
        $toneLabel = self::tones()[$tone] ?? self::tones()['professional'];

        $schema = [
            'type' => 'object',
            'properties' => [
                'subject' => ['type' => 'string'],
                'body' => ['type' => 'string'],
            ],
            'required' => ['subject', 'body'],
        ];

        $ctxLines = [];
        foreach ($linkedContext as $k => $v) {
            if (filled($v)) {
                $ctxLines[] = ucfirst(str_replace('_', ' ', (string) $k)) . ': ' . $v;
            }
        }
        $ctxText = empty($ctxLines) ? 'None provided.' : implode("\n", $ctxLines);

        $system = "You are writing an email on behalf of Housing365 Property Management & Real Estate Brokerage. Tone: {$toneLabel}. Write clean plain text (no markdown bold/headers), polite greeting, clear action items, and Housing365 Team signature.";

        $prompt = "Recipient Role: {$recipientRole}\n"
            . "Recipient Name: " . ($recipientName !== '' ? $recipientName : 'Valued Client') . "\n"
            . "Existing Subject (if any): " . ($subject !== '' ? $subject : '(Suggest a crisp subject)') . "\n"
            . "Staff Instructions: {$instructions}\n\n"
            . "Linked CRM Context:\n{$ctxText}";

        $response = $this->gemini->generateStructuredJson(
            input: $prompt,
            schema: $schema,
            systemInstruction: $system,
            generationConfig: ['thinking_level' => 'low', 'temperature' => 0.4],
        );

        $data = $response['data'];

        return [
            'subject' => trim((string) ($data['subject'] ?? $subject)),
            'body' => trim((string) ($data['body'] ?? '')),
            'interaction_id' => $response['interaction_id'],
        ];
    }

    /**
     * Build a structured plain-text representation of the thread and CRM snapshot.
     *
     * @param  array<string, mixed>  $contextSummary
     */
    protected function buildThreadContextBlock(
        CrmMailThread $thread,
        array $contextSummary = [],
        bool $includeInternalNotes = true,
    ): string {
        $lines = [
            "Subject: {$thread->subject}",
            'Participant: ' . ($thread->participant_name ?: 'Unknown') . " <{$thread->participant_email}>",
            'Contact Role: ' . ucfirst((string) ($thread->contact?->contact_type ?: 'unlinked')),
            'Channel: ' . ($thread->channel ?: 'email'),
        ];

        if ($thread->property) {
            $lines[] = "Property: {$thread->property->title} ({$thread->property->address}, {$thread->property->city})";
        }
        if ($thread->unit) {
            $lines[] = "Unit: {$thread->unit->unit_number}";
        }
        if ($thread->lease) {
            $lines[] = "Lease: {$thread->lease->lease_number} (Status: {$thread->lease->status}, Monthly Rent: \${$thread->lease->monthly_rent})";
        }
        if ($thread->workOrder) {
            $lines[] = "Work Order: {$thread->workOrder->ticket_number} — {$thread->workOrder->title} (Status: {$thread->workOrder->status}, Priority: {$thread->workOrder->priority})";
        }
        if ($thread->transaction) {
            $lines[] = "SkySlope Transaction: {$thread->transaction->file_number} — {$thread->transaction->title} (Stage: {$thread->transaction->stage})";
        }
        if (isset($contextSummary['balance_due'])) {
            $lines[] = 'Receivables Due: $' . number_format((float) $contextSummary['balance_due'], 2);
        }
        if (isset($contextSummary['open_work_orders'])) {
            $lines[] = 'Open Work Orders Count: ' . (int) $contextSummary['open_work_orders'];
        }

        $lines[] = '';
        $lines[] = '--- CONVERSATION HISTORY (Chronological) ---';

        $messages = $thread->messages->sortBy('id')->take(-20);
        foreach ($messages as $msg) {
            /** @var CrmMailMessage $msg */
            $isNote = $msg->channel === CrmMailThread::CHANNEL_INTERNAL_NOTE;
            if ($isNote && ! $includeInternalNotes) {
                continue;
            }
            $tag = $isNote
                ? 'Internal Staff Note'
                : ($msg->direction === 'outbound' ? 'Staff Outbound' : 'Inbound');
            $timestamp = ($msg->sent_at ?? $msg->received_at ?? $msg->created_at)?->format('Y-m-d H:i') ?? '';
            $sender = $msg->from_name ?: $msg->from_email;
            $body = Str::limit(trim((string) $msg->body_text), 1800);
            $attCount = is_array($msg->attachments) ? count($msg->attachments) : 0;
            $attSuffix = $attCount > 0 ? " [{$attCount} attachment(s)]" : '';
            $lines[] = "[{$timestamp}] ({$tag}) {$sender}{$attSuffix}:\n{$body}";
        }

        return implode("\n", $lines);
    }
}
