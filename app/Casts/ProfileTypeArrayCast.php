<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class ProfileTypeArrayCast implements CastsAttributes
{
    /**
     * همیشه آرایه برمی‌گرداند (حتی وقتی در دیتابیس به صورت رشته ذخیره شده).
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $decoded = is_string($value) ? json_decode($value, true) : $value;
        if (is_array($decoded)) {
            return array_values($decoded);
        }
        if (is_string($decoded)) {
            return [$decoded];
        }
        return [];
    }

    /**
     * ذخیره به صورت JSON array.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $arr = is_array($value) ? $value : (is_string($value) && $value !== '' ? [$value] : []);
        return [$key => json_encode(array_values($arr))];
    }
}
