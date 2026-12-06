<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    public const DISCOUNT_TYPES = ['percent', 'fixed'];

    public const APPLIES_TO = ['store', 'category', 'product'];

    public const STATUSES = ['draft', 'published'];

    protected $fillable = [
        'title',
        'slug',
        'banner',
        'discount_type',
        'discount_value',
        'starts_at',
        'ends_at',
        'target_group_id',
        'applies_to',
        'featured_product_ids',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'featured_product_ids' => 'array',
        ];
    }

    public function targetGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'target_group_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(CampaignProduct::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Currently active: published and inside its validity window. */
    public function scopeActive($query)
    {
        $now = now();

        return $query->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function isActive(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        $now = now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        $data['is_active'] = $this->isActive();
        $data['target_group'] = $this->targetGroup ? $this->targetGroup->toArray() : null;

        return $data;
    }
}
