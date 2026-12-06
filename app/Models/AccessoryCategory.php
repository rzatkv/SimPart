<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccessoryCategory extends Model
{
    protected $fillable = ['key', 'label', 'sort_order'];

    public function accessories(): HasMany
    {
        return $this->hasMany(Accessory::class, 'category_id');
    }
}
