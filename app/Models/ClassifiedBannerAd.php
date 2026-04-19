<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassifiedBannerAd extends Model
{
    protected $table = 'classified_banner_ads';

    protected $fillable = [
        'size',
        'image_path',
        'href',
        'alt',
        'start_date',
        'end_date',
        'pricing_model',
        'placement_auction',
        'impressions',
        'clicks',
        'ctr',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'placement_auction' => 'boolean',
            'is_active' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public const SIZES = [
        'header' => 'هدر',
        'sidebar' => 'سایدبار',
        'footer' => 'فوتر',
        'popup' => 'پاپ‌آپ',
    ];

    public const PRICING_MODELS = [
        'cpc' => 'CPC',
        'cpm' => 'CPM',
        'fixed' => 'ثابت',
    ];
}
