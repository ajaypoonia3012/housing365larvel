<?php

namespace App\Portal\Filament\Resources\PortalInvoices;

use App\Portal\Filament\Resources\PortalInvoices\Pages\ListPortalInvoices;
use App\Crm\Accounting\Models\CrmInvoice;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PortalInvoiceResource extends Resource
{
    protected static ?string $model = CrmInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ReceiptPercent;

    protected static ?string $navigationLabel = 'Rent & Invoices';

    protected static ?string $modelLabel = 'Invoice';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $contact = $user?->contact;

        if (! $user) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        if ($user->isBrokerOrAdmin()) {
            return parent::getEloquentQuery()->with(['property']);
        }

        if (! $contact) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        if ($user->isOwner()) {
            $propertyIds = $contact->ownedProperties()->pluck('properties.id');

            return parent::getEloquentQuery()
                ->with(['property'])
                ->whereIn('property_id', $propertyIds)
                ->where('status', '!=', CrmInvoice::STATUS_DRAFT);
        }

        return parent::getEloquentQuery()
            ->with(['property'])
            ->where('contact_id', $contact->id)
            ->where('status', '!=', CrmInvoice::STATUS_DRAFT);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')->weight('bold'),
                TextColumn::make('description')->limit(32),
                TextColumn::make('property.title')->label('Property')->limit(24),
                TextColumn::make('total_amount')->money('USD'),
                TextColumn::make('amount_paid')->money('USD'),
                TextColumn::make('due_date')->date('M d, Y')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmInvoice::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        CrmInvoice::STATUS_PAID => 'success',
                        CrmInvoice::STATUS_PARTIAL => 'warning',
                        CrmInvoice::STATUS_OVERDUE => 'danger',
                        default => 'info',
                    }),
            ])
            ->recordActions([
                Action::make('payOnline')
                    ->label('Pay Online')
                    ->icon(Heroicon::CreditCard)
                    ->color('success')
                    ->visible(fn (CrmInvoice $record): bool => $record->direction === CrmInvoice::DIRECTION_RECEIVABLE
                        && $record->balance_due > 0
                        && in_array($record->status, [CrmInvoice::STATUS_OPEN, CrmInvoice::STATUS_PARTIAL, CrmInvoice::STATUS_OVERDUE], true))
                    ->url(fn (CrmInvoice $record): string => route('portal.invoices.checkout', $record)),
            ])
            ->defaultSort('due_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalInvoices::route('/'),
        ];
    }
}
