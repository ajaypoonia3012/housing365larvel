<?php

namespace App\Crm\Filament\Widgets;

use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CrmKpiStatsWidget extends BaseWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->hasAnyCrmModulePermission() ?? false;
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $stats = [];

        if ($user && ($user->hasModulePermission('crm.leases') || $user->hasModulePermission('crm.units'))) {
            $activeLeases = Lease::where('status', Lease::STATUS_ACTIVE)->count();
            $totalUnits = CrmUnit::count();
            $occupiedUnits = CrmUnit::where('status', CrmUnit::STATUS_OCCUPIED)->count();
            $occupancyRate = $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100) : 0;

            $stats[] = Stat::make('Active Leases', (string) $activeLeases)
                ->description("{$occupiedUnits}/{$totalUnits} units occupied ({$occupancyRate}%)")
                ->descriptionIcon(Heroicon::HomeModern)
                ->color('success');
        }

        if ($user && $user->hasModulePermission('crm.work_orders')) {
            $openWorkOrders = WorkOrder::whereNotIn('status', [
                WorkOrder::STATUS_COMPLETED,
                WorkOrder::STATUS_CANCELLED,
            ])->count();

            $stats[] = Stat::make('Open Work Orders', (string) $openWorkOrders)
                ->description('Maintenance & turnovers')
                ->descriptionIcon(Heroicon::WrenchScrewdriver)
                ->color($openWorkOrders > 0 ? 'warning' : 'success');
        }

        if ($user && $user->hasModulePermission('crm.transactions')) {
            $pendingCompliance = CrmTransaction::whereIn('compliance_status', [
                CrmTransaction::COMPLIANCE_PENDING_REVIEW,
                CrmTransaction::COMPLIANCE_REVISION_REQUIRED,
            ])->count();

            $stats[] = Stat::make('Compliance Queue', (string) $pendingCompliance)
                ->description('SkySlope files pending review')
                ->descriptionIcon(Heroicon::ClipboardDocumentCheck)
                ->color($pendingCompliance > 0 ? 'info' : 'success');
        }

        if ($user && $user->hasModulePermission('crm.invoices')) {
            $outstandingAr = CrmInvoice::where('direction', CrmInvoice::DIRECTION_RECEIVABLE)
                ->whereIn('status', [
                    CrmInvoice::STATUS_OPEN,
                    CrmInvoice::STATUS_PARTIAL,
                    CrmInvoice::STATUS_OVERDUE,
                ])
                ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as balance')
                ->value('balance') ?? 0;

            $stats[] = Stat::make('Receivables Balance', '$' . number_format((float) $outstandingAr, 2))
                ->description('Open & partial tenant invoices')
                ->descriptionIcon(Heroicon::Banknotes)
                ->color((float) $outstandingAr > 0 ? 'danger' : 'success');
        }

        return $stats;
    }
}
