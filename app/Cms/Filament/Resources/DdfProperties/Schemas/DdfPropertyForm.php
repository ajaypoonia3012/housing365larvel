<?php

namespace App\Cms\Filament\Resources\DdfProperties\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DdfPropertyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('listing_key')
                    ->label('Listing Key')
                    ->disabled(),
                TextInput::make('listing_id')
                    ->label('MLS® Number')
                    ->disabled(),
                TextInput::make('standard_status')
                    ->label('Status')
                    ->disabled(),
                TextInput::make('price')
                    ->numeric()
                    ->prefix('$')
                    ->disabled(),
                TextInput::make('city')
                    ->disabled(),
                TextInput::make('province_or_state')
                    ->disabled(),
                TextInput::make('postal_code')
                    ->disabled(),
                TextInput::make('bedrooms_total')
                    ->label('Bedrooms')
                    ->disabled(),
                TextInput::make('bathrooms_total_integer')
                    ->label('Bathrooms')
                    ->disabled(),
                TextInput::make('property_type')
                    ->disabled(),
                TextInput::make('list_office_name')
                    ->label('Listing Brokerage')
                    ->disabled(),
                TextInput::make('list_agent_name')
                    ->label('Listing Agent')
                    ->disabled(),
                Toggle::make('is_published')
                    ->label('Published on Website')
                    ->disabled(),
                Textarea::make('publication_blocked_reasons')
                    ->label('Publication Blocked Reasons')
                    ->disabled()
                    ->columnSpanFull(),
                Textarea::make('public_remarks')
                    ->label('Public Remarks')
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }
}
