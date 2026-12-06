<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'family',
    'mobile',
    'email',
    'national_code',
    'account_type',
    'company_name',
    'company_national_id',
    'representative_name',
    'representative_family',
    'representative_national_code',
    'province_id',
    'city_id',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Province chosen at registration (cascading province -> city).
     * The Province model lands with the orders agent's location tables.
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\Province');
    }

    /**
     * City chosen at registration. The City model lands with the orders
     * agent's location tables.
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\City');
    }
}
