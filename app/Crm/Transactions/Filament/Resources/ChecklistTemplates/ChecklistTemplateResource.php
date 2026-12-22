<?php

namespace App\Crm\Transactions\Filament\Resources\ChecklistTemplates;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Transactions\Filament\Resources\ChecklistTemplates\Pages\CreateChecklistTemplate;
use App\Crm\Transactions\Filament\Resources\ChecklistTemplates\Pages\EditChecklistTemplate;
use App\Crm\Transactions\Filament\Resources\ChecklistTemplates\Pages\ListChecklistTemplates;
use App\Crm\Transactions\Models\ChecklistTemplate;
use App\Crm\Transactions\Models\ChecklistTemplateItem;
use App\Crm\Transactions\Models\CrmTransaction;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ChecklistTemplateResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.checklist_templates';
    }
    protected static ?string $model = ChecklistTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ListBullet;
    protected static \UnitEnum|string|null $navigationGroup = 'Transactions & Vault';

    protected static ?string $navigationLabel = 'Checklist Templates';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Template Settings')->schema([
                Grid::make(3)->schema([
                    TextInput::make('name')->required(),
                    Select::make('transaction_type')->options(CrmTransaction::transactionTypes())->required(),
                    Toggle::make('is_default')->inline(false),
                    Toggle::make('is_active')->default(true)->inline(false),
                ]),
            ]),
            Section::make('Checklist Items')->schema([
                Repeater::make('items')
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('title')->required()->columnSpan(2),
                            Select::make('category')->options(ChecklistTemplateItem::categories())->default('contract')->required(),
                            TextInput::make('due_days_offset')->numeric()->default(3),
                            Toggle::make('is_required')->default(true),
                            Textarea::make('instructions')->rows(2)->columnSpan(3),
                        ]),
                    ])
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('bold'),
                TextColumn::make('transaction_type')->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmTransaction::transactionTypes()[$state] ?? ucfirst((string) $state)),
                TextColumn::make('items_count')->counts('items')->label('Items')->badge(),
                IconColumn::make('is_default')->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChecklistTemplates::route('/'),
            'create' => CreateChecklistTemplate::route('/create'),
            'edit' => EditChecklistTemplate::route('/{record}/edit'),
        ];
    }
}
