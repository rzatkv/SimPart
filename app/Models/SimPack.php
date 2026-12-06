<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimPack extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'title', 'operator_id', 'price', 'discount_pct', 'description', 'stock', 'is_available',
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

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function numbers(): HasMany
    {
        return $this->hasMany(SimPackNumber::class, 'sim_pack_id')->orderBy('sort_order');
    }

    public function originalPrice(): int
    {
        if ($this->discount_pct > 0) {
            return (int) round($this->price / (1 - $this->discount_pct / 100));
        }

        return (int) $this->price;
    }
}
