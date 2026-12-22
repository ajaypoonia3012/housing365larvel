<?php

namespace App\Cms\Filament\Resources\DdfLeads\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DdfLeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id')
                    ->label('Lead ID')
                    ->disabled(),
                TextInput::make('listing_key')
                    ->label('Listing Key')
                    ->disabled(),
                TextInput::make('status')
                    ->label('Transmission Status')
                    ->disabled(),
                TextInput::make('brokerage_name')
                    ->label('Target Brokerage')
                    ->disabled(),
                Toggle::make('consent_given')
                    ->label('CASL/Privacy Consent Verified')
                    ->disabled(),
                TextInput::make('consent_version')
                    ->label('Consent Agreement Version')
                    ->disabled(),
                Textarea::make('error_message')
                    ->label('Transmission Error (if failed)')
                    ->disabled()
                    ->columnSpanFull(),
                KeyValue::make('response_metadata')
                    ->label('Sanitized Transmission Metadata')
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }
}
