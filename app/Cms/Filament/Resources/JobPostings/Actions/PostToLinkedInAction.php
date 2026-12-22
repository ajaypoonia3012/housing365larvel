<?php

namespace App\Cms\Filament\Resources\JobPostings\Actions;

use App\Cms\Models\JobPosting;
use App\Cms\Services\LinkedInCompanyPublisher;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class PostToLinkedInAction
{
    public static function make(?callable $afterCallback = null): Action
    {
        return Action::make('post_to_linkedin')
            ->label(fn (JobPosting $record): string => $record->linkedin_status === 'posted' ? 'Re-post to LinkedIn' : 'Post to LinkedIn')
            ->icon(Heroicon::Share)
            ->color(fn (JobPosting $record): string => $record->linkedin_status === 'posted' ? 'gray' : 'info')
            ->visible(fn (JobPosting $record): bool => (bool) $record->is_published && ! $record->isExpired())
            ->modalHeading(fn (JobPosting $record): string => "Publish \"{$record->title}\" to Company LinkedIn Page")
            ->modalDescription('Posts an official hiring announcement to the connected Housing365 LinkedIn Company Page with a direct apply link.')
            ->fillForm(fn (JobPosting $record): array => [
                'linkedin_caption' => app(LinkedInCompanyPublisher::class)->buildJobPostCommentary($record),
                'force' => $record->linkedin_status === 'posted',
            ])
            ->form([
                Textarea::make('linkedin_caption')
                    ->label('LinkedIn Post Caption')
                    ->rows(7)
                    ->required()
                    ->maxLength(2800),
                Toggle::make('force')
                    ->label('Re-publish even if already posted to LinkedIn')
                    ->default(false),
            ])
            ->action(function (JobPosting $record, array $data, LinkedInCompanyPublisher $publisher) use ($afterCallback): void {
                $record->updateQuietly([
                    'linkedin_caption' => trim((string) ($data['linkedin_caption'] ?? '')),
                ]);

                $result = $publisher->publishJobPosting($record->fresh(), (bool) ($data['force'] ?? false));

                if ($afterCallback) {
                    $afterCallback($record->fresh());
                }

                if ($result['ok']) {
                    Notification::make()
                        ->title('Posted to LinkedIn Company Page')
                        ->body('LinkedIn Post URN: ' . ($result['urn'] ?? 'published'))
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title($result['status'] === 'skipped' ? 'LinkedIn not configured' : 'LinkedIn publish failed')
                        ->body($result['message'])
                        ->warning()
                        ->send();
                }
            });
    }
}
