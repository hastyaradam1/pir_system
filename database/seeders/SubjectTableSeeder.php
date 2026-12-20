<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class SubjectTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        DB::table('subjects')->insert([
            // Subject Code 1
            ['id' => 1, 'name' => 'پەروەردەی ئیسلامی', 'slug' => 'perwerde-islami', 'subject_code' => 1, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 2, 'name' => 'زمانی کوردی', 'slug' => 'zmani-kurdi', 'subject_code' => 1, 'teacher_id' => 11, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 3, 'name' => 'زمانی عەرەبی', 'slug' => 'zmani-arabi', 'subject_code' => 1, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 4, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 1, 'teacher_id' => 12, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 5, 'name' => 'بیرکاری', 'slug' => 'birkari', 'subject_code' => 1, 'teacher_id' => 7, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 6, 'name' => 'فیزیا', 'slug' => 'fizya', 'subject_code' => 1, 'teacher_id' => 6, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 7, 'name' => 'ماف و جینۆساید', 'slug' => 'maf-genocide', 'subject_code' => 1, 'teacher_id' => 12, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 8, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 1, 'teacher_id' => 13, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 9, 'name' => 'Word Processing', 'slug' => 'word-processing', 'subject_code' => 1, 'teacher_id' => 2, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 10, 'name' => 'ICT', 'slug' => 'ict', 'subject_code' => 1, 'teacher_id' => 3, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 11, 'name' => 'Communication', 'slug' => 'communication', 'subject_code' => 1, 'teacher_id' => 10, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 12, 'name' => 'Windows', 'slug' => 'windows', 'subject_code' => 1, 'teacher_id' => 9, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],

            // Subject Code 2
            ['id' => 13, 'name' => 'پەروەردەی ئیسلامی', 'slug' => 'perwerde-islami', 'subject_code' => 2, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 14, 'name' => 'زمانی کوردی', 'slug' => 'zmani-kurdi', 'subject_code' => 2, 'teacher_id' => 11, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 15, 'name' => 'زمانی عەرەبی', 'slug' => 'zmani-arabi', 'subject_code' => 2, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 16, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 2, 'teacher_id' => 14, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 17, 'name' => 'بیرکاری', 'slug' => 'birkari', 'subject_code' => 2, 'teacher_id' => 7, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 18, 'name' => 'فیزیا', 'slug' => 'fizya', 'subject_code' => 2, 'teacher_id' => 6, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 19, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 2, 'teacher_id' => 13, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 20, 'name' => 'PowerPoint', 'slug' => 'powerpoint', 'subject_code' => 2, 'teacher_id' => 4, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 21, 'name' => 'Access', 'slug' => 'access', 'subject_code' => 2, 'teacher_id' => 5, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 22, 'name' => 'Excel', 'slug' => 'excel', 'subject_code' => 2, 'teacher_id' => 3, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 23, 'name' => 'Adobe', 'slug' => 'adobe', 'subject_code' => 2, 'teacher_id' => 9, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],

            // Subject Code 3
            ['id' => 24, 'name' => 'پەروەردەی ئیسلامی', 'slug' => 'perwerde-islami', 'subject_code' => 3, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 25, 'name' => 'زمانی کوردی', 'slug' => 'zmani-kurdi', 'subject_code' => 3, 'teacher_id' => 11, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 26, 'name' => 'زمانی عەرەبی', 'slug' => 'zmani-arabi', 'subject_code' => 3, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 27, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 3, 'teacher_id' => 14, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 28, 'name' => 'بیرکاری', 'slug' => 'birkari', 'subject_code' => 3, 'teacher_id' => 7, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 29, 'name' => 'فیزیا', 'slug' => 'fizya', 'subject_code' => 3, 'teacher_id' => 6, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 30, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 3, 'teacher_id' => 13, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 31, 'name' => 'Workstation Administration', 'slug' => 'workstation-admin', 'subject_code' => 3, 'teacher_id' => 1, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 32, 'name' => 'CCNA1 CCNA2', 'slug' => 'ccna1-2', 'subject_code' => 3, 'teacher_id' => 5, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 33, 'name' => 'HTML', 'slug' => 'html', 'subject_code' => 3, 'teacher_id' => 2, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 34, 'name' => 'Linux (GUI)', 'slug' => 'linux-gui', 'subject_code' => 3, 'teacher_id' => 9, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 94, 'name' => 'Visual Basic', 'slug' => 'visual-basic', 'subject_code' => 3, 'teacher_id' => 3, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],

            // Subject Code 4
            ['id' => 35, 'name' => 'کوردۆلۆجی', 'slug' => 'kurdology', 'subject_code' => 4, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 36, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 4, 'teacher_id' => 12, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 37, 'name' => 'بیرکاری', 'slug' => 'birkari', 'subject_code' => 4, 'teacher_id' => 6, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 38, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 4, 'teacher_id' => 13, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 39, 'name' => 'PHP', 'slug' => 'php', 'subject_code' => 4, 'teacher_id' => 1, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 40, 'name' => 'JavaScript', 'slug' => 'javascript', 'subject_code' => 4, 'teacher_id' => 3, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 41, 'name' => 'HTML/CSS', 'slug' => 'html-css', 'subject_code' => 4, 'teacher_id' => 5, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 42, 'name' => 'Dreamweaver', 'slug' => 'dreamweaver', 'subject_code' => 4, 'teacher_id' => 4, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 43, 'name' => 'Information Security', 'slug' => 'info-security', 'subject_code' => 4, 'teacher_id' => 9, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 44, 'name' => 'MIS', 'slug' => 'mis', 'subject_code' => 4, 'teacher_id' => 10, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],

            // Subject Code 5
            ['id' => 45, 'name' => 'کوردۆلۆجی', 'slug' => 'kurdology', 'subject_code' => 5, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 46, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 5, 'teacher_id' => 12, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 47, 'name' => 'بیرکاری', 'slug' => 'birkari', 'subject_code' => 5, 'teacher_id' => 6, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 48, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 5, 'teacher_id' => 13, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 49, 'name' => 'MIS', 'slug' => 'mis', 'subject_code' => 5, 'teacher_id' => 10, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 50, 'name' => 'C++', 'slug' => 'cpp', 'subject_code' => 5, 'teacher_id' => 2, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 51, 'name' => 'Java Basic', 'slug' => 'java-basic', 'subject_code' => 5, 'teacher_id' => 1, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 52, 'name' => 'SQL Server', 'slug' => 'sql-server', 'subject_code' => 5, 'teacher_id' => 3, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 53, 'name' => 'Information Security', 'slug' => 'info-security', 'subject_code' => 5, 'teacher_id' => 9, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],

            // Subject Code 6
            ['id' => 54, 'name' => 'کوردۆلۆجی', 'slug' => 'kurdology', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 55, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 56, 'name' => 'بیرکاری', 'slug' => 'birkari', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 57, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 58, 'name' => 'CCNA 3', 'slug' => 'ccna3', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 59, 'name' => 'Windows Server', 'slug' => 'windows-server', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 60, 'name' => 'PHP MySQL', 'slug' => 'php-mysql', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 61, 'name' => 'Network Database', 'slug' => 'network-db', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 62, 'name' => 'GSM', 'slug' => 'gsm', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 63, 'name' => 'MIS', 'slug' => 'mis', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 64, 'name' => 'Information Security', 'slug' => 'info-security', 'subject_code' => 6, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],

            // Subject Code 7
            ['id' => 65, 'name' => 'کوردۆلۆجی', 'slug' => 'kurdology', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 66, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 67, 'name' => 'پەروەردەی مەدەنی', 'slug' => 'perwerde-medeni', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 68, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 69, 'name' => 'PHP MySQL', 'slug' => 'php-mysql', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 70, 'name' => 'ASP.Net', 'slug' => 'asp-net', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 71, 'name' => 'Ajax & jQuery', 'slug' => 'ajax-jquery', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 72, 'name' => 'HTML 5', 'slug' => 'html5', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 73, 'name' => 'Project', 'slug' => 'project', 'subject_code' => 7, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],

            // Subject Code 8
            ['id' => 74, 'name' => 'کوردۆلۆجی', 'slug' => 'kurdology', 'subject_code' => 8, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 75, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 8, 'teacher_id' => 12, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 76, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 8, 'teacher_id' => 13, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 77, 'name' => 'پەروەردەی مەدەنی', 'slug' => 'perwerde-medeni', 'subject_code' => 8, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 78, 'name' => 'Java (OOP)', 'slug' => 'java-oop', 'subject_code' => 8, 'teacher_id' => 1, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 79, 'name' => 'C Sharp', 'slug' => 'c-sharp', 'subject_code' => 8, 'teacher_id' => 4, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 80, 'name' => 'Database Administration', 'slug' => 'db-admin', 'subject_code' => 8, 'teacher_id' => 10, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 81, 'name' => 'Mobile App Development', 'slug' => 'mobile-app-dev', 'subject_code' => 8, 'teacher_id' => 2, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 82, 'name' => 'Mobile Technology', 'slug' => 'mobile-tech', 'subject_code' => 8, 'teacher_id' => 10, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 83, 'name' => 'Project', 'slug' => 'project', 'subject_code' => 8, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],

            // Subject Code 9
            ['id' => 84, 'name' => 'کوردۆلۆجی', 'slug' => 'kurdology', 'subject_code' => 9, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 85, 'name' => 'زمانی ئینگلیزی', 'slug' => 'zmani-english', 'subject_code' => 9, 'teacher_id' => 12, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 86, 'name' => 'وەرزش', 'slug' => 'werzish', 'subject_code' => 9, 'teacher_id' => 13, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 87, 'name' => 'پەروەردەی مەدەنی', 'slug' => 'perwerde-medeni', 'subject_code' => 9, 'teacher_id' => 8, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 88, 'name' => 'SQL Server', 'slug' => 'sql-server', 'subject_code' => 9, 'teacher_id' => 3, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 89, 'name' => 'Linux (LPI)', 'slug' => 'linux-lpi', 'subject_code' => 9, 'teacher_id' => 9, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 90, 'name' => 'Server Maintenance', 'slug' => 'server-maintenance', 'subject_code' => 9, 'teacher_id' => 4, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 91, 'name' => 'Wireless Technology', 'slug' => 'wireless-tech', 'subject_code' => 9, 'teacher_id' => 5, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 92, 'name' => 'CCNA 4', 'slug' => 'ccna4', 'subject_code' => 9, 'teacher_id' => 5, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['id' => 93, 'name' => 'Project', 'slug' => 'project', 'subject_code' => 9, 'teacher_id' => 15, 'description' => '', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
        ]);
    }
}
