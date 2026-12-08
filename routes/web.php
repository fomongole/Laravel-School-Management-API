<?php

use Illuminate\Support\Facades\Route;

// Route to our Single File Component
Route::livewire('/', '⚡login')->name('login');
Route::livewire('/dashboard', '⚡dashboard')->middleware('auth');
Route::livewire('/school-years', '⚡manage-school-years')->middleware('auth')->name('school-years');
Route::livewire('/students', '⚡manage-students')->middleware('auth')->name('students');
Route::livewire('/classes', '⚡manage-classes')->middleware('auth')->name('classes');
Route::livewire('/enrollments', '⚡manage-enrollments')->middleware('auth')->name('enrollments');
Route::livewire('/attendance', '⚡manage-attendance')->middleware('auth')->name('attendance');
Route::livewire('/assessments', '⚡manage-assessments')->middleware('auth')->name('assessments');
Route::livewire('/invoices', '⚡manage-invoices')->middleware('auth')->name('invoices');
Route::livewire('/reports', '⚡manage-reports')->middleware('auth')->name('reports');