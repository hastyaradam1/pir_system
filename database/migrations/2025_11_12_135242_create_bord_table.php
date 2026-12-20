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
        Schema::create('bord', function (Blueprint $table) {
            $table->id();
            
            // Student Information
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->string('group')->nullable();
            $table->foreignId('class_id')->constrained('grades')->onDelete('cascade');
            $table->string('education_year');
            
            // Result Status
            $table->tinyInteger('result')->default(0)->comment('1=success, 0=fail');
            
            // Calculations
            $table->decimal('sum_unit_final_mark', 10, 2)->default(0.0)->comment('Sum of (unit * final_mark)');
            $table->decimal('unit_100', 10, 2)->default(0.0)->comment('Total units');
            $table->longText('note_bord_xwly_1')->nullable();
            $table->longText('note_bord_xwly_2')->nullable();


            
            // Timestamps
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['student_id', 'education_year']);
            $table->index('result');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bord');
    }
};
