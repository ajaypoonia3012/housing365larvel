<?php

namespace App\Crm\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Contacts\Models\RentalApplication;
use App\Core\Models\Inquiry;
use App\Core\Audit\CrmAuditService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class PipelineKanbanPage extends Page
{
    use ChecksPagePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.pipeline_kanban';
    }
    protected static string|BackedEnum|null $navigationIcon = Heroicon::ViewColumns;
    protected static \UnitEnum|string|null $navigationGroup = 'Pipeline & Comms';

    protected static ?string $navigationLabel = 'Pipeline Kanban';

    protected static ?string $title = 'Pipeline Kanban Board';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.crm.pages.pipeline-kanban';

    public string $board = 'applications';

    public function setBoard(string $board): void
    {
        if (in_array($board, ['applications', 'transactions', 'inquiries'], true)) {
            $this->board = $board;
        }
    }

    public function moveApplicationStage(int $id, string $newStage): void
    {
        if (! (auth()->user()?->hasModulePermission('crm.pipeline_kanban') ?? false)) {
            abort(403);
        }

        $app = RentalApplication::findOrFail($id);
        if (! array_key_exists($newStage, RentalApplication::statuses())) {
            return;
        }

        $old = ['status' => $app->status];
        $app->update(['status' => $newStage]);
        app(CrmAuditService::class)->log(auth()->user(), $app, 'application_stage_moved', $old, ['status' => $newStage]);

        Notification::make()->title("Application #{$app->id} moved to " . RentalApplication::statuses()[$newStage])->success()->send();
    }

    public function moveTransactionStage(int $id, string $newStage): void
    {
        $tx = CrmTransaction::findOrFail($id);
        Gate::authorize('update', $tx);

        if (! array_key_exists($newStage, CrmTransaction::stages())) {
            return;
        }

        $old = ['stage' => $tx->stage];
        $tx->update(['stage' => $newStage]);
        app(CrmAuditService::class)->log(auth()->user(), $tx, 'transaction_stage_moved', $old, ['stage' => $newStage]);

        Notification::make()->title("Transaction {$tx->file_number} moved to " . CrmTransaction::stages()[$newStage])->success()->send();
    }

    public function moveInquiryStage(int $id, string $newStage): void
    {
        if (! (auth()->user()?->hasModulePermission('crm.pipeline_kanban') ?? false)) {
            abort(403);
        }

        $allowedStages = ['new', 'contact_made', 'showing_scheduled', 'application_received', 'lease_signed'];
        if (! in_array($newStage, $allowedStages, true)) {
            return;
        }

        $inquiry = Inquiry::findOrFail($id);
        $old = ['stage' => $inquiry->stage];
        $inquiry->update(['stage' => $newStage]);
        app(CrmAuditService::class)->log(auth()->user(), $inquiry, 'inquiry_stage_moved', $old, ['stage' => $newStage]);

        Notification::make()->title("Lead {$inquiry->name} moved to {$newStage}")->success()->send();
    }

    public function getColumnsProperty(): array
    {
        $user = auth()->user();

        if ($this->board === 'transactions') {
            $stages = CrmTransaction::stages();
            $txQuery = CrmTransaction::with(['property', 'primaryContact'])->latest()->limit(250);
            if ($user && ! $user->isPropertyManagerOrAdmin() && ! $user->isAccountantOrAdmin()) {
                $txQuery->where('lead_agent_id', $user->id);
            }
            $items = $txQuery->get()->groupBy('stage');

            return collect($stages)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'cards' => ($items->get($key) ?? collect())->map(fn (CrmTransaction $tx) => [
                    'id' => $tx->id,
                    'title' => $tx->title,
                    'subtitle' => "{$tx->file_number} • " . ($tx->primaryContact?->full_name ?? 'No Client'),
                    'meta' => $tx->property?->title ?? $tx->property_address ?? '—',
                    'badge' => CrmTransaction::complianceStatuses()[$tx->compliance_status] ?? $tx->compliance_status,
                    'url' => url("/crm/crm-transactions/{$tx->id}/edit"),
                ])->all(),
            ])->values()->all();
        }

        if ($this->board === 'inquiries') {
            $stages = [
                'new' => 'New Leads',
                'contact_made' => 'Contact Made',
                'showing_scheduled' => 'Showing / Consultation',
                'application_received' => 'Application / Proposal',
                'lease_signed' => 'Won / Onboarded',
            ];
            $items = Inquiry::latest()->limit(250)->get()->groupBy('stage');

            return collect($stages)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'cards' => ($items->get($key) ?? collect())->map(fn (Inquiry $inq) => [
                    'id' => $inq->id,
                    'title' => $inq->name,
                    'subtitle' => ucfirst((string) $inq->lead_type) . ' • ' . ($inq->email ?? ''),
                    'meta' => $inq->city ?? $inq->source ?? 'Website',
                    'badge' => strtoupper((string) $inq->priority),
                    'url' => url("/admin/inquiries/{$inq->id}/edit"),
                ])->all(),
            ])->values()->all();
        }

        $stages = [
            RentalApplication::STATUS_SUBMITTED => 'Submitted',
            RentalApplication::STATUS_SCREENING => 'Screening',
            RentalApplication::STATUS_CONDITIONALLY_APPROVED => 'Conditional',
            RentalApplication::STATUS_APPROVED => 'Approved',
            RentalApplication::STATUS_REJECTED => 'Rejected',
        ];
        $items = RentalApplication::with(['applicant', 'property'])->latest()->limit(250)->get()->groupBy('status');

        return collect($stages)->map(fn (string $label, string $key) => [
            'key' => $key,
            'label' => $label,
            'cards' => ($items->get($key) ?? collect())->map(fn (RentalApplication $app) => [
                'id' => $app->id,
                'title' => $app->applicant?->full_name ?? "Applicant #{$app->id}",
                'subtitle' => $app->property?->title ?? 'Property',
                'meta' => $app->monthly_income ? '$' . number_format((float) $app->monthly_income, 0) . '/mo income' : 'Income N/A',
                'badge' => $app->credit_score_band ?? 'Pending Credit',
                'url' => url("/crm/rental-applications/{$app->id}/edit"),
            ])->all(),
        ])->values()->all();
    }
}
