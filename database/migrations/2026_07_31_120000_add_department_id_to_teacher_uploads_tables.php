<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_upload_windows', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->default(1)->constrained('departments')->nullOnDelete();
        });

        Schema::table('teacher_uploads', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->default(1)->constrained('departments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('teacher_upload_windows', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });

        Schema::table('teacher_uploads', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });
    }
};
