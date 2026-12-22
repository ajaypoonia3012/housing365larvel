<?php

namespace App\Crm\Filament\Resources\Shared;

use App\Crm\Models\CrmActivity;
use App\Crm\Transactions\Models\CrmTransaction;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Activity Timeline';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('activity_type')
                ->options(CrmActivity::activityTypes())
                ->default('note')
                ->required(),
            DateTimePicker::make('occurred_at')
                ->default(now())
                ->required(),
            TextInput::make('summary')->required()->columnSpanFull(),
            Textarea::make('body')->rows(3)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('activity_type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmActivity::activityTypes()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        'call' => 'info',
                        'email' => 'primary',
                        'showing' => 'success',
                        'sms' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('summary')->weight('bold')->searchable(),
                TextColumn::make('body')->limit(60)->placeholder('—'),
                TextColumn::make('user.name')->label('Logged By')->placeholder('System'),
                TextColumn::make('occurred_at')->dateTime('M d, Y h:i A')->sortable(),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Log Activity')
                    ->mutateDataUsing(function (array $data): array {
                        $data['user_id'] = auth()->id();
                        $owner = $this->getOwnerRecord();
                        if ($owner instanceof CrmTransaction && $owner->primary_contact_id) {
                            $data['contact_id'] = $owner->primary_contact_id;
                        }

                        return $data;
                    }),
            ]);
    }
}
