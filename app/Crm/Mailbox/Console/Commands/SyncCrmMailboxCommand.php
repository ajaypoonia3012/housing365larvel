<?php

namespace App\Crm\Mailbox\Console\Commands;

use App\Crm\Mailbox\Models\CrmMailAccount;
use App\Crm\Mailbox\Services\MailboxService;
use Illuminate\Console\Command;

class SyncCrmMailboxCommand extends Command
{
    protected $signature = 'crm:sync-mailbox';

    protected $description = 'Sync inbound IMAP messages across all connected Housing365 CRM mailbox accounts';

    public function handle(MailboxService $mailbox): int
    {
        $accounts = CrmMailAccount::where('is_active', true)->where('sync_enabled', true)->get();
        $totalSynced = 0;

        foreach ($accounts as $account) {
            $res = $mailbox->syncAccount($account);
            $totalSynced += $res['synced'];
            if ($res['error']) {
                $this->warn("Account {$account->email} failed: {$res['error']}");
            }
        }

        $this->info("Synced {$totalSynced} inbound email(s) across {$accounts->count()} mailbox account(s).");

        return self::SUCCESS;
    }
}
