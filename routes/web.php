<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Auth Route
Route::livewire('/', 'pages::⚡login')->name('login');

// Session-based logout for the Livewire admin UI. The API uses its own
// Sanctum token endpoint (`POST /api/logout`), so it is separate from this.
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'pages::⚡dashboard')->name('dashboard');
    Route::livewire('/school-years', 'pages::⚡manage-school-years')->name('school-years');
    Route::livewire('/subjects', 'pages::⚡manage-subjects')->name('subjects');
    Route::livewire('/students', 'pages::⚡manage-students')->name('students');
    Route::livewire('/teachers', 'pages::⚡manage-teachers')->name('teachers');
    Route::livewire('/parents', 'pages::⚡manage-parents')->name('parents');
    Route::livewire('/classes', 'pages::⚡manage-classes')->name('classes');
    Route::livewire('/enrollments', 'pages::⚡manage-enrollments')->name('enrollments');
    Route::livewire('/attendance', 'pages::⚡manage-attendance')->name('attendance');
    Route::livewire('/assessments', 'pages::⚡manage-assessments')->name('assessments');
    Route::livewire('/invoices', 'pages::⚡manage-invoices')->name('invoices');
    Route::livewire('/reports', 'pages::⚡manage-reports')->name('reports');
    Route::livewire('/grading-scale', 'pages::⚡manage-grading-scale')->name('grading-scale');
    Route::get('/reports/students/{student}/pdf', [ReportController::class, 'studentReportPdf'])
        ->name('reports.students.pdf');
});
