# API و Postman

## استفاده از کالکشن Postman

1. فایل **`docs/Castyar-API.postman_collection.json`** را در Postman import کنید (Import → فایل).
2. متغیرها:
   - **base_url**: آدرس API مثلاً `http://localhost:8000/api/v1` یا آدرس سرور.
   - **token**: بعد از Login یا Register، توکن را در متغیر `token` قرار دهید تا درخواست‌های محافظت‌شده با `Authorization: Bearer {{token}}` کار کنند.

## به‌روزرسانی کالکشن

هر وقت endpoint جدید به **`routes/api.php`** اضافه کردید:

1. در Postman یک Request جدید در فولدر مناسب (یا فولدر جدید) بسازید.
2. از منوی `...` روی نام کالکشن کلیک کنید → **Export** → Export به صورت Collection v2.1.
3. فایل export شده را جایگزین **`docs/Castyar-API.postman_collection.json`** کنید.

یا به‌صورت دستی یک آیتم جدید در آرایه `item` داخل همان JSON با همان ساختار (name, request.method, request.header, request.url) اضافه کنید.

## پیش‌نمایش endpointها

- **Auth**: `POST auth/login`, `POST auth/register`, `POST auth/logout`, `GET auth/me`
- **Meta**: `GET cities`, `GET profile-types` (انواع پروفایل از دیتابیس)
- **Crew**: `GET crew-roles`, `GET crew`, `GET crew/{id}`
- **Projects**, **Follow**, **Wallet**, **Chat**: مطابق فولدرهای کالکشن

همه با پیشوند **`/api/v1`** (در `bootstrap/app.php` تنظیم شده).
