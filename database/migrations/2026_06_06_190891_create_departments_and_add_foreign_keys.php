<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * One migration to create departments table and add foreign keys to all tables.
     */
    public function up(): void
    {
        // ==============================================================
        // 1. Create the departments table
        // ==============================================================
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        // ==============================================================
        // 2. Seed default departments
        //    - id=1 : Computer (default)
        //    - id=2 : AI
        //    - id=3 : Cyber Security
        //    - id=4 : Accounting
        // ==============================================================
        DB::table('departments')->insert([
            [
                'id'          => 1,
                'name'        => 'Computer',
                'slug'        => 'computer',
                'description' => 'بەشی کۆمپیوتەر - Computer Department',
                'is_active'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'id'          => 2,
                'name'        => 'AI',
                'slug'        => 'ai',
                'description' => 'بەشی زیرەکی دەستکرد - Artificial Intelligence Department',
                'is_active'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'id'          => 3,
                'name'        => 'Cyber Security',
                'slug'        => 'cyber-security',
                'description' => 'بەشی ئاسایشی ئەلیکترۆنی - Cyber Security Department',
                'is_active'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'id'          => 4,
                'name'        => 'Accounting',
                'slug'        => 'accounting',
                'description' => 'بەشی ژمێریاری - Accounting Department',
                'is_active'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);

        // ==============================================================
        // 3. Add department_id FOREIGN KEY to ALL related tables
        //    Using one single migration file as requested.
        // ==============================================================

        // --- students table ---
        if (!Schema::hasColumn('students', 'department_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('class_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- subjects table ---
        if (!Schema::hasColumn('subjects', 'department_id')) {
            Schema::table('subjects', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('teacher_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- grades table ---
        if (!Schema::hasColumn('grades', 'department_id')) {
            Schema::table('grades', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('class_description')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- attendances table ---
        if (!Schema::hasColumn('attendances', 'department_id')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('subject_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- student_permissions table ---
        if (!Schema::hasColumn('student_permissions', 'department_id')) {
            Schema::table('student_permissions', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('subject_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- student_fees table ---
        if (!Schema::hasColumn('student_fees', 'department_id')) {
            Schema::table('student_fees', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('class_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- student_graduations table ---
        if (!Schema::hasColumn('student_graduations', 'department_id')) {
            Schema::table('student_graduations', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('serial_number')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- quizzes table ---
        if (!Schema::hasColumn('quizzes', 'department_id')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('grade_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- student_marks table ---
        if (!Schema::hasColumn('student_marks', 'department_id')) {
            Schema::table('student_marks', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('student_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- marks table ---
        if (!Schema::hasColumn('marks', 'department_id')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('class_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- bord table ---
        if (!Schema::hasColumn('bord', 'department_id')) {
            Schema::table('bord', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('class_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- feedback table ---
        if (!Schema::hasColumn('feedback', 'department_id')) {
            Schema::table('feedback', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('teacher_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- exam_rooms table ---
        if (!Schema::hasColumn('exam_rooms', 'department_id')) {
            Schema::table('exam_rooms', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('location')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- student_room_assignments table ---
        if (!Schema::hasColumn('student_room_assignments', 'department_id')) {
            Schema::table('student_room_assignments', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('exam_room_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- student_free_fees table ---
        if (!Schema::hasColumn('student_free_fees', 'department_id')) {
            Schema::table('student_free_fees', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('student_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- expenses table ---
        if (!Schema::hasColumn('expenses', 'department_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('expenses_type_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- expenses_types table ---
        if (!Schema::hasColumn('expenses_types', 'department_id')) {
            Schema::table('expenses_types', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('name')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- student_reports table ---
        if (!Schema::hasColumn('student_reports', 'department_id')) {
            Schema::table('student_reports', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('class_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- future_stage_choices table ---
        if (!Schema::hasColumn('future_stage_choices', 'department_id')) {
            Schema::table('future_stage_choices', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('student_id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }

        // --- fail_subject_marks table (if exists) ---
        if (Schema::hasTable('fail_subject_marks') && !Schema::hasColumn('fail_subject_marks', 'department_id')) {
            Schema::table('fail_subject_marks', function (Blueprint $table) {
                $table->foreignId('department_id')
                      ->nullable()
                      ->default(1)
                      ->after('id')
                      ->constrained('departments')
                      ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Define all tables that had department_id added
        $tables = [
            'students',
            'subjects',
            'attendances',
            'student_permissions',
            'student_fees',
            'student_graduations',
            'quizzes',
            'student_marks',
            'marks',
            'bord',
            'feedback',
            'exam_rooms',
            'student_room_assignments',
            'student_free_fees',
            'expenses',
            'expenses_types',
            'student_reports',
            'future_stage_choices',
            'fail_subject_marks',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'department_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropForeign([$tableName . '_department_id_foreign']);
                    $table->dropColumn('department_id');
                });
            }
        }

        Schema::dropIfExists('departments');
    }
};
