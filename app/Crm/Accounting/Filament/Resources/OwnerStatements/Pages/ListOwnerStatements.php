<?php

namespace App\Crm\Accounting\Filament\Resources\OwnerStatements\Pages;

use App\Crm\Accounting\Filament\Resources\OwnerStatements\OwnerStatementResource;
use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\Property;
use App\Crm\Accounting\Services\AccountingService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListOwnerStatements extends ListRecords
{
    protected static string $resource = OwnerStatementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateStatement')
                ->label('Generate Owner Statement')
                ->icon(Heroicon::Calculator)
                ->color('primary')
                ->form([
                    Select::make('property_id')
                        ->label('Property')
                        ->options(fn () => Property::pluck('title', 'id'))
                        ->searchable()
                        ->required(),
                    Select::make('owner_contact_id')
                        ->label('Owner Contact')
                        ->options(fn () => CrmContact::where('contact_type', CrmContact::TYPE_OWNER)->get()->mapWithKeys(fn ($c) => [$c->id => $c->full_name]))
                        ->searchable()
                        ->required(),
                    DatePicker::make('period_start')->default(now()->startOfMonth())->required(),
                    DatePicker::make('period_end')->default(now()->endOfMonth())->required(),
                ])
                ->action(function (array $data, AccountingService $accounting): void {
                    $property = Property::findOrFail($data['property_id']);
                    $owner = CrmContact::findOrFail($data['owner_contact_id']);
                    $statement = $accounting->generateOwnerStatement(
                        $property,
                        $owner,
                        Carbon::parse($data['period_start']),
                        Carbon::parse($data['period_end']),
                        auth()->user()
                    );

                    Notification::make()
                        ->title("Statement {$statement->statement_number} generated (Net: $" . number_format((float) $statement->net_payout, 2) . ')')
                        ->success()
                        ->send();
                }),
        ];
    }
}
