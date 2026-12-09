<?php

use Illuminate\Support\Facades\Route;

// Auth Route
Route::livewire('/', 'pages::⚡login')->name('login');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'pages::⚡dashboard')->name('dashboard');
    Route::livewire('/school-years', 'pages::⚡manage-school-years')->name('school-years');
    Route::livewire('/students', 'pages::⚡manage-students')->name('students');
    Route::livewire('/classes', 'pages::⚡manage-classes')->name('classes');
    Route::livewire('/enrollments', 'pages::⚡manage-enrollments')->name('enrollments');
    Route::livewire('/attendance', 'pages::⚡manage-attendance')->name('attendance');
    Route::livewire('/assessments', 'pages::⚡manage-assessments')->name('assessments');
    Route::livewire('/invoices', 'pages::⚡manage-invoices')->name('invoices');
    Route::livewire('/reports', 'pages::⚡manage-reports')->name('reports');
});