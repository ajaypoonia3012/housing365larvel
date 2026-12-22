<?php

namespace App\Crm\Transactions\Filament\Resources\CrmTransactions\Pages;

use App\Crm\Transactions\Filament\Resources\CrmTransactions\CrmTransactionResource;
use App\Crm\Transactions\Models\ChecklistTemplate;
use App\Crm\Transactions\Services\TransactionComplianceService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCrmTransaction extends EditRecord
{
    protected static string $resource = CrmTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyChecklistTemplate')
                ->label('Apply Checklist Template')
                ->icon(Heroicon::ClipboardDocumentList)
                ->form([
                    Select::make('template_id')
                        ->label('Checklist Template')
                        ->options(fn () => ChecklistTemplate::where('is_active', true)->pluck('name', 'id'))
                        ->required(),
                ])
                ->action(function (array $data, TransactionComplianceService $service): void {
                    $template = ChecklistTemplate::find($data['template_id']);
                    $added = $service->populateChecklistFromTemplate($this->record, $template, auth()->user());
                    Notification::make()->title("Added {$added} checklist items")->success()->send();
                }),
            DeleteAction::make(),
        ];
    }
}
