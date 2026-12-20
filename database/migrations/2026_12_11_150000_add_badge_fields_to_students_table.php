<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'blood_group')) {
                $table->string('blood_group', 10)->nullable()->after('gender');
            }
            if (!Schema::hasColumn('students', 'badge_photo')) {
                $table->string('badge_photo', 255)->nullable()->after('blood_group');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'badge_photo')) {
                $table->dropColumn('badge_photo');
            }
            if (Schema::hasColumn('students', 'blood_group')) {
                $table->dropColumn('blood_group');
            }
        });
    }
};
