<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'allow_teacher_exam_papers')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->boolean('allow_teacher_exam_papers')->default(true)->after('allow_theory_s2');
            });
        }

        DB::table('settings')->update(['allow_teacher_exam_papers' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('settings', 'allow_teacher_exam_papers')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('allow_teacher_exam_papers');
            });
        }
    }
};
