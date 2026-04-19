# پرامپت پیشنهادی: صفحه لیست فیلمنامه‌ها با فیلتر

از این متن می‌توانی به عنوان پرامپت برای ساخت صفحه نمایش لیست فیلمنامه‌ها (با فیلتر) در فرانت‌اند استفاده کنی.

---

## پرامپت

یک صفحه **لیست فیلمنامه‌ها** برای اپ کستیار بساز با این مشخصات:

### داده و APIها

- **متا (فیلترها):** `GET /api/v1/screenplays/meta`  
  خروجی: `genres`, `types`, `statuses`, `price_types` — هر کدام آرایه‌ای از `{ id, name, slug }`. از این‌ها برای پر کردن دراپ‌داون/چیپ فیلترها استفاده کن.

- **لیست فیلمنامه‌ها:** `GET /api/v1/screenplays`  
  کوئری اختیاری: `genre_id`, `type_id`, `status_id`, `price_type_id`, `profile_id`, `per_page`, `page`.  
  خروجی: `data` (آرایه آیتم‌ها)، `meta` (current_page, last_page, per_page, total).  
  هر آیتم: `id`, `title`, `slug`, `summary`, `genre`, `type`, `status`, `price_type`, `price_amount`, `author` (id, name), `access_level` (public | vip | buyer).

- **جزئیات یک فیلمنامه:** `GET /api/v1/screenplays/{id}`  
  خروجی بر اساس سطح دسترسی کاربر: همیشه `summary`, `excerpt_public`؛ در صورت VIP یا خریدار: `excerpt_vip` و در صورت خریدار/مالک: `body` (متن کامل). فیلد `access_level` مشخص می‌کند کاربر در چه سطحی است.

- در صورت لاگین: هدر `Authorization: Bearer {token}` را بفرست تا سطح دسترسی (مثلاً vip یا buyer) در پاسخ لحاظ شود.

### UI/UX

- بالای صفحه: فیلترها به صورت دراپ‌داون یا چیپ (ژانر، نوع، وضعیت، نوع قیمت). با تغییر هر فیلتر، لیست با همان پارامترها دوباره از API گرفته شود (با pagination).
- لیست: کارت یا ردیف برای هر فیلمنامه با عنوان، خلاصه (کوتاه)، ژانر/نوع/وضعیت/قیمت، نام نویسنده و برچسب سطح دسترسی (عمومی / اعضای ویژه / خریداری شده).
- کلیک روی هر آیتم → رفتن به صفحه جزئیات همان فیلمنامه (`/screenplays/{id}` یا `/{slug}`).
- پایین لیست: صفحه‌بندی (صفحه فعلی، کل صفحات، دکمه بعد/قبل) با استفاده از `meta`.

### نکات

- اگر کاربر لاگین نکرده باشد، فقط سطح عمومی (خلاصه + ۱۰ صفحه اول در صفحه جزئیات) نمایش داده می‌شود.
- در صفحه جزئیات، دکمه‌های «درخواست خرید حق اقتباس» و «پیشنهاد قیمت» با APIهای زیر (با توکن):
  - `POST /api/v1/screenplays/{id}/adaptation-request` با بدنه `{ "message": "..." }`
  - `POST /api/v1/screenplays/{id}/price-offer` با بدنه `{ "amount": number, "message": "..." }`

---

## خلاصه APIهای فیلمنامه (برای مرجع)

| متد | مسیر | توضیح |
|-----|------|--------|
| GET | `/api/v1/screenplays/meta` | ژانرها، انواع، وضعیت‌ها، انواع قیمت برای فیلتر |
| GET | `/api/v1/screenplays` | لیست با فیلتر و صفحه‌بندی |
| GET | `/api/v1/screenplays/{id}` | جزئیات + متن بر اساس سطح دسترسی |
| POST | `/api/v1/screenplays` | ایجاد (نیاز به auth + can_use_screenplay) |
| PATCH | `/api/v1/screenplays/{id}` | ویرایش (مالک) |
| DELETE | `/api/v1/screenplays/{id}` | حذف (مالک) |
| GET | `/api/v1/screenplays/my/list` | فیلمنامه‌های من (auth) |
| POST | `/api/v1/screenplays/{id}/adaptation-request` | درخواست خرید حق اقتباس (auth) |
| POST | `/api/v1/screenplays/{id}/price-offer` | پیشنهاد قیمت (auth) |
