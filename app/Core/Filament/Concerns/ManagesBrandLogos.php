<?php

namespace App\Core\Filament\Concerns;

use App\Core\Services\BrandLogoService;
use Filament\Notifications\Notification;
use Livewire\WithFileUploads;

trait ManagesBrandLogos
{
    use WithFileUploads;

    public string $newLogoName = '';

    public $newLogoFile = null;

    public bool $activateImmediately = true;

    public string $activeInternalLogoId = '';

    public string $activeLoginLogoId = '';

    public function mountManagesBrandLogos(): void
    {
        $this->refreshBrandState();
    }

    public function refreshBrandState(): void
    {
        $service = app(BrandLogoService::class);
        $this->activeInternalLogoId = $service->getActiveLogoId(false);
        $this->activeLoginLogoId = $service->getLoginOverrideId();
    }

    public function getStoredLogosProperty(): array
    {
        return app(BrandLogoService::class)->allLogos();
    }

    public function getActiveInternalLogoProperty(): array
    {
        return app(BrandLogoService::class)->resolveLogo(false);
    }

    public function getActiveLoginLogoProperty(): array
    {
        return app(BrandLogoService::class)->resolveLogo(true);
    }

    public function selectInternalLogo(string $logoId): void
    {
        app(BrandLogoService::class)->setActiveLogo($logoId, 'internal');
        $this->refreshBrandState();

        Notification::make()
            ->title('Internal Logo Updated')
            ->body('Your selected logo is now active across CMS, CRM, Portal, and DigiSign.')
            ->success()
            ->send();
    }

    public function selectLoginLogo(string $logoId): void
    {
        if ($logoId === '') {
            app(BrandLogoService::class)->clearLoginOverride();
        } else {
            app(BrandLogoService::class)->setActiveLogo($logoId, 'login');
        }

        $this->refreshBrandState();

        Notification::make()
            ->title('Login Screen Logo Updated')
            ->body($logoId === '' ? 'Login screens now inherit the Active Internal Logo.' : 'Custom Login Screen logo applied across /admin/login, /crm/login, and /portal/login.')
            ->success()
            ->send();
    }

    public function uploadLogo(): void
    {
        $this->validate([
            'newLogoName' => ['required', 'string', 'max:80'],
            'newLogoFile' => ['required', 'file', 'mimes:png,jpg,jpeg,svg,webp', 'max:4096'],
        ]);

        $entry = app(BrandLogoService::class)->addUploadedLogo(
            $this->newLogoName,
            $this->newLogoFile,
            $this->activateImmediately
        );

        $this->reset(['newLogoName', 'newLogoFile']);
        $this->activateImmediately = true;
        $this->refreshBrandState();

        Notification::make()
            ->title("Logo \"{$entry['name']}\" Added")
            ->body($entry['id'] === $this->activeInternalLogoId
                ? 'Saved to your Logo Library and activated across internal screens.'
                : 'Saved to your Logo Library and ready to select anytime.')
            ->success()
            ->send();
    }

    public function deleteCustomLogo(string $logoId): void
    {
        if (app(BrandLogoService::class)->deleteCustomLogo($logoId)) {
            $this->refreshBrandState();
            Notification::make()
                ->title('Custom Logo Deleted')
                ->success()
                ->send();
        }
    }
}
