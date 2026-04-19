<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CrewController;
use App\Http\Controllers\Api\CrewRoleController;
use App\Http\Controllers\Api\MetaController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\EducationArticleController;
use App\Http\Controllers\Api\InstructorController;
use App\Http\Controllers\Api\ScreeningController;
use App\Http\Controllers\Api\RentalController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\CollaborationRequestController;
use App\Http\Controllers\Api\MembershipController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProfilePostController;
use App\Http\Controllers\Api\ScreenplayController;
use App\Http\Controllers\Api\ClassifiedAdController;
use App\Http\Controllers\Api\ClassifiedBannerAdController;
use App\Http\Controllers\Api\ContentController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/send-otp', [AuthController::class, 'sendOtp']);
    Route::post('auth/verify-otp', [AuthController::class, 'verifyOtp']);
});

Route::get('crew-roles', [CrewRoleController::class, 'index']);
Route::get('crew', [CrewController::class, 'index']);
Route::get('crew/{id}', [CrewController::class, 'show']);
Route::get('crew/{id}/posts', [ProfilePostController::class, 'index']);
Route::get('crew/{id}/posts/{postId}', [ProfilePostController::class, 'show']);
Route::get('crew/{id}/posts/{postId}/comments', [ProfilePostController::class, 'comments']);
Route::get('crew/{id}/stories', [ProfilePostController::class, 'stories']);
Route::get('posts', [ProfilePostController::class, 'latest']);
Route::get('cities', [MetaController::class, 'cities']);
Route::get('profile-types', [MetaController::class, 'profileTypes']);
Route::get('profile-types/{slug}/fields', [ProfileController::class, 'typeFields']);
Route::get('membership/plans', [MembershipController::class, 'plans']);

Route::get('projects', [ProjectController::class, 'index']);
Route::get('projects/{id}', [ProjectController::class, 'show']);
Route::get('groups', [GroupController::class, 'index']);
Route::get('groups/{id}', [GroupController::class, 'show']);
Route::get('courses', [CourseController::class, 'index']);
// روت‌های مشخص قبل از courses/{id} تا "my" به عنوان id تفسیر نشود
Route::get('courses/my/enrollments', [CourseController::class, 'myEnrollments'])->middleware('auth:sanctum');
Route::get('courses/my/instructor', [CourseController::class, 'myCoursesAsInstructor'])->middleware('auth:sanctum');
Route::get('courses/{id}/students', [CourseController::class, 'students'])->middleware('auth:sanctum');
Route::post('courses/{id}/enroll', [CourseController::class, 'enroll'])->middleware('auth:sanctum');
Route::get('courses/{id}', [CourseController::class, 'show']); // هم با مهمان هم با کاربر لاگین‌شده
Route::get('education/articles', [EducationArticleController::class, 'index']);
Route::get('education/instructors', [InstructorController::class, 'index']);
Route::get('screenings', [ScreeningController::class, 'index']);
Route::get('screenings/{id}', [ScreeningController::class, 'show']);
Route::get('rental/equipment', [RentalController::class, 'equipment']);
Route::get('rental/locations', [RentalController::class, 'locations']);
Route::get('follow/{id}', [FollowController::class, 'show']);
Route::get('screenplays', [ScreenplayController::class, 'index']);
Route::get('screenplays/meta', [ScreenplayController::class, 'meta']);
Route::get('screenplays/{id}', [ScreenplayController::class, 'show']);

Route::get('classified/ads', [ClassifiedAdController::class, 'index']);
Route::get('classified/ads/meta', [ClassifiedAdController::class, 'meta']);
Route::get('classified/ads/{id}', [ClassifiedAdController::class, 'show']);
Route::post('classified/ads/{id}/click', [ClassifiedAdController::class, 'click']);
Route::get('classified/banners', [ClassifiedBannerAdController::class, 'index']);
Route::post('classified/banners/{id}/click', [ClassifiedBannerAdController::class, 'click']);

// فیلترهای آگهی: دسته‌بندی، شهر، نوع تجهیزات
Route::get('classified/categories', [ClassifiedAdController::class, 'categories']);
Route::get('classified/cities', [ClassifiedAdController::class, 'cities']);
Route::get('classified/equipment-types', [ClassifiedAdController::class, 'equipmentTypes']);

