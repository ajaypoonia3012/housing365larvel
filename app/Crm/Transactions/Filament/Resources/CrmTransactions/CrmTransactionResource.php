<?php

namespace App\Crm\Transactions\Filament\Resources\CrmTransactions;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Transactions\Filament\Resources\CrmTransactions\Pages\CreateCrmTransaction;
use App\Crm\Transactions\Filament\Resources\CrmTransactions\Pages\EditCrmTransaction;
use App\Crm\Transactions\Filament\Resources\CrmTransactions\Pages\ListCrmTransactions;
use App\Crm\Transactions\Filament\Resources\CrmTransactions\RelationManagers\ChecklistItemsRelationManager;
use App\Crm\Transactions\Filament\Resources\CrmTransactions\RelationManagers\PartiesRelationManager;
use App\Crm\Filament\Resources\Shared\ActivitiesRelationManager;
use App\Crm\Filament\Resources\Shared\MailThreadsRelationManager;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CrmTransactionResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.transactions';
    }
    protected static ?string $model = CrmTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ShieldCheck;
    protected static \UnitEnum|string|null $navigationGroup = 'Transactions & Vault';

    protected static ?string $navigationLabel = 'Transactions & Files';

    protected static ?string $modelLabel = 'Transaction File';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && ! $user->isPropertyManagerOrAdmin() && ! $user->isAccountantOrAdmin()) {
            $query->where('lead_agent_id', $user->id);
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        $query = static::getModel()::whereIn('compliance_status', [
            CrmTransaction::COMPLIANCE_PENDING_REVIEW,
            CrmTransaction::COMPLIANCE_REVISION_REQUIRED,
        ]);

        $user = auth()->user();
        if ($user && ! $user->isPropertyManagerOrAdmin() && ! $user->isAccountantOrAdmin()) {
            $query->where('lead_agent_id', $user->id);
        }

        $count = $query->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Transaction File')->schema([
                Grid::make(3)->schema([
                    TextInput::make('file_number')
                        ->default(fn () => 'TX-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)))
                        ->required()
                        ->unique(ignoreRecord: true),
                    Select::make('transaction_type')
                        ->options(CrmTransaction::transactionTypes())
                        ->default(CrmTransaction::TYPE_LEASE_LISTING)
                        ->required(),
                    Select::make('stage')
                        ->options(CrmTransaction::stages())
                        ->default('intake')
                        ->required(),
                    TextInput::make('title')->required()->columnSpan(2),
                    Select::make('compliance_status')
                        ->options(CrmTransaction::complianceStatuses())
                        ->default(CrmTransaction::COMPLIANCE_INCOMPLETE)
                        ->disabled()
                        ->dehydrated(),
                    Select::make('property_id')
                        ->relationship('property', 'title')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->nullable(),
                    Select::make('unit_id')
                        ->label('Unit (Optional)')
                        ->options(fn (Get $get) => CrmUnit::when($get('property_id'), fn ($q, $pid) => $q->where('property_id', $pid))
                            ->with('property')
                            ->get()
                            ->mapWithKeys(fn (CrmUnit $u) => [$u->id => $u->display_label]))
                        ->searchable()
                        ->nullable(),
                    Select::make('lease_id')
                        ->label('Linked Lease (Optional)')
                        ->options(fn (Get $get) => Lease::when($get('property_id'), fn ($q, $pid) => $q->where('property_id', $pid))
                            ->pluck('lease_number', 'id'))
                        ->searchable()
                        ->nullable(),
                    TextInput::make('property_address')->columnSpanFull(),
                ]),
            ]),
            Section::make('Parties, Financials & Key Dates')->schema([
                Grid::make(3)->schema([
                    Select::make('primary_contact_id')
                        ->label('Primary Client / Contact')
                        ->relationship('primaryContact', 'first_name')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Select::make('lead_agent_id')
                        ->label('Lead Agent')
                        ->options(fn () => User::whereIn('role', User::STAFF_ROLES)->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                    Select::make('managing_broker_id')
                        ->label('Reviewing Broker')
                        ->options(fn () => User::whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_BROKER])->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                    TextInput::make('deal_value')->numeric()->prefix('$'),
                    TextInput::make('gross_commission')->numeric()->prefix('$'),
                    TextInput::make('agent_split_percent')->numeric()->suffix('%')->default(70),
                    DatePicker::make('closing_date'),
                    DatePicker::make('possession_date'),
                    Textarea::make('notes')->rows(2)->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['leadAgent']))
            ->columns([
                TextColumn::make('file_number')->searchable()->weight('bold'),
                TextColumn::make('title')->searchable()->limit(30),
                TextColumn::make('transaction_type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmTransaction::transactionTypes()[$state] ?? ucfirst((string) $state)),
                TextColumn::make('stage')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmTransaction::stages()[$state] ?? ucfirst((string) $state)),
                TextColumn::make('compliance_status')
                    ->label('Compliance')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmTransaction::complianceStatuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        CrmTransaction::COMPLIANCE_APPROVED => 'success',
                        CrmTransaction::COMPLIANCE_PENDING_REVIEW => 'info',
                        CrmTransaction::COMPLIANCE_REVISION_REQUIRED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('leadAgent.name')->label('Agent')->placeholder('Unassigned'),
                TextColumn::make('closing_date')->date('M d, Y')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('transaction_type')->options(CrmTransaction::transactionTypes()),
                SelectFilter::make('compliance_status')->options(CrmTransaction::complianceStatuses()),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ChecklistItemsRelationManager::class,
            PartiesRelationManager::class,
            MailThreadsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmTransactions::route('/'),
            'create' => CreateCrmTransaction::route('/create'),
            'edit' => EditCrmTransaction::route('/{record}/edit'),
        ];
    }
}
