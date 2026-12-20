<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marks', function (Blueprint $table) {
            $table->index(['subject_id', 'education_year', 'total_season'], 'marks_subject_year_total_idx');
            $table->index('education_year', 'marks_education_year_idx');
        });
    }

    public function down(): void
    {
        Schema::table('marks', function (Blueprint $table) {
            $table->dropIndex('marks_subject_year_total_idx');
            $table->dropIndex('marks_education_year_idx');
        });
    }
};
