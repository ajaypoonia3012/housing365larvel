<?php

namespace App\Crm\Accounting\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class CrmLedgerEntry extends Model
{
    protected $guarded = [];

    protected $casts = [
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
        'entry_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Ledger entries are immutable and cannot be modified. Post a reversing entry instead.');
        });

        static::deleting(function (): void {
            throw new LogicException('Ledger entries cannot be deleted. Post a reversing entry instead.');
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CrmUnit::class, 'unit_id');
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CrmInvoice::class, 'invoice_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(CrmPayment::class, 'payment_id');
    }
}
