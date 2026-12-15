<?php

use App\Enums\UserRole;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('School Year API', function () {

    it('only returns school years belonging to the authenticated admin\'s school', function () {
        // Arrange: Create two separate schools
        $schoolA = School::factory()->create(['name' => 'School A']);
        $schoolB = School::factory()->create(['name' => 'School B']);

        // Create an Admin for School A
        $adminA = User::factory()->create([
            'school_id' => $schoolA->id,
            'role' => UserRole::ADMIN,
        ]);

        // Create a year for School A and a year for School B
        SchoolYear::factory()->create(['school_id' => $schoolA->id, 'name' => '2024/2025']);
        SchoolYear::factory()->create(['school_id' => $schoolB->id, 'name' => '2024/2025']);

        // Act: Admin A requests the list of school years
        $response = $this->actingAs($adminA, 'sanctum')
            ->getJson('/api/school-years');

        // Assert: Admin A only sees 1 record (their own), not the other school's
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data') // Notice 'data.data' because it's paginated inside a 'data' wrapper
            ->assertJsonPath('data.0.school_id', $schoolA->id);
    });

    it('allows a super admin to see all school years across all schools', function () {
        // Arrange: Create two schools and a Super Admin
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $superAdmin = User::factory()->create([
            'school_id' => null,
            'role' => UserRole::SUPER_ADMIN,
        ]);

        SchoolYear::factory()->create(['school_id' => $schoolA->id]);
        SchoolYear::factory()->create(['school_id' => $schoolB->id]);

        // Act: Super Admin requests the list
        $response = $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/school-years');

        // Assert: Super Admin sees both records
        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    });

    it('allows an admin to create a new school year for their own school', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create([
            'school_id' => $school->id,
            'role' => UserRole::ADMIN,
        ]);

        $payload = [
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/school-years', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', '2025/2026')
            ->assertJsonPath('data.school_id', $school->id);

        $this->assertDatabaseHas('school_years', [
            'school_id' => $school->id,
            'name' => '2025/2026',
            'is_active' => true,
        ]);
    });

    it('adds the slash to a school year created with digits only', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/school-years', [
                'name' => '20252026',
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', '2025/2026');

        $this->assertDatabaseHas('school_years', ['school_id' => $school->id, 'name' => '2025/2026']);
    });

    it('rejects a school year label that is not two years', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/school-years', [
                'name' => 'Academic Year',
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    });

    it('deactivates previous school years when a new one is marked as active', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);

        // Create an old active year
        $oldYear = SchoolYear::factory()->create([
            'school_id' => $school->id,
            'name' => '2023/2024',
            'is_active' => true,
        ]);

        // Create a new active year via API
        $this->actingAs($admin, 'sanctum')->postJson('/api/school-years', [
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_active' => true,
        ]);

        // Assert the old year was automatically deactivated by the Service
        $this->assertDatabaseHas('school_years', [
            'id' => $oldYear->id,
            'is_active' => false,
        ]);
    });

    it('updates a school year and keeps only one active year per school', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $current = SchoolYear::factory()->create(['school_id' => $school->id, 'name' => '2023/2024', 'is_active' => true]);
        $target = SchoolYear::factory()->create(['school_id' => $school->id, 'name' => '2024/2025', 'is_active' => false]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/school-years/{$target->id}", [
                'name' => '2025/2026',
                'is_active' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', '2025/2026')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('school_years', ['id' => $current->id, 'is_active' => false]);
    });

    it('deletes an empty school year', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/school-years/{$year->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('school_years', ['id' => $year->id]);
    });

    it('refuses to delete a school year that still has classes', function () {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);
        SchoolClass::factory()->create(['school_id' => $school->id, 'school_year_id' => $year->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/school-years/{$year->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['school_year']);
    });

    it('hides another school\'s school year behind a 404', function () {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::ADMIN]);
        $foreign = SchoolYear::factory()->create(['school_id' => $otherSchool->id]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/school-years/{$foreign->id}")
            ->assertStatus(404);
    });
});
