<?php

namespace App\Crm\Leasing\Console\Commands;

use App\Crm\Leasing\Services\ReminderService;
use Illuminate\Console\Command;

class SendCrmRemindersCommand extends Command
{
    protected $signature = 'crm:send-reminders {--rent-days=3} {--lease-days=60}';

    protected $description = 'Dispatch automated CRM reminders for upcoming/overdue rent and expiring leases.';

    public function handle(ReminderService $service): int
    {
        $result = $service->sendScheduledReminders(
            (int) $this->option('rent-days'),
            (int) $this->option('lease-days')
        );

        $this->info("Reminders sent — Rent: {$result['rent_reminders']}, Lease Expirations: {$result['lease_reminders']}.");

        return self::SUCCESS;
    }
}
