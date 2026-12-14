<?php

use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Student report PDF', function () {
    beforeEach(function () {
        $this->withoutVite();

        $this->school = School::factory()->create(['name' => 'Green Valley School']);
        $this->admin = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::ADMIN,
        ]);
        $this->year = SchoolYear::factory()->create([
            'school_id' => $this->school->id,
            'name' => '2026/2027',
        ]);
        $this->class = SchoolClass::factory()->create([
            'school_id' => $this->school->id,
            'school_year_id' => $this->year->id,
            'name' => 'Form 2A',
        ]);
        $this->student = User::factory()->create([
            'school_id' => $this->school->id,
            'role' => UserRole::STUDENT,
            'name' => 'Amina Otieno',
        ]);
        $this->student->studentProfile()->create([
            'school_id' => $this->school->id,
            'admission_no' => 'ADM-PDF-1',
            'date_of_birth' => '2010-01-01',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '0700',
        ]);

        Enrollment::create([
            'student_id' => $this->student->id,
            'school_class_id' => $this->class->id,
            'school_year_id' => $this->year->id,
            'enrolled_at' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        AttendanceRecord::create([
            'school_id' => $this->school->id,
            'school_class_id' => $this->class->id,
            'student_id' => $this->student->id,
            'date' => now()->subDay()->format('Y-m-d'),
            'status' => 'present',
        ]);
    });

    it('downloads a PDF report for a student in the admin school', function () {
        $response = $this->actingAs($this->admin)
            ->get(route('reports.students.pdf', $this->student));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('student-report-adm-pdf-1.pdf');

        expect($response->getContent())->toStartWith('%PDF-');
    });

    it('redirects guests to the login page', function () {
        $this->get(route('reports.students.pdf', $this->student))
            ->assertRedirect(route('login'));
    });

    it('returns a 404 for a student from another school', function () {
        $otherSchool = School::factory()->create();
        $otherAdmin = User::factory()->create([
            'school_id' => $otherSchool->id,
            'role' => UserRole::ADMIN,
        ]);

        $this->actingAs($otherAdmin)
            ->get(route('reports.students.pdf', $this->student))
            ->assertNotFound();
    });
});
