<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Ordered list of grade bands: [['letter' => 'A', 'min' => 80, 'remark' => 'Excellent'], ...].
            // Null means the school uses the standard fallback scale.
            $table->json('grading_scale')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('grading_scale');
        });
    }
};
