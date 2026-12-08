<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            
            // Multi-tenancy and relationships
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            
            // The attendance data
            $table->date('date');
            $table->string('status')->default('present');
            
            // Who marked it? (Good for auditing)
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps();

            // A student can only have ONE attendance record per day
            $table->unique(['student_id', 'date']);
            
            // Optimize queries by date
            $table->index(['school_class_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};