<?php

namespace App\Crm\Transactions\Filament\Resources\CrmDocuments;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Transactions\Filament\Resources\CrmDocuments\Pages\CreateCrmDocument;
use App\Crm\Transactions\Filament\Resources\CrmDocuments\Pages\ListCrmDocuments;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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
use Illuminate\Database\Eloquent\Model;

class CrmDocumentResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.documents';
    }
    protected static ?string $model = CrmDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::LockClosed;
    protected static \UnitEnum|string|null $navigationGroup = 'Transactions & Vault';

    protected static ?string $navigationLabel = 'Private Document Vault';

    protected static ?string $modelLabel = 'Document';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Document Metadata')->schema([
                Grid::make(2)->schema([
                    TextInput::make('title')->required(),
                    Select::make('visibility')->options(CrmDocument::visibilities())->default(CrmDocument::VISIBILITY_STAFF_ONLY)->required(),
                    Select::make('documentable_type')
                        ->label('Linked Record Type')
                        ->options([
                            Property::class => 'Property',
                            Lease::class => 'Lease',
                            CrmTransaction::class => 'Transaction File',
                            CrmContact::class => 'Contact',
                            WorkOrder::class => 'Work Order',
                            RentalApplication::class => 'Rental Application',
                        ])
                        ->required()
                        ->live(),
                    Select::make('documentable_id')
                        ->label('Linked Record')
                        ->options(fn (Get $get): array => match ($get('documentable_type')) {
                            Property::class => Property::pluck('title', 'id')->all(),
                            Lease::class => Lease::with('property')->get()->mapWithKeys(fn ($l) => [$l->id => "{$l->lease_number} — {$l->property?->title}"])->all(),
                            CrmTransaction::class => CrmTransaction::all()->mapWithKeys(fn ($t) => [$t->id => "{$t->file_number} — {$t->title}"])->all(),
                            CrmContact::class => CrmContact::all()->mapWithKeys(fn ($c) => [$c->id => "{$c->full_name} ({$c->email})"])->all(),
                            WorkOrder::class => WorkOrder::all()->mapWithKeys(fn ($w) => [$w->id => "{$w->ticket_number} — {$w->title}"])->all(),
                            RentalApplication::class => RentalApplication::with('applicant')->get()->mapWithKeys(fn ($a) => [$a->id => "App #{$a->id} — {$a->applicant?->full_name}"])->all(),
                            default => [],
                        })
                        ->searchable()
                        ->required(),
                    TextInput::make('category')->default('general'),
                    FileUpload::make('file_path')
                        ->label('Private File')
                        ->disk('local')
                        ->directory('crm-vault/documents')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                        ->maxSize(15360)
                        ->required()
                        ->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['uploader']))
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold'),
                TextColumn::make('category')->badge(),
                TextColumn::make('visibility')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmDocument::visibilities()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => $state === CrmDocument::VISIBILITY_STAFF_ONLY ? 'danger' : 'info'),
                TextColumn::make('uploader.name')->label('Uploaded By')->placeholder('System'),
                TextColumn::make('created_at')->dateTime('M d, Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('visibility')->options(CrmDocument::visibilities()),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Download')
                    ->icon(Heroicon::ArrowDownTray)
                    ->url(fn (CrmDocument $record): string => route('crm.documents.download', $record))
                    ->openUrlInNewTab(),
                DeleteAction::make()
                    ->visible(fn (CrmDocument $record): bool => auth()->user()?->can('delete', $record) ?? false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmDocuments::route('/'),
            'create' => CreateCrmDocument::route('/create'),
        ];
    }
}
