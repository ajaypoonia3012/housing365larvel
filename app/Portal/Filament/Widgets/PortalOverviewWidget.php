<?php

namespace App\Portal\Filament\Widgets;

use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Leasing\Models\WorkOrder;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PortalOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();
        $contact = $user?->contact;

        if (! $user || ! $contact) {
            return [
                Stat::make('Portal Account', 'Connected')
                    ->description('Your contact profile will appear once linked by management')
                    ->descriptionIcon(Heroicon::UserCircle)
                    ->color('info'),
            ];
        }

        if ($user->isOwner()) {
            $propertyIds = $contact->ownedProperties()->pluck('properties.id');
            $activeLeases = Lease::whereIn('property_id', $propertyIds)
                ->where('status', Lease::STATUS_ACTIVE)
                ->count();
            $pendingApprovals = WorkOrder::whereIn('property_id', $propertyIds)
                ->where('status', WorkOrder::STATUS_AWAITING_OWNER_APPROVAL)
                ->count();
            $publishedStatements = OwnerStatement::where('owner_contact_id', $contact->id)
                ->whereIn('status', [OwnerStatement::STATUS_PUBLISHED, OwnerStatement::STATUS_PAID])
                ->count();

            return [
                Stat::make('Owned Properties', (string) $propertyIds->count())
                    ->description('Active portfolio assets')
                    ->descriptionIcon(Heroicon::BuildingOffice2)
                    ->color('info'),
                Stat::make('Active Leases', (string) $activeLeases)
                    ->description('Occupied unit agreements')
                    ->descriptionIcon(Heroicon::DocumentCheck)
                    ->color('success'),
                Stat::make('Pending Approvals', (string) $pendingApprovals)
                    ->description('Work orders awaiting your review')
                    ->descriptionIcon(Heroicon::WrenchScrewdriver)
                    ->color($pendingApprovals > 0 ? 'warning' : 'success'),
                Stat::make('Owner Statements', (string) $publishedStatements)
                    ->description('Published monthly packets')
                    ->descriptionIcon(Heroicon::Banknotes)
                    ->color('info'),
            ];
        }

        $activeLease = $contact->leases()->where('status', Lease::STATUS_ACTIVE)->first();
        $balanceDue = CrmInvoice::where('contact_id', $contact->id)
            ->where('direction', CrmInvoice::DIRECTION_RECEIVABLE)
            ->whereIn('status', [CrmInvoice::STATUS_OPEN, CrmInvoice::STATUS_PARTIAL, CrmInvoice::STATUS_OVERDUE])
            ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as balance')
            ->value('balance') ?? 0;

        $openTickets = WorkOrder::where('requested_by_contact_id', $contact->id)
            ->whereNotIn('status', [WorkOrder::STATUS_COMPLETED, WorkOrder::STATUS_CANCELLED])
            ->count();

        return [
            Stat::make('Current Lease', $activeLease?->lease_number ?? 'No Active Lease')
                ->description($activeLease ? ('Rent: $' . number_format((float) $activeLease->monthly_rent, 2) . '/mo') : 'Contact leasing team')
                ->descriptionIcon(Heroicon::DocumentText)
                ->color($activeLease ? 'success' : 'gray'),
            Stat::make('Balance Due', '$' . number_format((float) $balanceDue, 2))
                ->description((float) $balanceDue > 0 ? 'Payable in Rent & Invoices' : 'Account up to date')
                ->descriptionIcon(Heroicon::CreditCard)
                ->color((float) $balanceDue > 0 ? 'warning' : 'success'),
            Stat::make('Open Maintenance', (string) $openTickets)
                ->description('Active repair requests')
                ->descriptionIcon(Heroicon::WrenchScrewdriver)
                ->color($openTickets > 0 ? 'info' : 'success'),
        ];
    }
}
