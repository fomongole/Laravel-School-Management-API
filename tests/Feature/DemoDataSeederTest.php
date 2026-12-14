<?php

use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Mark;
use App\Models\Payment;
use App\Models\School;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds demo activity so the dashboard charts have data', function () {
    $this->seed();
    $this->seed(DemoDataSeeder::class);

    $schools = School::all();

    expect($schools)->not->toBeEmpty();

    foreach ($schools as $school) {
        expect(Enrollment::whereIn(
            'school_class_id',
            $school->schoolClasses()->pluck('id'),
        )->count())->toBeGreaterThan(0);

        expect(Invoice::where('school_id', $school->id)->count())->toBeGreaterThan(0);
    }

    expect(AttendanceRecord::count())->toBeGreaterThan(0)
        ->and(Assessment::count())->toBeGreaterThan(0)
        ->and(Mark::count())->toBeGreaterThan(0)
        ->and(Payment::count())->toBeGreaterThan(0);
});

it('is idempotent when run more than once', function () {
    $this->seed();
    $this->seed(DemoDataSeeder::class);

    $counts = fn (): array => [
        'enrollments' => Enrollment::count(),
        'attendance' => AttendanceRecord::count(),
        'assessments' => Assessment::count(),
        'marks' => Mark::count(),
        'invoices' => Invoice::count(),
        'payments' => Payment::count(),
    ];

    $firstRun = $counts();

    $this->seed(DemoDataSeeder::class);

    expect($counts())->toBe($firstRun);
});
