<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RandType extends Model
{
    protected $fillable = ['key', 'label', 'description', 'example', 'sort_order'];

    protected $casts = [
        'sort_order' => 'integer',
    ];
}
