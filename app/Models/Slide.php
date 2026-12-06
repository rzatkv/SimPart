<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Slide extends Model
{
    protected $fillable = [
        'badge', 'title', 'text', 'cta', 'category', 'media_type',
        'media_path', 'poster_path', 'alt', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /** Public URL for the media file (served via the public/storage symlink). */
    public function mediaUrl(): ?string
    {
        return $this->media_path ? '/storage/'.$this->media_path : null;
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path ? '/storage/'.$this->poster_path : null;
    }
}
