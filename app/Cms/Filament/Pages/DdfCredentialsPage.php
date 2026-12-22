<?php

namespace App\Cms\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Core\Models\Setting;
use App\Website\Ddf\Services\DdfAuthenticationService;
use App\Website\Ddf\Services\DdfConfigService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DdfCredentialsPage extends Page
{
    use ChecksPagePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.ddf';
    }
    protected string $view = 'filament.pages.ddf-credentials';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Key;
    protected static \UnitEnum|string|null $navigationGroup = 'Listings & DDF';

    protected static ?string $navigationLabel = 'API Credentials & Connection';

    protected static ?string $title = 'CREA DDF® API Credentials & Connection';

    protected static ?int $navigationSort = 2;

    public string $environment = 'test';
    public string $client_id = '';
    public string $client_secret = '';

    // Status attributes (read-only, never revealing secret)
    public ?string $test_masked_secret = null;
    public ?string $prod_masked_secret = null;
    public string $test_client_id = '';
    public string $prod_client_id = '';

    public ?string $last_auth_status = null;
    public ?string $last_auth_time = null;

    public function mount(DdfConfigService $configService): void
    {
        $this->environment = $configService->getEnvironment();
        $this->refreshCredentialsState($configService);
    }

    public function refreshCredentialsState(DdfConfigService $configService): void
    {
        $this->test_client_id = $configService->getClientId(DdfConfigService::ENV_TEST);
        $this->prod_client_id = $configService->getClientId(DdfConfigService::ENV_PRODUCTION);

        $this->test_masked_secret = $configService->getSecretMasked(DdfConfigService::ENV_TEST);
        $this->prod_masked_secret = $configService->getSecretMasked(DdfConfigService::ENV_PRODUCTION);

        // Prepopulate current environment's client ID for convenience
        $this->client_id = ($this->environment === DdfConfigService::ENV_PRODUCTION)
            ? $this->prod_client_id
            : $this->test_client_id;
        
        // Always reset write-only secret field in memory
        $this->client_secret = '';

        $this->last_auth_status = Setting::get('ddf_last_auth_test_status', 'not_tested');
        $this->last_auth_time = Setting::get('ddf_last_auth_test_time');
    }

    public function updatedEnvironment(DdfConfigService $configService): void
    {
        $this->client_id = ($this->environment === DdfConfigService::ENV_PRODUCTION)
            ? $this->prod_client_id
            : $this->test_client_id;
        $this->client_secret = '';
    }

    /**
     * Save credentials securely with server-side encryption.
     */
    public function saveCredentials(DdfConfigService $configService): void
    {
        $this->validate([
            'client_id' => 'required|string|max:255',
            'client_secret' => 'nullable|string|max:1000',
            'environment' => 'required|in:test,production',
        ]);

        $env = $this->environment;

        // If secret left blank and already configured, retain existing secret
        $existingSecretMasked = ($env === DdfConfigService::ENV_PRODUCTION)
            ? $this->prod_masked_secret
            : $this->test_masked_secret;

        if (empty(trim($this->client_secret)) && empty($existingSecretMasked)) {
            Notification::make()
                ->title('Client Secret Required')
                ->body('Please supply a Client Secret for this credential profile.')
                ->danger()
                ->send();
            return;
        }

        $configService->saveCredentials(
            clientId: $this->client_id,
            secret: !empty(trim($this->client_secret)) ? $this->client_secret : null,
            env: $env
        );

        $this->refreshCredentialsState($configService);

        Notification::make()
            ->title('Credentials Encrypted & Stored')
            ->body("Credentials for [{$env}] environment have been securely encrypted at rest. The secret is masked and never exposed.")
            ->success()
            ->send();
    }

    /**
     * Test connection handshake against official CREA endpoint without importing listings.
     */
    public function testConnection(
        DdfAuthenticationService $authService,
        DdfConfigService $configService
    ): void {
        $env = $this->environment;

        if (!$configService->hasCredentials($env)) {
            Notification::make()
                ->title('Credentials Not Found')
                ->body("Please configure and save Client ID and Secret for [{$env}] before testing.")
                ->warning()
                ->send();
            return;
        }

        $result = $authService->testAuthentication($env);
        $this->refreshCredentialsState($configService);

        if ($result['success']) {
            Notification::make()
                ->title('Connection Test Succeeded')
                ->body($result['message'])
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Connection Test Failed')
                ->body($result['message'])
                ->danger()
                ->send();
        }
    }

    /**
     * Clear credentials for active environment.
     */
    public function clearCredentials(DdfConfigService $configService): void
    {
        $env = $this->environment;
        $configService->clearCredentials($env);
        $this->refreshCredentialsState($configService);

        Notification::make()
            ->title('Credentials Removed')
            ->body("Credentials for [{$env}] environment have been deleted from storage.")
            ->warning()
            ->send();
    }
}
