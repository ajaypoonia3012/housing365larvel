<?php

namespace App\Cms\Filament\Widgets;

use App\Cms\Models\CityLocation;
use App\Core\Models\Inquiry;
use App\Core\Models\Property;
use App\Cms\Models\Service;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyAdminModulePermission() ?? false;
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $stats = [];

        if ($user && $user->hasModulePermission('admin.inquiries')) {
            $totalInquiries = Inquiry::count();
            $newInquiries = Inquiry::where('status', 'new')->count();

            $stats[] = Stat::make('Total Inquiries & Leads', (string) $totalInquiries)
                ->description($newInquiries > 0 ? "{$newInquiries} new awaiting response" : 'All inquiries reviewed')
                ->descriptionIcon($newInquiries > 0 ? 'heroicon-m-bell-alert' : 'heroicon-m-check-circle')
                ->chart([3, 6, 4, 9, 7, 12, max($totalInquiries, 14)])
                ->color($newInquiries > 0 ? 'warning' : 'primary');
        }

        if ($user && $user->hasModulePermission('admin.properties')) {
            $totalProperties = Property::count();
            $featuredProperties = Property::where('featured', true)->count();

            $stats[] = Stat::make('Rental Properties', (string) $totalProperties)
                ->description("{$featuredProperties} featured active units")
                ->descriptionIcon('heroicon-m-home')
                ->chart([5, 8, 7, 11, 10, 14, max($totalProperties, 16)])
                ->color('success');
        }

        if ($user && $user->hasModulePermission('admin.services')) {
            $activeServices = Service::where('is_active', true)->count();

            $stats[] = Stat::make('Leasing Services', (string) $activeServices)
                ->description('14 Landing Pages & 8 Primary')
                ->descriptionIcon('heroicon-m-briefcase')
                ->color('info');
        }

        if ($user && $user->hasModulePermission('admin.city_locations')) {
            $totalCities = CityLocation::count();

            $stats[] = Stat::make('Covered Cities & Metros', (string) $totalCities)
                ->description('Canada & 57 Programmatic US Cities')
                ->descriptionIcon('heroicon-m-map-pin')
                ->color('primary');
        }

        return $stats;
    }
}
