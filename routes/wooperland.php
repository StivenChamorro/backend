<?php

use App\Http\Controllers\Wooperland\AdminController;
use App\Http\Controllers\Wooperland\AuthController;
use App\Http\Controllers\Wooperland\ChildController;
use App\Http\Controllers\Wooperland\ContentController;
use App\Http\Controllers\Wooperland\ImageController;
use App\Http\Controllers\Wooperland\LearningController;
use App\Http\Controllers\Wooperland\StoreController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:web');
    Route::middleware(['auth:web', 'account.active'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/parent/unlock', [AuthController::class, 'unlockParent'])->middleware('throttle:5,1');
        Route::put('/parent/pin', [AuthController::class, 'setParentPin']);
    });
});

Route::middleware(['auth:web', 'account.active'])->group(function () {
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users']);
        Route::put('/users/{user}/role', [AdminController::class, 'updateRole']);
        Route::put('/users/{user}/status', [AdminController::class, 'updateStatus']);
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser']);
        Route::get('/children', [AdminController::class, 'children']);
        Route::delete('/children/{child}', [AdminController::class, 'deleteChild']);
    });

    Route::middleware('role:parent,admin')->group(function () {
        Route::middleware('parent.unlocked')->group(function () {
            Route::get('/children', [ChildController::class, 'index']);
            Route::post('/children', [ChildController::class, 'store']);
            Route::get('/children/{child}', [ChildController::class, 'show']);
            Route::put('/children/{child}', [ChildController::class, 'update']);
            Route::post('/children/{child}/avatar', [ImageController::class, 'uploadChildAvatar']);
            Route::delete('/children/{child}', [ChildController::class, 'destroy']);
            Route::post('/children/{child}/select', [ChildController::class, 'select']);
            Route::get('/children/{child}/summary', [ChildController::class, 'summary']);
            Route::get('/children/{child}/topics', [LearningController::class, 'topics']);
            Route::post('/children/{child}/levels/{level}/attempts', [LearningController::class, 'start']);
            Route::post('/children/{child}/attempts/{attempt}/pause', [LearningController::class, 'pause']);
            Route::post('/children/{child}/attempts/{attempt}/resume', [LearningController::class, 'resume']);
            Route::post('/children/{child}/attempts/{attempt}/answers', [LearningController::class, 'answer']);
            Route::post('/children/{child}/attempts/{attempt}/hints', [LearningController::class, 'hint']);
            Route::post('/children/{child}/attempts/{attempt}/complete', [LearningController::class, 'complete']);
            Route::get('/children/{child}/store', [StoreController::class, 'index']);
            Route::post('/children/{child}/store/{article}/purchase', [StoreController::class, 'purchase']);
            Route::post('/children/{child}/store/{article}/equip', [StoreController::class, 'equip']);
            Route::post('/children/{child}/store/{article}/refund', [StoreController::class, 'refund']);
        });
    });

    Route::middleware('role:admin,content_editor')->prefix('admin/content')->group(function () {
        Route::get('/{resource}', [ContentController::class, 'index']);
        Route::post('/{resource}', [ContentController::class, 'store']);
        Route::put('/{resource}/{id}', [ContentController::class, 'update']);
        Route::delete('/{resource}/{id}', [ContentController::class, 'destroy']);
        Route::post('/{resource}/{id}/publish', [ContentController::class, 'publish'])->middleware('role:admin');
    });
    Route::middleware('role:admin,content_editor')->post('/admin/content-image', [ImageController::class, 'uploadContentImage']);
});
