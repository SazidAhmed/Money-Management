<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FixedCostController;
use App\Http\Controllers\MonthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
    ]);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend']);
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');
Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword']);
Route::post('/reset-password', [PasswordResetController::class, 'reset']);

Route::middleware(['auth:sanctum', 'abilities:access-api', 'approved'])->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/accounts', [AccountController::class, 'index']);
    Route::post('/accounts', [AccountController::class, 'store']);
    Route::get('/accounts/{id}', [AccountController::class, 'show']);
    Route::put('/accounts/{id}', [AccountController::class, 'update']);
    Route::delete('/accounts/{id}', [AccountController::class, 'destroy']);
    Route::patch('/accounts/reorder', [AccountController::class, 'reorder']);
    Route::patch('/accounts/{id}/toggle', [AccountController::class, 'toggle']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    Route::get('/fixed-costs', [FixedCostController::class, 'index']);
    Route::post('/fixed-costs', [FixedCostController::class, 'store']);
    Route::get('/fixed-costs/{id}', [FixedCostController::class, 'show']);
    Route::put('/fixed-costs/{id}', [FixedCostController::class, 'update']);
    Route::delete('/fixed-costs/{id}', [FixedCostController::class, 'destroy']);

    Route::get('/months', [MonthController::class, 'index']);
    Route::post('/months', [MonthController::class, 'store']);
    Route::get('/months/{id}', [MonthController::class, 'show']);
    Route::get('/months/{id}/balances', [MonthController::class, 'balances']);
    Route::put('/months/{id}/balances', [MonthController::class, 'saveBalances']);
    Route::get('/months/{id}/summary', [MonthController::class, 'summary']);
    Route::put('/months/{id}/reconcile', [MonthController::class, 'reconcile']);
    Route::post('/months/{id}/close', [MonthController::class, 'close']);

    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::post('/transactions', [TransactionController::class, 'store']);
    Route::get('/transactions/{id}', [TransactionController::class, 'show']);
    Route::put('/transactions/{id}', [TransactionController::class, 'update']);
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/userList', [UserController::class, 'list']);
    Route::get('/userGetById/{id}', [UserController::class, 'getById'])->withoutMiddleware('throttle:api');
    Route::middleware('admin')->group(function () {
        Route::get('/userDeletedList', [UserController::class, 'deletedList']);
        Route::get('/userOtpAuditList', [UserController::class, 'otpAuditList']);
        Route::post('/userCreate', [UserController::class, 'create']);
        Route::post('/userSendOtp/{id}', [UserController::class, 'sendOtp']);
        Route::put('/userUpdate/{id}', [UserController::class, 'update'])->withoutMiddleware('throttle:api');
        Route::put('/userRestore/{id}', [UserController::class, 'restore']);
        Route::delete('/userDelete/{id}', [UserController::class, 'delete']);
        Route::delete('/userDeletePermanently/{id}', [UserController::class, 'deletePermanently']);
    });
});
