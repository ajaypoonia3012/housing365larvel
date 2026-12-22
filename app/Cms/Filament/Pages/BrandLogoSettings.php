<?php

namespace App\Cms\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Core\Filament\Concerns\ManagesBrandLogos;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class BrandLogoSettings extends Page
{
    use ChecksPagePermission;
    use ManagesBrandLogos;

    protected static function requiredModulePermission(): string
    {
        return 'admin.settings';
    }

    protected string $view = 'filament.pages.brand-logo-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Photo;

    protected static \UnitEnum|string|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Brand & Logos';

    protected static ?string $title = 'Brand & Logo Library';

    protected static ?int $navigationSort = 98;

    public function mount(): void
    {
        $this->mountManagesBrandLogos();
    }
}
