<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'backup_enabled')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->boolean('backup_enabled')->default(true)->after('student_login');
            });
        }

        DB::table('settings')->update(['backup_enabled' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('settings', 'backup_enabled')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('backup_enabled');
            });
        }
    }
};
