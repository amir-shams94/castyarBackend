# Castyar Backend (Laravel API)

API بک‌اند پلتفرم سینما و تئاتر با Laravel 11، Laravel Sanctum و Filament (پنل ادمین).

## پیش‌نیاز

- PHP 8.2+
- Composer
- MySQL یا SQLite

## نصب

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
```

## دیتابیس

در `.env` تنظیم کنید:

- برای MySQL: `DB_CONNECTION=mysql` و مقادیر `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- برای SQLite: `DB_CONNECTION=sqlite` و `touch database/database.sqlite`

سپس:

```bash
php artisan migrate
php artisan db:seed
```

## کاربران پیش‌فرض (بعد از سید)

| نوع | ورود | رمز عبور |
|-----|------|----------|
| کاربر تست (API) | شماره موبایل: `09124788082` | `123456` |
| ادمین (پنل Filament) | ایمیل: `admin@castyar.local` | `123456` |

- **ورود اپ/فرانت:** با شماره موبایل و رمز عبور (همان کاربر تست).
- **ورود پنل ادمین:** به آدرس `http://localhost:8000/admin` با ایمیل و رمز ادمین. فقط کاربرانی که `is_admin = true` هستند به پنل دسترسی دارند.

## اجرا

```bash
php artisan serve
```

- API: `http://localhost:8000` — پیشوند: **`/api/v1`**
- پنل ادمین: **`http://localhost:8000/admin`**

## احراز هویت API (شماره موبایل)

| روش | مسیر | بدنه/پارامتر |
|-----|------|---------------|
| POST | `/api/v1/auth/login` | `phone`, `password` |
| POST | `/api/v1/auth/register` | `name`, `phone`, `password`, `profile_type?` |
| POST | `/api/v1/auth/logout` | هدر: `Authorization: Bearer {token}` |
| GET  | `/api/v1/auth/me` | هدر: `Authorization: Bearer {token}` |

با ثبت‌نام، یک رکورد **پروفایل** (خالی) برای کاربر ساخته می‌شود تا بعداً در پنل یا اپ پر شود.

## اندپوینت‌های دیگر

- `GET /api/v1/crew-roles` — لیست ۴۷ نقش عوامل
- `GET /api/v1/crew`, `GET /api/v1/crew/{id}` — عوامل و پروفایل
- `GET /api/v1/cities` — لیست شهرها
- `GET /api/v1/profile-types` — انواع پروفایل
- پروژه‌ها، گروه‌ها، دوره‌ها، اکران، اجاره، فالو، چت، کیف‌پول و غیره مطابق `routes/api.php`

## اتصال فرانت (Nuxt)

در فرانت در `.env`:

```
NUXT_PUBLIC_API_BASE=http://localhost:8000/api/v1
```

فرانت با composable `useBackend()` به همین آدرس وصل می‌شود و ورود با **شماره موبایل** و رمز عبور است.

## مراحل بعدی (طبق TODO.md)

- [ ] نقش‌ها و دسترسی (roles/permissions)
- [ ] جدول پروژه‌ها و API پروژه
- [ ] سیستم فالو و اکران و آموزش و ...
