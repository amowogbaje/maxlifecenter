<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MessageLogController;
use App\Http\Controllers\Admin\MessagesController;
use App\Http\Controllers\Admin\MessageSentController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// All routes here are prefixed with /admin and named admin.*

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('guest.admin')->group(function () {
    Route::get('/', [AuthController::class, 'login'])->name('login');
    Route::get('/login', [AuthController::class, 'login']);
    Route::post('/login', [AuthController::class, 'handleLogin'])
        ->middleware('throttle:10,1')
        ->name('login.handle');
});

Route::middleware(['auth:admin', 'admin'])->group(function () {
    // Contact lookups used by the subscription / messaging screens
    Route::get('contacts/fetch', [SubscriptionController::class, 'fetchContacts'])->name('contacts.fetch');
    Route::get('contacts/fetch-all', [SubscriptionController::class, 'fetchAll'])->name('contacts.fetch.all');
    Route::get('contacts/fetch-meta', [SubscriptionController::class, 'meta'])->name('contacts.fetch.meta');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/logs/all', [MessageLogController::class, 'activityLogs'])
        ->name('logs.all')->middleware('can:view activity logs');

    Route::get('/activity-log/{id}/show', [MessageLogController::class, 'showActivityLog'])
        ->name('logs.show')->middleware('can:view logs');

    // Contacts (people who subscribed through the website)
    Route::get('/users', [DashboardController::class, 'users'])
        ->name('users')->middleware('can:view users');

    Route::get('/users/search', [UserController::class, 'search'])
        ->name('users.search')->middleware('can:send messages');

    // Blog management
    Route::get('/categories/search', [CategoryController::class, 'search'])
        ->name('categories.search')->middleware('can:create blogs');

    Route::prefix('blogs')->name('blogs.')->group(function () {
        Route::get('/', [BlogController::class, 'index'])->name('index')->middleware('can:view blogs');
        Route::get('/create', [BlogController::class, 'create'])->name('create')->middleware('can:create blogs');
        Route::post('/store', [BlogController::class, 'store'])->name('store')->middleware('can:create blogs');
        Route::post('/upload', [MediaController::class, 'upload'])->name('upload')->middleware('can:create blogs');
        Route::get('/{blog}', [BlogController::class, 'edit'])->whereNumber('blog')->name('edit')->middleware('can:create blogs');
        Route::put('/{blog}', [BlogController::class, 'update'])->whereNumber('blog')->name('update')->middleware('can:create blogs');
    });

    // Profile
    Route::get('/profile', [DashboardController::class, 'profile'])->name('profile');
    Route::post('/profile/update', [DashboardController::class, 'updateProfile'])->name('profile.update');

    Route::get('/settings', [DashboardController::class, 'settings'])
        ->name('settings')->middleware('can:manage settings');

    // Admin list management
    Route::prefix('list')->name('list.')->group(function () {
        Route::get('/', [RoleController::class, 'adminList'])->name('index')->middleware('can:view admins');
        Route::get('/show/{id}', [RoleController::class, 'showAdmin'])->name('show')->middleware('can:view admins');
        Route::post('/store', [RoleController::class, 'storeAdmin'])->name('store')->middleware('can:create admins');
    });

    // Roles
    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index')->middleware('can:view roles');
        Route::post('/', [RoleController::class, 'store'])->name('store')->middleware('can:create roles');
        Route::put('/{id}', [RoleController::class, 'update'])->name('update')->middleware('can:edit roles');
    });

    // Messages and templates
    Route::prefix('messages')->name('messages.')->group(function () {

        Route::get('/', [MessagesController::class, 'index'])->name('index')->middleware('can:view messages');

        Route::prefix('templates')->name('templates.')->group(function () {
            Route::get('/', [MessagesController::class, 'templates'])->name('index')->middleware('can:view messages');
            Route::get('/create', [MessagesController::class, 'create'])->name('create')->middleware('can:create messages');
            Route::post('/store', [MessagesController::class, 'store'])->name('store')->middleware('can:create messages');
            Route::get('/count', [MessagesController::class, 'countRecipients'])->name('count')->middleware('can:view messages');
            Route::get('/{message}/preview', [MessagesController::class, 'preview'])->name('preview')->middleware('can:view messages');
            Route::post('/{message}/send', [MessagesController::class, 'send'])->name('send')->middleware('can:send messages');
            Route::post('/{message}/test', [MessagesController::class, 'test'])->name('test')->middleware('can:send messages');
        });

        // Message logs
        Route::prefix('logs')->name('logs.')->group(function () {
            Route::get('/', [MessageLogController::class, 'index'])->name('index')->middleware('can:view logs');
            Route::get('/{message}/show', [MessageLogController::class, 'show'])->name('show')->middleware('can:view logs');
        });

        // Sent messages
        Route::prefix('sent')->name('sent.')->group(function () {
            Route::get('/', [MessageSentController::class, 'index'])->name('index')->middleware('can:view messages');
            Route::get('/{message}/show', [MessageSentController::class, 'show'])->name('show')->middleware('can:view messages');
        });

        // Subscription lists
        Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
            Route::get('/', [SubscriptionController::class, 'subscriptions'])->name('index')->middleware('can:manage subscriptions');
            Route::get('/create', [SubscriptionController::class, 'create'])->name('create')->middleware('can:create subscriptions');
            Route::post('/store', [SubscriptionController::class, 'store'])->name('store')->middleware('can:create subscriptions');
            Route::get('/{subscriptionId}', [SubscriptionController::class, 'edit'])->name('edit')->middleware('can:manage subscriptions');
            Route::put('/{subscriptionId}/update', [SubscriptionController::class, 'update'])->name('update')->middleware('can:manage subscriptions');
        });
    });
});
