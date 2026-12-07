<?php

use App\Models\Department;
use App\Models\ExamSchedule;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ExamScheduleGeneratorService;
use App\Services\ExamWordExportService;
use App\Services\ProctoringScheduleGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function authenticateExamScheduleAdmin(): User
{
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate('Admin', 'web');

    $user = User::factory()->create();
    $user->assignRole('Admin');

    test()->actingAs($user);

    return $user;
}

function createExamScheduleTeacher(string $name, string $email): Teacher
{
    $user = User::factory()->create([
        'name' => $name,
        'email' => $email,
    ]);

    return Teacher::create([
        'user_id' => $user->id,
        'gender' => 'male',
    ]);
}

function createExamScheduleSubject(Teacher $teacher, int $departmentId, string $name = 'Databases'): Subject
{
    return Subject::create([
        'name' => $name,
        'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . fake()->unique()->numberBetween(1, 99999),
        'subject_code' => fake()->unique()->numberBetween(100, 99999),
        'teacher_id' => $teacher->id,
        'department_id' => $departmentId,
        'sort' => 1,
        'sub_unit' => 2,
        'practically' => 0,
        'description' => 'Test subject',
    ]);
}

function createExamScheduleStudent(Grade $grade, int $departmentId, string $name = 'Test Student'): Student
{
    return Student::create([
        'name' => $name,
        'class_id' => $grade->id,
        'department_id' => $departmentId,
        'gender' => 'male',
        'group' => 'A',
        'zh_tomar' => 'ZT-' . fake()->unique()->numerify('#####'),
        'serial_number' => 'SN-' . fake()->unique()->numerify('#####'),
        'sort_name' => 1,
    ]);
}

test('buildExamDays returns valid days excluding Fridays and custom holidays', function () {
    $service = app(ExamScheduleGeneratorService::class);

    $days = $service->buildExamDays('2026-12-13', '2026-12-23');
    expect($days)->toHaveCount(10);

    $daysWithHoliday = $service->buildExamDays('2026-12-13', '2026-12-23', ['2026-12-15']);
    expect($daysWithHoliday)->toHaveCount(9);

    $onlyFriday = $service->buildExamDays('2026-12-18', '2026-12-18');
    expect($onlyFriday)->toBeEmpty();
});

