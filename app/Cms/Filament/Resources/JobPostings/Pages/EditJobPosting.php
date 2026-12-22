<?php

namespace App\Cms\Filament\Resources\JobPostings\Pages;

use App\Cms\Filament\Resources\JobPostings\Actions\PostToLinkedInAction;
use App\Cms\Filament\Resources\JobPostings\JobPostingResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditJobPosting extends EditRecord
{
    protected static string $resource = JobPostingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PostToLinkedInAction::make(fn () => $this->fillForm()),
            Action::make('preview')
                ->label('View on Careers Site')
                ->icon(Heroicon::ArrowTopRightOnSquare)
                ->color('info')
                ->url(fn () => route('careers.show', $this->record->slug))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
