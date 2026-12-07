<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GradesTableSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('grades')->insert([
            [
                'id' => 1,
                'class_numeric' => 80,
                'class_name' => 'یەکەم',
                'class_description' => 'قۆناغی یەکەم',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'class_numeric' => 33,
                'class_name' => 'دووەم',
                'class_description' => 'قۆناغی دووەم',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'class_numeric' => 35,
                'class_name' => 'سێیەم',
                'class_description' => 'قۆناغی سێەم',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'class_numeric' => 35,
                'class_name' => 'چوارەمی وێب',
                'class_description' => 'چوارەمی وێب',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'class_numeric' => 34,
                'class_name' => 'چوارەمی پڕۆگرام',
                'class_description' => 'چوارەمی پڕۆگرام',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 6,
                'class_numeric' => 33,
                'class_name' => 'چوارەمی نێتۆرک',
                'class_description' => 'چوارەمی نێتۆرک',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 7,
                'class_numeric' => 35,
                'class_name' => 'پێنجەمی وێب',
                'class_description' => 'پێنجەمی وێب',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 8,
                'class_numeric' => 34,
                'class_name' => 'پێنجەمی پرۆگرام',
                'class_description' => 'پێنجەمی پرۆگرام',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 9,
                'class_numeric' => 30,
                'class_name' => 'پێنجەمی نێتۆرک',
                'class_description' => 'پێنجەمی نێتۆرک',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 10,
                'class_numeric' => 100,
                'class_name' => 'دەرچووی پەیمانگا',
                'class_description' => 'خوێندکارانی دەرچوو',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
