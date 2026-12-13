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
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('allow_rozhana_s1')->default(1)->comment('1=open, 0=closed');
            $table->boolean('allow_practically_s1')->default(1)->comment('1=open, 0=closed');
            $table->boolean('allow_theory_s1')->default(1)->comment('1=open, 0=closed');
            $table->boolean('allow_rozhana_s2')->default(1)->comment('1=open, 0=closed');
            $table->boolean('allow_practically_s2')->default(1)->comment('1=open, 0=closed');
            $table->boolean('allow_theory_s2')->default(1)->comment('1=open, 0=closed');
            $table->boolean('allow_student_show_marks')->default(1)->comment('1=open, 0=closed');
            $table->boolean('allow_student_show_results')->default(1)->comment('1=open, 0=closed');
            $table->dateTime('period_start')->nullable()->after('student_login')->comment('Start date and time');
            $table->dateTime('period_end')->nullable()->after('period_start')->comment('End date and time');
        });

        // Update existing rows with default values
        DB::table('settings')->update([
            'allow_rozhana_s1' => 1,
            'allow_practically_s1' => 1,
            'allow_theory_s1' => 1,
            'allow_rozhana_s2' => 1,
            'allow_practically_s2' => 1,
            'allow_theory_s2' => 1,
            'allow_student_show_marks' => 1,
            'allow_student_show_results' => 1,
            'period_start' => now(),
            'period_end' => now()->addMonths(1),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'allow_rozhana_s1',
                'allow_practically_s1',
                'allow_theory_s1',
                'allow_rozhana_s2',
                'allow_practically_s2',
                'allow_theory_s2',
            ]);
        });
    }
};
