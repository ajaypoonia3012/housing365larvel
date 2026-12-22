<?php

namespace App\Crm\Leasing\Services;

use App\Crm\Accounting\Services\AccountingService;
use App\Core\Audit\CrmAuditService;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Contacts\Models\RentalApplication;
use App\Core\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LeaseLifecycleService
{
    public function __construct(
        protected CrmAuditService $audit,
        protected AccountingService $accounting,
        protected MoveInCalculatorService $calculator,
    ) {}

    public function convertApplicationToLease(
        RentalApplication $application,
        array $overrides = [],
        ?User $actor = null
    ): Lease {
        return DB::transaction(function () use ($application, $overrides, $actor): Lease {
            $startDate = isset($overrides['start_date'])
                ? Carbon::parse($overrides['start_date'])
                : ($application->desired_move_in_date ?? now()->startOfMonth()->addMonth());

            $endDate = isset($overrides['end_date'])
                ? Carbon::parse($overrides['end_date'])
                : $startDate->copy()->addYear()->subDay();

            $monthlyRent = (float) ($overrides['monthly_rent']
                ?? $application->unit?->market_rent
                ?? $application->property?->price
                ?? 0);

            $proration = $this->calculator->calculateProratedRent($monthlyRent, $startDate);
            $proratedRent = isset($overrides['prorated_rent'])
                ? (float) $overrides['prorated_rent']
                : ($proration['is_prorated'] ? $proration['prorated_rent'] : null);

            $securityDeposit = (float) ($overrides['security_deposit'] ?? $monthlyRent);
            $petDeposit = (float) ($overrides['pet_deposit'] ?? 0.00);
            $moveInFee = (float) ($overrides['move_in_fee'] ?? 0.00);
            $status = $overrides['status'] ?? Lease::STATUS_ACTIVE;

            $lease = Lease::create([
                'lease_number' => $overrides['lease_number'] ?? $this->generateLeaseNumber(),
                'property_id' => $application->property_id,
                'unit_id' => $application->unit_id,
                'application_id' => $application->id,
                'lease_type' => $overrides['lease_type'] ?? 'fixed',
                'status' => $status,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'move_in_date' => $startDate->toDateString(),
                'monthly_rent' => $monthlyRent,
                'prorated_rent' => $proratedRent,
                'security_deposit' => $securityDeposit,
                'pet_deposit' => $petDeposit,
                'move_in_fee' => $moveInFee,
                'rent_due_day' => $overrides['rent_due_day'] ?? 1,
                'late_fee_amount' => $overrides['late_fee_amount'] ?? 50.00,
                'late_fee_grace_days' => $overrides['late_fee_grace_days'] ?? 5,
                'auto_renew' => (bool) ($overrides['auto_renew'] ?? false),
                'terms_notes' => $overrides['terms_notes'] ?? null,
                'pets_details' => $application->pets_details,
                'vehicles' => $application->vehicles,
            ]);

            $lease->tenants()->attach($application->applicant_contact_id, [
                'role' => 'primary',
                'responsibility_percent' => 100.00,
            ]);

            if ($application->status !== RentalApplication::STATUS_APPROVED) {
                $application->update([
                    'status' => RentalApplication::STATUS_APPROVED,
                    'reviewed_by' => $actor?->id ?? auth()->id(),
                    'reviewed_at' => now(),
                ]);
            }

            if ($status === Lease::STATUS_ACTIVE) {
                $this->syncOccupancyOnActivation($lease);
            }

            if ($securityDeposit > 0 && ($overrides['create_initial_invoices'] ?? true)) {
                $this->accounting->createInvoice([
                    'property_id' => $lease->property_id,
                    'unit_id' => $lease->unit_id,
                    'lease_id' => $lease->id,
                    'contact_id' => $application->applicant_contact_id,
                    'direction' => 'receivable',
                    'category' => 'security_deposit',
                    'description' => "Security / Last Month Deposit ({$lease->lease_number})",
                    'issue_date' => now()->toDateString(),
                    'due_date' => $startDate->toDateString(),
                    'subtotal' => $securityDeposit,
                    'total_amount' => $securityDeposit,
                ]);
            }

            $firstRentAmount = $proratedRent ?? $monthlyRent;
            $firstRentLabel = $proratedRent !== null
                ? "Pro-Rated Rent ({$proration['billable_days']} days) - " . $startDate->format('F Y')
                : 'First Month Rent - ' . $startDate->format('F Y');

            if ($firstRentAmount > 0 && ($overrides['create_initial_invoices'] ?? true)) {
                $this->accounting->createInvoice([
                    'property_id' => $lease->property_id,
                    'unit_id' => $lease->unit_id,
                    'lease_id' => $lease->id,
                    'contact_id' => $application->applicant_contact_id,
                    'direction' => 'receivable',
                    'category' => 'rent',
                    'description' => $firstRentLabel,
                    'issue_date' => now()->toDateString(),
                    'due_date' => $startDate->toDateString(),
                    'subtotal' => $firstRentAmount,
                    'total_amount' => $firstRentAmount,
                ]);
            }

            $this->audit->log($actor, $lease, 'lease_created_from_application', [], [
                'application_id' => $application->id,
                'lease_number' => $lease->lease_number,
                'monthly_rent' => $monthlyRent,
            ]);

            return $lease->fresh(['tenants', 'unit', 'property', 'invoices']);
        });
    }

    public function activateLease(Lease $lease, ?User $actor = null): void
    {
        DB::transaction(function () use ($lease, $actor): void {
            $oldStatus = $lease->status;
            $lease->update(['status' => Lease::STATUS_ACTIVE]);
            $this->syncOccupancyOnActivation($lease);

            $this->audit->log($actor, $lease, 'status_changed', ['status' => $oldStatus], ['status' => Lease::STATUS_ACTIVE]);
        });
    }

    public function terminateLease(Lease $lease, ?Carbon $moveOutDate = null, ?User $actor = null): void
    {
        DB::transaction(function () use ($lease, $moveOutDate, $actor): void {
            $oldStatus = $lease->status;
            $lease->update([
                'status' => Lease::STATUS_TERMINATED,
                'move_out_date' => ($moveOutDate ?? now())->toDateString(),
            ]);

            if ($lease->unit) {
                $lease->unit->update(['status' => CrmUnit::STATUS_VACANT]);
            }

            $this->audit->log($actor, $lease, 'status_changed', ['status' => $oldStatus], ['status' => Lease::STATUS_TERMINATED]);
        });
    }

    protected function syncOccupancyOnActivation(Lease $lease): void
    {
        if ($lease->unit) {
            $lease->unit->update(['status' => CrmUnit::STATUS_OCCUPIED]);
        }
    }

    protected function generateLeaseNumber(): string
    {
        return 'LSE-' . now()->format('Ym') . '-' . strtoupper(Str::random(5));
    }
}
