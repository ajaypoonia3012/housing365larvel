<?php

namespace Tests\Feature\Architecture;

use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\CrmTransaction;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class DomainBoundariesTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_stale_legacy_namespaces_exist_in_codebase(): void
    {
        $stalePattern = '/App\\\\(?:Http\\\\Controllers|Services|Filament|Policies|Notifications|Jobs|Console|Providers\\\\Filament|Support|Models)\\\\/';

        $dirs = [
            base_path('app'),
            base_path('routes'),
            base_path('config'),
            base_path('database'),
        ];

        $violations = [];

        foreach ($dirs as $dir) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (! $file->isFile() || strtolower($file->getExtension()) !== 'php') {
                    continue;
                }

                $path = str_replace('\\', '/', $file->getPathname());
                $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];

                foreach ($lines as $idx => $line) {
                    // AppServiceProvider intentionally maps legacy App\Models\* aliases inside Relation::morphMap()
                    if (
                        str_ends_with($path, 'app/Providers/AppServiceProvider.php')
                        && str_contains($line, "'App\\\\Models\\\\")
                    ) {
                        continue;
                    }

                    if (preg_match($stalePattern, $line, $m)) {
                        $violations[] = "{$path}:" . ($idx + 1) . " matched {$m[0]}";
                    }
                }
            }
        }

        $this->assertSame([], $violations, "Found stale legacy namespace references:\n" . implode("\n", $violations));
    }

    public function test_public_and_panel_entry_routes_respond_with_expected_status_codes(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/properties')->assertStatus(200);
        $this->get('/sitemap.xml')->assertStatus(200);
        $this->get('/admin/login')->assertStatus(200);
        $this->get('/crm/login')->assertStatus(200);
        $this->get('/portal/login')->assertStatus(200);

        // Unauthenticated panel roots redirect cleanly to their panel login
        $this->get('/admin')->assertStatus(302);
        $this->get('/crm')->assertStatus(302);
        $this->get('/portal')->assertStatus(302);
    }

    public function test_filament_panels_are_strictly_isolated_to_their_own_domains(): void
    {
        $expectations = [
            'admin' => 'App\\Cms\\Filament\\',
            'crm' => 'App\\Crm\\',
            'portal' => 'App\\Portal\\Filament\\',
        ];

        foreach ($expectations as $panelId => $allowedAppPrefix) {
            $panel = Filament::getPanel($panelId);

            foreach ($panel->getResources() as $resourceClass) {
                $this->assertTrue(
                    str_starts_with($resourceClass, $allowedAppPrefix),
                    "Panel [{$panelId}] leaked resource [{$resourceClass}] outside [{$allowedAppPrefix}]."
                );
            }

            foreach ($panel->getPages() as $pageClass) {
                $this->assertTrue(
                    str_starts_with($pageClass, $allowedAppPrefix) || str_starts_with($pageClass, 'Filament\\'),
                    "Panel [{$panelId}] leaked page [{$pageClass}] outside [{$allowedAppPrefix}]."
                );
            }

            foreach ($panel->getWidgets() as $widgetClass) {
                $this->assertTrue(
                    str_starts_with($widgetClass, $allowedAppPrefix) || str_starts_with($widgetClass, 'Filament\\'),
                    "Panel [{$panelId}] leaked widget [{$widgetClass}] outside [{$allowedAppPrefix}]."
                );
            }
        }
    }

    public function test_all_morph_map_targets_resolve_and_preserve_domain_class_names(): void
    {
        $morphMap = Relation::morphMap();
        $this->assertNotEmpty($morphMap);

        foreach ($morphMap as $alias => $targetClass) {
            $this->assertTrue(class_exists($targetClass), "Morph map alias [{$alias}] points to missing class [{$targetClass}].");
            $this->assertSame($targetClass, Relation::getMorphedModel($alias));
        }

        // Legacy DB aliases hydrate to current domain models while primary getMorphClass() uses domain FQCNs
        $this->assertSame(User::class, Relation::getMorphedModel('App\\Models\\User'));
        $this->assertSame(Property::class, Relation::getMorphedModel('App\\Models\\Property'));
        $this->assertSame(CrmContact::class, Relation::getMorphedModel('App\\Models\\Crm\\CrmContact'));
        $this->assertSame(CrmDocument::class, Relation::getMorphedModel('App\\Models\\Crm\\CrmDocument'));
        $this->assertSame(CrmTransaction::class, Relation::getMorphedModel('App\\Models\\Crm\\CrmTransaction'));
        $this->assertSame(CrmEsignEnvelope::class, Relation::getMorphedModel('App\\Models\\Crm\\CrmEsignEnvelope'));
        $this->assertSame(Lease::class, Relation::getMorphedModel('App\\Models\\Crm\\Lease'));
        $this->assertSame(WorkOrder::class, Relation::getMorphedModel('App\\Models\\Crm\\WorkOrder'));

        $this->assertSame(Lease::class, (new Lease())->getMorphClass());
        $this->assertSame(CrmDocument::class, (new CrmDocument())->getMorphClass());
        $this->assertSame(WorkOrder::class, (new WorkOrder())->getMorphClass());
    }

    public function test_domain_boundary_discipline_and_command_registration(): void
    {
        $restrictedDirs = [
            base_path('app/Website'),
            base_path('app/Portal'),
        ];

        $violations = [];
        foreach ($restrictedDirs as $dir) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (! $file->isFile() || strtolower($file->getExtension()) !== 'php') {
                    continue;
                }
                $contents = file_get_contents($file->getPathname()) ?: '';
                if (preg_match('/App\\\\(?:Crm|Cms)\\\\Filament\\\\/', $contents, $m)) {
                    $violations[] = $file->getPathname() . ' references ' . $m[0];
                }
            }
        }

        $this->assertSame([], $violations, "Cross-domain Filament dependency violation:\n" . implode("\n", $violations));

        $commands = Artisan::all();
        foreach ([
            'blog:generate',
            'crm:generate-rent-charges',
            'crm:send-reminders',
            'crm:sync-mailbox',
            'ddf:status',
            'ddf:import',
            'ddf:sync',
            'ddf:reconcile',
        ] as $sig) {
            $this->assertArrayHasKey($sig, $commands, "Scheduled/domain command [{$sig}] is not registered.");
        }
    }

    public function test_subdomain_configuration_defaults_and_route_uniqueness(): void
    {
        $domains = config('domains');
        $this->assertIsArray($domains);
        $this->assertArrayHasKey('website', $domains);
        $this->assertArrayHasKey('cms', $domains);
        $this->assertArrayHasKey('crm', $domains);
        $this->assertArrayHasKey('portal', $domains);

        // Default local setup has null domain bindings and path-based panels
        $this->assertNull($domains['website']);
        $this->assertNull($domains['cms']);
        $this->assertNull($domains['crm']);
        $this->assertNull($domains['portal']);

        $this->assertSame([], Filament::getPanel('admin')->getDomains());
        $this->assertSame([], Filament::getPanel('crm')->getDomains());
        $this->assertSame([], Filament::getPanel('portal')->getDomains());

        // Simulated subdomain binding attaches cleanly to a Panel instance
        $testPanel = Panel::make()
            ->id('test-crm')
            ->path('crm')
            ->when(true, fn (Panel $panel): Panel => $panel->domain('crm.housing365.ca'));
        $this->assertSame(['crm.housing365.ca'], $testPanel->getDomains());

        // Verify all registered route names remain globally unique without collisions
        $names = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if ($name !== null) {
                $this->assertArrayNotHasKey($name, $names, "Duplicate route name detected: {$name}");
                $names[$name] = true;
            }
        }
    }
}
