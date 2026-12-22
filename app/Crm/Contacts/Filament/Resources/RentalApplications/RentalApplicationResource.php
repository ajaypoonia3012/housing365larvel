<?php

namespace App\Crm\Contacts\Filament\Resources\RentalApplications;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Contacts\Filament\Resources\RentalApplications\Pages\CreateRentalApplication;
use App\Crm\Contacts\Filament\Resources\RentalApplications\Pages\EditRentalApplication;
use App\Crm\Contacts\Filament\Resources\RentalApplications\Pages\ListRentalApplications;
use App\Crm\Filament\Resources\Shared\ActivitiesRelationManager;
use App\Crm\Filament\Resources\Shared\MailThreadsRelationManager;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Contacts\Models\RentalApplication;
use App\Core\Models\User;
use App\Crm\Leasing\Services\LeaseLifecycleService;
use App\Crm\Leasing\Services\MoveInCalculatorService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RentalApplicationResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.rental_applications';
    }
    protected static ?string $model = RentalApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentCheck;
    protected static \UnitEnum|string|null $navigationGroup = 'Pipeline & Comms';

    protected static ?string $navigationLabel = 'Rental Applications';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::whereIn('status', [
            RentalApplication::STATUS_SUBMITTED,
            RentalApplication::STATUS_SCREENING,
        ])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Applicant & Property')->schema([
                Grid::make(3)->schema([
                    Select::make('property_id')
                        ->relationship('property', 'title')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required(),
                    Select::make('unit_id')
                        ->label('Unit (Optional)')
                        ->options(fn (Get $get) => CrmUnit::when($get('property_id'), fn ($q, $pid) => $q->where('property_id', $pid))
                            ->with('property')
                            ->get()
                            ->mapWithKeys(fn (CrmUnit $u) => [$u->id => $u->display_label]))
                        ->searchable()
                        ->nullable(),
                    Select::make('applicant_contact_id')
                        ->label('Applicant Contact')
                        ->relationship('applicant', 'first_name')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('status')
                        ->options(RentalApplication::statuses())
                        ->default(RentalApplication::STATUS_SUBMITTED)
                        ->required(),
                    DatePicker::make('desired_move_in_date'),
                    Select::make('assigned_to')
                        ->label('Leasing Agent')
                        ->options(fn () => User::whereIn('role', User::STAFF_ROLES)->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                ]),
            ]),
            Section::make('Screening, Fee & Income')->schema([
                Grid::make(3)->schema([
                    TextInput::make('monthly_income')->numeric()->prefix('$'),
                    TextInput::make('credit_score_band')->placeholder('e.g. 720-760'),
                    TextInput::make('employer_name'),
                    TextInput::make('occupants_count')->numeric()->default(1),
                    TagsInput::make('co_applicants')->label('Co-Applicants / Roommates'),
                    Toggle::make('has_pets')->inline(false),
                    Select::make('screening_status')->options(RentalApplication::screeningStatuses())->default('not_started'),
                    TextInput::make('credit_score')->numeric()->minValue(300)->maxValue(900),
                    TextInput::make('eviction_history')->placeholder('Clear / None / Details'),
                    TextInput::make('criminal_history')->placeholder('Clear / None / Details'),
                    Toggle::make('income_verified')->inline(false),
                    TextInput::make('application_fee_amount')->numeric()->prefix('$')->default(0),
                    Select::make('application_fee_status')->options(['waived' => 'Waived', 'unpaid' => 'Unpaid', 'paid' => 'Paid'])->default('waived'),
                    Textarea::make('screening_notes')->rows(3)->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['applicant', 'property', 'unit']))
            ->columns([
                TextColumn::make('applicant.full_name')->label('Applicant')->searchable(['first_name', 'last_name'])->weight('bold'),
                TextColumn::make('property.title')->label('Property')->limit(30),
                TextColumn::make('unit.unit_number')->label('Unit')->placeholder('Whole Property'),
                TextColumn::make('monthly_income')->money('USD')->placeholder('—'),
                TextColumn::make('screening_status')
                    ->label('Screening')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => RentalApplication::screeningStatuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        'passed' => 'success',
                        'conditional', 'in_progress' => 'warning',
                        'failed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => RentalApplication::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        RentalApplication::STATUS_APPROVED => 'success',
                        RentalApplication::STATUS_SCREENING, RentalApplication::STATUS_CONDITIONALLY_APPROVED => 'warning',
                        RentalApplication::STATUS_REJECTED, RentalApplication::STATUS_WITHDRAWN => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('desired_move_in_date')->date('M d, Y')->placeholder('Flexible'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(RentalApplication::statuses()),
            ])
            ->recordActions([
                Action::make('rawSnapshot')
                    ->label('Raw App')
                    ->icon(Heroicon::LockClosed)
                    ->color('gray')
                    ->modalHeading(fn (RentalApplication $record) => "Locked Application Snapshot #{$record->id}")
                    ->modalContent(fn (RentalApplication $record) => view('filament.crm.raw-application-snapshot', ['application' => $record]))
                    ->modalSubmitAction(false),
                Action::make('recordScreening')
                    ->label('Screening')
                    ->icon(Heroicon::ShieldCheck)
                    ->color('info')
                    ->form([
                        Select::make('screening_status')
                            ->options(RentalApplication::screeningStatuses())
                            ->default(fn (RentalApplication $record) => $record->screening_status ?? 'in_progress')
                            ->required(),
                        TextInput::make('credit_score')->numeric()->default(fn (RentalApplication $record) => $record->credit_score),
                        TextInput::make('eviction_history')->default(fn (RentalApplication $record) => $record->eviction_history ?? 'Clear'),
                        TextInput::make('criminal_history')->default(fn (RentalApplication $record) => $record->criminal_history ?? 'Clear'),
                        Toggle::make('income_verified')->default(fn (RentalApplication $record) => (bool) $record->income_verified),
                        Textarea::make('screening_notes')->rows(2)->default(fn (RentalApplication $record) => $record->screening_notes),
                    ])
                    ->action(function (RentalApplication $record, array $data): void {
                        $record->update(array_merge($data, [
                            'screened_by' => auth()->id(),
                            'screened_at' => now(),
                            'status' => $data['screening_status'] === 'passed'
                                ? RentalApplication::STATUS_APPROVED
                                : ($data['screening_status'] === 'failed' ? RentalApplication::STATUS_REJECTED : RentalApplication::STATUS_SCREENING),
                        ]));
                        Notification::make()->title('Screening evaluation saved')->success()->send();
                    }),
                Action::make('convertToLease')
                    ->label('Approve & Convert to Lease')
                    ->icon(Heroicon::DocumentCheck)
                    ->color('success')
                    ->visible(fn (RentalApplication $record): bool => ! $record->lease()->exists()
                        && $record->status !== RentalApplication::STATUS_REJECTED)
                    ->form([
                        DatePicker::make('start_date')
                            ->default(fn (RentalApplication $record) => $record->desired_move_in_date ?? now()->startOfMonth()->addMonth())
                            ->required(),
                        DatePicker::make('end_date')
                            ->default(fn (RentalApplication $record) => ($record->desired_move_in_date ?? now()->startOfMonth()->addMonth())->copy()->addYear()->subDay())
                            ->required(),
                        TextInput::make('monthly_rent')
                            ->numeric()
                            ->prefix('$')
                            ->default(fn (RentalApplication $record) => $record->unit?->market_rent ?? $record->property?->price ?? 0)
                            ->required(),
                        TextInput::make('prorated_rent')
                            ->label('Pro-Rated 1st Month Rent (Auto-calculated if mid-month)')
                            ->numeric()
                            ->prefix('$')
                            ->default(function (RentalApplication $record, MoveInCalculatorService $calc) {
                                $start = $record->desired_move_in_date ?? now()->startOfMonth()->addMonth();
                                $rent = (float) ($record->unit?->market_rent ?? $record->property?->price ?? 0);
                                $res = $calc->calculateProratedRent($rent, $start);

                                return $res['is_prorated'] ? $res['prorated_rent'] : null;
                            }),
                        TextInput::make('security_deposit')
                            ->numeric()
                            ->prefix('$')
                            ->default(fn (RentalApplication $record) => $record->unit?->market_rent ?? $record->property?->price ?? 0)
                            ->required(),
                        TextInput::make('pet_deposit')->numeric()->prefix('$')->default(0),
                        TextInput::make('move_in_fee')->numeric()->prefix('$')->default(0),
                    ])
                    ->action(function (RentalApplication $record, array $data, LeaseLifecycleService $service): void {
                        $lease = $service->convertApplicationToLease($record, $data, auth()->user());
                        Notification::make()
                            ->title("Lease {$lease->lease_number} created")
                            ->success()
                            ->send();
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
            'index' => ListRentalApplications::route('/'),
            'create' => CreateRentalApplication::route('/create'),
            'edit' => EditRentalApplication::route('/{record}/edit'),
        ];
    }
}
