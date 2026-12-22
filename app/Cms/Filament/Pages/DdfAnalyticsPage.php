<?php

namespace App\Cms\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Website\Ddf\Models\DdfAnalyticsEvent;
use App\Website\Ddf\Services\DdfConfigService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DdfAnalyticsPage extends Page
{
    use ChecksPagePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.ddf';
    }
    protected string $view = 'filament.pages.ddf-analytics';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ChartBar;
    protected static \UnitEnum|string|null $navigationGroup = 'Listings & DDF';

    protected static ?string $navigationLabel = 'Analytics';

    protected static ?string $title = 'CREA DDF® Analytics & Compliance Tracking';

    protected static ?int $navigationSort = 7;

    public string $filter_type = 'all';

    public function getSummaryStatsProperty(DdfConfigService $configService): array
    {
        $total = DdfAnalyticsEvent::count();
        $views = DdfAnalyticsEvent::where('event_type', 'view')->count();
        $clicks = DdfAnalyticsEvent::where('event_type', 'outbound_click')->count();
        $leads = DdfAnalyticsEvent::where('event_type', 'lead')->count();

        $sent = DdfAnalyticsEvent::where('status', 'sent')->count();
        $disabled = DdfAnalyticsEvent::where('status', 'disabled')->count();
        $pending = DdfAnalyticsEvent::where('status', 'pending')->count();
        $failed = DdfAnalyticsEvent::where('status', 'failed')->count();

        return [
            'total' => $total,
            'views' => $views,
            'clicks' => $clicks,
            'leads' => $leads,
            'sent' => $sent,
            'disabled' => $disabled,
            'pending' => $pending,
            'failed' => $failed,
            'analytics_enabled' => $configService->isAnalyticsEnabled(),
        ];
    }

    public function getRecentEventsProperty()
    {
        $query = DdfAnalyticsEvent::latest('created_at');

        if ($this->filter_type !== 'all') {
            $query->where('event_type', $this->filter_type);
        }

        return $query->take(25)->get();
    }
}
