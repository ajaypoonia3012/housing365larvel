<?php

namespace App\Crm\Leasing\Filament\Resources\CrmManagersLogs;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Leasing\Filament\Resources\CrmManagersLogs\Pages\CreateCrmManagersLog;
use App\Crm\Leasing\Filament\Resources\CrmManagersLogs\Pages\ListCrmManagersLogs;
use App\Crm\Leasing\Models\CrmManagersLog;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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

class CrmManagersLogResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.managers_log';
    }
    protected static ?string $model = CrmManagersLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;
    protected static \UnitEnum|string|null $navigationGroup = 'Property Operations';

    protected static ?string $navigationLabel = "Manager's Compliance Log";

    protected static ?string $modelLabel = "Manager's Log Entry";

    protected static ?int $navigationSort = 4;

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make("Immutable Manager's Log Entry (Cannot be edited or deleted once saved)")->schema([
                Grid::make(3)->schema([
                    Select::make('category')->options(CrmManagersLog::categories())->default('general')->required(),
                    Select::make('property_id')
                        ->relationship('property', 'title')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('unit_id', null);
                            $set('lease_id', null);
                        })
                        ->nullable(),
                    Select::make('unit_id')
                        ->label('Unit (Optional)')
                        ->options(fn (Get $get) => CrmUnit::query()
                            ->with('property')
                            ->when($get('property_id'), fn ($q, $propertyId) => $q->where('property_id', $propertyId))
                            ->get()
                            ->mapWithKeys(fn (CrmUnit $u) => [$u->id => $u->display_label]))
                        ->searchable()
                        ->nullable(),
                    Select::make('lease_id')
                        ->label('Lease (Optional)')
                        ->options(fn (Get $get) => Lease::query()
                            ->when($get('property_id'), fn ($q, $propertyId) => $q->where('property_id', $propertyId))
                            ->pluck('lease_number', 'id'))
                        ->searchable()
                        ->nullable(),
                    Select::make('contact_id')
                        ->label('Resident / Contact (Optional)')
                        ->relationship('contact', 'first_name')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                        ->searchable()
                        ->nullable(),
                    TextInput::make('subject')->required(),
                    Textarea::make('entry_body')->label('Log Entry Details')->rows(5)->required()->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('logged_at')->label('Timestamp')->dateTime('M d, Y h:i A')->sortable()->weight('bold'),
                TextColumn::make('category')->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmManagersLog::categories()[$state] ?? ucfirst((string) $state)),
                TextColumn::make('subject')->searchable()->limit(36),
                TextColumn::make('property.title')->label('Property')->placeholder('Portfolio-Wide')->limit(24),
                TextColumn::make('author.name')->label('Logged By')->placeholder('System'),
                TextColumn::make('addenda_count')->counts('addenda')->label('Addenda')->badge(),
            ])
            ->defaultSort('logged_at', 'desc')
            ->filters([
                SelectFilter::make('category')->options(CrmManagersLog::categories()),
            ])
            ->recordActions([
                Action::make('viewEntry')
                    ->label('Inspect')
                    ->icon(Heroicon::Eye)
                    ->modalHeading(fn (CrmManagersLog $record) => "Locked Log #{$record->id}: {$record->subject}")
                    ->modalContent(fn (CrmManagersLog $record) => view('filament.crm.managers-log-entry-modal', [
                        'log' => $record->load(['property', 'unit', 'contact', 'author', 'addenda.author']),
                    ]))
                    ->modalSubmitAction(false),
                Action::make('appendAddendum')
                    ->label('Add Addendum')
                    ->icon(Heroicon::PlusCircle)
                    ->color('info')
                    ->form([
                        Textarea::make('entry_body')->label('Follow-Up Addendum (Immutable)')->rows(4)->required(),
                    ])
                    ->action(function (CrmManagersLog $record, array $data): void {
                        CrmManagersLog::create([
                            'property_id' => $record->property_id,
                            'unit_id' => $record->unit_id,
                            'lease_id' => $record->lease_id,
                            'contact_id' => $record->contact_id,
                            'parent_log_id' => $record->id,
                            'category' => $record->category,
                            'subject' => "Addendum to #{$record->id}: {$record->subject}",
                            'entry_body' => $data['entry_body'],
                            'logged_at' => now(),
                        ]);

                        Notification::make()->title('Immutable addendum appended')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmManagersLogs::route('/'),
            'create' => CreateCrmManagersLog::route('/create'),
        ];
    }
}
