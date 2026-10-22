<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Filament\Resources\Properties\PropertyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('view_on_website')
                ->label('View on Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('info')
                ->url(fn ($record) => route('properties.show', $record->slug))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
