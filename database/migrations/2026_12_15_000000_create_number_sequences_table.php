<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Counters for the numbers the system issues on a school's behalf.
 *
 * A counter belongs to one school, one document type and one year, so every tenant runs
 * its own sequence and schools never consume each other's numbers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->unsignedSmallInteger('period');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            // One counter per school/document/year; also the guard against double inserts.
            $table->unique(['school_id', 'type', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};
