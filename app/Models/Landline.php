<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Landline extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'number', 'city', 'price', 'status', 'is_available'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_available' => 'boolean',
        ];
    }
}
