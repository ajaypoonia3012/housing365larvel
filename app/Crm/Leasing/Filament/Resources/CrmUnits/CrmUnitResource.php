<?php

namespace App\Crm\Leasing\Filament\Resources\CrmUnits;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Contacts\Filament\Resources\CrmContacts\CrmContactResource;
use App\Crm\Leasing\Filament\Resources\CrmUnits\Pages\CreateCrmUnit;
use App\Crm\Leasing\Filament\Resources\CrmUnits\Pages\EditCrmUnit;
use App\Crm\Leasing\Filament\Resources\CrmUnits\Pages\ListCrmUnits;
use App\Crm\Leasing\Filament\Resources\CrmUnits\RelationManagers\LeasesRelationManager;
use App\Crm\Leasing\Filament\Resources\Leases\LeaseResource;
use App\Crm\Filament\Resources\Shared\ActivitiesRelationManager;
use App\Crm\Filament\Resources\Shared\MailThreadsRelationManager;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class CrmUnitResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.units';
    }
    protected static ?string $model = CrmUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingOffice2;
    protected static \UnitEnum|string|null $navigationGroup = 'Property Operations';

    protected static ?string $navigationLabel = 'Units & Suites';

    protected static ?string $modelLabel = 'Unit';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Occupying Residents & Active Lease')
                ->description('Current residents occupying this unit and their active lease record.')
                ->visibleOn('edit')
                ->schema([
                    Placeholder::make('occupied_residents_summary')
                        ->label('')
                        ->content(function (?CrmUnit $record): HtmlString {
                            if (! $record) {
                                return new HtmlString('<div style="color:#64748B;">Save unit first to view residents.</div>');
                            }

                            $activeLeases = $record->leases()
                                ->with('tenants')
                                ->whereIn('status', [
                                    Lease::STATUS_ACTIVE,
                                    Lease::STATUS_PENDING_SIGNATURE,
                                    Lease::STATUS_NOTICE_TO_VACATE,
                                ])
                                ->orderByDesc('start_date')
                                ->get();

                            if ($activeLeases->isEmpty()) {
                                $createLeaseUrl = LeaseResource::getUrl('create');

                                return new HtmlString(
                                    '<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;padding:0.9rem 1rem;background:#F8FAFC;border:1px dashed #CBD5E1;border-radius:0.75rem;">'
                                    . '<div style="font-size:0.85rem;color:#475569;"><strong>Vacant Unit:</strong> No active or pending residents currently occupy this suite.</div>'
                                    . '<a href="' . e($createLeaseUrl) . '" style="font-size:0.78rem;font-weight:700;color:#0088CC;text-decoration:none;padding:0.4rem 0.85rem;background:#FFFFFF;border:1px solid #BAE6FD;border-radius:0.5rem;">+ Create Lease</a>'
                                    . '</div>'
                                );
                            }

                            $cards = '';
                            foreach ($activeLeases as $lease) {
                                $leaseUrl = LeaseResource::getUrl('edit', ['record' => $lease]);
                                $term = ($lease->start_date?->format('M d, Y') ?? '—') . ' → ' . ($lease->end_date?->format('M d, Y') ?? 'Month-to-Month');
                                $statusLabel = Lease::statuses()[$lease->status] ?? ucfirst((string) $lease->status);

                                $residentsHtml = '';
                                foreach ($lease->tenants as $tenant) {
                                    $contactUrl = CrmContactResource::getUrl('edit', ['record' => $tenant]);
                                    $roleLabel = ucfirst(str_replace('_', ' ', (string) ($tenant->pivot->role ?? 'resident')));
                                    $meta = collect([$tenant->email, $tenant->phone])->filter()->implode(' · ');

                                    $residentsHtml .= '<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;padding:0.55rem 0.75rem;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:0.6rem;">'
                                        . '<div>'
                                        . '<span style="font-weight:800;color:#03234B;font-size:0.86rem;">' . e($tenant->full_name) . '</span>'
                                        . ' <span style="font-size:0.65rem;font-weight:800;text-transform:uppercase;padding:0.15rem 0.45rem;border-radius:9999px;background:#E0F2FE;color:#0369A1;margin-left:0.3rem;">' . e($roleLabel) . '</span>'
                                        . ($meta !== '' ? '<div style="font-size:0.75rem;color:#64748B;margin-top:0.12rem;">' . e($meta) . '</div>' : '')
                                        . '</div>'
                                        . '<a href="' . e($contactUrl) . '" style="font-size:0.74rem;font-weight:700;color:#0088CC;text-decoration:none;">View Contact &rarr;</a>'
                                        . '</div>';
                                }

                                if ($residentsHtml === '') {
                                    $residentsHtml = '<div style="font-size:0.8rem;color:#64748B;">No tenant contacts linked on this lease yet.</div>';
                                }

                                $cards .= '<div style="padding:0.95rem 1rem;background:#F0F9FF;border:1px solid #BAE6FD;border-radius:0.8rem;margin-bottom:0.65rem;">'
                                    . '<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.65rem;">'
                                    . '<div>'
                                    . '<span style="font-weight:800;color:#03234B;font-size:0.9rem;">Lease ' . e($lease->lease_number) . '</span>'
                                    . ' <span style="font-size:0.68rem;font-weight:800;text-transform:uppercase;padding:0.16rem 0.5rem;border-radius:9999px;background:#DCFCE7;color:#15803D;margin-left:0.35rem;">' . e($statusLabel) . '</span>'
                                    . '<div style="font-size:0.76rem;color:#475569;margin-top:0.15rem;">Term: ' . e($term) . ' &bull; Rent: $' . number_format((float) $lease->monthly_rent, 2) . '/mo</div>'
                                    . '</div>'
                                    . '<a href="' . e($leaseUrl) . '" style="font-size:0.76rem;font-weight:700;color:#FFFFFF;background:#03234B;padding:0.4rem 0.85rem;border-radius:0.5rem;text-decoration:none;">Open Lease &rarr;</a>'
                                    . '</div>'
                                    . '<div style="display:flex;flex-direction:column;gap:0.45rem;">' . $residentsHtml . '</div>'
                                    . '</div>';
                            }

                            return new HtmlString($cards);
                        })
                        ->columnSpanFull(),
                ]),

            Section::make('Unit Specification')->schema([
                Grid::make(3)->schema([
                    Select::make('property_id')
                        ->relationship('property', 'title')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required(),
                    TextInput::make('unit_number')->required()->maxLength(50)->placeholder('e.g. 402 or Suite B'),
                    TextInput::make('floor')->maxLength(30),
                    TextInput::make('bedrooms')->numeric()->default(1)->required(),
                    TextInput::make('bathrooms')->numeric()->step(0.5)->default(1.0)->required(),
                    TextInput::make('sqft')->numeric(),
                    TextInput::make('market_rent')->numeric()->prefix('$')->default(0)->required(),
                    Select::make('status')->options(CrmUnit::statuses())->default(CrmUnit::STATUS_VACANT)->required(),
                    TagsInput::make('amenities'),
                    Textarea::make('notes')->rows(2)->columnSpanFull(),
                ]),
            ]),

            Section::make('Utility Providers & Meters')
                ->description('Configure suite-level electricity, gas, water, internet, and trash providers, meter numbers, and rent inclusions.')
                ->headerActions([
                    Action::make('inheritPropertyUtilities')
                        ->label('Copy Defaults from Property')
                        ->icon(Heroicon::ArrowDownTray)
                        ->color('info')
                        ->action(function (Get $get, Set $set): void {
                            $propertyId = $get('property_id');
                            $property = $propertyId ? Property::find($propertyId) : null;
                            if (! $property) {
                                Notification::make()->title('Select a Property first')->warning()->send();

                                return;
                            }

                            $details = $property->details ?? [];
                            $set('utility_providers.responsibility', $details['utilities_responsibility'] ?? 'Tenant Pays All');
                            $set('utility_providers.electricity_provider', $details['electricity_provider'] ?? '');
                            $set('utility_providers.electricity_included', (bool) ($details['electricity_included'] ?? false));
                            $set('utility_providers.gas_provider', $details['gas_provider'] ?? '');
                            $set('utility_providers.gas_included', (bool) ($details['heat_included'] ?? false));
                            $set('utility_providers.water_provider', $details['water_provider'] ?? '');
                            $set('utility_providers.water_included', (bool) ($details['water_included'] ?? false));
                            $set('utility_providers.internet_included', (bool) ($details['internet_included'] ?? false));
                            $set('utility_providers.utility_notes', $details['utility_notes'] ?? '');

                            Notification::make()
                                ->title("Copied defaults from {$property->title}")
                                ->success()
                                ->send();
                        }),
                ])
                ->schema([
                    Select::make('utility_providers.responsibility')
                        ->label('Utilities Financial Responsibility')
                        ->options([
                            'Tenant Pays All' => 'Tenant Pays All Utilities',
                            'Water & Heat Included' => 'Water & Heat Included (Tenant pays Hydro)',
                            'All Inclusive' => 'All Inclusive (Landlord covers all utilities)',
                            'Custom Split' => 'Custom Split (See Utility Notes)',
                        ])
                        ->default('Tenant Pays All'),
                    Grid::make(3)->schema([
                        TextInput::make('utility_providers.electricity_provider')
                            ->label('Electricity / Hydro Provider')
                            ->placeholder('e.g. Toronto Hydro / BC Hydro'),
                        TextInput::make('utility_providers.electricity_meter')
                            ->label('Electric Meter / Account #')
                            ->placeholder('e.g. TH-101-8842'),
                        Toggle::make('utility_providers.electricity_included')
                            ->label('Electricity Included in Rent')
                            ->inline(false),
                    ]),
                    Grid::make(3)->schema([
                        TextInput::make('utility_providers.gas_provider')
                            ->label('Gas / Heat Provider')
                            ->placeholder('e.g. Enbridge Gas / FortisBC'),
                        TextInput::make('utility_providers.gas_meter')
                            ->label('Gas Meter / Account #')
                            ->placeholder('e.g. ENB-4421'),
                        Toggle::make('utility_providers.gas_included')
                            ->label('Heat / Gas Included in Rent')
                            ->inline(false),
                    ]),
                    Grid::make(3)->schema([
                        TextInput::make('utility_providers.water_provider')
                            ->label('Water / Sewer Provider')
                            ->placeholder('e.g. City of Toronto Water'),
                        TextInput::make('utility_providers.water_meter')
                            ->label('Water Meter #')
                            ->placeholder('e.g. BUILDING-MASTER'),
                        Toggle::make('utility_providers.water_included')
                            ->label('Water Included in Rent')
                            ->inline(false),
                    ]),
                    Grid::make(4)->schema([
                        TextInput::make('utility_providers.internet_provider')
                            ->label('Internet / Fibre Provider')
                            ->placeholder('e.g. Beanfield / Rogers'),
                        Toggle::make('utility_providers.internet_included')
                            ->label('Internet Included')
                            ->inline(false),
                        TextInput::make('utility_providers.trash_provider')
                            ->label('Trash / Waste Provider')
                            ->placeholder('e.g. Municipal Curbside'),
                        Toggle::make('utility_providers.trash_included')
                            ->label('Trash Included')
                            ->inline(false),
                    ]),
                    Textarea::make('utility_providers.utility_notes')
                        ->label('Utility Setup & Transfer Notes')
                        ->placeholder('e.g. Tenant must register Toronto Hydro account before move-in key release.')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['property', 'leases' => fn ($q) => $q->where('status', Lease::STATUS_ACTIVE)->with('tenants')])
                ->withCount(['workOrders as open_work_orders_count' => fn ($q) => $q->whereNotIn('status', [
                    WorkOrder::STATUS_COMPLETED,
                    WorkOrder::STATUS_CANCELLED,
                ])])
            )
            ->columns([
                TextColumn::make('property.title')->label('Property')->searchable()->limit(32),
                TextColumn::make('unit_number')->label('Unit #')->searchable()->weight('bold'),
                TextColumn::make('active_tenant')
                    ->label('Current Resident')
                    ->getStateUsing(function (CrmUnit $record): string {
                        $activeLease = $record->leases->first();
                        if (! $activeLease) {
                            return 'Vacant';
                        }

                        return $activeLease->tenants->pluck('full_name')->filter()->join(', ') ?: $activeLease->lease_number;
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Vacant' ? 'gray' : 'success'),
                TextColumn::make('bedrooms')->label('Beds'),
                TextColumn::make('bathrooms')->label('Baths'),
                TextColumn::make('market_rent')->money('USD')->sortable(),
                TextColumn::make('open_work_orders_count')
                    ->label('Open Tickets')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmUnit::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        CrmUnit::STATUS_OCCUPIED => 'success',
                        CrmUnit::STATUS_VACANT => 'info',
                        CrmUnit::STATUS_NOTICE_GIVEN, CrmUnit::STATUS_MAINTENANCE => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('property_id')->label('Property')->relationship('property', 'title')->searchable()->preload(),
                SelectFilter::make('status')->options(CrmUnit::statuses()),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LeasesRelationManager::class,
            MailThreadsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmUnits::route('/'),
            'create' => CreateCrmUnit::route('/create'),
            'edit' => EditCrmUnit::route('/{record}/edit'),
        ];
    }
}
