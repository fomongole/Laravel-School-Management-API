<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A student now gets its guardian contact from the linked parent in the
     * `parent_student` pivot, so the duplicated name/phone columns are removed.
     */
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn(['guardian_name', 'guardian_phone']);
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->string('guardian_name')->nullable()->after('date_of_birth');
            $table->string('guardian_phone')->nullable()->after('guardian_name');
        });
    }
};
