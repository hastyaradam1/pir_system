<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_upload_windows', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->enum('type', ['weekly_plan', 'exam_paper', 'lecture_program']);
            // weekly = every week (e.g. Sun start -> Fri night)
            // fixed = one date range (e.g. 4 days for exams)
            $table->enum('schedule_mode', ['weekly', 'fixed']);
            $table->string('education_year')->nullable();

            // weekly mode (0=Sunday ... 6=Saturday)
            $table->unsignedTinyInteger('start_weekday')->nullable();
            $table->time('start_time')->nullable();
            $table->unsignedTinyInteger('end_weekday')->nullable();
            $table->time('end_time')->nullable();

            // fixed mode
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_upload_windows');
    }
};
