<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Accessory extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'name', 'category_id', 'brand', 'price', 'discount_pct', 'description', 'stock', 'is_available',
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(AccessoryCategory::class, 'category_id');
    }

    public function originalPrice(): int
    {
        if ($this->discount_pct > 0) {
            return (int) round($this->price / (1 - $this->discount_pct / 100));
        }

        return (int) $this->price;
    }
}
