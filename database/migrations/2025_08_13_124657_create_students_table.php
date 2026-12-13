<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
        public function up()
        {
            Schema::create('students', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->nullable()->unique();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->string('zh_tomar')->unique(); 
                $table->string('serial_number')->unique(); // ✅ REQUIRED for login
                $table->string('name');
                $table->unsignedBigInteger('class_id');
                $table->enum('gender', ['male', 'female']);
                $table->enum('group', ['A', 'B', 'C', 'D'])->nullable();
                $table->string('phone_number')->nullable();
                $table->boolean('allow_show_result')->default(0)->comment('1=visible, 0=hidden');
                $table->dateTime('show_result_at')->nullable();
                $table->boolean('library_status')->default(0)->comment('1=visible, 0=hidden');
                $table->boolean('accounting_status')->default(0)->comment('1=visible, 0=hidden');
                $table->integer('sort_name')->default(0);
                $table->timestamps();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->softDeletes();
                
                
            });
        }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
