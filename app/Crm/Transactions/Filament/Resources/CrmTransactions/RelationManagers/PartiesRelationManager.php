<?php

namespace App\Crm\Transactions\Filament\Resources\CrmTransactions\RelationManagers;

use App\Crm\Transactions\Models\TransactionParty;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PartiesRelationManager extends RelationManager
{
    protected static string $relationship = 'parties';

    protected static ?string $title = 'Transaction Parties';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('contact_id')
                ->label('Contact')
                ->relationship('contact', 'first_name')
                ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->full_name} ({$record->email})")
                ->searchable()
                ->preload()
                ->required(),
            Select::make('party_role')
                ->options(TransactionParty::partyRoles())
                ->default('landlord')
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('contact.full_name')->label('Name')->weight('bold'),
                TextColumn::make('party_role')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => TransactionParty::partyRoles()[$state] ?? ucfirst((string) $state)),
                TextColumn::make('contact.email')->label('Email'),
                TextColumn::make('contact.phone')->label('Phone'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add Party'),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
