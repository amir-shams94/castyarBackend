<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\ProfileType;
use App\Models\ProfileTypeField;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * ادغام فیلدهای داینامیک از نوع file / gallery / video_gallery با درخواست API
 * (JSON یا multipart). مسیر ذخیره روی دیسک public مطابق Filament.
 */
class ProfileDynamicUploadService
{
    private const MAX_IMAGE_KB = 10240; // 10MB

    private const MAX_VIDEO_KB = 102400; // 100MB

    private const MAX_GENERIC_KB = 20480; // 20MB

    /** آرایهٔ data از body (پشتیبانی از رشتهٔ JSON در فیلد data). */
    public static function extractDataArray(Request $request): array
    {
        $raw = $request->input('data');
        if ($raw === null || $raw === '') {
            return [];
        }
        if (! is_string($raw) && ! is_array($raw)) {
            throw ValidationException::withMessages(['data' => ['فرمت data باید آرایه یا رشتهٔ JSON باشد.']]);
        }
        if (is_string($raw)) {
            $trim = trim($raw);
            if ($trim === '') {
                return [];
            }
            $decoded = json_decode($trim, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw ValidationException::withMessages(['data' => ['فرمت JSON فیلد data نامعتبر است.']]);
            }

            return is_array($decoded) ? $decoded : [];
        }

        return is_array($raw) ? $raw : [];
    }

    /**
     * روی $data آپلودهای موجود در $request را اعمال می‌کند و آرایهٔ نهایی را برمی‌گرداند.
     *
     * نام فایل در فرم: data.{key} یا uploads.{key} (تک‌فایل)، data.{key}[] یا uploads.{key}[] (گالری).
     * پیشنهاد فرانت: JSON در فیلد data + فایل‌ها در uploads[...] تا تداخل multipart با data[key] نباشد.
     */
    public static function applyUploadsToData(Request $request, ProfileType $type, Profile $profile, array $data): array
    {
        $type->loadMissing('fields');

        foreach ($type->fields as $field) {
            match ($field->type) {
                ProfileTypeField::TYPE_FILE => self::applySingleFile($request, $profile, $field, $data),
                ProfileTypeField::TYPE_GALLERY => self::applyGallery($request, $profile, $field, $data),
                ProfileTypeField::TYPE_VIDEO_GALLERY => self::applyVideoGallery($request, $profile, $field, $data),
                default => null,
            };
        }

        return $data;
    }

    private static function applySingleFile(Request $request, Profile $profile, ProfileTypeField $field, array &$data): void
    {
        $key = $field->key;
        $file = $request->file('data.'.$key) ?? $request->file('uploads.'.$key);
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return;
        }

