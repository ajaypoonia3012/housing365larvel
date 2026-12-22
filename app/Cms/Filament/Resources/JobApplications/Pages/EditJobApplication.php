<?php

namespace App\Cms\Filament\Resources\JobApplications\Pages;

use App\Cms\Filament\Resources\JobApplications\JobApplicationResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class EditJobApplication extends EditRecord
{
    protected static string $resource = JobApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_resume')
                ->label('Download Candidate Resume')
                ->icon(Heroicon::ArrowDownTray)
                ->color('primary')
                ->visible(fn () => ! empty($this->record->resume_path) && Storage::disk('local')->exists($this->record->resume_path))
                ->action(function () {
                    return Storage::disk('local')->download(
                        $this->record->resume_path,
                        $this->record->resume_original_name ?: 'candidate-resume.pdf'
                    );
                }),
            DeleteAction::make(),
        ];
    }
}
