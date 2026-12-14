<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create the Super Admin (No school_id)
        User::create([
            'school_id' => null,
            'name' => 'Super Admin',
            'email' => 'superadmin@system.com',
            'password' => Hash::make('password'),
            'role' => UserRole::SUPER_ADMIN,
        ]);

        // 2. Loop 4 times to create 4 Schools
        for ($i = 1; $i <= 4; $i++) {
            $school = School::factory()->create([
                'name' => "Test School {$i}",
                'code' => "SCH-{$i}",
            ]);

            // 3. Create a School Admin for this school
            User::factory()->create([
                'school_id' => $school->id,
                'name' => "Admin {$i}",
                'email' => "admin{$i}@school.com",
                'role' => UserRole::ADMIN,
            ]);

            // 4. Create 5 Teachers for this school
            User::factory()->count(5)->create([
                'school_id' => $school->id,
                'role' => UserRole::TEACHER,
            ]);

            // 5. Create 20 Students for this school
            User::factory()->count(20)->create([
                'school_id' => $school->id,
                'role' => UserRole::STUDENT,
            ]);

            // 6. Create a School Year for this school
            $schoolYear = SchoolYear::factory()->create([
                'school_id' => $school->id,
            ]);

            // 7. Create 5 Subjects for this school
            $subjectNames = ['Mathematics', 'English', 'Biology', 'Chemistry', 'Physics'];
            foreach ($subjectNames as $subjectName) {
                Subject::factory()->create([
                    'school_id' => $school->id,
                    'name' => $subjectName,
                ]);
            }

            // 8. Create 3 Classes for this school year
            $classNames = ['Form 1A', 'Form 1B', 'Form 2A'];
            foreach ($classNames as $className) {
                SchoolClass::factory()->create([
                    'school_id' => $school->id,
                    'school_year_id' => $schoolYear->id,
                    'name' => $className, // Force a specific, unique name
                ]);
            }
        }

        // 9. Optional demo activity (enrollments, attendance, assessments/marks,
        //    invoices/payments) so the dashboard charts are populated in development.
        //    Included automatically in the local environment; set SEED_DEMO_DATA=true
        //    to include it anywhere else. Run on its own with:
        //    php artisan db:seed --class=DemoDataSeeder
        if (app()->environment('local') || filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
