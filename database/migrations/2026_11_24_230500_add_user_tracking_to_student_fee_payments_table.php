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
        Schema::table('student_fee_payments', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('student_fee_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->unsignedInteger('user_payment_number')
                ->nullable()
                ->after('user_id');

            $table->unique(['user_id', 'user_payment_number'], 'student_fee_payments_user_number_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_fee_payments', function (Blueprint $table) {
            $table->dropUnique('student_fee_payments_user_number_unique');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('user_payment_number');
        });
    }
};
