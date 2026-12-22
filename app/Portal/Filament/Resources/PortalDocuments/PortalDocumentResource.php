<?php

namespace App\Portal\Filament\Resources\PortalDocuments;

use App\Portal\Filament\Resources\PortalDocuments\Pages\ListPortalDocuments;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PortalDocumentResource extends Resource
{
    protected static ?string $model = CrmDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::FolderOpen;

    protected static ?string $navigationLabel = 'Shared Documents';

    protected static ?string $modelLabel = 'Document';

    protected static ?int $navigationSort = 5;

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
            $propertyIds = $contact->ownedProperties()->pluck('properties.id')->all();
            $statementIds = $contact->ownerStatements()
                ->whereIn('status', [OwnerStatement::STATUS_PUBLISHED, OwnerStatement::STATUS_PAID])
                ->pluck('id')
                ->all();
            $leaseIds = Lease::whereIn('property_id', $propertyIds)->pluck('id')->all();
            $txIds = CrmTransaction::whereIn('property_id', $propertyIds)->pluck('id')->all();
            $woIds = WorkOrder::whereIn('property_id', $propertyIds)->pluck('id')->all();

            return parent::getEloquentQuery()
                ->whereIn('visibility', [CrmDocument::VISIBILITY_OWNER_VISIBLE, CrmDocument::VISIBILITY_ALL_PARTIES])
                ->where(function (Builder $q) use ($contact, $propertyIds, $statementIds, $leaseIds, $txIds, $woIds): void {
                    $q->where(fn (Builder $sq) => $sq->where('documentable_type', CrmContact::class)->where('documentable_id', $contact->id))
                        ->orWhere(fn (Builder $sq) => $sq->where('documentable_type', Property::class)->whereIn('documentable_id', $propertyIds))
                        ->orWhere(fn (Builder $sq) => $sq->where('documentable_type', OwnerStatement::class)->whereIn('documentable_id', $statementIds))
                        ->orWhere(fn (Builder $sq) => $sq->where('documentable_type', Lease::class)->whereIn('documentable_id', $leaseIds))
                        ->orWhere(fn (Builder $sq) => $sq->where('documentable_type', CrmTransaction::class)->whereIn('documentable_id', $txIds))
                        ->orWhere(fn (Builder $sq) => $sq->where('documentable_type', WorkOrder::class)->whereIn('documentable_id', $woIds));
                });
        }

        $leaseIds = $contact->leases()->pluck('leases.id')->all();
        $woIds = WorkOrder::where('requested_by_contact_id', $contact->id)
            ->orWhereIn('lease_id', $leaseIds)
            ->pluck('id')
            ->all();

        return parent::getEloquentQuery()
            ->whereIn('visibility', [CrmDocument::VISIBILITY_TENANT_VISIBLE, CrmDocument::VISIBILITY_ALL_PARTIES])
            ->where(function (Builder $q) use ($contact, $leaseIds, $woIds): void {
                $q->where(fn (Builder $sq) => $sq->where('documentable_type', CrmContact::class)->where('documentable_id', $contact->id))
                    ->orWhere(fn (Builder $sq) => $sq->where('documentable_type', Lease::class)->whereIn('documentable_id', $leaseIds))
                    ->orWhere(fn (Builder $sq) => $sq->where('documentable_type', WorkOrder::class)->whereIn('documentable_id', $woIds));
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->weight('bold'),
                TextColumn::make('category')->badge(),
                TextColumn::make('original_name')->label('File'),
                TextColumn::make('created_at')->date('M d, Y')->sortable(),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Download')
                    ->icon(Heroicon::ArrowDownTray)
                    ->url(fn (CrmDocument $record): string => route('crm.documents.download', $record))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalDocuments::route('/'),
        ];
    }
}
