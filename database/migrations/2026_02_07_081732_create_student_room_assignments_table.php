<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('student_room_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('exam_room_id')->constrained('exam_rooms')->onDelete('cascade');
            $table->integer('row_number');
            $table->integer('column_number');
            $table->time('exam_time')->nullable();
            $table->timestamps();
            
            
            $table->unique(
                ['exam_room_id', 'row_number', 'column_number', 'exam_time'],
                'room_seat_time_unique'
            );
            $table->unique(
                ['student_id', 'exam_time'],
                'student_exam_time_unique'
            );

        });
    }

    public function down()
    {
        Schema::dropIfExists('student_room_assignments');
    }
};
