<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('education_year');
            $table->foreignId('class_id')->nullable()->constrained('grades')->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->enum('type', ['weekly_plan', 'exam_paper', 'lecture_program']);
            $table->string('title');
            $table->string('file_path');
            $table->string('original_name');
            $table->timestamps();

            $table->index(['teacher_id', 'type', 'education_year'], 'teacher_uploads_teacher_type_year_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_uploads');
    }
};
