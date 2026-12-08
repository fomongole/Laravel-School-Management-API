<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_years', function (Blueprint $table) {
            $table->id();
            // Link to the School
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            
            $table->string('name'); // e.g., "2025/2026"
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            // A school shouldn't have two "2025/2026" years
            $table->unique(['school_id', 'name']); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_years');
    }
};