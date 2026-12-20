<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exam_schedules')) {
            Schema::create('exam_schedules', function (Blueprint $table) {
                $table->id();
                $table->string('institute_name')->default('پەیمانگەی ڕانیەی ناحکومی');
                $table->string('title');
                $table->date('start_date');
                $table->date('end_date');
                $table->json('config')->nullable();
                $table->json('schedule_data')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_schedules');
    }
};
