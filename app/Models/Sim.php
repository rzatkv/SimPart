<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sim extends Model
{
    protected $fillable = [
        'operator_id', 'number', 'number_digits', 'type', 'price', 'discount_pct',
        'is_top', 'is_best', 'is_round', 'status', 'condition', 'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'discount_pct' => 'integer',
            'is_top' => 'boolean',
            'is_best' => 'boolean',
            'is_round' => 'boolean',
            'is_available' => 'boolean',
        ];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** Final price → original price before discount (spec money math). */
    public function originalPrice(): int
    {
        if ($this->discount_pct > 0) {
            return (int) round($this->price / (1 - $this->discount_pct / 100));
        }

        return (int) $this->price;
    }
}