test('exam schedule index excludes empty grades, grade id 10, teachers without subjects, and Teacher/pcir accounts', function () {
    authenticateExamScheduleAdmin();

    $deptOne = Department::find(1) ?? Department::create([
        'name' => 'Computer',
        'slug' => 'computer-exam',
        'is_active' => true,
    ]);
    $deptTwo = Department::find(2) ?? Department::create([
        'name' => 'AI',
        'slug' => 'ai-exam',
        'is_active' => true,
    ]);

    $gradeWithStudent = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Stage 1',
        'class_description' => 'Active class with student',
        'department_id' => $deptTwo->id,
    ]);
    $emptyGrade = Grade::create([
        'class_numeric' => 2,
        'class_name' => 'Empty Stage',
        'class_description' => 'No students',
        'department_id' => $deptOne->id,
    ]);
    $onlyTrashedStudentGrade = Grade::create([
        'class_numeric' => 3,
        'class_name' => 'Trashed Student Stage',
        'class_description' => 'Only soft-deleted student',
        'department_id' => $deptOne->id,
    ]);
    $graduatedGrade = Grade::forceCreate([
        'id' => 10,
        'class_numeric' => 100,
        'class_name' => 'Graduated',
        'class_description' => 'Graduated class id 10',
        'department_id' => $deptOne->id,
    ]);

    createExamScheduleStudent($gradeWithStudent, $deptTwo->id, 'Active Student');
    $trashedStudent = createExamScheduleStudent($onlyTrashedStudentGrade, $deptOne->id, 'Deleted Student');
    $trashedStudent->delete();
    createExamScheduleStudent($graduatedGrade, $deptOne->id, 'Graduated Student');

    $activeTeacher = createExamScheduleTeacher('Omar Ali', 'omar.active@pcir.info');
    $noSubjectTeacher = createExamScheduleTeacher('No Subject Teacher', 'nosubject@pcir.info');
    $deletedSubjectTeacher = createExamScheduleTeacher('Deleted Subject Teacher', 'delsubject@pcir.info');
    $placeholderTeacher = createExamScheduleTeacher('Teacher', 'teacher@pcir.info');
    $pcirTeacher = createExamScheduleTeacher('pcir', 'pcir@pcir.info');
    $pcirCaseTeacher = createExamScheduleTeacher('  PCIR  ', 'custom-pcir@example.com');

    $activeSubject = createExamScheduleSubject($activeTeacher, $deptTwo->id, 'Algorithms');
    $gradeWithStudent->subjects()->attach($activeSubject->id);

    $deletedSubject = createExamScheduleSubject($deletedSubjectTeacher, $deptOne->id, 'Deleted Course');
    $deletedSubject->delete();

    $placeholderSubject = createExamScheduleSubject($placeholderTeacher, $deptOne->id, 'Placeholder Subject');
    $pcirSubject = createExamScheduleSubject($pcirTeacher, $deptOne->id, 'PCIR Subject');
    $pcirCaseSubject = createExamScheduleSubject($pcirCaseTeacher, $deptOne->id, 'PCIR Case Subject');
    $gradeWithStudent->subjects()->attach([
        $placeholderSubject->id,
        $pcirSubject->id,
        $pcirCaseSubject->id,
    ]);

    $this->withSession(['selected_department_id' => $deptOne->id])
        ->get(route('exam-schedule.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ExamSchedule/Index')
            ->has('grades', 1)
            ->where('grades.0.id', $gradeWithStudent->id)
            ->has('grades.0.subjects', 1)
            ->where('grades.0.subjects.0.id', $activeSubject->id)
            ->has('teachers', 1)
            ->where('teachers.0.id', $activeTeacher->id)
            ->where('teachers.0.name', 'Omar Ali')
            ->where('teachers.0.subjects_count', 1)
        );

    $allTeacherIds = app(ProctoringScheduleGeneratorService::class)
        ->getActiveTeachers()
        ->pluck('id')
        ->all();

    expect($allTeacherIds)->toBe([$activeTeacher->id])
        ->not->toContain($noSubjectTeacher->id)
        ->not->toContain($deletedSubjectTeacher->id)
        ->not->toContain($placeholderTeacher->id)
        ->not->toContain($pcirTeacher->id)
        ->not->toContain($pcirCaseTeacher->id);

    $allGradeIds = app(ExamScheduleGeneratorService::class)
        ->getGradesWithSubjects()
        ->pluck('id')
        ->all();

    expect($allGradeIds)->toBe([$gradeWithStudent->id])
        ->not->toContain($emptyGrade->id)
        ->not->toContain($onlyTrashedStudentGrade->id)
        ->not->toContain(10);
});

