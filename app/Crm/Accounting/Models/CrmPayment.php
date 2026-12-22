<?php

namespace App\Crm\Accounting\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class CrmPayment extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::forceDeleting(function (): void {
            throw new LogicException('Payment records cannot be permanently deleted; post a reversal instead.');
        });
    }

    public static function paymentMethods(): array
    {
        return [
            'e_transfer' => 'Interac e-Transfer',
            'ach' => 'ACH / EFT Bank Transfer',
            'cheque' => 'Cheque',
            'cash' => 'Cash',
            'wire' => 'Wire Transfer',
            'card_manual' => 'Card (Manual Terminal)',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(CrmInvoice::class, 'invoice_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
