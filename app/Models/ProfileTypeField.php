<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileTypeField extends Model
{
    public const TYPE_TEXT = 'text';
    public const TYPE_TEXTAREA = 'textarea';
    public const TYPE_RICH_TEXT = 'rich_text';
    public const TYPE_NUMBER = 'number';
    public const TYPE_SELECT = 'select';
    public const TYPE_MULTISELECT = 'multiselect';
    public const TYPE_JSON = 'json';
    public const TYPE_FILE = 'file';
    public const TYPE_GALLERY = 'gallery';
    public const TYPE_VIDEO_GALLERY = 'video_gallery';
    public const TYPE_REPEATER = 'repeater';
    public const TYPE_LIST = 'list';
    public const TYPE_DATE = 'date';

    protected $fillable = [
        'profile_type_id',
        'key',
        'label',
        'type',
        'options',
        'validation',
        'sort_order',
        'is_required',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'validation' => 'array',
            'is_required' => 'boolean',
        ];
    }

    public function profileType(): BelongsTo
    {
        return $this->belongsTo(ProfileType::class);
    }

    public function isSelectType(): bool
    {
        return in_array($this->type, [self::TYPE_SELECT, self::TYPE_MULTISELECT], true);
    }

    /** گزینه‌های یک فیلد انتخابی را به صورت ['value' => 'label'] برمی‌گرداند */
    public function selectOptionsMap(): array
    {
        $items = $this->options['items'] ?? [];
        $out = [];
        foreach ($items as $item) {
            $v = $item['value'] ?? $item;
            $l = $item['label'] ?? $item;
            $out[(string) $v] = (string) $l;
        }
        return $out;
    }

    public static function typeLabels(): array
    {
        return [
            self::TYPE_TEXT => 'متن کوتاه',
            self::TYPE_TEXTAREA => 'متن بلند',
            self::TYPE_RICH_TEXT => 'متن فرمت‌دار (Rich Text)',
            self::TYPE_NUMBER => 'عدد',
            self::TYPE_SELECT => 'لیست انتخاب (تک‌گزینه)',
            self::TYPE_MULTISELECT => 'لیست انتخاب (چندگزینه)',
            self::TYPE_DATE => 'تاریخ',
            self::TYPE_JSON => 'داده ساختاری (JSON)',
            self::TYPE_FILE => 'فایل (PDF و...)',
            self::TYPE_GALLERY => 'گالری تصاویر',
            self::TYPE_VIDEO_GALLERY => 'گالری ویدئو',
            self::TYPE_REPEATER => 'لیست تکراری',
            self::TYPE_LIST => 'لیست داینامیک (قابل اضافه/حذف)',
        ];
    }
}
