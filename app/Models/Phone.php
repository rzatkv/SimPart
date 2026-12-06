<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Phone extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'brand', 'model', 'ram', 'storage', 'price', 'discount_pct', 'stock', 'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'discount_pct' => 'integer',
            'stock' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    public function originalPrice(): int
    {
        if ($this->discount_pct > 0) {
            return (int) round($this->price / (1 - $this->discount_pct / 100));
        }

        return (int) $this->price;
    }
}
