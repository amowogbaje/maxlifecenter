<?php

use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// NOTE: the old /migrate, /seed and /artisan-command/{signature} routes were
// removed. They were publicly reachable and allowed anyone to run migrations,
// seeders and arbitrary artisan commands. Run these from the CLI instead
// (see backend/README.md).

// Email-confirmation link sent by VerifySubscriptionEmail.
Route::get('/subscriptions/verify/{token}', [SubscriptionController::class, 'verify'])
    ->middleware('throttle:20,1')
    ->name('subscriptions.verify');

// "/" simply forwards to the admin dashboard (or login). It must NOT sit behind
// the `guest` middleware: the default guard is `admin`, so a logged-in admin
// would be redirected back to "/" forever.
Route::get('/', [HomeController::class, 'index'])->name('welcome.home');
