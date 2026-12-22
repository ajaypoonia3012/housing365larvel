<?php

namespace App\Portal\Filament\Resources\PortalLeases;

use App\Portal\Filament\Resources\PortalLeases\Pages\ListPortalLeases;
use App\Crm\Leasing\Models\Lease;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class PortalLeaseResource extends Resource
{
    protected static ?string $model = Lease::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentDuplicate;

    protected static ?string $navigationLabel = 'My Leases';

    protected static ?string $modelLabel = 'Lease';

    protected static ?int $navigationSort = 1;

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
            return parent::getEloquentQuery();
        }

        if (! $contact) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        if ($user->isOwner()) {
            $propertyIds = $contact->ownedProperties()->pluck('properties.id');

            return parent::getEloquentQuery()->whereIn('property_id', $propertyIds);
        }

        return parent::getEloquentQuery()->whereHas('tenants', fn (Builder $q) => $q->where('crm_contacts.id', $contact->id));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['property', 'unit']))
            ->columns([
                TextColumn::make('lease_number')->weight('bold'),
                TextColumn::make('property.title')->label('Property'),
                TextColumn::make('unit.unit_number')->label('Unit')->placeholder('—'),
                TextColumn::make('monthly_rent')->money('USD'),
                TextColumn::make('start_date')->date('M d, Y'),
                TextColumn::make('end_date')->date('M d, Y')->placeholder('Month-to-Month'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Lease::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => $state === Lease::STATUS_ACTIVE ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('utilities')
                    ->label('Utilities & Info')
                    ->icon(Heroicon::Bolt)
                    ->color('info')
                    ->visible(fn (Lease $record): bool => $record->unit !== null)
                    ->modalHeading(fn (Lease $record): string => 'Unit ' . ($record->unit?->unit_number ?? '') . ' — Utility Providers')
                    ->modalContent(function (Lease $record): HtmlString {
                        $utils = $record->unit?->resolvedUtilityProviders() ?? [];
                        $rows = [
                            ['Electricity / Hydro', $utils['electricity_provider'] ?? '—', $utils['electricity_meter'] ?? '—', ! empty($utils['electricity_included']) ? 'Included in Rent' : 'Tenant Pays'],
                            ['Gas / Heat', $utils['gas_provider'] ?? '—', $utils['gas_meter'] ?? '—', ! empty($utils['gas_included']) ? 'Included in Rent' : 'Tenant Pays'],
                            ['Water / Sewer', $utils['water_provider'] ?? '—', $utils['water_meter'] ?? '—', ! empty($utils['water_included']) ? 'Included in Rent' : 'Tenant Pays'],
                            ['Internet / Fibre', $utils['internet_provider'] ?? '—', '—', ! empty($utils['internet_included']) ? 'Included in Rent' : 'Tenant Arranged'],
                            ['Trash / Waste', $utils['trash_provider'] ?? '—', '—', ! empty($utils['trash_included']) ? 'Included in Rent' : 'Tenant Arranged'],
                        ];

                        $tbody = '';
                        foreach ($rows as [$service, $provider, $meter, $resp]) {
                            $tbody .= '<tr>'
                                . '<td style="padding:8px 10px;border-bottom:1px solid #E2E8F0;font-weight:700;color:#03234B;">' . e($service) . '</td>'
                                . '<td style="padding:8px 10px;border-bottom:1px solid #E2E8F0;">' . e($provider !== '' ? $provider : 'Not specified') . '</td>'
                                . '<td style="padding:8px 10px;border-bottom:1px solid #E2E8F0;font-family:monospace;font-size:12px;">' . e($meter !== '' ? $meter : '—') . '</td>'
                                . '<td style="padding:8px 10px;border-bottom:1px solid #E2E8F0;">' . e($resp) . '</td>'
                                . '</tr>';
                        }

                        $notes = ! empty($utils['utility_notes'])
                            ? '<div style="margin-top:12px;padding:10px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;font-size:13px;color:#334155;"><strong>Notes:</strong> ' . e($utils['utility_notes']) . '</div>'
                            : '';

                        return new HtmlString(
                            '<div style="font-size:13px;">'
                            . '<div style="margin-bottom:10px;color:#475569;"><strong>Responsibility Summary:</strong> ' . e($utils['responsibility'] ?? 'Tenant Pays All') . '</div>'
                            . '<table style="width:100%;border-collapse:collapse;text-align:left;">'
                            . '<thead><tr style="background:#F1F5F9;font-size:11px;text-transform:uppercase;color:#64748B;">'
                            . '<th style="padding:8px 10px;">Utility</th><th style="padding:8px 10px;">Provider</th><th style="padding:8px 10px;">Meter / Account</th><th style="padding:8px 10px;">Billing</th>'
                            . '</tr></thead><tbody>' . $tbody . '</tbody></table>'
                            . $notes
                            . '</div>'
                        );
                    })
                    ->modalSubmitAction(false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalLeases::route('/'),
        ];
    }
}