        self::assertMimeAndSize($file, $field, false);
        $dir = 'profiles/'.$profile->id.'/files';
        $path = $file->store($dir, 'public');
        if ($path === false) {
            throw ValidationException::withMessages([$key => ['ذخیرهٔ فایل انجام نشد.']]);
        }
        if (! empty($data[$key]) && is_string($data[$key])) {
            self::tryDeletePublicPath($data[$key]);
        }
        $data[$key] = $path;
    }

    private static function applyGallery(Request $request, Profile $profile, ProfileTypeField $field, array &$data): void
    {
        $key = $field->key;
        $files = self::mergedUploadedFiles($request, $key);
        if ($files === []) {
            return;
        }

        $max = (int) ($field->options['max'] ?? 50);
        $base = self::pathsFromValue($data[$key] ?? null);

        $dir = 'profiles/'.$profile->id.'/'.$key;
        foreach ($files as $file) {
            self::assertMimeAndSize($file, $field, true);
            $path = $file->store($dir, 'public');
            if ($path === false) {
                throw ValidationException::withMessages([$key => ['ذخیرهٔ یکی از تصاویر انجام نشد.']]);
            }
            $base[] = $path;
        }
        if (count($base) > $max) {
            throw ValidationException::withMessages([$key => ["حداکثر {$max} فایل برای این گالری مجاز است."]]);
        }
        $data[$key] = array_values($base);
    }

    private static function applyVideoGallery(Request $request, Profile $profile, ProfileTypeField $field, array &$data): void
    {
        $key = $field->key;
        $files = self::mergedUploadedFiles($request, $key);
        if ($files === []) {
            return;
        }

        $max = (int) ($field->options['max'] ?? 10);
        $base = self::pathsFromValue($data[$key] ?? null);

        $dir = 'profiles/'.$profile->id.'/'.$key;
        foreach ($files as $file) {
            self::assertMimeAndSize($file, $field, false, true);
            $path = $file->store($dir, 'public');
            if ($path === false) {
                throw ValidationException::withMessages([$key => ['ذخیرهٔ یکی از ویدئوها انجام نشد.']]);
            }
            $base[] = $path;
        }
        if (count($base) > $max) {
            throw ValidationException::withMessages([$key => ["حداکثر {$max} ویدئو برای این گالری مجاز است."]]);
        }
        $data[$key] = array_values($base);
    }

    /** @return list<UploadedFile> */
    private static function mergedUploadedFiles(Request $request, string $key): array
    {
        $a = $request->file('data.'.$key);
        $b = $request->file('uploads.'.$key);

        return array_merge(
            self::normalizeUploadedFiles($a),
            self::normalizeUploadedFiles($b)
        );
    }

    /** @return list<UploadedFile> */
    private static function normalizeUploadedFiles(mixed $file): array
    {
        if ($file instanceof UploadedFile) {
            return $file->isValid() ? [$file] : [];
        }
        if (! is_array($file)) {
            return [];
        }
        $out = [];
        foreach ($file as $f) {
            if ($f instanceof UploadedFile && $f->isValid()) {
                $out[] = $f;
            }
        }

        return $out;
    }

    /** @return list<string> */
    private static function pathsFromValue(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? self::filterStringPaths($decoded) : (self::isStoredPath($value) ? [$value] : []);
        }
        if (is_array($value)) {
            return self::filterStringPaths($value);
        }

        return [];
    }

    private static function filterStringPaths(array $arr): array
    {
        $out = [];
        foreach ($arr as $item) {
            if (is_string($item) && $item !== '' && self::isStoredPath($item)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    private static function isStoredPath(string $path): bool
    {
        return ! str_contains($path, '..') && ! str_starts_with($path, '/');
    }

    private static function assertMimeAndSize(UploadedFile $file, ProfileTypeField $field, bool $forceImage, bool $video = false): void
    {
        $mime = (string) $file->getMimeType();
        $sizeKb = (int) ceil($file->getSize() / 1024);

        if ($video || $field->type === ProfileTypeField::TYPE_VIDEO_GALLERY) {
            if (! str_starts_with($mime, 'video/')) {
                throw ValidationException::withMessages([$field->key => ['فقط فایل ویدئو مجاز است.']]);
            }
            if ($sizeKb > self::MAX_VIDEO_KB) {
                throw ValidationException::withMessages([$field->key => ['حجم هر ویدئو نباید از '.self::MAX_VIDEO_KB.' کیلوبایت بیشتر باشد.']]);
            }

            return;
        }

        if ($forceImage || $field->type === ProfileTypeField::TYPE_GALLERY) {
            if (! str_starts_with($mime, 'image/')) {
                throw ValidationException::withMessages([$field->key => ['فقط تصویر مجاز است.']]);
            }
            if ($sizeKb > self::MAX_IMAGE_KB) {
                throw ValidationException::withMessages([$field->key => ['حجم هر تصویر نباید از '.self::MAX_IMAGE_KB.' کیلوبایت بیشتر باشد.']]);
            }

            return;
        }

        // TYPE_FILE — بر اساس options.accepted
        $accepted = $field->options['accepted'] ?? null;
        if ($accepted !== null) {
            $patterns = array_map('strval', (array) $accepted);
            if (! self::mimeMatchesAccepted($mime, $patterns)) {
                throw ValidationException::withMessages([$field->key => ['نوع فایل با این فیلد سازگار نیست.']]);
            }
        }

        $maxKb = str_contains($mime, 'pdf') ? self::MAX_GENERIC_KB : self::MAX_IMAGE_KB;
        if ($sizeKb > $maxKb) {
            throw ValidationException::withMessages([$field->key => ['حجم فایل بیش از حد مجاز است.']]);
        }
    }

    /**
     * @param  list<string>  $patterns
     */
    private static function mimeMatchesAccepted(string $mime, array $patterns): bool
    {
        foreach ($patterns as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            if (str_ends_with($p, '/*')) {
                $prefix = substr($p, 0, -2);
                if (str_starts_with($mime, $prefix.'/')) {
                    return true;
                }
            } elseif (strcasecmp($mime, $p) === 0) {
                return true;
            }
        }

        return $patterns === [];
    }

    private static function tryDeletePublicPath(string $path): void
    {
        if (! self::isStoredPath($path)) {
            return;
        }
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
