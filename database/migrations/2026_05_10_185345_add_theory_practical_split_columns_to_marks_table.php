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
        Schema::table('marks', function (Blueprint $table) {
            if (!Schema::hasColumn('marks', 'theory_sary_sal')) {
                // Split n_sary_sal into theory + practical components
                $table->integer('theory_sary_sal')->default(0)->after('total_season');
                $table->integer('practically_sary_sal')->default(0)->after('theory_sary_sal');
            }

            if (!Schema::hasColumn('marks', 'theory_xwly_2')) {
                // Split nmray_xwly_2 into theory + practical components
                $table->integer('theory_xwly_2')->default(0)->after('cal_units');
                $table->integer('practically_xwly_2')->default(0)->after('theory_xwly_2');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marks', function (Blueprint $table) {
            $table->dropColumn([
                'theory_sary_sal',
                'practically_sary_sal',
                'theory_xwly_2',
                'practically_xwly_2',
            ]);
        });
    }
};
