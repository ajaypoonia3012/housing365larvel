<?php

namespace App\Cms\Filament\Resources\Inquiries\Pages;

use App\Cms\Filament\Resources\Inquiries\Actions\AiDraftInquiryAction;
use App\Cms\Filament\Resources\Inquiries\InquiryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInquiry extends EditRecord
{
    protected static string $resource = InquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AiDraftInquiryAction::make(fn () => $this->fillForm()),
            DeleteAction::make(),
        ];
    }
}
