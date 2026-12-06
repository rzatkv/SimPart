<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimPackNumber extends Model
{
    protected $fillable = ['sim_pack_id', 'number', 'sort_order'];

    public function pack(): BelongsTo
    {
        return $this->belongsTo(SimPack::class, 'sim_pack_id');
    }
}
