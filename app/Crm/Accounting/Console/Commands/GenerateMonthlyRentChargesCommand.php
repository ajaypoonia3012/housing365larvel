<?php

namespace App\Crm\Accounting\Console\Commands;

use App\Crm\Accounting\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateMonthlyRentChargesCommand extends Command
{
    protected $signature = 'crm:generate-rent-charges {--month= : Billing month in YYYY-MM format (defaults to current month)}';

    protected $description = 'Idempotently generate monthly rent invoices for active CRM leases.';

    public function handle(AccountingService $accounting): int
    {
        $monthInput = $this->option('month');
        $billingMonth = $monthInput ? Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth() : now()->startOfMonth();

        $result = $accounting->generateMonthlyRentInvoices($billingMonth);

        $this->info("Rent charges for {$billingMonth->format('F Y')}: {$result['created']} created, {$result['skipped']} skipped.");

        return self::SUCCESS;
    }
}
