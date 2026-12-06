<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'is_active',
    'dashboard_layout',
])]
#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable
{
    use HasApiTokens, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'dashboard_layout' => 'array',
            'password' => 'hashed',
        ];
    }

    /**
     * Persian label for the admin's role.
     */
    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'مدیر کل',
            'manager' => 'مدیر',
            'support' => 'پشتیبان',
            'viewer' => 'بیننده',
            default => 'بیننده',
        };
    }

    /**
     * Whether this admin is active.
     *
     * A missing is_active attribute (e.g. a model built in memory
     * without it, as BE-RES's test helper does) counts as ACTIVE —
     * the DB column is NOT NULL DEFAULT true, so only an explicit
     * false ever deactivates. Reading `$this->is_active` directly
     * would cast that missing value to false and wrongly lock the
     * admin out.
     */
    public function isActive(): bool
    {
        $raw = $this->getAttributes()['is_active'] ?? null;

        return $raw === null || (bool) $raw;
    }
}
