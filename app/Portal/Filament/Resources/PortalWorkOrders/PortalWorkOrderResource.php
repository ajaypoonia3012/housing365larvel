<?php

namespace App\Portal\Filament\Resources\PortalWorkOrders;

use App\Portal\Filament\Resources\PortalWorkOrders\Pages\CreatePortalWorkOrder;
use App\Portal\Filament\Resources\PortalWorkOrders\Pages\ListPortalWorkOrders;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Audit\CrmAuditService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PortalWorkOrderResource extends Resource
{
    protected static ?string $model = WorkOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::WrenchScrewdriver;

    protected static ?string $navigationLabel = 'Maintenance Requests';

    protected static ?string $modelLabel = 'Maintenance Request';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user && $user->contact !== null && ($user->isTenant() || $user->isOwner());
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

            return parent::getEloquentQuery()->with(['property'])->whereIn('property_id', $propertyIds);
        }

        return parent::getEloquentQuery()->with(['property'])->where(function (Builder $q) use ($contact): void {
            $q->where('requested_by_contact_id', $contact->id)
                ->orWhereHas('lease.tenants', fn (Builder $lq) => $lq->where('crm_contacts.id', $contact->id));
        });
    }

    public static function form(Schema $schema): Schema
    {
        $contact = auth()->user()?->contact;
        $leaseOptions = $contact
            ? $contact->leases()->where('status', Lease::STATUS_ACTIVE)->with('property')->get()
                ->mapWithKeys(fn (Lease $l) => [$l->id => "{$l->property?->title} ({$l->lease_number})"])
                ->all()
            : [];

        return $schema->components([
            Section::make('Submit Maintenance Request')->schema([
                Grid::make(2)->schema([
                    Select::make('lease_id')
                        ->label('Lease / Property')
                        ->options($leaseOptions)
                        ->visible(fn () => auth()->user()?->isTenant() ?? false)
                        ->required(fn () => auth()->user()?->isTenant() ?? false),
                    Select::make('property_id')
                        ->label('Property')
                        ->options(fn () => $contact ? $contact->ownedProperties()->pluck('properties.title', 'properties.id') : [])
                        ->visible(fn () => auth()->user()?->isOwner() ?? false)
                        ->required(fn () => auth()->user()?->isOwner() ?? false),
                    TextInput::make('title')->required()->placeholder('e.g. Kitchen sink leak'),
                    Select::make('category')->options(WorkOrder::categories())->default('general')->required(),
                    Select::make('priority')->options(WorkOrder::priorities())->default('normal')->required(),
                    Toggle::make('permission_to_enter')
                        ->label('Permission for technician to enter if absent')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('description')->rows(4)->required()->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ticket_number')->weight('bold'),
                TextColumn::make('title')->limit(30),
                TextColumn::make('property.title')->label('Property')->limit(24),
                TextColumn::make('priority')->badge(),
                TextColumn::make('estimated_cost')->money('USD')->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => WorkOrder::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        WorkOrder::STATUS_COMPLETED => 'success',
                        WorkOrder::STATUS_AWAITING_OWNER_APPROVAL => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('created_at')->date('M d, Y'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('approveEstimate')
                    ->label('Approve Estimate')
                    ->icon(Heroicon::CheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (WorkOrder $record): bool => $record->status === WorkOrder::STATUS_AWAITING_OWNER_APPROVAL
                        && (auth()->user()?->can('approveEstimate', $record) ?? false))
                    ->action(function (WorkOrder $record, CrmAuditService $audit): void {
                        \Illuminate\Support\Facades\Gate::authorize('approveEstimate', $record);
                        $oldStatus = $record->status;
                        $record->update(['status' => WorkOrder::STATUS_SCHEDULED]);
                        $audit->log(auth()->user(), $record, 'owner_approved_work_order', ['status' => $oldStatus], ['status' => WorkOrder::STATUS_SCHEDULED]);
                        Notification::make()->title('Estimate approved; work order moved to Scheduled')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalWorkOrders::route('/'),
            'create' => CreatePortalWorkOrder::route('/create'),
        ];
    }
}
