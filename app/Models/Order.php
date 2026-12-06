<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'code', 'user_id', 'status', 'subtotal', 'items_discount', 'promo_code',
        'promo_discount', 'group_discount', 'shipping', 'payable', 'customer_name', 'customer_mobile',
        'province', 'city', 'address', 'postal_code', 'delivery_slot',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'items_discount' => 'integer',
            'promo_discount' => 'integer',
            'group_discount' => 'integer',
            'shipping' => 'integer',
            'payable' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Total discount (item discounts + promo discount). */
    public function discountTotal(): int
    {
        return $this->items_discount + $this->promo_discount;
    }
}
