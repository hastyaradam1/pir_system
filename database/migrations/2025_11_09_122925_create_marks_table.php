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
        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->integer('student_id');
            $table->integer('subject_id');
            $table->integer('teacher_id');
            $table->integer('class_id');
            $table->string('education_year');
            $table->decimal('rozhana_s1', 3, 1)->default(0.0);
            $table->decimal('practically_s1', 3, 1)->default(0.0);
            $table->decimal('theory_s1', 3, 1)->default(0.0);
            $table->integer('chalaky_s1')->default(0);
            $table->integer('season1')->default(0);
            $table->decimal('rozhana_s2', 3, 1)->default(0.0);
            $table->decimal('practically_s2', 3, 1)->default(0.0);
            $table->decimal('theory_s2', 3, 1)->default(0.0);
            $table->integer('chalaky_s2')->default(0);
            $table->integer('season2')->default(0);
            $table->integer('total_season')->default(0);
            $table->integer('n_sary_sal')->default(0);
            $table->integer('n_kotay_sal')->default(0);
            $table->integer('n_bryar_sarysal')->default(0);
            $table->integer('sub_unit')->default(0);
            $table->integer('cal_units')->default(0);
            $table->integer('nmray_xwly_2')->default(0);
            $table->integer('n_bryar_xwly_2')->default(0);
            $table->integer('cal_units_xwly_2')->default(0);
            $table->longText('student_notes')->nullable();
            $table->decimal('final_mark', 5, 2)->default(0.0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marks');
    }
};
