<?php

use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Api\BasicController;
use App\Http\Controllers\Api\BlogController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API (consumed by the React frontend)
|--------------------------------------------------------------------------
| Admin-only endpoints (image upload, category/contact search, profile update)
| live in routes/admin.php behind the admin session. They used to be here with
| no authentication at all.
*/

Route::get('/user', fn (Request $request) => $request->user())->middleware('auth:sanctum');

// Blog
Route::get('blogs', [BlogController::class, 'index'])->name('api.blogs.index');
Route::get('blogs/search', [BlogController::class, 'search'])->name('api.blogs.search');
Route::get('blogs/slugs', [BlogController::class, 'allSlugs'])->name('api.blogs.slugs');
Route::get('blogs/{id}/related', [BlogController::class, 'related'])->whereNumber('id')->name('api.blogs.related');
Route::get('blogs/{slug}', [BlogController::class, 'show'])->name('api.blogs.show');

// Categories
Route::get('categories/slugs', [BlogController::class, 'allCategorySlugs'])->name('api.categories.slugs');
Route::get('categories/{slug}', [BlogController::class, 'category'])->name('api.categories.show');
Route::get('categories/{slug}/posts', [BlogController::class, 'postsByCategory'])->name('api.categories.posts');

// Newsletter subscriptions
Route::post('/subscriptions/{subscription}/subscribe', [SubscriptionController::class, 'subscribe'])
    ->middleware('throttle:10,1')
    ->name('api.subscriptions.subscribe');

// Signed link only (generate with URL::signedRoute('api.subscriptions.unsubscribe', [...]))
Route::get('/subscriptions/{subscription}/unsubscribe', [SubscriptionController::class, 'unsubscribe'])
    ->middleware(['signed', 'throttle:20,1'])
    ->name('api.subscriptions.unsubscribe');

// Legacy OTP / password set-up endpoints (rate limited)
Route::middleware('throttle:6,1')->group(function () {
    Route::post('/check-identifier', [BasicController::class, 'checkIdentifier2']);
    Route::post('/send-otp', [BasicController::class, 'sendOtp2']);
    Route::post('/verify-otp', [BasicController::class, 'verifyOtp2']);
    Route::post('/setup-password', [BasicController::class, 'setupPassword2']);
});
