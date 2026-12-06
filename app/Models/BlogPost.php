<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogPost extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'slug', 'title', 'category', 'date_fa', 'excerpt', 'body', 'is_published',
    ];

    protected $casts = [
        'body' => 'array',
        'is_published' => 'boolean',
    ];

    /** List shape (GET /blog): no body. */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'category' => $this->category,
            'date' => $this->date_fa,
            'excerpt' => $this->excerpt,
        ];
    }

    /** Full article shape (GET /blog/{slug}). */
    public function toArticleArray(): array
    {
        return array_merge($this->toListArray(), [
            'body' => $this->body ?? [],
        ]);
    }
}
