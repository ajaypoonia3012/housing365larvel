<?php

namespace App\Crm\Leasing\Filament\Resources\Leases;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Leasing\Filament\Resources\Leases\Pages\CreateLease;
use App\Crm\Leasing\Filament\Resources\Leases\Pages\EditLease;
use App\Crm\Leasing\Filament\Resources\Leases\Pages\ListLeases;
use App\Crm\Filament\Resources\Shared\ActivitiesRelationManager;
use App\Crm\Filament\Resources\Shared\MailThreadsRelationManager;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Esign\Services\ESignatureService;
use App\Crm\Leasing\Services\LeaseLifecycleService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class LeaseResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.leases';
    }
    protected static ?string $model = Lease::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentDuplicate;
    protected static \UnitEnum|string|null $navigationGroup = 'Property Operations';

    protected static ?string $navigationLabel = 'Leases';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Lease Agreement')->schema([
                Grid::make(3)->schema([
                    TextInput::make('lease_number')
                        ->default(fn () => 'LSE-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)))
                        ->required()
                        ->unique(ignoreRecord: true),
                    Select::make('property_id')
                        ->relationship('property', 'title')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required(),
                    Select::make('unit_id')
                        ->label('Unit')
                        ->options(fn (Get $get) => CrmUnit::when($get('property_id'), fn ($q, $pid) => $q->where('property_id', $pid))
                            ->with('property')
                            ->get()
                            ->mapWithKeys(fn (CrmUnit $u) => [$u->id => $u->display_label]))
                        ->searchable()
                        ->nullable(),
                    Select::make('lease_type')->options(Lease::leaseTypes())->default('fixed')->required(),
                    Select::make('status')->options(Lease::statuses())->default(Lease::STATUS_ACTIVE)->required(),
                    Select::make('tenants')
                        ->relationship('tenants', 'first_name')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                        ->multiple()
                        ->preload()
                        ->searchable(),
                    DatePicker::make('start_date')->required(),
                    DatePicker::make('end_date'),
                    DatePicker::make('move_in_date'),
                    TextInput::make('monthly_rent')->numeric()->prefix('$')->required(),
                    TextInput::make('prorated_rent')->label('Pro-Rated 1st Month')->numeric()->prefix('$'),
                    TextInput::make('security_deposit')->numeric()->prefix('$')->default(0),
                    TextInput::make('pet_deposit')->numeric()->prefix('$')->default(0),
                    TextInput::make('move_in_fee')->numeric()->prefix('$')->default(0),
                    TextInput::make('rent_due_day')->numeric()->default(1)->minValue(1)->maxValue(28),
                    TextInput::make('late_fee_amount')->numeric()->prefix('$')->default(50),
                    TextInput::make('late_fee_grace_days')->numeric()->default(5),
                    Toggle::make('auto_renew')->inline(false),
                    Textarea::make('terms_notes')->rows(3)->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['property', 'unit', 'tenants']))
            ->columns([
                TextColumn::make('lease_number')->searchable()->weight('bold'),
                TextColumn::make('property.title')->label('Property')->limit(28),
                TextColumn::make('unit.unit_number')->label('Unit')->placeholder('—'),
                TextColumn::make('tenants.full_name')->label('Tenants')->badge()->separator(','),
                TextColumn::make('monthly_rent')->money('USD')->sortable(),
                TextColumn::make('start_date')->date('M d, Y'),
                TextColumn::make('end_date')->date('M d, Y')->placeholder('Month-to-Month'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Lease::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        Lease::STATUS_ACTIVE, Lease::STATUS_RENEWED => 'success',
                        Lease::STATUS_NOTICE_TO_VACATE, Lease::STATUS_PENDING_SIGNATURE => 'warning',
                        Lease::STATUS_TERMINATED, Lease::STATUS_EXPIRED => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options(Lease::statuses()),
            ])
            ->recordActions([
                Action::make('sendEsign')
                    ->label('Send E-Sign')
                    ->icon(Heroicon::PencilSquare)
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (Lease $record): bool => $record->tenants()->whereNotNull('email')->exists())
                    ->action(function (Lease $record, ESignatureService $esign): void {
                        $tenant = $record->tenants()->whereNotNull('email')->firstOrFail();
                        $envelope = $esign->sendEnvelope($record, $tenant, "Residential Lease {$record->lease_number}", null, auth()->user());
                        Notification::make()->title("E-Sign envelope {$envelope->envelope_number} sent")->success()->send();
                    }),
                Action::make('activate')
                    ->label('Activate')
                    ->icon(Heroicon::CheckCircle)
                    ->color('success')
                    ->visible(fn (Lease $record): bool => (auth()->user()?->isPropertyManagerOrAdmin() ?? false)
                        && in_array($record->status, [Lease::STATUS_DRAFT, Lease::STATUS_PENDING_SIGNATURE], true))
                    ->action(function (Lease $record, LeaseLifecycleService $service): void {
                        if (! (auth()->user()?->isPropertyManagerOrAdmin() ?? false)) {
                            abort(403, 'Property Manager or Broker authorization required.');
                        }
                        $service->activateLease($record, auth()->user());
                        Notification::make()->title('Lease activated')->success()->send();
                    }),
                Action::make('terminate')
                    ->label('Terminate')
                    ->icon(Heroicon::XCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Lease $record): bool => (auth()->user()?->isPropertyManagerOrAdmin() ?? false)
                        && in_array($record->status, [Lease::STATUS_ACTIVE, Lease::STATUS_NOTICE_TO_VACATE], true))
                    ->action(function (Lease $record, LeaseLifecycleService $service): void {
                        if (! (auth()->user()?->isPropertyManagerOrAdmin() ?? false)) {
                            abort(403, 'Property Manager or Broker authorization required.');
                        }
                        $service->terminateLease($record, now(), auth()->user());
                        Notification::make()->title('Lease terminated and unit marked vacant')->warning()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MailThreadsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeases::route('/'),
            'create' => CreateLease::route('/create'),
            'edit' => EditLease::route('/{record}/edit'),
        ];
    }
}
