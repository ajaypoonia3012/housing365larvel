<?php

namespace App\Crm\Contacts\Filament\Resources\CrmTasks;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Contacts\Filament\Resources\CrmTasks\Pages\CreateCrmTask;
use App\Crm\Contacts\Filament\Resources\CrmTasks\Pages\EditCrmTask;
use App\Crm\Contacts\Filament\Resources\CrmTasks\Pages\ListCrmTasks;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Contacts\Models\CrmTask;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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

class CrmTaskResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.tasks';
    }
    protected static ?string $model = CrmTask::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckCircle;
    protected static \UnitEnum|string|null $navigationGroup = 'Pipeline & Comms';

    protected static ?string $navigationLabel = 'Tasks & Follow-ups';

    protected static ?string $modelLabel = 'Task';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::whereIn('status', ['open', 'in_progress'])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Task Details')->schema([
                Grid::make(3)->schema([
                    TextInput::make('title')->required()->columnSpan(2),
                    Select::make('priority')->options(CrmTask::priorities())->default('normal')->required(),
                    Select::make('status')->options(CrmTask::statuses())->default('open')->required(),
                    Select::make('assigned_to')
                        ->label('Assigned To')
                        ->options(fn () => User::whereIn('role', User::STAFF_ROLES)->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                    DateTimePicker::make('due_at'),
                    Select::make('taskable_type')
                        ->label('Related Module (Optional)')
                        ->options([
                            CrmContact::class => 'Contact',
                            CrmTransaction::class => 'Transaction File',
                            Lease::class => 'Lease',
                            WorkOrder::class => 'Work Order',
                        ])
                        ->live()
                        ->nullable(),
                    Select::make('taskable_id')
                        ->label('Related Record')
                        ->options(fn (Get $get): array => match ($get('taskable_type')) {
                            CrmContact::class => CrmContact::all()->mapWithKeys(fn ($c) => [$c->id => $c->full_name])->all(),
                            CrmTransaction::class => CrmTransaction::all()->mapWithKeys(fn ($t) => [$t->id => "{$t->file_number} — {$t->title}"])->all(),
                            Lease::class => Lease::pluck('lease_number', 'id')->all(),
                            WorkOrder::class => WorkOrder::all()->mapWithKeys(fn ($w) => [$w->id => "{$w->ticket_number} — {$w->title}"])->all(),
                            default => [],
                        })
                        ->searchable()
                        ->nullable(),
                    Textarea::make('description')->rows(3)->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold'),
                TextColumn::make('taskable_type')
                    ->label('Module')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : 'General')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('priority')->badge()->color(fn (?string $state): string => match ($state) {
                    'urgent' => 'danger',
                    'high' => 'warning',
                    default => 'info',
                }),
                TextColumn::make('status')->badge()->color(fn (?string $state): string => match ($state) {
                    'completed' => 'success',
                    'in_progress' => 'warning',
                    'cancelled' => 'gray',
                    default => 'info',
                }),
                TextColumn::make('assignee.name')->label('Assignee')->placeholder('Unassigned'),
                TextColumn::make('due_at')->dateTime('M d, Y h:i A')->sortable()->placeholder('No due date'),
            ])
            ->filters([
                SelectFilter::make('status')->options(CrmTask::statuses()),
                SelectFilter::make('priority')->options(CrmTask::priorities()),
            ])
            ->recordActions([
                Action::make('complete')
                    ->label('Complete')
                    ->icon(Heroicon::Check)
                    ->color('success')
                    ->visible(fn (CrmTask $record): bool => $record->status !== 'completed')
                    ->action(fn (CrmTask $record) => $record->update(['status' => 'completed', 'completed_at' => now()])),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmTasks::route('/'),
            'create' => CreateCrmTask::route('/create'),
            'edit' => EditCrmTask::route('/{record}/edit'),
        ];
    }
}
