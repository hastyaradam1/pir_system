<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->json('allowed_days')->nullable();
            $table->time('start_hour')->default('15:00');
            $table->time('end_hour')->default('20:00');
            $table->integer('single_lesson_duration')->default(40);
            $table->integer('double_lesson_duration')->default(90);
            $table->integer('student_login')->default(1)->comment('If 1 login allowed, if 0 login disabled');
            $table->enum('season', ['s1', 's2'])->default('s1');
            $table->enum('feedbackSeason', ['s1', 's2','final'])->default('s1');
            $table->timestamps();
        });

        // Insert initial settings row
        DB::table('settings')->insert([
            'allowed_days' => json_encode(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']),
            'start_hour' => '15:00',
            'end_hour' => '20:00',
            'single_lesson_duration' => 40,
            'double_lesson_duration' => 90,
            'student_login' => 1,
            'season' => 's1',
            'feedbackSeason' => 's1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