// مدیریت محتوا: اسلاید، صفحات، منو، اخبار/مقالات، سایدبار
Route::get('content/slides', [ContentController::class, 'slides']);
Route::get('content/pages', [ContentController::class, 'pages']);
Route::get('content/pages/{slug}', [ContentController::class, 'page']);
Route::get('content/menus', [ContentController::class, 'menus']);
Route::get('content/posts', [ContentController::class, 'posts']);
Route::get('content/posts/{slug}', [ContentController::class, 'post']);
Route::get('content/sidebar-blocks', [ContentController::class, 'sidebarBlocks']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::get('me', [AuthController::class, 'me']);
    Route::post('profile', [ProfileController::class, 'store']);
    Route::patch('profile', [ProfileController::class, 'update']);
    Route::post('profile/posts', [ProfilePostController::class, 'store']);
    Route::post('crew/{id}/posts/{postId}/like', [ProfilePostController::class, 'toggleLike']);
    Route::post('crew/{id}/posts/{postId}/comments', [ProfilePostController::class, 'storeComment']);
    Route::post('crew/{id}/posts/{postId}/comments/{commentId}/like', [ProfilePostController::class, 'toggleCommentLike']);
    Route::post('follow', [FollowController::class, 'store']);
    Route::delete('follow/{id}', [FollowController::class, 'destroy']);
    Route::post('projects', [ProjectController::class, 'store']);
    Route::get('projects/my/list', [CollaborationRequestController::class, 'myProjects']);
    Route::post('projects/apply', [CollaborationRequestController::class, 'apply']);
    Route::get('projects/my/applications', [CollaborationRequestController::class, 'myApplications']);
    Route::get('projects/{id}/applications', [CollaborationRequestController::class, 'applications']);
    Route::patch('collaboration-requests/{id}', [CollaborationRequestController::class, 'updateStatus']);
    Route::get('chat/conversations', [ChatController::class, 'conversations']);
    Route::post('chat/conversations', [ChatController::class, 'storeConversation']);
    Route::get('chat/conversations/{id}', [ChatController::class, 'show']);
    Route::get('chat/conversations/{id}/messages', [ChatController::class, 'messages']);
    Route::post('chat/conversations/{id}/messages', [ChatController::class, 'sendMessage']);
    Route::patch('chat/conversations/{id}/read', [ChatController::class, 'markRead']);
    Route::patch('chat/conversations/{id}/archive', [ChatController::class, 'archive']);
    Route::get('chat/search', [ChatController::class, 'search']);
    Route::post('chat/block', [ChatController::class, 'block']);
    Route::delete('chat/block/{userId}', [ChatController::class, 'unblock']);
    Route::get('chat/blocked', [ChatController::class, 'blockedList']);
    Route::post('chat/messages/{id}/report', [ChatController::class, 'reportMessage']);
    Route::get('wallet', [WalletController::class, 'show']);
    Route::post('wallet/charge', [WalletController::class, 'charge']);
    Route::get('membership/usage', [MembershipController::class, 'usage']);
    Route::post('membership/record-search', [MembershipController::class, 'recordSearch']);
    Route::post('membership/subscribe', [MembershipController::class, 'subscribe']);
    Route::post('screenplays', [ScreenplayController::class, 'store']);
    Route::patch('screenplays/{id}', [ScreenplayController::class, 'update']);
    Route::delete('screenplays/{id}', [ScreenplayController::class, 'destroy']);
    Route::get('screenplays/my/list', [ScreenplayController::class, 'my']);
    Route::post('screenplays/{id}/adaptation-request', [ScreenplayController::class, 'adaptationRequest']);
    Route::post('screenplays/{id}/price-offer', [ScreenplayController::class, 'priceOffer']);
    Route::post('classified/ads', [ClassifiedAdController::class, 'store']);
    Route::patch('classified/ads/{id}', [ClassifiedAdController::class, 'update']);
    Route::delete('classified/ads/{id}', [ClassifiedAdController::class, 'destroy']);
    Route::get('classified/ads/my/list', [ClassifiedAdController::class, 'my']);
    Route::post('classified/ads/upload-image', [ClassifiedAdController::class, 'uploadImage']);
    Route::post('courses', [CourseController::class, 'store']);
});
