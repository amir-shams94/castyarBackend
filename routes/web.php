<?php

use App\Http\Controllers\ApiDocController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return ['message' => 'Castyar API', 'docs' => url('/api-docs')];
});

Route::get('/api-docs', [ApiDocController::class, 'index']);

// برای ریدایرکت middleware/Filament وقتی کاربر لاگین نیست (route('login'))
Route::get('/login', function () {
    return redirect()->away(config('app.frontend_url', 'http://localhost:3000') . '/login');
})->name('login');
