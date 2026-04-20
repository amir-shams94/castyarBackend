# راهنمای API - Castyar Backend

> **Base URL:** `http://your-domain.com/api`  
> **فرمت پاسخ:** JSON  
> **Encoding:** UTF-8  
> **احراز هویت:** Bearer Token (Laravel Sanctum) — برای مسیرهای نشانه‌دار با 🔐

---

## فهرست

1. [آگهی‌ها](#1-آگهیها)
2. [بنر تبلیغاتی](#2-بنر-تبلیغاتی)
3. [دسته‌بندی آگهی](#3-دستهبندی-آگهی)
4. [شهرها](#4-شهرها)
5. [نوع تجهیزات](#5-نوع-تجهیزات)
6. [اسلاید](#6-اسلاید)
7. [صفحات](#7-صفحات)
8. [منوها](#8-منوها)
9. [اخبار و مقالات](#9-اخبار-و-مقالات)
10. [بلوک سایدبار](#10-بلوک-سایدبار)

---

## 1. آگهی‌ها

### `GET /api/classified/ads`

لیست آگهی‌های فعال با فیلتر و صفحه‌بندی.

**Query Parameters:**

| پارامتر | نوع | توضیح |
|---------|-----|-------|
| `category` | string\|int | slug یا id دسته‌بندی |
| `city` | string\|int | slug یا id شهر |
| `district` | string\|int | slug یا id منطقه |
| `equipment_type` | string\|int | slug یا id نوع تجهیزات |
| `price_min` | int | حداقل قیمت |
| `price_max` | int | حداکثر قیمت |
| `sort_by` | string | `newest` \| `price_asc` \| `price_desc` \| `most_viewed` |
| `per_page` | int | تعداد در صفحه (پیش‌فرض: 15، حداکثر: 50) |
| `page` | int | شماره صفحه |

**نمونه درخواست:**
```
GET /api/classified/ads?category=equipment_rental&city=1&sort_by=newest&per_page=10
```

**نمونه پاسخ `200`:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "دوربین سینمایی RED KOMODO برای اجاره",
      "description": "دوربین RED KOMODO 6K با لنز سینماتیک برای اجاره روزانه",
      "price": 1500000,
      "price_type": "fixed",
      "priceType": "fixed",
      "image": "http://your-domain.com/storage/classified-ads/camera.jpg",
      "images": [
        "http://your-domain.com/storage/classified-ads/camera.jpg",
        "http://your-domain.com/storage/classified-ads/camera2.jpg"
      ],
      "location": "تهران - تهرانپارس",
      "city": "tehran",
      "district": "tehranpars",
      "area": "تهرانپارس",
      "posted_at": "۳ روز پیش",
      "postedAt": "۳ روز پیش",
      "start_date": "1403/01/01",
      "startDate": "1403/01/01",
      "end_date": "1403/02/01",
      "endDate": "1403/02/01",
      "expired": false,
      "featured": false,
      "badge": "vip",
      "category": "equipment_rental",
      "ad_type": "equipment_rental",
      "equipment_type": "camera",
      "equipmentType": "camera",
      "contact_phone": "09121234567",
      "contactPhone": "09121234567",
      "chat_option": true,
      "chatOption": true,
      "listing_duration_days": 30,
      "listingDurationDays": 30,
      "views": 142,
      "clicks": 18,
      "ctr": 12.68,
      "user_id": 5
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 4,
    "per_page": 10,
    "total": 37
  }
}
```

---

### `GET /api/classified/ads/meta`

متادیتا برای فیلترهای آگهی (دسته‌بندی، شهرها، نوع تجهیزات).

**نمونه پاسخ `200`:**
```json
{
  "categories": [
    { "id": 1, "name": "اجاره تجهیزات", "slug": "equipment_rental" },
    { "id": 2, "name": "لوکیشن و استودیو", "slug": "location_listing" },
    { "id": 3, "name": "همکاری", "slug": "collaboration" },
    { "id": 4, "name": "استخدام", "slug": "job_listing" },
    { "id": 5, "name": "متفرقه", "slug": "other" }
  ],
  "cities": [
    {
      "id": 1,
      "name": "تهران",
      "slug": "tehran",
      "districts": [
        { "id": 1, "name": "تهرانپارس", "slug": "tehranpars" },
        { "id": 2, "name": "شمیران", "slug": "shemiran" }
      ]
    },
    {
      "id": 2,
      "name": "اصفهان",
      "slug": "isfahan",
      "districts": []
    }
  ],
  "equipment_types": [
    { "id": 1, "name": "دوربین", "slug": "camera" },
    { "id": 2, "name": "نور", "slug": "lighting" },
    { "id": 3, "name": "صدا", "slug": "audio" }
  ],
  "sort_options": [
    { "value": "newest", "label": "جدیدترین" },
    { "value": "price_asc", "label": "ارزان‌ترین" },
    { "value": "price_desc", "label": "گران‌ترین" },
    { "value": "most_viewed", "label": "پربازدیدترین" }
  ]
}
```

---

### `GET /api/classified/ads/{id}`

نمایش کامل یک آگهی و افزایش view.

**نمونه پاسخ `200`:**
```json
{
  "id": 1,
  "title": "دوربین سینمایی RED KOMODO برای اجاره",
  "description": "توضیحات کامل آگهی...",
  "price": 1500000,
  "price_type": "fixed",
  "priceType": "fixed",
  "image": "http://your-domain.com/storage/classified-ads/camera.jpg",
  "images": [
    "http://your-domain.com/storage/classified-ads/camera.jpg"
  ],
  "location": "تهران - تهرانپارس",
  "city": "tehran",
  "district": "tehranpars",
  "area": "تهرانپارس",
  "posted_at": "۳ روز پیش",
  "postedAt": "۳ روز پیش",
  "start_date": "1403/01/01",
  "end_date": "1403/02/01",
  "expired": false,
  "featured": false,
  "badge": null,
  "category": "equipment_rental",
  "ad_type": "equipment_rental",
  "equipment_type": "camera",
  "equipmentType": "camera",
  "contact_phone": "09121234567",
  "contactPhone": "09121234567",
  "chat_option": true,
  "chatOption": true,
  "listing_duration_days": 30,
  "listingDurationDays": 30,
  "views": 143,
  "clicks": 18,
  "ctr": 12.59,
  "user_id": 5,
  "project_type": null,
  "genre": null,
  "story_summary": null,
  "roles_needed": []
}
```

**پاسخ `404`:**
```json
{ "message": "No query results for model [App\\Models\\ClassifiedAd] 999" }
```

---

### `POST /api/classified/ads/{id}/click`

ثبت کلیک روی آگهی (برای CTR).

**نمونه پاسخ `200`:**
```json
{ "message": "ثبت شد." }
```

---

### 🔐 `POST /api/classified/ads`

ثبت آگهی جدید.

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Body:**
```json
{
  "title": "دوربین Sony FX6 برای اجاره",
  "description": "دوربین سینمایی Sony FX6 با لنز 24-70mm",
  "classified_category_id": 1,
  "classified_city_id": 1,
  "classified_district_id": 2,
  "classified_equipment_type_id": 1,
  "price": 2000000,
  "price_type": "negotiable",
  "contact_phone": "09121234567",
  "chat_option": true,
  "listing_duration_days": 30,
  "images": ["classified-ads/abc123.jpg"]
}
```

**فیلدهای اجباری:** `title`, `category` یا `classified_category_id`, `city` یا `classified_city_id`, `contact_phone`

**نمونه پاسخ `201`:**
```json
{
  "message": "آگهی با موفقیت ثبت شد.",
  "data": { "id": 42, "title": "دوربین Sony FX6 برای اجاره" }
}
```

---

### 🔐 `PATCH /api/classified/ads/{id}`

ویرایش آگهی (فقط توسط مالک آگهی).

**Body (هر فیلد اختیاری):**
```json
{
  "title": "عنوان جدید",
  "price": 1800000,
  "expired": true
}
```

**نمونه پاسخ `200`:**
```json
{ "message": "آگهی به‌روزرسانی شد.", "data": { "id": 42 } }
```

**پاسخ `403`:**
```json
{ "message": "شما مجاز به ویرایش این آگهی نیستید." }
```

---

### 🔐 `DELETE /api/classified/ads/{id}`

حذف آگهی (فقط توسط مالک).

**نمونه پاسخ `200`:**
```json
{ "message": "آگهی حذف شد." }
```

---

### 🔐 `GET /api/classified/ads/my/list`

لیست آگهی‌های من.

**نمونه پاسخ `200`:**
```json
{
  "data": [
    {
      "id": 42,
      "title": "دوربین Sony FX6 برای اجاره",
      "expired": false,
      "views": 10,
      "clicks": 2
    }
  ]
}
```

---

### 🔐 `POST /api/classified/ads/upload-image`

آپلود تصویر آگهی. مسیر برگشتی را در آرایه `images` هنگام ثبت آگهی ارسال کنید.

**Body (multipart/form-data):**
```
image: [فایل تصویر، حداکثر 5MB]
```

**نمونه پاسخ `201`:**
```json
{ "path": "classified-ads/abc123def456.jpg" }
```

---

## 2. بنر تبلیغاتی

### `GET /api/classified/banners`

لیست بنرهای فعال در بازه زمانی جاری.

**Query Parameters:**

| پارامتر | نوع | توضیح |
|---------|-----|-------|
| `size` | string | `header` \| `sidebar` \| `footer` \| `popup` |

**نمونه درخواست:**
```
GET /api/classified/banners?size=sidebar
```

**نمونه پاسخ `200`:**
```json
{
  "data": [
    {
      "id": 1,
      "size": "sidebar",
      "image": "http://your-domain.com/storage/banners/ad1.jpg",
      "href": "https://example.com/campaign",
      "alt": "تبلیغ ویژه دوربین",
      "start_date": "1403/01/01",
      "end_date": "1403/06/31",
      "pricing_model": "cpm",
      "placement_auction": false,
      "impressions": 5400,
      "clicks": 87,
      "ctr": 1.61
    }
  ]
}
```

**مقادیر `size`:** `header`, `sidebar`, `footer`, `popup`  
**مقادیر `pricing_model`:** `cpc` (هزینه کلیک), `cpm` (هزینه نمایش), `fixed` (ثابت)

---

### `POST /api/classified/banners/{id}/click`

ثبت کلیک روی بنر.

**نمونه پاسخ `200`:**
```json
{ "message": "ثبت شد." }
```

---

## 3. دسته‌بندی آگهی

### `GET /api/classified/categories`

لیست دسته‌بندی‌های فعال آگهی.

**نمونه پاسخ `200`:**
```json
{
  "data": [
    { "id": 1, "name": "اجاره تجهیزات", "slug": "equipment_rental" },
    { "id": 2, "name": "لوکیشن و استودیو", "slug": "location_listing" },
    { "id": 3, "name": "همکاری", "slug": "collaboration" },
    { "id": 4, "name": "استخدام", "slug": "job_listing" },
    { "id": 5, "name": "متفرقه", "slug": "other" }
  ]
}
```

---

## 4. شهرها

### `GET /api/classified/cities`

لیست شهرهای فعال به همراه مناطق (districts).

**نمونه پاسخ `200`:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "تهران",
      "slug": "tehran",
      "districts": [
        { "id": 1, "name": "تهرانپارس", "slug": "tehranpars" },
        { "id": 2, "name": "شمیران", "slug": "shemiran" },
        { "id": 3, "name": "غرب تهران", "slug": "west-tehran" }
      ]
    },
    {
      "id": 2,
      "name": "اصفهان",
      "slug": "isfahan",
      "districts": []
    },
    {
      "id": 3,
      "name": "شیراز",
      "slug": "shiraz",
      "districts": []
    }
  ]
}
```

> **نکته:** مسیر `GET /api/cities` نام شهرها را به صورت ساده (بدون ID) برمی‌گرداند و برای فرم‌های عمومی پروفایل است. برای آگهی‌ها از `/api/classified/cities` استفاده کنید.

---

## 5. نوع تجهیزات

### `GET /api/classified/equipment-types`

لیست انواع تجهیزات فعال.

**نمونه پاسخ `200`:**
```json
{
  "data": [
    { "id": 1, "name": "دوربین", "slug": "camera" },
    { "id": 2, "name": "نور", "slug": "lighting" },
    { "id": 3, "name": "صدا", "slug": "audio" },
    { "id": 4, "name": "استادیوم و استودیو", "slug": "studio" },
    { "id": 5, "name": "لوازم جانبی", "slug": "accessories" }
  ]
}
```

---

## 6. اسلاید

### `GET /api/content/slides`

لیست اسلایدهای فعال صفحه اصلی (مرتب بر اساس sort_order).

**نمونه پاسخ `200`:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "پلتفرم سینمایی کست‌یار",
      "description": "محل اتصال بازیگران، کارگردانان و تهیه‌کنندگان",
      "category": "معرفی",
      "image": "http://your-domain.com/storage/slides/hero1.jpg",
      "to": "/crew"
    },
    {
      "id": 2,
      "title": "آگهی‌های تجهیزات سینمایی",
      "description": "اجاره دوربین، نور، صدا و تجهیزات حرفه‌ای",
      "category": "آگهی",
      "image": "http://your-domain.com/storage/slides/hero2.jpg",
      "to": "/classified"
    }
  ]
}
```

**فیلدها:**
- `to` — مسیر لینک (ممکن است `null` باشد)
- `image` — URL کامل تصویر (یا `null`)
- `category` — برچسب اختیاری اسلاید

---

## 7. صفحات

### `GET /api/content/pages`

لیست همه صفحات فعال (برای ساخت sitemap یا منوی دینامیک).

**نمونه پاسخ `200`:**
```json
{
  "data": [
    { "id": 1, "title": "درباره ما", "slug": "about", "template": "default" },
    { "id": 2, "title": "قوانین و مقررات", "slug": "terms", "template": "default" },
    { "id": 3, "title": "حریم خصوصی", "slug": "privacy", "template": "default" },
    { "id": 4, "title": "تماس با ما", "slug": "contact", "template": "contact" }
  ]
}
```

---

### `GET /api/content/pages/{slug}`

محتوای کامل یک صفحه بر اساس slug.

**نمونه درخواست:**
```
GET /api/content/pages/about
```

**نمونه پاسخ `200`:**
```json
{
  "id": 1,
  "title": "درباره ما",
  "slug": "about",
  "body": "<h2>کست‌یار چیست؟</h2><p>پلتفرم اتصال اهالی سینما و تئاتر...</p>",
  "template": "default"
}
```

**پاسخ `404`:**
```json
{ "message": "صفحه یافت نشد" }
```

---

## 8. منوها

### `GET /api/content/menus`

لیست آیتم‌های منو بر اساس موقعیت (location).

**Query Parameters:**

| پارامتر | نوع | پیش‌فرض | توضیح |
|---------|-----|---------|-------|
| `location` | string | `header` | `header` \| `footer` \| `sidebar` |

**نمونه درخواست:**
```
GET /api/content/menus?location=header
```

**نمونه پاسخ `200`:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "خانه",
      "url": "/",
      "icon": "home",
      "open_in_new_tab": false,
      "children": []
    },
    {
      "id": 2,
      "title": "اعضا",
      "url": "/crew",
      "icon": "users",
      "open_in_new_tab": false,
      "children": [
        {
          "id": 5,
          "title": "بازیگران",
          "url": "/crew?type=actor",
          "icon": null,
          "open_in_new_tab": false
        },
        {
          "id": 6,
          "title": "کارگردانان",
          "url": "/crew?type=director",
          "icon": null,
          "open_in_new_tab": false
        }
      ]
    },
    {
      "id": 3,
      "title": "آگهی‌ها",
      "url": "/classified",
      "icon": "tag",
      "open_in_new_tab": false,
      "children": []
    }
  ]
}
```

**مقادیر `location`:** `header`, `footer`, `sidebar`

---

## 9. اخبار و مقالات

### `GET /api/content/posts`

لیست اخبار یا مقالات منتشرشده.

**Query Parameters:**

| پارامتر | نوع | پیش‌فرض | توضیح |
|---------|-----|---------|-------|
| `type` | string | `article` | `article` (مقاله) \| `news` (خبر) |
| `limit` | int | `10` | تعداد نتایج |

**نمونه درخواست:**
```
GET /api/content/posts?type=news&limit=5
```

**نمونه پاسخ `200`:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "جشنواره فیلم فجر ۱۴۰۳",
      "slug": "fajr-film-festival-1403",
      "excerpt": "برگزیدگان جشنواره فیلم فجر اعلام شدند...",
      "image": "http://your-domain.com/storage/posts/fajr.jpg",
      "published_at": "1403-11-22 10:00",
      "link": "/content/fajr-film-festival-1403"
    },
    {
      "id": 2,
      "title": "آغاز ثبت‌نام دوره کارگردانی",
      "slug": "directing-course-registration",
      "excerpt": "دوره آموزش کارگردانی با استاد محمدی...",
      "image": null,
      "published_at": "1403-11-20 14:30",
      "link": "/content/directing-course-registration"
    }
  ]
}
```

---

### `GET /api/content/posts/{slug}`

متن کامل یک خبر یا مقاله.

**نمونه درخواست:**
```
GET /api/content/posts/fajr-film-festival-1403
```

**نمونه پاسخ `200`:**
```json
{
  "id": 1,
  "title": "جشنواره فیلم فجر ۱۴۰۳",
  "slug": "fajr-film-festival-1403",
  "excerpt": "برگزیدگان جشنواره فیلم فجر اعلام شدند...",
  "body": "<p>در چهل‌ودومین جشنواره فیلم فجر...</p>",
  "image": "http://your-domain.com/storage/posts/fajr.jpg",
  "type": "news",
  "published_at": "1403-11-22 10:00"
}
```

**پاسخ `404`:**
```json
{ "message": "مطلب یافت نشد" }
```

---

## 10. بلوک سایدبار

### `GET /api/content/sidebar-blocks`

بلوک‌های سایدبار برای یک موقعیت (context).

**Query Parameters:**

| پارامتر | نوع | پیش‌فرض | توضیح |
|---------|-----|---------|-------|
| `context` | string | `crew_profile` | `crew_profile` \| `default` |

**نمونه درخواست:**
```
GET /api/content/sidebar-blocks?context=crew_profile
```

**نمونه پاسخ `200` — چند نوع بلوک:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "مقالات اخیر",
      "type": "articles",
      "config": { "limit": 3 },
      "items": [
        { "id": 10, "title": "معرفی دوربین‌های سینمایی", "link": "/content/cinema-cameras" },
        { "id": 11, "title": "آموزش نورپردازی", "link": "/content/lighting-tutorial" },
        { "id": 12, "title": "انتخاب میکروفن صحنه", "link": "/content/microphone-guide" }
      ]
    },
    {
      "id": 2,
      "title": "آخرین اخبار",
      "type": "news",
      "config": { "limit": 3 },
      "items": [
        {
          "id": 5,
          "title": "جشنواره فیلم فجر ۱۴۰۳",
          "image": "http://your-domain.com/storage/posts/fajr.jpg",
          "link": "/content/fajr-film-festival-1403"
        }
      ]
    },
    {
      "id": 3,
      "title": "لینک‌های مفید",
      "type": "links",
      "config": {
        "links": [
          { "title": "خانه سینما", "url": "https://khanesinama.ir" },
          { "title": "انجمن بازیگران", "url": "https://example.com" }
        ]
      },
      "items": [
        { "title": "خانه سینما", "url": "https://khanesinama.ir" },
        { "title": "انجمن بازیگران", "url": "https://example.com" }
      ]
    },
    {
      "id": 4,
      "title": "بنر تبلیغاتی",
      "type": "banner",
      "config": {
        "image": "banners/sidebar-promo.jpg",
        "href": "https://example.com/promo"
      },
      "image": "http://your-domain.com/storage/banners/sidebar-promo.jpg",
      "href": "https://example.com/promo"
    },
    {
      "id": 5,
      "title": "محتوای دلخواه",
      "type": "custom",
      "config": { "html": "<p>متن آزاد HTML</p>" }
    }
  ]
}
```

**انواع بلوک (`type`):**

| نوع | توضیح | فیلدهای اضافه |
|-----|-------|--------------|
| `articles` | مقالات اخیر | `items[]` حاوی `id`, `title`, `link` |
| `news` | اخبار اخیر | `items[]` حاوی `id`, `title`, `image`, `link` |
| `links` | لیست لینک | `items[]` حاوی `title`, `url` |
| `banner` | بنر تصویری | `image` (URL)، `href` |
| `custom` | محتوای HTML آزاد | `config.html` |

---

## کدهای خطا

| کد | معنی |
|----|------|
| `200` | موفق |
| `201` | ایجاد شد |
| `401` | احراز هویت نشده |
| `403` | دسترسی ممنوع |
| `404` | یافت نشد |
| `422` | خطای اعتبارسنجی |
| `429` | تعداد درخواست بیش از حد (rate limit) |

**نمونه پاسخ `422`:**
```json
{
  "message": "The title field is required.",
  "errors": {
    "title": ["The title field is required."],
    "contact_phone": ["The contact phone field is required."]
  }
}
```

---

## احراز هویت

### `POST /api/auth/register`
```json
{
  "name": "علی رضایی",
  "mobile": "09121234567",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### `POST /api/auth/login`
```json
{ "mobile": "09121234567", "password": "password123" }
```

**پاسخ:**
```json
{ "token": "1|abc123xyz...", "user": { "id": 5, "name": "علی رضایی" } }
```

### استفاده از token در هدر:
```
Authorization: Bearer 1|abc123xyz...
```

### `POST /api/auth/logout` 🔐
```json
{ "message": "خروج موفق" }
```

---

## نکات مهم برای فرانت‌اند

1. **image paths** — همه `image` فیلدها URL کامل برمی‌گردانند (شامل domain). اگر `null` بود، تصویر پیش‌فرض نمایش دهید.
2. **pagination** — مسیر `/api/classified/ads` صفحه‌بندی دارد. از `meta.last_page` برای ساخت pagination component استفاده کنید.
3. **slug vs id** — برای فیلترها هم ID و هم slug قبول می‌شود.
4. **RTL** — تمام متن‌های فارسی با `JSON_UNESCAPED_UNICODE` برگردانده می‌شوند (بدون escape).
5. **click tracking** — وقتی کاربر روی آگهی یا بنر کلیک می‌کند (باز کردن صفحه تماس، کلیک لینک)، endpoint مربوطه را صدا بزنید.
6. **rate limit** — مسیرهای login/register محدودیت 10 درخواست در دقیقه دارند.
