<?php

namespace App\Crm\Accounting\Filament\Resources\CrmPayments;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Accounting\Filament\Resources\CrmPayments\Pages\ListCrmPayments;
use App\Crm\Accounting\Models\CrmPayment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CrmPaymentResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.payments';
    }
    protected static ?string $model = CrmPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;
    protected static \UnitEnum|string|null $navigationGroup = 'Accounting';

    protected static ?string $navigationLabel = 'Payments Ledger';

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

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['invoice', 'contact', 'property']))
            ->columns([
                TextColumn::make('payment_number')->searchable()->weight('bold'),
                TextColumn::make('invoice.invoice_number')->label('Invoice')->placeholder('—'),
                TextColumn::make('contact.full_name')->label('Contact')->searchable(['first_name', 'last_name']),
                TextColumn::make('property.title')->label('Property')->limit(24),
                TextColumn::make('direction')->badge()->color(fn (?string $state): string => $state === 'inbound' ? 'success' : 'warning'),
                TextColumn::make('amount')->money('USD')->sortable(),
                TextColumn::make('payment_method')->badge(),
                TextColumn::make('reference_number')->placeholder('—'),
                TextColumn::make('paid_at')->dateTime('M d, Y')->sortable(),
            ])
            ->defaultSort('paid_at', 'desc')
            ->filters([
                SelectFilter::make('direction')->options([
                    'inbound' => 'Inbound',
                    'outbound' => 'Outbound',
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmPayments::route('/'),
        ];
    }
}
