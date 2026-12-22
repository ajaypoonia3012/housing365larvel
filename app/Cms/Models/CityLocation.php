<?php

namespace App\Cms\Models;

use App\Core\Concerns\HasAutoSlug;
use Illuminate\Database\Eloquent\Model;

class CityLocation extends Model
{
    use HasAutoSlug;

    protected $guarded = [];

    protected $casts = [
        'is_featured' => 'boolean',
    ];

    protected function slugSourceColumn(): string
    {
        return 'name';
    }
}
