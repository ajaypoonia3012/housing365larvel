<?php

namespace App\Crm\Transactions\Filament\Resources\CrmClauses;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Transactions\Filament\Resources\CrmClauses\Pages\CreateCrmClause;
use App\Crm\Transactions\Filament\Resources\CrmClauses\Pages\EditCrmClause;
use App\Crm\Transactions\Filament\Resources\CrmClauses\Pages\ListCrmClauses;
use App\Crm\Transactions\Models\CrmClause;
use BackedEnum;
use Filament\Actions\EditAction;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CrmClauseResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.clauses';
    }
    protected static ?string $model = CrmClause::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookmarkSquare;
    protected static \UnitEnum|string|null $navigationGroup = 'Transactions & Vault';

    protected static ?string $navigationLabel = 'Clause Manager';

    protected static ?string $modelLabel = 'Clause';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Reusable Legal Clause')->schema([
                Grid::make(3)->schema([
                    TextInput::make('title')->required()->columnSpan(2),
                    Select::make('category')->options(CrmClause::categories())->default('leasing')->required(),
                    Toggle::make('is_broker_clause')->label('Brokerage-Wide Clause')->default(true),
                    Toggle::make('is_active')->default(true),
                    Textarea::make('body')->label('Clause Text')->rows(5)->required()->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->weight('bold'),
                TextColumn::make('category')->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmClause::categories()[$state] ?? ucfirst((string) $state)),
                TextColumn::make('body')->limit(65),
                IconColumn::make('is_broker_clause')->label('Brokerage')->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')->options(CrmClause::categories()),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmClauses::route('/'),
            'create' => CreateCrmClause::route('/create'),
            'edit' => EditCrmClause::route('/{record}/edit'),
        ];
    }
}
