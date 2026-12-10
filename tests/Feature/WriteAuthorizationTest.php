<?php

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Write authorization', function () {
    beforeEach(function () {
        $this->school = School::factory()->create();
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'role' => UserRole::ADMIN]);
        $this->teacher = User::factory()->create(['school_id' => $this->school->id, 'role' => UserRole::TEACHER]);
        $this->student = User::factory()->create(['school_id' => $this->school->id, 'role' => UserRole::STUDENT]);
        $this->parent = User::factory()->create(['school_id' => $this->school->id, 'role' => UserRole::PARENT]);
    });

    it('blocks non-admins from deleting students and teachers', function () {
        $this->actingAs($this->teacher, 'sanctum')
            ->deleteJson("/api/students/{$this->student->id}")
            ->assertStatus(403);

        $this->actingAs($this->teacher, 'sanctum')
            ->deleteJson("/api/teachers/{$this->teacher->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $this->student->id]);
        $this->assertDatabaseHas('users', ['id' => $this->teacher->id]);
    });

    it('blocks students and parents from reading admin listings', function () {
        $this->actingAs($this->student, 'sanctum')->getJson('/api/invoices')->assertStatus(403);
        $this->actingAs($this->parent, 'sanctum')->getJson('/api/parents')->assertStatus(403);
        $this->actingAs($this->student, 'sanctum')->getJson('/api/teachers')->assertStatus(403);
    });

    it('blocks teachers from cancelling invoices', function () {
        $year = SchoolYear::factory()->create(['school_id' => $this->school->id]);
        $invoice = Invoice::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'school_year_id' => $year->id,
            'invoice_no' => 'INV-AUTH-1',
            'total_amount' => 10,
            'amount_paid' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => now()->addMonth(),
        ]);

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson("/api/invoices/{$invoice->id}/cancel")
            ->assertStatus(403);

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => InvoiceStatus::UNPAID->value]);
    });

    it('blocks non-admins from deleting enrollments', function () {
        $year = SchoolYear::factory()->create(['school_id' => $this->school->id]);
        $class = SchoolClass::factory()->create([
            'school_id' => $this->school->id,
            'school_year_id' => $year->id,
        ]);
        $enrollment = Enrollment::create([
            'student_id' => $this->student->id,
            'school_class_id' => $class->id,
            'school_year_id' => $year->id,
            'enrolled_at' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        $this->actingAs($this->teacher, 'sanctum')
            ->deleteJson("/api/enrollments/{$enrollment->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
    });
});
