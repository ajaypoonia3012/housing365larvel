<?php

namespace App\Crm\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Core\Filament\Concerns\ManagesBrandLogos;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class CrmBrandLogoSettings extends Page
{
    use ChecksPagePermission;
    use ManagesBrandLogos;

    protected static function requiredModulePermission(): string
    {
        return 'crm.brand_logos';
    }

    protected string $view = 'filament.pages.brand-logo-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Photo;
    protected static \UnitEnum|string|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Brand & Logo Library';

    protected static ?string $title = 'Brand & Logo Library';

    protected static ?string $slug = 'brand-logo-settings';

    protected static ?int $navigationSort = 9;

    public function mount(): void
    {
        $this->mountManagesBrandLogos();
    }
}
