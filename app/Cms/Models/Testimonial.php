<?php

namespace App\Cms\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_featured' => 'boolean',
        'rating' => 'integer',
    ];
}
