<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('settings')->updateOrInsert(
            ['id' => 1], // update if id=1 exists
            [
                'allowed_days' => json_encode(["0", "1", "2", "3", "4"]),
                'start_hour' => '14:00:00',
                'end_hour' => '19:00:00',
                'single_lesson_duration' => 35,
                'double_lesson_duration' => 75,
                'created_at' => Carbon::create('2025','03','03','03','48','47'),
                'updated_at' => Carbon::create('2025','03','06','08','56','51'),
            ]
        );
    }
}
