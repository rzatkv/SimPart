<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserGroup extends Model
{
    protected $fillable = [
        'name',
        'description',
        'badge',
        'color',
        'discount_percent',
        'notes',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'group_id');
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class, 'target_group_id');
    }

    /** The default group members fall back to (seeded as «مشتریان عادی»). */
    public static function defaultGroup(): self
    {
        return static::query()->firstOrCreate(
            ['is_default' => true],
            [
                'name' => 'مشتریان عادی',
                'description' => 'گروه پیش‌فرض همه مشتریان',
                'discount_percent' => 0,
            ]
        );
    }
}
