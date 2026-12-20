<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_papers')) {
            Schema::create('exam_papers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subject_id');
                $table->unsignedBigInteger('teacher_id');
                $table->unsignedBigInteger('grade_id')->nullable();
                $table->unsignedBigInteger('department_id')->nullable();

                $table->string('exam_type', 20)->default('theory'); // theory | practical
                $table->string('language', 10)->default('en'); // en | ku | ar

                $table->string('institute_name')->default('Private Institute of Ranya');
                $table->string('title')->default('First Course Exam');
                $table->string('stage_label')->nullable();
                $table->string('subject_label')->nullable();
                $table->string('exam_time')->default('1 Hour');
                $table->date('exam_date')->nullable();
                $table->string('academic_year')->nullable();
                $table->decimal('total_marks', 6, 2)->default(60);

                $table->boolean('show_student_info')->default(true);
                $table->text('note')->nullable();
                $table->json('questions')->nullable();

                $table->string('good_luck_text')->default('::Good Luck::');
                $table->string('examiner_label')->default('Examiner');
                $table->string('examiner_name')->nullable();
                $table->string('member_label')->default('Member');
                $table->string('member_name')->nullable();

                $table->unsignedTinyInteger('font_size')->default(14);
                $table->string('status', 20)->default('draft'); // draft | final

                $table->timestamps();
                $table->softDeletes();

                $table->index(['subject_id', 'exam_type']);
                $table->index(['teacher_id', 'subject_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_papers');
    }
};
