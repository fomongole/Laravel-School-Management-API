<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\MarkController;
use App\Http\Controllers\ReportController; 
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SchoolYearController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FinanceController;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Phase 2
    Route::get('/school-years', [SchoolYearController::class, 'index']);
    Route::post('/school-years', [SchoolYearController::class, 'store']);
    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::post('/subjects', [SubjectController::class, 'store']);
    Route::get('/classes', [SchoolClassController::class, 'index']);
    Route::post('/classes', [SchoolClassController::class, 'store']);
    Route::post('/teachers', [TeacherController::class, 'store']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::post('/enrollments', [EnrollmentController::class, 'store']);

    // Phase 3
    Route::post('/attendance/bulk', [AttendanceController::class, 'store']);

    // Phase 4
    Route::post('/assessments', [AssessmentController::class, 'store']);
    Route::post('/marks/bulk', [MarkController::class, 'store']);

    // Phase 5 - Reports
    Route::get('/reports/students/{student}', [ReportController::class, 'studentReport']);
    Route::get('/reports/classes/{class}', [ReportController::class, 'classReport']);

    // Phase 6 - Finance
    Route::post('/invoices', [FinanceController::class, 'generateInvoice']);
    Route::post('/invoices/{invoice}/payments', [FinanceController::class, 'recordPayment']);
});