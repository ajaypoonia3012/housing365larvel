<?php

namespace App\Website\Ddf\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DdfOffice extends Model
{
    protected $table = 'ddf_offices';

    protected $guarded = [];

    protected $casts = [
        'raw_data' => 'array',
    ];

    public function members(): HasMany
    {
        return $this->hasMany(DdfMember::class, 'office_key', 'office_key');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(DdfProperty::class, 'list_office_key', 'office_key');
    }
}
