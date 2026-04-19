<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentPost extends Model
{
    protected $table = 'content_posts';

    public const TYPE_ARTICLE = 'article';
    public const TYPE_NEWS = 'news';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'image',
        'type',
        'published_at',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
