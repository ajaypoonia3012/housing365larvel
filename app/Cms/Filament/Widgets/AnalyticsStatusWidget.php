<?php

namespace App\Cms\Filament\Widgets;

use App\Core\Models\Setting;
use Filament\Widgets\Widget;

class AnalyticsStatusWidget extends Widget
{
    protected string $view = 'filament.widgets.analytics-status-widget';

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasModulePermission('admin.settings') ?? false;
    }

    protected function getViewData(): array
    {
        $gaId = Setting::get('google_analytics_id');
        $gscCode = Setting::get('google_search_console_code');

        return [
            'gaId' => $gaId,
            'gaActive' => !empty($gaId),
            'gscCode' => $gscCode,
            'gscActive' => !empty($gscCode),
        ];
    }
}
