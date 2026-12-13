<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exam_student_absences')) {
            Schema::create('exam_student_absences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('exam_schedule_id');
                $table->date('exam_date');
                $table->string('slot_id', 64)->nullable();
                $table->string('exam_time', 32)->nullable();
                $table->unsignedBigInteger('exam_room_id')->nullable();
                $table->unsignedInteger('sector_number')->nullable();
                $table->string('sector_name')->nullable();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('grade_id')->nullable();
                $table->string('subject_name')->nullable();
                $table->string('proctor_names')->nullable();
                $table->unsignedInteger('row_number')->nullable();
                $table->unsignedInteger('column_number')->nullable();
                $table->string('status', 32)->default('absent'); // absent | excused
                $table->text('note')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamps();

                $table->unique(
                    ['exam_schedule_id', 'exam_date', 'student_id'],
                    'exam_absence_schedule_date_student_unique'
                );
                $table->index(['exam_schedule_id', 'exam_date']);
                $table->index(['exam_room_id', 'exam_date']);
                $table->index('student_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_student_absences');
    }
};