test('all six native docx exports produce valid OOXML archives with NRT Reg font', function () {
    $schedule = new ExamSchedule([
        'institute_name' => 'پەیمانگەی ڕانیەی ناحکومی',
        'title' => 'خشتەی تاقیکردنەوەی تیۆری',
        'start_date' => '2026-12-14',
        'end_date' => '2026-12-15',
        'schedule_data' => [
            'columns' => [
                ['grade_id' => 1, 'class_name' => '1', 'stage_title' => 'قۆناغی یەکەم', 'department_label' => 'کۆمپیوتەر', 'bg_color' => '#FFFFFF', 'header_bg' => '#1E3A5F', 'header_text' => '#FFFFFF'],
                ['grade_id' => 2, 'class_name' => '1', 'stage_title' => 'قۆناغی یەکەم', 'department_label' => 'ئاسایشی سایبەری', 'bg_color' => '#FEF9C3', 'header_bg' => '#FDE047', 'header_text' => '#111827'],
            ],
            'header_groups' => [
                'has_sub_header' => true,
                'groups' => [
                    [
                        'title' => 'قۆناغی یەکەم',
                        'colspan' => 2,
                        'header_bg' => '#1E3A5F',
                        'header_text' => '#FFFFFF',
                        'columns' => [
                            ['department_label' => 'کۆمپیوتەر', 'header_bg' => '#E2E8F0', 'header_text' => '#1E293B'],
                            ['department_label' => 'سایبەر', 'header_bg' => '#FDE047', 'header_text' => '#111827'],
                        ],
                    ],
                ],
            ],
            'time_groups' => [
                ['id' => 'slot-0', 'time' => '٣:٠٠', 'bg_color' => '#FEF9C3', 'header_bg' => '#FDE047', 'header_text' => '#111827', 'grade_ids' => [1, 2], 'label' => 'کاتژمێر ٣:٠٠'],
            ],
            'rows' => [
                [
                    'date' => '2026-12-14',
                    'day_name' => '٢ شەممە',
                    'formatted_date' => '١٤/١٢/٢٠٢٦',
                    'cells' => [
                        '1' => ['subjects' => [['name' => 'Windows & IT', 'teacher_name' => 'م.محمد']]],
                        '2' => ['subjects' => [['name' => 'Cyber Safety', 'teacher_name' => 'م.عمر']]],
                    ],
                ],
            ],
            'notes' => ['تاقیکردنەوە لە کاتی خۆیدا دەستپێدەکات.'],
            'time_notes' => ['ئامادەبوون ١٥ خولەک پێش کات'],
            'proctoring' => [
                'sector_names' => ['1' => 'کەرتی ١'],
                'notes' => ['تێبینی چاودێری'],
                'tables' => [
                    [
                        'slot_id' => 'slot-0',
                        'time' => '٣:٠٠',
                        'title' => 'خشتەی چاودێری کاتژمێر ( ٣:٠٠ )',
                        'header_bg' => '#FDE047',
                        'header_text' => '#111827',
                        'days' => [['date' => '2026-12-14', 'day_name' => '٢ شەممە', 'formatted_date' => '١٤-١٢-٢٠٢٦']],
                        'sectors' => [['number' => 1, 'label' => '١']],
                        'grid' => ['1' => ['2026-12-14' => [['teacher_id' => 1, 'name' => 'م.محمد احمد']]]],
                    ],
                ],
            ],
        ],
    ]);

    $proctoringService = app(ProctoringScheduleGeneratorService::class);
    $exporter = app(ExamWordExportService::class);

    $bookletPages = $proctoringService->buildBookletLogs($schedule->schedule_data);
    $teacherPages = $proctoringService->buildTeacherBookletLogs($schedule->schedule_data);
    $sectorPages = $proctoringService->buildSectorAbsenceLogs($schedule->schedule_data);
    $coverPages = $proctoringService->buildSectorCovers($schedule->schedule_data);

    $binaries = [
        'schedule' => $exporter->exportScheduleDocx($schedule),
        'proctoring' => $exporter->exportProctoringDocx($schedule),
        'booklet' => $exporter->exportBookletLogDocx($schedule, $bookletPages),
        'teacher' => $exporter->exportTeacherBookletLogDocx($schedule, $teacherPages),
        'sector' => $exporter->exportSectorAbsenceLogDocx($schedule, $sectorPages),
        'student' => $exporter->exportStudentAbsenceLogDocx($schedule, $bookletPages),
        'covers' => $exporter->exportSectorCoversDocx($schedule, $coverPages),
    ];

    foreach ($binaries as $name => $binary) {
        $tmp = tempnam(sys_get_temp_dir(), 'test_docx_');
        file_put_contents($tmp, $binary);

        $zip = new ZipArchive();
        expect($zip->open($tmp))->toBeTrue("Failed opening $name docx");

        foreach (['[Content_Types].xml', '_rels/.rels', 'word/document.xml', 'word/styles.xml', 'word/settings.xml', 'word/_rels/document.xml.rels'] as $part) {
            $xml = $zip->getFromName($part);
            expect($xml)->not->toBeFalse("Missing $part in $name docx");
            $dom = new DOMDocument();
            expect($dom->loadXML($xml))->toBeTrue("Invalid XML in $part of $name docx");
        }

        expect($zip->getFromName('word/styles.xml'))->toContain('NRT Reg');
        expect($zip->getFromName('word/document.xml'))->toContain('NRT Reg');

        $zip->close();
        @unlink($tmp);
    }
});
