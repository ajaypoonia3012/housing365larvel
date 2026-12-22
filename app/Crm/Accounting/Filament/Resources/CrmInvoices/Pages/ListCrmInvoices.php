<?php

namespace App\Crm\Accounting\Filament\Resources\CrmInvoices\Pages;

use App\Crm\Accounting\Filament\Resources\CrmInvoices\CrmInvoiceResource;
use App\Crm\Accounting\Services\AccountingService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCrmInvoices extends ListRecords
{
    protected static string $resource = CrmInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateRentRoll')
                ->label('Generate Monthly Rent Roll')
                ->icon(Heroicon::CalendarDays)
                ->color('info')
                ->form([
                    TextInput::make('month')
                        ->label('Billing Month (YYYY-MM)')
                        ->default(now()->format('Y-m'))
                        ->required(),
                ])
                ->action(function (array $data, AccountingService $accounting): void {
                    $billingMonth = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();
                    $result = $accounting->generateMonthlyRentInvoices($billingMonth, auth()->user());

                    Notification::make()
                        ->title("Rent Roll ({$billingMonth->format('M Y')}): {$result['created']} created, {$result['skipped']} skipped")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
