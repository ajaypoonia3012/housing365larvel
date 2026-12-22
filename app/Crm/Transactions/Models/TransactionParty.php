<?php

namespace App\Crm\Transactions\Models;

use App\Crm\Contacts\Models\CrmContact;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionParty extends Model
{
    protected $guarded = [];

    public static function partyRoles(): array
    {
        return [
            'landlord' => 'Landlord',
            'tenant' => 'Tenant',
            'buyer' => 'Buyer',
            'seller' => 'Seller',
            'co_agent' => 'Co-op Agent',
            'lawyer' => 'Real Estate Lawyer',
            'lender' => 'Mortgage Lender',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(CrmTransaction::class, 'transaction_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }
}
