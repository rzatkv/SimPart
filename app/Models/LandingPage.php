<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPage extends Model
{
    public const STATUSES = ['draft', 'published'];

    /** Allowed block types (enforced by the Form Request allowlist). */
    public const BLOCK_TYPES = [
        'heading', 'text', 'image', 'button', 'spacer', 'divider',
        'hero', 'slider', 'banner', 'product-grid', 'sim-showcase',
        'countdown', 'featured-sellers', 'blog-list', 'video',
    ];

    protected $fillable = ['slug', 'title', 'status', 'blocks'];

    protected function casts(): array
    {
        return [
            'blocks' => 'array',
        ];
    }
}
