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
            Schema::create('student_graduations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('serial_number')->unique();
            $table->enum('department', ['network', 'programming', 'web']);
            $table->string('zh_tomar'); 
            $table->year('graduation_year');
            $table->decimal('average_score', 5, 2); 
            $table->decimal('study_loans', 10, 2)->default(0);
            $table->decimal('pay_loans', 10, 2)->default(0);
            $table->date('pay_loans_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_graduations_tables');
    }
};
