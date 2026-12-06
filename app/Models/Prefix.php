<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prefix extends Model
{
    protected $fillable = ['operator_id', 'prefix'];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
