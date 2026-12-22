<?php

namespace App\Crm\Leasing\Filament\Resources\WorkOrders;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Filament\Resources\Shared\ActivitiesRelationManager;
use App\Crm\Filament\Resources\Shared\MailThreadsRelationManager;
use App\Crm\Leasing\Filament\Resources\WorkOrders\Pages\CreateWorkOrder;
use App\Crm\Leasing\Filament\Resources\WorkOrders\Pages\EditWorkOrder;
use App\Crm\Leasing\Filament\Resources\WorkOrders\Pages\ListWorkOrders;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\User;
use App\Crm\Accounting\Services\AccountingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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

class WorkOrderResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.work_orders';
    }
    protected static ?string $model = WorkOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::WrenchScrewdriver;
    protected static \UnitEnum|string|null $navigationGroup = 'Property Operations';

    protected static ?string $navigationLabel = 'Work Orders';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::whereNotIn('status', [WorkOrder::STATUS_COMPLETED, WorkOrder::STATUS_CANCELLED])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Work Order Request')->schema([
                Grid::make(3)->schema([
                    TextInput::make('ticket_number')
                        ->default(fn () => 'WO-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)))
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
                    Select::make('lease_id')
                        ->label('Linked Lease')
                        ->options(fn (Get $get) => Lease::when($get('property_id'), fn ($q, $pid) => $q->where('property_id', $pid))
                            ->pluck('lease_number', 'id'))
                        ->searchable()
                        ->nullable(),
                    TextInput::make('title')->required()->columnSpan(2),
                    Select::make('category')->options(WorkOrder::categories())->default('general')->required(),
                    Select::make('priority')->options(WorkOrder::priorities())->default('normal')->required(),
                    Select::make('status')->options(WorkOrder::statuses())->default(WorkOrder::STATUS_NEW)->required(),
                    Toggle::make('permission_to_enter')->inline(false),
                    Textarea::make('description')->rows(3)->required()->columnSpanFull(),
                ]),
            ]),
            Section::make('Vendor & Cost Tracking')->schema([
                Grid::make(3)->schema([
                    Select::make('vendor_contact_id')
                        ->label('Assigned Vendor')
                        ->options(fn () => CrmContact::where('contact_type', CrmContact::TYPE_VENDOR)->get()->mapWithKeys(fn ($c) => [$c->id => $c->full_name]))
                        ->searchable()
                        ->nullable(),
                    Select::make('assigned_to')
                        ->label('Internal Coordinator')
                        ->options(fn () => User::whereIn('role', User::STAFF_ROLES)->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                    DateTimePicker::make('scheduled_for'),
                    TextInput::make('estimated_cost')->numeric()->prefix('$'),
                    TextInput::make('actual_cost')->numeric()->prefix('$'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['property', 'vendor']))
            ->columns([
                TextColumn::make('ticket_number')->searchable()->weight('bold'),
                TextColumn::make('title')->searchable()->limit(30),
                TextColumn::make('property.title')->label('Property')->limit(24),
                TextColumn::make('priority')->badge()->color(fn (?string $state): string => match ($state) {
                    'emergency' => 'danger',
                    'high' => 'warning',
                    default => 'info',
                }),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => WorkOrder::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        WorkOrder::STATUS_COMPLETED => 'success',
                        WorkOrder::STATUS_AWAITING_OWNER_APPROVAL, WorkOrder::STATUS_IN_PROGRESS => 'warning',
                        WorkOrder::STATUS_CANCELLED => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('estimated_cost')->money('USD')->placeholder('—'),
                TextColumn::make('vendor.full_name')->label('Vendor')->placeholder('Unassigned'),
            ])
            ->filters([
                SelectFilter::make('status')->options(WorkOrder::statuses()),
                SelectFilter::make('priority')->options(WorkOrder::priorities()),
            ])
            ->recordActions([
                Action::make('createVendorInvoice')
                    ->label('Bill Vendor')
                    ->icon(Heroicon::ReceiptPercent)
                    ->color('info')
                    ->visible(fn (WorkOrder $record): bool => ((auth()->user()?->isAccountantOrAdmin() ?? false) || (auth()->user()?->isPropertyManagerOrAdmin() ?? false))
                        && $record->vendor_contact_id !== null
                        && ((float) ($record->actual_cost ?? $record->estimated_cost ?? 0)) > 0)
                    ->requiresConfirmation()
                    ->action(function (WorkOrder $record, AccountingService $accounting): void {
                        $user = auth()->user();
                        if (! $user || (! $user->isAccountantOrAdmin() && ! $user->isPropertyManagerOrAdmin())) {
                            abort(403, 'Accounting or Property Manager permissions required.');
                        }
                        $amount = (float) ($record->actual_cost ?? $record->estimated_cost ?? 0);
                        $invoice = $accounting->createInvoice([
                            'property_id' => $record->property_id,
                            'unit_id' => $record->unit_id,
                            'lease_id' => $record->lease_id,
                            'contact_id' => $record->vendor_contact_id,
                            'direction' => 'payable',
                            'category' => 'maintenance',
                            'description' => "Work Order {$record->ticket_number}: {$record->title}",
                            'issue_date' => now()->toDateString(),
                            'due_date' => now()->addDays(15)->toDateString(),
                            'subtotal' => $amount,
                            'total_amount' => $amount,
                        ], auth()->user());
                        Notification::make()->title("Vendor payable {$invoice->invoice_number} created")->success()->send();
                    }),
                Action::make('markCompleted')
                    ->label('Complete')
                    ->icon(Heroicon::Check)
                    ->color('success')
                    ->visible(fn (WorkOrder $record): bool => $record->status !== WorkOrder::STATUS_COMPLETED)
                    ->action(fn (WorkOrder $record) => $record->update([
                        'status' => WorkOrder::STATUS_COMPLETED,
                        'completed_at' => now(),
                    ])),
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
            'index' => ListWorkOrders::route('/'),
            'create' => CreateWorkOrder::route('/create'),
            'edit' => EditWorkOrder::route('/{record}/edit'),
        ];
    }
}
