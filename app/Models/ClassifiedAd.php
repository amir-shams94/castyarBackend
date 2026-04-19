<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassifiedAd extends Model
{
    protected $table = 'classified_ads';

    protected $fillable = [
        'user_id',
        'classified_category_id',
        'classified_city_id',
        'classified_district_id',
        'classified_equipment_type_id',
        'title',
        'description',
        'price',
        'price_type',
        'location',
        'city',
        'district',
        'area',
        'start_date',
        'end_date',
        'expired',
        'featured',
        'badge',
        'ad_type',
        'equipment_type',
        'contact_phone',
        'chat_option',
        'listing_duration_days',
        'views',
        'clicks',
        'ctr',
        'project_type',
        'genre',
        'story_summary',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'expired' => 'boolean',
            'featured' => 'boolean',
            'chat_option' => 'boolean',
            'is_active' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public const AD_TYPES = [
        'equipment_rental' => 'اجاره تجهیزات',
        'location_listing' => 'لوکیشن و استودیو',
        'collaboration' => 'همکاری',
        'job_listing' => 'استخدام',
        'other' => 'متفرقه',
    ];

    public const PRICE_TYPES = [
        'fixed' => 'ثابت',
        'negotiable' => 'قابل مذاکره',
    ];

    public const BADGES = [
        'vip' => 'VIP',
        'urgent' => 'فوری',
        'featured' => 'ویژه',
        'top' => 'برتر',
        'highlighted' => 'برجسته',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ClassifiedCategory::class, 'classified_category_id');
    }

    public function cityRelation(): BelongsTo
    {
        return $this->belongsTo(ClassifiedCity::class, 'classified_city_id');
    }

    public function districtRelation(): BelongsTo
    {
        return $this->belongsTo(ClassifiedDistrict::class, 'classified_district_id');
    }

    public function equipmentTypeRelation(): BelongsTo
    {
        return $this->belongsTo(ClassifiedEquipmentType::class, 'classified_equipment_type_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ClassifiedAdImage::class)->orderBy('sort_order');
    }

    public function collaborationRoles(): HasMany
    {
        return $this->hasMany(ClassifiedCollaborationRole::class)->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        static::saving(function (ClassifiedAd $ad) {
            if ($ad->classified_category_id) {
                $cat = ClassifiedCategory::find($ad->classified_category_id);
                if ($cat) $ad->ad_type = $cat->slug;
            } elseif (empty($ad->ad_type)) {
                $ad->ad_type = 'other';
            }
            if ($ad->classified_city_id) {
                $c = ClassifiedCity::find($ad->classified_city_id);
                if ($c) $ad->city = $c->slug;
            }
            if ($ad->classified_district_id) {
                $d = ClassifiedDistrict::find($ad->classified_district_id);
                if ($d) $ad->district = $d->slug;
            }
            if ($ad->classified_equipment_type_id) {
                $e = ClassifiedEquipmentType::find($ad->classified_equipment_type_id);
                if ($e) $ad->equipment_type = $e->slug;
            }
        });
    }
}
