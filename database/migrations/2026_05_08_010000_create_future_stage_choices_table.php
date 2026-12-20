<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('future_stage_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('education_year', 9);
            $table->string('choice_1')->nullable();
            $table->string('choice_2')->nullable();
            $table->string('choice_3')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'education_year'], 'future_stage_choices_student_year_unique');
        });

        // Add future_stage_closes_at deadline to settings
        if (! Schema::hasColumn('settings', 'future_stage_closes_at')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dateTime('future_stage_closes_at')->nullable()->after('backup_enabled');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('future_stage_choices');

        if (Schema::hasColumn('settings', 'future_stage_closes_at')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('future_stage_closes_at');
            });
        }
    }
};
