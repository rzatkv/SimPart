<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingFactor extends Model
{
    protected $fillable = ['title', 'text', 'sort_order'];

    protected $casts = [
        'sort_order' => 'integer',
    ];
}
