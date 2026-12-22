<?php

namespace App\Crm\Leasing\Services;

use App\Crm\Mailbox\Services\MailboxService;
use App\Core\Audit\CrmAuditService;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Notifications\LeaseExpirationReminderNotification;
use App\Crm\Accounting\Notifications\RentDueReminderNotification;
use Illuminate\Support\Facades\Notification;

class ReminderService
{
    public function __construct(
        protected CrmAuditService $audit,
    ) {}

    /**
     * Dispatch rent due and 60-day lease expiration reminders.
     *
     * @return array{rent_reminders: int, lease_reminders: int}
     */
    public function sendScheduledReminders(int $rentWindowDays = 3, int $leaseWindowDays = 60): array
    {
        $rentCount = 0;
        $leaseCount = 0;

        $dueInvoices = CrmInvoice::with('contact')
            ->where('direction', CrmInvoice::DIRECTION_RECEIVABLE)
            ->whereIn('status', [CrmInvoice::STATUS_OPEN, CrmInvoice::STATUS_PARTIAL, CrmInvoice::STATUS_OVERDUE])
            ->whereDate('due_date', '<=', now()->addDays($rentWindowDays)->toDateString())
            ->get();

        foreach ($dueInvoices as $invoice) {
            if (filled($invoice->contact?->email)) {
                Notification::route('mail', $invoice->contact->email)
                    ->notify(new RentDueReminderNotification($invoice));
                app(MailboxService::class)->logSystemEmail(
                    $invoice->contact->email,
                    $invoice->contact->full_name,
                    "Rent Due Reminder — Invoice {$invoice->invoice_number}",
                    "Reminder: Balance of $" . number_format((float) $invoice->balance_due, 2) . " on {$invoice->description} is due on {$invoice->due_date?->format('M d, Y')}.",
                    [
                        'contact_id' => $invoice->contact_id,
                        'property_id' => $invoice->property_id,
                        'unit_id' => $invoice->unit_id,
                        'lease_id' => $invoice->lease_id,
                    ]
                );
                $rentCount++;
            }
        }

        $expiringLeases = Lease::with(['property', 'tenants'])
            ->where('status', Lease::STATUS_ACTIVE)
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [
                now()->toDateString(),
                now()->addDays($leaseWindowDays)->toDateString(),
            ])
            ->get();

        foreach ($expiringLeases as $lease) {
            $days = max(0, (int) now()->startOfDay()->diffInDays($lease->end_date->startOfDay(), false));
            foreach ($lease->tenants as $tenant) {
                if (filled($tenant->email)) {
                    Notification::route('mail', $tenant->email)
                        ->notify(new LeaseExpirationReminderNotification($lease, $days));
                    app(MailboxService::class)->logSystemEmail(
                        $tenant->email,
                        $tenant->full_name,
                        "Lease Expiration Notice — {$lease->lease_number}",
                        "Your lease {$lease->lease_number} is scheduled to expire in {$days} day(s) on {$lease->end_date?->format('M d, Y')}.",
                        [
                            'contact_id' => $tenant->id,
                            'property_id' => $lease->property_id,
                            'unit_id' => $lease->unit_id,
                            'lease_id' => $lease->id,
                        ]
                    );
                    $leaseCount++;
                }
            }
        }

        $this->audit->log(null, null, 'crm_reminders_dispatched', [], [
            'rent_reminders' => $rentCount,
            'lease_reminders' => $leaseCount,
        ]);

        return [
            'rent_reminders' => $rentCount,
            'lease_reminders' => $leaseCount,
        ];
    }
}
