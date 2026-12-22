<?php

namespace App\Crm\Transactions\Services;

use App\Crm\Mailbox\Services\MailboxService;
use App\Core\Audit\CrmAuditService;
use App\Crm\Transactions\Models\ChecklistTemplate;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Core\Models\User;
use App\Crm\Transactions\Notifications\ComplianceRevisionNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TransactionComplianceService
{
    public function __construct(
        protected CrmAuditService $audit,
    ) {}

    public function populateChecklistFromTemplate(
        CrmTransaction $transaction,
        ?ChecklistTemplate $template = null,
        ?User $actor = null
    ): int {
        $template ??= ChecklistTemplate::where('transaction_type', $transaction->transaction_type)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        if (! $template) {
            return 0;
        }

        $created = 0;

        DB::transaction(function () use ($transaction, $template, $actor, &$created): void {
            $baseDate = $transaction->closing_date ?? now();

            foreach ($template->items()->orderBy('sort_order')->get() as $item) {
                $transaction->checklistItems()->create([
                    'title' => $item->title,
                    'category' => $item->category,
                    'is_required' => $item->is_required,
                    'status' => TransactionChecklistItem::STATUS_PENDING,
                    'due_date' => $baseDate->copy()->addDays($item->due_days_offset)->toDateString(),
                    'sort_order' => $item->sort_order,
                ]);
                $created++;
            }

            $this->recalculateComplianceStatus($transaction);

            $this->audit->log($actor, $transaction, 'checklist_populated', [], [
                'template_id' => $template->id,
                'items_created' => $created,
            ]);
        });

        return $created;
    }

    public function markItemSubmitted(TransactionChecklistItem $item, ?User $actor = null): void
    {
        $oldStatus = $item->status;
        $item->update(['status' => TransactionChecklistItem::STATUS_SUBMITTED]);

        $this->recalculateComplianceStatus($item->transaction);

        $this->audit->log($actor, $item->transaction, 'checklist_submitted', [
            'item_id' => $item->id,
            'status' => $oldStatus,
        ], [
            'item_id' => $item->id,
            'status' => TransactionChecklistItem::STATUS_SUBMITTED,
        ]);
    }

    public function reviewChecklistItem(
        TransactionChecklistItem $item,
        User $reviewer,
        string $decision,
        ?string $comment = null
    ): void {
        if (! in_array($decision, [
            TransactionChecklistItem::STATUS_APPROVED,
            TransactionChecklistItem::STATUS_NEEDS_REVISION,
            TransactionChecklistItem::STATUS_WAIVED,
        ], true)) {
            throw new InvalidArgumentException("Unsupported compliance review decision: {$decision}");
        }

        $transaction = $item->transaction;

        if (! $reviewer->hasModulePermission('crm.transactions_approve')) {
            throw new AuthorizationException('Compliance approval permission is required to approve or reject checklist items.');
        }

        // Enforce separation of duties: agents cannot approve their own compliance checklist unless super_admin.
        if (
            $transaction->lead_agent_id === $reviewer->id
            && $reviewer->role !== User::ROLE_SUPER_ADMIN
        ) {
            throw new AuthorizationException('Lead agents cannot review compliance on their own transaction file.');
        }

        if ($decision === TransactionChecklistItem::STATUS_NEEDS_REVISION && blank($comment)) {
            throw new InvalidArgumentException('A review comment is required when requesting revisions.');
        }

        DB::transaction(function () use ($item, $transaction, $reviewer, $decision, $comment): void {
            $oldStatus = $item->status;

            $item->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_comment' => $comment,
            ]);

            $newCompliance = $this->recalculateComplianceStatus($transaction);

            $event = match ($decision) {
                TransactionChecklistItem::STATUS_APPROVED => 'checklist_approved',
                TransactionChecklistItem::STATUS_NEEDS_REVISION => 'checklist_rejected',
                default => 'checklist_waived',
            };

            $this->audit->log($reviewer, $transaction, $event, [
                'item_id' => $item->id,
                'status' => $oldStatus,
            ], [
                'item_id' => $item->id,
                'status' => $decision,
                'review_comment' => $comment,
                'compliance_status' => $newCompliance,
            ]);

            if ($decision === TransactionChecklistItem::STATUS_NEEDS_REVISION && $transaction->leadAgent) {
                $transaction->leadAgent->notify(new ComplianceRevisionNotification($item->fresh('transaction')));
                app(MailboxService::class)->logSystemEmail(
                    $transaction->leadAgent->email,
                    $transaction->leadAgent->name,
                    "Compliance Revision Requested: {$transaction->file_number} — {$item->title}",
                    "Managing Broker requested a revision on checklist item \"{$item->title}\": {$comment}",
                    [
                        'transaction_id' => $transaction->id,
                        'property_id' => $transaction->property_id,
                        'unit_id' => $transaction->unit_id,
                        'lease_id' => $transaction->lease_id,
                        'contact_id' => $transaction->primary_contact_id,
                    ],
                    $reviewer
                );
            }
        });
    }

    public function recalculateComplianceStatus(CrmTransaction $transaction): string
    {
        $items = $transaction->checklistItems()->get();
        $requiredItems = $items->where('is_required', true);

        if ($requiredItems->isEmpty()) {
            $status = CrmTransaction::COMPLIANCE_INCOMPLETE;
        } elseif ($requiredItems->contains('status', TransactionChecklistItem::STATUS_NEEDS_REVISION)) {
            $status = CrmTransaction::COMPLIANCE_REVISION_REQUIRED;
        } elseif ($requiredItems->every(fn (TransactionChecklistItem $i): bool => in_array($i->status, [
            TransactionChecklistItem::STATUS_APPROVED,
            TransactionChecklistItem::STATUS_WAIVED,
        ], true))) {
            $status = CrmTransaction::COMPLIANCE_APPROVED;
        } elseif ($requiredItems->contains('status', TransactionChecklistItem::STATUS_SUBMITTED)) {
            $status = CrmTransaction::COMPLIANCE_PENDING_REVIEW;
        } else {
            $status = CrmTransaction::COMPLIANCE_INCOMPLETE;
        }

        if ($transaction->compliance_status !== $status) {
            $transaction->update(['compliance_status' => $status]);
        }

        return $status;
    }
}
