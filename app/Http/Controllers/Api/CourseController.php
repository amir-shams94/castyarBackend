<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Course::query()
            ->where('is_active', true)
            ->with('instructor:id,name,slug');

        $filter = $request->query('filter');
        if ($filter === 'free') {
            $query->where('is_free', true);
        } elseif ($filter === 'paid') {
            $query->where('is_free', false);
        } elseif ($filter === 'popular') {
            $query->where('is_popular', true);
        }

        $courses = $query->orderBy('sort_order')->orderBy('id')->get();

        $data = $courses->map(function (Course $c) {
            $thumb = $c->thumbnail ?? '';
            $img = $c->image ?? '';
            if ($thumb && !str_starts_with($thumb, 'http')) {
                $thumb = asset('storage/' . $thumb);
            }
            if ($img && !str_starts_with($img, 'http')) {
                $img = asset('storage/' . $img);
            }
            return [
                'id' => $c->id,
                'title' => $c->title,
                'educator' => [
                    'id' => $c->instructor->id,
                    'name' => $c->instructor->name,
                    'slug' => $c->instructor->slug,
                ],
                'level' => $c->level,
                'price' => $c->price,
                'sessions' => $c->sessions,
                'duration' => $c->duration ?? '',
                'thumbnail' => $thumb,
                'image' => $img,
                'discountPercent' => $c->discount_percent,
                'slug' => $c->slug,
                'isPopular' => $c->is_popular,
                'isFree' => $c->is_free,
                'isOnline' => $c->is_online ?? false,
                'studentsCount' => $c->allEnrollments()->count(),
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => ['total' => $data->count()],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $course = Course::where('is_active', true)
            ->with(['instructor:id,name,slug', 'chapters.lessons', 'reviews'])
            ->findOrFail($id);

        $chapters = $course->chapters->map(fn ($ch) => [
            'id' => $ch->id,
            'title' => $ch->title,
            'lessons' => $ch->lessons->map(fn ($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'duration' => $l->duration ?? '',
                'videoUrl' => $l->video_url ?? '',
            ])->values()->all(),
        ])->values()->all();

        $reviews = $course->reviews->map(fn ($r) => [
            'user' => $r->user ?? 'ناشناس',
            'score' => $r->score,
            'text' => $r->text ?? '',
        ])->values()->all();

        $thumb = $course->thumbnail ?? '';
        $img = $course->image ?? '';
        if ($thumb && !str_starts_with($thumb, 'http')) {
            $thumb = asset('storage/' . $thumb);
        }
        if ($img && !str_starts_with($img, 'http')) {
            $img = asset('storage/' . $img);
        }

        $payload = [
            'id' => $course->id,
            'slug' => $course->slug,
            'title' => $course->title,
            'educator' => [
                'id' => $course->instructor->id,
                'name' => $course->instructor->name,
                'slug' => $course->instructor->slug,
            ],
            'description' => $course->description ?? '',
            'level' => $course->level,
            'price' => $course->price,
            'duration' => $course->duration ?? '',
            'durationLabel' => $course->duration_label ?? '',
            'sessions' => $course->sessions,
            'students_count' => $course->allEnrollments()->count(),
            'isOnline' => $course->is_online ?? false,
            'discountPercent' => $course->discount_percent,
            'thumbnail' => $thumb,
            'image' => $img,
            'chapters' => $chapters,
            'reviews' => $reviews,
        ];
        if ($request->user()) {
            $payload['isEnrolled'] = CourseEnrollment::where('user_id', $request->user()->id)
                ->where('course_id', $course->id)
                ->where('status', CourseEnrollment::STATUS_ACTIVE)
                ->exists();
        } else {
            $payload['isEnrolled'] = false;
        }
        return response()->json($payload, 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** ثبت دوره جدید (فقط کاربر دارای پروفایل استاد یا ادمین) */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->canCreateCourse()) {
            return response()->json(['message' => 'شما مجاز به ثبت دوره نیستید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $instructor = $user->instructor;
        if (!$instructor && !$user->is_admin) {
            return response()->json(['message' => 'پروفایل استاد یافت نشد.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $rules = [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:120|regex:/^[a-z0-9\-]+$/|unique:courses,slug',
            'description' => 'nullable|string',
            'level' => 'nullable|string|in:مقدماتی,متوسط,پیشرفته',
            'price' => 'nullable|integer|min:0',
            'sessions' => 'nullable|integer|min:0',
            'duration' => 'nullable|string|max:20',
            'duration_label' => 'nullable|string|max:100',
            'is_online' => 'nullable|boolean',
        ];
        if ($user->is_admin) {
            $rules['instructor_id'] = 'nullable|exists:instructors,id';
        }
        $validated = $request->validate($rules, [], [
            'title' => 'عنوان',
            'slug' => 'اسلاگ',
        ]);

        $slug = $validated['slug'] ?? Str::slug($validated['title']);
        if (Course::where('slug', $slug)->exists()) {
            $slug = $slug . '-' . substr(uniqid(), -4);
        }

        $instructorId = $user->is_admin ? ($request->input('instructor_id') ?? $instructor?->id) : $instructor->id;
        if (!$instructorId) {
            return response()->json(['message' => 'استاد دوره را مشخص کنید.'], 422, [], JSON_UNESCAPED_UNICODE);
        }
        $course = Course::create([
            'instructor_id' => $instructorId,
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'level' => $validated['level'] ?? null,
            'price' => $validated['price'] ?? 0,
            'sessions' => $validated['sessions'] ?? 0,
            'duration' => $validated['duration'] ?? null,
            'duration_label' => $validated['duration_label'] ?? null,
            'is_online' => $validated['is_online'] ?? false,
            'is_active' => false, // تا تأیید ادمین غیرفعال بماند؛ ادمین می‌تواند در Filament فعال کند
        ]);

        return response()->json([
            'message' => 'دوره با موفقیت ثبت شد و پس از تأیید نمایش داده می‌شود.',
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
            ],
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** رزرو/ثبت‌نام در دوره — کسر از کیف پول */
    public function enroll(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'لطفاً وارد شوید.'], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $course = Course::where('is_active', true)->findOrFail($id);

        if (CourseEnrollment::where('user_id', $user->id)->where('course_id', $course->id)->where('status', CourseEnrollment::STATUS_ACTIVE)->exists()) {
            return response()->json(['message' => 'شما قبلاً در این دوره ثبت‌نام کرده‌اید.'], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $amount = $course->is_free ? 0 : (int) $course->price;
        if ($amount > 0) {
            $wallet = Wallet::firstOrCreate(
                ['user_id' => $user->id],
                ['balance' => 0]
            );
            if ($wallet->balance < $amount) {
                return response()->json([
                    'message' => 'موجودی کیف پول کافی نیست.',
                    'required' => $amount,
                    'balance' => $wallet->balance,
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }
            $wallet->decrement('balance', $amount);
            WalletTransaction::create([
                'user_id' => $user->id,
                'amount' => -$amount,
                'type' => WalletTransaction::TYPE_COURSE_ENROLL,
                'description' => 'ثبت‌نام در دوره: ' . $course->title,
                'related_type' => 'course_enrollment',
                'related_id' => null, // بعد از ایجاد enrollment پر می‌شود
            ]);
        }

        $enrollment = CourseEnrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'amount_paid' => $amount,
            'status' => CourseEnrollment::STATUS_ACTIVE,
        ]);

        if ($amount > 0) {
            WalletTransaction::where('user_id', $user->id)
                ->where('type', WalletTransaction::TYPE_COURSE_ENROLL)
                ->whereNull('related_id')
                ->latest()
                ->first()
                ?->update(['related_id' => $enrollment->id]);
        }

        return response()->json([
            'message' => 'ثبت‌نام با موفقیت انجام شد.',
            'enrollment' => [
                'id' => $enrollment->id,
                'course_id' => $course->id,
                'course_title' => $course->title,
                'amount_paid' => $enrollment->amount_paid,
            ],
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** لیست دوره‌های ثبت‌نام‌شده من */
    public function myEnrollments(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'لطفاً وارد شوید.'], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $enrollments = CourseEnrollment::where('user_id', $user->id)
            ->where('status', CourseEnrollment::STATUS_ACTIVE)
            ->with('course:id,title,slug,thumbnail,image,is_online')
            ->latest('enrolled_at')
            ->get();

        $data = $enrollments->map(function ($e) {
            $c = $e->course;
            $thumb = $c->thumbnail ?? '';
            if ($thumb && !str_starts_with($thumb, 'http')) {
                $thumb = asset('storage/' . $thumb);
            }
            return [
                'id' => $e->id,
                'course_id' => $c->id,
                'title' => $c->title,
                'slug' => $c->slug,
                'thumbnail' => $thumb,
                'is_online' => $c->is_online,
                'enrolled_at' => $e->enrolled_at?->toIso8601String(),
            ];
        });

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** لیست دانشجویان دوره (فقط استاد همان دوره یا ادمین) */
    public function students(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'لطفاً وارد شوید.'], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $course = Course::findOrFail($id);
        $isInstructor = $course->instructor && $course->instructor->user_id === $user->id;
        if (!$user->is_admin && !$isInstructor) {
            return response()->json(['message' => 'شما دسترسی به لیست دانشجویان این دوره را ندارید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $enrollments = CourseEnrollment::where('course_id', $course->id)
            ->where('status', CourseEnrollment::STATUS_ACTIVE)
            ->with('user:id,name,phone,email')
            ->latest('enrolled_at')
            ->get();

        $data = $enrollments->map(fn ($e) => [
            'id' => $e->id,
            'user_id' => $e->user_id,
            'name' => $e->user->name ?? '—',
            'phone' => $e->user->phone ?? '',
            'email' => $e->user->email ?? '',
            'enrolled_at' => $e->enrolled_at?->toIso8601String(),
            'amount_paid' => $e->amount_paid,
        ]);

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** دوره‌های من به عنوان استاد */
    public function myCoursesAsInstructor(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'لطفاً وارد شوید.'], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $instructor = $user->instructor;
        if (!$instructor && !$user->is_admin) {
            return response()->json(['data' => []], 200, [], JSON_UNESCAPED_UNICODE);
        }

        $query = Course::query()->with('instructor:id,name,slug');
        if (!$user->is_admin) {
            $query->where('instructor_id', $instructor->id);
        }
        $courses = $query->orderBy('sort_order')->orderBy('id')->get();

        $data = $courses->map(function (Course $c) {
            $thumb = $c->thumbnail ?? '';
            if ($thumb && !str_starts_with($thumb, 'http')) {
                $thumb = asset('storage/' . $thumb);
            }
            return [
                'id' => $c->id,
                'title' => $c->title,
                'slug' => $c->slug,
                'thumbnail' => $thumb,
                'is_active' => $c->is_active,
                'students_count' => $c->allEnrollments()->count(),
            ];
        });

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    }
