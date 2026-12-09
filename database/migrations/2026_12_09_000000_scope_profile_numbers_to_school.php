<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admission and employee numbers are only unique within a school, not globally.
 * This keeps multi-tenant schools from colliding on common numbers like "ADM-001".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropUnique(['admission_no']);
            $table->unique(['school_id', 'admission_no']);
        });

        Schema::table('teacher_profiles', function (Blueprint $table) {
            $table->dropUnique(['employee_no']);
            $table->unique(['school_id', 'employee_no']);
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'admission_no']);
            $table->unique('admission_no');
        });

        Schema::table('teacher_profiles', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'employee_no']);
            $table->unique('employee_no');
        });
    }
};
