<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Operator extends Model
{
    protected $fillable = ['key', 'name', 'color', 'tagline', 'sort_order'];

    public function prefixes(): HasMany
    {
        return $this->hasMany(Prefix::class);
    }

    public function sims(): HasMany
    {
        return $this->hasMany(Sim::class);
    }

    public function simPacks(): HasMany
    {
        return $this->hasMany(SimPack::class);
    }
}
