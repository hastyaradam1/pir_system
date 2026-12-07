<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id');
            $table->foreignId('class_id');
            $table->foreignId('subject_id');
            $table->string('group');
            $table->date('date');
            $table->enum('status', ['present', 'absent'])->default('present');
            $table->enum('lesson_duration', ['40', '90','35','75','70'])->default('40');
            $table->json('lesson_numbers');
            $table->enum('season', ['s1', 's2'])->default('s1');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance');
    }
};
