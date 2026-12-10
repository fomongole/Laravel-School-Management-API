<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MarkController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SchoolYearController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

// Public routes. Auth endpoints are rate-limited to slow down credential stuffing and
// registration abuse (5 requests/minute per IP).
Route::middleware('throttle:5,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Phase 2
    Route::get('/school-years', [SchoolYearController::class, 'index']);
    Route::post('/school-years', [SchoolYearController::class, 'store']);
    Route::get('/school-years/{school_year}', [SchoolYearController::class, 'show']);
    Route::patch('/school-years/{school_year}', [SchoolYearController::class, 'update']);
    Route::delete('/school-years/{school_year}', [SchoolYearController::class, 'destroy']);
    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::post('/subjects', [SubjectController::class, 'store']);
    Route::get('/subjects/{subject}', [SubjectController::class, 'show']);
    Route::patch('/subjects/{subject}', [SubjectController::class, 'update']);
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);
    Route::get('/classes', [SchoolClassController::class, 'index']);
    Route::post('/classes', [SchoolClassController::class, 'store']);
    Route::get('/classes/{school_class}', [SchoolClassController::class, 'show']);
    Route::patch('/classes/{school_class}', [SchoolClassController::class, 'update']);
    Route::delete('/classes/{school_class}', [SchoolClassController::class, 'destroy']);
    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::post('/teachers', [TeacherController::class, 'store']);
    Route::get('/teachers/{teacher}', [TeacherController::class, 'show']);
    Route::patch('/teachers/{teacher}', [TeacherController::class, 'update']);
    Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);
    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::get('/students/{student}', [StudentController::class, 'show']);
    Route::patch('/students/{student}', [StudentController::class, 'update']);
    Route::delete('/students/{student}', [StudentController::class, 'destroy']);
    Route::get('/parents', [ParentController::class, 'index']);
    Route::post('/parents', [ParentController::class, 'store']);
    Route::get('/parents/{parent}', [ParentController::class, 'show']);
    Route::patch('/parents/{parent}', [ParentController::class, 'update']);
    Route::delete('/parents/{parent}', [ParentController::class, 'destroy']);
    Route::post('/parents/{parent}/students', [ParentController::class, 'linkStudents']);
    Route::delete('/parents/{parent}/students', [ParentController::class, 'unlinkStudents']);
    Route::get('/enrollments', [EnrollmentController::class, 'index']);
    Route::post('/enrollments', [EnrollmentController::class, 'store']);
    Route::get('/enrollments/{enrollment}', [EnrollmentController::class, 'show']);
    Route::patch('/enrollments/{enrollment}', [EnrollmentController::class, 'update']);
    Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy']);

    // Phase 3
    Route::post('/attendance/bulk', [AttendanceController::class, 'store']);

    // Phase 4
    Route::get('/assessments', [AssessmentController::class, 'index']);
    Route::post('/assessments', [AssessmentController::class, 'store']);
    Route::get('/assessments/{assessment}', [AssessmentController::class, 'show']);
    Route::patch('/assessments/{assessment}', [AssessmentController::class, 'update']);
    Route::delete('/assessments/{assessment}', [AssessmentController::class, 'destroy']);
    Route::post('/marks/bulk', [MarkController::class, 'store']);

    // Phase 5 - Reports
    Route::get('/reports/students/{student}', [ReportController::class, 'studentReport']);
    Route::get('/reports/classes/{class}', [ReportController::class, 'classReport']);

    // Phase 6 - Finance
    Route::get('/invoices', [FinanceController::class, 'index']);
    Route::post('/invoices', [FinanceController::class, 'generateInvoice']);
    Route::get('/invoices/{invoice}', [FinanceController::class, 'show']);
    Route::post('/invoices/{invoice}/cancel', [FinanceController::class, 'cancel']);
    Route::get('/invoices/{invoice}/payments', [FinanceController::class, 'payments']);
    Route::post('/invoices/{invoice}/payments', [FinanceController::class, 'recordPayment']);
});
