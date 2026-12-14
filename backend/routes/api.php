<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SchoolApiController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

// Public auth routes
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login');
Route::get('/register-options', [AuthController::class, 'registerOptions'])->middleware('throttle:api');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:api-register');

// Authenticated routes
Route::middleware(['auth:sanctum', 'throttle:api', EnsureUserIsActive::class])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);

    // Student
    Route::middleware(EnsureRole::class.':student')->group(function () {
        Route::get('/my-attendance', [SchoolApiController::class, 'myAttendance']);
    });

    // Admin and teachers
    Route::middleware(EnsureRole::class.':admin,teacher')->prefix('school')->group(function () {
        Route::get('/dashboard', [SchoolApiController::class, 'dashboard']);
        Route::get('/students', [SchoolApiController::class, 'students']);
        Route::get('/attendance', [SchoolApiController::class, 'attendance']);
        Route::post('/attendance', [SchoolApiController::class, 'saveAttendance']);
        Route::get('/records', [SchoolApiController::class, 'records']);
        Route::get('/reports', [SchoolApiController::class, 'reports']);
        Route::get('/reports/export', [SchoolApiController::class, 'exportReports']);
        Route::get('/schedules', [SchoolApiController::class, 'schedules']);
        Route::put('/schedules/{schedule}', [SchoolApiController::class, 'updateSchedule']);
    });

    // Admin only
    Route::middleware(EnsureRole::class.':admin')->prefix('school')->group(function () {
        Route::post('/students', [SchoolApiController::class, 'storeStudent']);
        Route::put('/students/{student}/section', [SchoolApiController::class, 'updateStudentSection']);
        Route::post('/students/{student}/login', [SchoolApiController::class, 'createStudentLogin']);
        Route::delete('/students/{student}', [SchoolApiController::class, 'destroyStudent']);

        Route::get('/subjects', [SchoolApiController::class, 'subjects']);
        Route::post('/subjects', [SchoolApiController::class, 'storeSubject']);
        Route::delete('/subjects/{subject}', [SchoolApiController::class, 'destroySubject']);

        Route::get('/setup', [SchoolApiController::class, 'setup']);
        Route::post('/setup/sections', [SchoolApiController::class, 'storeSection']);
        Route::post('/setup/teachers', [SchoolApiController::class, 'storeTeacher']);
        Route::delete('/setup/teachers/{teacher}', [SchoolApiController::class, 'destroyTeacher']);

        Route::post('/schedules', [SchoolApiController::class, 'storeSchedule']);
        Route::delete('/schedules/{schedule}', [SchoolApiController::class, 'destroySchedule']);

        Route::get('/users', [SchoolApiController::class, 'users']);
        Route::put('/users/{user}/confirm', [SchoolApiController::class, 'confirmRegistration']);
        Route::put('/users/{user}/role', [SchoolApiController::class, 'updateRole']);
        Route::put('/users/{user}/status', [SchoolApiController::class, 'toggleActive']);
        Route::put('/users/{user}/password', [SchoolApiController::class, 'resetPassword']);
        Route::delete('/users/{user}', [SchoolApiController::class, 'destroyUser']);

        Route::get('/audit', [SchoolApiController::class, 'auditLog']);
    });
});
