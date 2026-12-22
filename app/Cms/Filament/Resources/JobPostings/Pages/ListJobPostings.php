<?php

namespace App\Cms\Filament\Resources\JobPostings\Pages;

use App\Cms\Filament\Resources\JobPostings\JobPostingResource;
use App\Cms\Services\LinkedInCompanyPublisher;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListJobPostings extends ListRecords
{
    protected static string $resource = JobPostingResource::class;

    public function mount(): void
    {
        parent::mount();

        if (session('linkedin_oauth_success')) {
            Notification::make()
                ->title('LinkedIn Connected')
                ->body((string) session('linkedin_oauth_success'))
                ->success()
                ->send();
        }

        if (session('linkedin_oauth_error')) {
            Notification::make()
                ->title('LinkedIn Connection Notice')
                ->body((string) session('linkedin_oauth_error'))
                ->warning()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        $publisher = app(LinkedInCompanyPublisher::class);
        $isConnected = $publisher->isConfigured();
        $orgId = $publisher->organizationId();

        return [
            Action::make('careers_xml_feed')
                ->label('XML Job Feed')
                ->icon(Heroicon::Rss)
                ->color('gray')
                ->url(route('careers.feed'))
                ->openUrlInNewTab(),
            Action::make('connect_linkedin')
                ->label($isConnected ? "LinkedIn Connected (Org {$orgId})" : 'Connect LinkedIn Page')
                ->icon(Heroicon::Link)
                ->color($isConnected ? 'success' : 'info')
                ->url(route('admin.linkedin.connect')),
            Action::make('disconnect_linkedin')
                ->label('Disconnect LinkedIn')
                ->icon(Heroicon::XMark)
                ->color('danger')
                ->visible($isConnected)
                ->requiresConfirmation()
                ->action(function (LinkedInCompanyPublisher $service): void {
                    $service->disconnect();
                    Notification::make()
                        ->title('LinkedIn Company Page disconnected')
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->label('New Job Vacancy'),
        ];
    }
}
