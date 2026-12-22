<?php

namespace App\Cms\Filament\Resources\CityLocations\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CityLocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, $record): void {
                        if (! $record && filled($state)) {
                            $set('slug', Str::slug($state));
                        }
                    }),
                TextInput::make('slug')
                    ->unique(ignoreRecord: true)
                    ->maxLength(255)
                    ->helperText('Auto-generated from city name if left blank.'),
                TextInput::make('province_or_state')
                    ->required(),
                TextInput::make('country')
                    ->required()
                    ->default('CA'),
                TextInput::make('tier')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('avg_rent')
                    ->default(null),
                TextInput::make('available_units_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                FileUpload::make('image')
                    ->image(),
                Toggle::make('is_featured')
                    ->required(),
            ]);
    }
}
