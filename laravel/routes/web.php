<?php

use App\Http\Controllers\{AuthController, DashboardController, MediaController, ProjectController, VideoController, VoucherController};
use App\Http\Middleware\AdminOnly;
use App\Services\Credits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/terowongan-tbm.mp4', [MediaController::class, 'legacy']);
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth', ['register' => false])->name('login');
    Route::view('/register', 'auth', ['register' => true])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1,login');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,10,register');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', [DashboardController::class, 'home'])->name('dashboard');
    Route::view('/studio', 'studio')->name('studio');
    Route::controller(\App\Http\Controllers\AvatarController::class)->prefix('studio/avatar')->name('avatar.')->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:12,10,avatar')->name('store');
        Route::get('/{id}', 'show')->whereUlid('id')->name('show');
        Route::get('/{id}/download', 'download')->whereUlid('id')->name('download');
    });
    Route::redirect('/index.html', '/studio');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/music/{name}', [MediaController::class, 'music']);
    Route::get('/media/{path}', [MediaController::class, 'file'])->where('path', '.*');
    Route::prefix('api')->group(function () {
        Route::get('quota', fn (Request $r) => Credits::quota($r->user()));
        Route::get('presets', [MediaController::class, 'presets']);
        Route::get('sfx', [MediaController::class, 'sfx']);
        Route::get('ai/models', [MediaController::class, 'models']);
        Route::get('voice-preview', [MediaController::class, 'speech'])->middleware('throttle:20,1,speech');
        Route::post('assets', [MediaController::class, 'upload'])->middleware('throttle:40,1440,assets');
        Route::post('auto', [VideoController::class, 'create']);
        Route::post('series', [VideoController::class, 'createSeries']);
        Route::get('jobs', [VideoController::class, 'index']);
        Route::post('jobs/{id}/episodes', [VideoController::class, 'episode']);
        Route::post('jobs/{id}/plan', [VideoController::class, 'approve']);
        Route::post('jobs/{id}/revise', [VideoController::class, 'revise']);
        Route::delete('jobs/{id}', [VideoController::class, 'destroy']);
        Route::post('redeem', [VoucherController::class, 'redeem'])->middleware('throttle:10,10,voucher');
    });
    Route::middleware(AdminOnly::class)->group(function () {
        Route::view('/admin', 'admin')->name('admin');
        Route::redirect('/admin.html','/admin');
        Route::view('/editor.html', 'editor');
        Route::get('/admin/members', [DashboardController::class, 'members'])->name('members');
        Route::post('/admin/members/{member}/subscription', [DashboardController::class, 'subscribe']);
        Route::prefix('api')->group(function () {
            Route::post('upload', [MediaController::class, 'upload']);
            Route::post('tts', [MediaController::class, 'speech']);
            Route::post('render', [ProjectController::class, 'render']);
            Route::get('projects', [ProjectController::class, 'index']);
            Route::get('projects/{id}', [ProjectController::class, 'show']);
            Route::post('projects', [ProjectController::class, 'save']);
            Route::delete('projects/{id}', [ProjectController::class, 'destroy']);
            Route::get('admin/stats', [DashboardController::class, 'stats']);
            Route::post('admin/config', [DashboardController::class, 'config']);
            Route::get('admin/vouchers', [VoucherController::class, 'index']);
            Route::post('admin/vouchers', [VoucherController::class, 'store']);
            Route::post('admin/vouchers/{code}/toggle', [VoucherController::class, 'toggle']);
            Route::delete('admin/vouchers/{code}', [VoucherController::class, 'destroy']);
        });
    });
});
