<?php

namespace App\Crm\Accounting\Services;

use App\Core\Audit\CrmAuditService;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmLedgerEntry;
use App\Crm\Accounting\Models\CrmPayment;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Leasing\Models\PropertyOwner;
use App\Core\Models\Property;
use App\Core\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccountingService
{
    public function __construct(
        protected CrmAuditService $audit,
    ) {}

    public function createInvoice(array $data, ?User $actor = null): CrmInvoice
    {
        return DB::transaction(function () use ($data, $actor): CrmInvoice {
            $subtotal = round((float) ($data['subtotal'] ?? $data['total_amount'] ?? 0), 2);
            $tax = round((float) ($data['tax_amount'] ?? 0), 2);
            $total = round((float) ($data['total_amount'] ?? ($subtotal + $tax)), 2);

            if ($subtotal < 0 || $tax < 0 || $total < 0) {
                throw new InvalidArgumentException('Invoice amounts cannot be negative.');
            }

            $invoice = CrmInvoice::create([
                'invoice_number' => $data['invoice_number'] ?? $this->generateNumber('INV'),
                'property_id' => $data['property_id'],
                'unit_id' => $data['unit_id'] ?? null,
                'lease_id' => $data['lease_id'] ?? null,
                'contact_id' => $data['contact_id'],
                'direction' => $data['direction'] ?? CrmInvoice::DIRECTION_RECEIVABLE,
                'category' => $data['category'] ?? 'rent',
                'billing_period' => $data['billing_period'] ?? null,
                'description' => $data['description'],
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? now()->toDateString(),
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'amount_paid' => 0.00,
                'status' => $data['status'] ?? CrmInvoice::STATUS_OPEN,
            ]);

            if ($invoice->status !== CrmInvoice::STATUS_DRAFT) {
                $isReceivable = $invoice->direction === CrmInvoice::DIRECTION_RECEIVABLE;
                $bucket = $invoice->category === 'security_deposit' ? 'trust_deposit' : 'operating';

                CrmLedgerEntry::create([
                    'property_id' => $invoice->property_id,
                    'unit_id' => $invoice->unit_id,
                    'lease_id' => $invoice->lease_id,
                    'contact_id' => $invoice->contact_id,
                    'invoice_id' => $invoice->id,
                    'entry_type' => $isReceivable ? 'charge' : 'payable_accrual',
                    'account_bucket' => $bucket,
                    'debit' => $isReceivable ? $total : 0.00,
                    'credit' => $isReceivable ? 0.00 : $total,
                    'entry_date' => $invoice->issue_date,
                    'memo' => "{$invoice->invoice_number}: {$invoice->description}",
                ]);
            }

            $this->audit->log($actor, $invoice, 'invoice_created', [], [
                'invoice_number' => $invoice->invoice_number,
                'total_amount' => $invoice->total_amount,
                'category' => $invoice->category,
                'billing_period' => $invoice->billing_period,
            ]);

            return $invoice;
        });
    }

    public function recordPayment(CrmInvoice $invoice, array $data, ?User $actor = null): CrmPayment
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return Cache::lock("crm:invoice-pay:{$invoice->id}", 15)->block(10, function () use ($invoice, $amount, $data, $actor): CrmPayment {
            return DB::transaction(function () use ($invoice, $amount, $data, $actor): CrmPayment {
                /** @var CrmInvoice $lockedInvoice */
                $lockedInvoice = CrmInvoice::lockForUpdate()->findOrFail($invoice->id);

                if ($lockedInvoice->status === CrmInvoice::STATUS_VOID) {
                    throw new InvalidArgumentException('Cannot record a payment against a voided invoice.');
                }

                $remaining = round((float) $lockedInvoice->total_amount - (float) $lockedInvoice->amount_paid, 2);
                if ($remaining <= 0) {
                    throw new InvalidArgumentException('Invoice is already paid in full.');
                }

                if ($amount > round($remaining + 0.01, 2)) {
                    throw new InvalidArgumentException("Payment amount ({$amount}) exceeds remaining balance ({$remaining}).");
                }

                $appliedAmount = min($amount, $remaining);
                $direction = $lockedInvoice->direction === CrmInvoice::DIRECTION_RECEIVABLE ? 'inbound' : 'outbound';
                $paidAt = isset($data['paid_at']) ? Carbon::parse($data['paid_at']) : now();

                $payment = CrmPayment::create([
                    'payment_number' => $data['payment_number'] ?? $this->generateNumber('PAY'),
                    'invoice_id' => $lockedInvoice->id,
                    'property_id' => $lockedInvoice->property_id,
                    'lease_id' => $lockedInvoice->lease_id,
                    'contact_id' => $lockedInvoice->contact_id,
                    'recorded_by' => $actor?->id ?? auth()->id(),
                    'direction' => $direction,
                    'status' => 'settled',
                    'amount' => $appliedAmount,
                    'refunded_amount' => 0.00,
                    'payment_method' => $data['payment_method'] ?? 'e_transfer',
                    'payment_provider' => $data['payment_provider'] ?? 'manual',
                    'external_payment_id' => $data['external_payment_id'] ?? null,
                    'reference_number' => $data['reference_number'] ?? null,
                    'paid_at' => $paidAt,
                    'notes' => $data['notes'] ?? null,
                ]);

                $newAmountPaid = round((float) $lockedInvoice->amount_paid + $appliedAmount, 2);
                $newStatus = $newAmountPaid >= (float) $lockedInvoice->total_amount
                    ? CrmInvoice::STATUS_PAID
                    : CrmInvoice::STATUS_PARTIAL;

                $lockedInvoice->update([
                    'amount_paid' => $newAmountPaid,
                    'status' => $newStatus,
                ]);

                $bucket = $lockedInvoice->category === 'security_deposit' ? 'trust_deposit' : 'operating';

                CrmLedgerEntry::create([
                    'property_id' => $lockedInvoice->property_id,
                    'unit_id' => $lockedInvoice->unit_id,
                    'lease_id' => $lockedInvoice->lease_id,
                    'contact_id' => $lockedInvoice->contact_id,
                    'invoice_id' => $lockedInvoice->id,
                    'payment_id' => $payment->id,
                    'entry_type' => $direction === 'inbound'
                        ? ($bucket === 'trust_deposit' ? 'deposit_held' : 'payment')
                        : 'expense',
                    'account_bucket' => $bucket,
                    'debit' => $direction === 'outbound' ? $appliedAmount : 0.00,
                    'credit' => $direction === 'inbound' ? $appliedAmount : 0.00,
                    'entry_date' => $paidAt->toDateString(),
                    'memo' => "{$payment->payment_number} ({$payment->payment_method}) for {$lockedInvoice->invoice_number}",
                ]);

                $this->audit->log($actor, $lockedInvoice, 'payment_recorded', [], [
                    'payment_number' => $payment->payment_number,
                    'amount' => $appliedAmount,
                    'invoice_status' => $newStatus,
                    'account_bucket' => $bucket,
                ]);

                return $payment;
            });
        });
    }

    /**
     * Post an immutable reversing ledger entry for a refund, dispute/chargeback, or manual reversal.
     */
    public function reversePayment(
        CrmPayment $payment,
        string $reasonType = 'refund',
        ?float $amount = null,
        ?string $reference = null,
        ?User $actor = null
    ): CrmPayment {
        $entryType = in_array($reasonType, ['refund', 'dispute', 'reversal'], true) ? $reasonType : 'reversal';

        return Cache::lock("crm:payment-rev:{$payment->id}", 15)->block(10, function () use ($payment, $entryType, $amount, $reference, $actor): CrmPayment {
            return DB::transaction(function () use ($payment, $entryType, $amount, $reference, $actor): CrmPayment {
                /** @var CrmPayment $lockedPayment */
                $lockedPayment = CrmPayment::lockForUpdate()->findOrFail($payment->id);
                $remainingRefundable = round((float) $lockedPayment->amount - (float) $lockedPayment->refunded_amount, 2);

                if ($remainingRefundable <= 0) {
                    return $lockedPayment;
                }

                $revAmount = $amount !== null ? min(round($amount, 2), $remainingRefundable) : $remainingRefundable;
                if ($revAmount <= 0) {
                    throw new InvalidArgumentException('Reversal amount must be greater than zero.');
                }

                $invoice = $lockedPayment->invoice ? CrmInvoice::lockForUpdate()->find($lockedPayment->invoice_id) : null;
                $bucket = $invoice?->category === 'security_deposit' ? 'trust_deposit' : 'operating';

                CrmLedgerEntry::create([
                    'property_id' => $lockedPayment->property_id,
                    'unit_id' => $invoice?->unit_id,
                    'lease_id' => $lockedPayment->lease_id,
                    'contact_id' => $lockedPayment->contact_id,
                    'invoice_id' => $invoice?->id,
                    'payment_id' => $lockedPayment->id,
                    'entry_type' => $entryType,
                    'account_bucket' => $bucket,
                    'debit' => $lockedPayment->direction === 'inbound' ? $revAmount : 0.00,
                    'credit' => $lockedPayment->direction === 'outbound' ? $revAmount : 0.00,
                    'entry_date' => now()->toDateString(),
                    'memo' => strtoupper($entryType) . " for {$lockedPayment->payment_number}" . ($reference ? " ({$reference})" : ''),
                ]);

                $newRefunded = round((float) $lockedPayment->refunded_amount + $revAmount, 2);
                $newPaymentStatus = $entryType === 'dispute' ? 'disputed' : 'refunded';

                $lockedPayment->update([
                    'refunded_amount' => $newRefunded,
                    'status' => $newPaymentStatus,
                ]);

                if ($invoice && $invoice->status !== CrmInvoice::STATUS_VOID) {
                    $newPaid = max(0.00, round((float) $invoice->amount_paid - $revAmount, 2));
                    $newInvStatus = $newPaid <= 0
                        ? CrmInvoice::STATUS_OPEN
                        : ($newPaid < (float) $invoice->total_amount ? CrmInvoice::STATUS_PARTIAL : CrmInvoice::STATUS_PAID);

                    $invoice->update([
                        'amount_paid' => $newPaid,
                        'status' => $newInvStatus,
                    ]);
                }

                $this->audit->log($actor, $lockedPayment, "payment_{$entryType}", [], [
                    'payment_number' => $lockedPayment->payment_number,
                    'reversed_amount' => $revAmount,
                    'reference' => $reference,
                ]);

                return $lockedPayment->fresh();
            });
        });
    }

    public function voidInvoice(CrmInvoice $invoice, ?string $reason = null, ?User $actor = null): CrmInvoice
    {
        return DB::transaction(function () use ($invoice, $reason, $actor): CrmInvoice {
            /** @var CrmInvoice $locked */
            $locked = CrmInvoice::lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status === CrmInvoice::STATUS_VOID) {
                return $locked;
            }

            if ((float) $locked->amount_paid > 0) {
                throw new InvalidArgumentException('Cannot void an invoice that has settled payments; reverse payments first.');
            }

            $oldStatus = $locked->status;
            $bucket = $locked->category === 'security_deposit' ? 'trust_deposit' : 'operating';

            if ($oldStatus !== CrmInvoice::STATUS_DRAFT && (float) $locked->total_amount > 0) {
                $isReceivable = $locked->direction === CrmInvoice::DIRECTION_RECEIVABLE;
                CrmLedgerEntry::create([
                    'property_id' => $locked->property_id,
                    'unit_id' => $locked->unit_id,
                    'lease_id' => $locked->lease_id,
                    'contact_id' => $locked->contact_id,
                    'invoice_id' => $locked->id,
                    'entry_type' => 'reversal',
                    'account_bucket' => $bucket,
                    'debit' => $isReceivable ? 0.00 : (float) $locked->total_amount,
                    'credit' => $isReceivable ? (float) $locked->total_amount : 0.00,
                    'entry_date' => now()->toDateString(),
                    'memo' => "VOID {$locked->invoice_number}" . ($reason ? ": {$reason}" : ''),
                ]);
            }

            $locked->update([
                'status' => CrmInvoice::STATUS_VOID,
                'billing_period' => null,
            ]);

            $this->audit->log($actor, $locked, 'invoice_voided', ['status' => $oldStatus], [
                'status' => CrmInvoice::STATUS_VOID,
                'reason' => $reason,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Idempotently generate monthly rent invoices for all active leases covering the given month.
     * Protected by both an atomic Cache::lock and DB unique (lease_id, category, billing_period) index.
     *
     * @return array{created: int, skipped: int}
     */
    public function generateMonthlyRentInvoices(Carbon $billingMonth, ?User $actor = null): array
    {
        $periodStart = $billingMonth->copy()->startOfMonth();
        $periodEnd = $billingMonth->copy()->endOfMonth();
        $periodKey = $periodStart->format('Y-m');
        $description = 'Monthly Rent - ' . $periodStart->format('F Y');

        return Cache::lock("crm:rent-roll:{$periodKey}", 30)->block(10, function () use ($periodStart, $periodEnd, $periodKey, $description, $actor): array {
            $leases = Lease::with('leaseTenants')
                ->where('status', Lease::STATUS_ACTIVE)
                ->whereDate('start_date', '<=', $periodEnd->toDateString())
                ->where(function ($q) use ($periodStart): void {
                    $q->whereNull('end_date')
                        ->orWhereDate('end_date', '>=', $periodStart->toDateString());
                })
                ->get();

            $created = 0;
            $skipped = 0;

            foreach ($leases as $lease) {
                if ((float) $lease->monthly_rent <= 0) {
                    $skipped++;
                    continue;
                }

                $primaryTenant = $lease->leaseTenants->firstWhere('role', 'primary')
                    ?? $lease->leaseTenants->first();

                if (! $primaryTenant) {
                    $skipped++;
                    continue;
                }

                $alreadyExists = CrmInvoice::where('lease_id', $lease->id)
                    ->where('category', 'rent')
                    ->where('status', '!=', CrmInvoice::STATUS_VOID)
                    ->where(function ($q) use ($periodKey, $description): void {
                        $q->where('billing_period', $periodKey)
                            ->orWhere('description', $description);
                    })
                    ->exists();

                if ($alreadyExists) {
                    $skipped++;
                    continue;
                }

                $dueDay = min((int) ($lease->rent_due_day ?: 1), $periodStart->daysInMonth);
                $dueDate = $periodStart->copy()->day($dueDay);

                try {
                    $this->createInvoice([
                        'property_id' => $lease->property_id,
                        'unit_id' => $lease->unit_id,
                        'lease_id' => $lease->id,
                        'contact_id' => $primaryTenant->contact_id,
                        'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
                        'category' => 'rent',
                        'billing_period' => $periodKey,
                        'description' => $description,
                        'issue_date' => $periodStart->toDateString(),
                        'due_date' => $dueDate->toDateString(),
                        'subtotal' => $lease->monthly_rent,
                        'total_amount' => $lease->monthly_rent,
                    ], $actor);

                    $created++;
                } catch (UniqueConstraintViolationException) {
                    $skipped++;
                }
            }

            return ['created' => $created, 'skipped' => $skipped];
        });
    }

    public function generateOwnerStatement(
        Property $property,
        CrmContact $owner,
        Carbon $periodStart,
        Carbon $periodEnd,
        ?User $actor = null
    ): OwnerStatement {
        return DB::transaction(function () use ($property, $owner, $periodStart, $periodEnd, $actor): OwnerStatement {
            $ownership = PropertyOwner::where('property_id', $property->id)
                ->where('contact_id', $owner->id)
                ->first();

            $ownershipFactor = $ownership ? ((float) $ownership->ownership_percentage / 100.0) : 1.0;
            $feeRate = $ownership ? ((float) $ownership->management_fee_percent / 100.0) : 0.08;

            // Strictly scope operating rent/income credits and net out operating refunds/disputes;
            // trust_deposit escrow balances are completely isolated from distributable income.
            $operatingPaymentCredits = (float) CrmLedgerEntry::where('property_id', $property->id)
                ->where('account_bucket', 'operating')
                ->where('entry_type', 'payment')
                ->whereBetween('entry_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->sum('credit');

            $operatingPaymentReversals = (float) CrmLedgerEntry::where('property_id', $property->id)
                ->where('account_bucket', 'operating')
                ->whereIn('entry_type', ['refund', 'dispute'])
                ->whereBetween('entry_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->sum('debit');

            $grossPropertyIncome = max(0.0, round($operatingPaymentCredits - $operatingPaymentReversals, 2));

            $totalPropertyExpenses = (float) CrmLedgerEntry::where('property_id', $property->id)
                ->where('account_bucket', 'operating')
                ->whereIn('entry_type', ['expense'])
                ->whereBetween('entry_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->sum('debit');

            $grossIncome = round($grossPropertyIncome * $ownershipFactor, 2);
            $totalExpenses = round($totalPropertyExpenses * $ownershipFactor, 2);
            $managementFee = round($grossIncome * $feeRate, 2);
            $netPayout = round($grossIncome - $totalExpenses - $managementFee, 2);

            $statement = OwnerStatement::create([
                'statement_number' => $this->generateNumber('STMT'),
                'property_id' => $property->id,
                'owner_contact_id' => $owner->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'gross_income' => $grossIncome,
                'total_expenses' => $totalExpenses,
                'management_fee' => $managementFee,
                'net_payout' => $netPayout,
                'status' => OwnerStatement::STATUS_DRAFT,
            ]);

            $this->audit->log($actor, $statement, 'owner_statement_generated', [], [
                'statement_number' => $statement->statement_number,
                'gross_income' => $grossIncome,
                'net_payout' => $netPayout,
            ]);

            return $statement;
        });
    }

    public function publishStatement(OwnerStatement $statement, User $actor): OwnerStatement
    {
        $oldStatus = $statement->status;
        $statement->update([
            'status' => OwnerStatement::STATUS_PUBLISHED,
            'published_at' => $statement->published_at ?? now(),
        ]);

        $this->audit->log($actor, $statement, 'owner_statement_published', ['status' => $oldStatus], [
            'status' => OwnerStatement::STATUS_PUBLISHED,
            'statement_number' => $statement->statement_number,
        ]);

        return $statement->fresh();
    }

    public function markStatementPaid(OwnerStatement $statement, User $actor): OwnerStatement
    {
        $oldStatus = $statement->status;
        $statement->update([
            'status' => OwnerStatement::STATUS_PAID,
            'paid_at' => $statement->paid_at ?? now(),
        ]);

        $this->audit->log($actor, $statement, 'owner_statement_paid', ['status' => $oldStatus], [
            'status' => OwnerStatement::STATUS_PAID,
            'statement_number' => $statement->statement_number,
        ]);

        return $statement->fresh();
    }

    protected function generateNumber(string $prefix): string
    {
        return $prefix . '-' . now()->format('Ym') . '-' . strtoupper(Str::random(5));
    }
}
