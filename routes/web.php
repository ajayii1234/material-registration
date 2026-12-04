<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaterialRequestController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SapRegistrationController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/forgot-password', [PasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/account/password', [ProfileController::class, 'edit'])->name('password.change');
    Route::post('/account/password', [ProfileController::class, 'updatePassword'])->name('password.change.store');

    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/requests', [MaterialRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/create', [MaterialRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [MaterialRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{materialRequest}', [MaterialRequestController::class, 'show'])->name('requests.show');
    Route::get('/requests/{materialRequest}/edit', [MaterialRequestController::class, 'edit'])->name('requests.edit');
    Route::put('/requests/{materialRequest}', [MaterialRequestController::class, 'update'])->name('requests.update');

    Route::middleware('approver')->group(function () {
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('/approvals/{materialRequest}', [ApprovalController::class, 'show'])->name('approvals.show');
        Route::post('/approvals/{materialRequest}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{materialRequest}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
    });

    Route::middleware('it')->group(function () {
        Route::get('/registration', [SapRegistrationController::class, 'index'])->name('registration.index');
        Route::get('/registration/{materialRequest}', [SapRegistrationController::class, 'show'])->name('registration.show');
        Route::post('/registration/{materialRequest}', [SapRegistrationController::class, 'store'])->name('registration.store');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/approvers', [UserManagementController::class, 'approvers'])->name('users.approvers');
        Route::put('/users/{user}/approver-departments', [UserManagementController::class, 'updateApproverDepartments'])
            ->name('users.approver-departments.update');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    });
});
