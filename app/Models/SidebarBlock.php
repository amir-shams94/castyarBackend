<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SidebarBlock extends Model
{
    protected $fillable = [
        'title',
        'type',
        'context',
        'config',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public const TYPE_ARTICLES = 'articles';
    public const TYPE_NEWS = 'news';
    public const TYPE_LINKS = 'links';
    public const TYPE_BANNER = 'banner';
    public const TYPE_CUSTOM = 'custom';

    public const CONTEXT_CREW_PROFILE = 'crew_profile';
    public const CONTEXT_DEFAULT = 'default';
}
