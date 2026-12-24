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

function createExamScheduleSubject(Teacher $teacher, int $departmentId, string $name = 'Databases', bool $practically = false): Subject
{
    return Subject::create([
        'name' => $name,
        'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . fake()->unique()->numberBetween(1, 99999),
        'subject_code' => fake()->unique()->numberBetween(100, 99999),
        'teacher_id' => $teacher->id,
        'department_id' => $departmentId,
        'sort' => 1,
        'sub_unit' => 2,
        'practically' => $practically ? 1 : 0,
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

test('practical exam schedule generates practical_grid with group columns, times, labs, zero lab/teacher collisions, and strictly practical subjects', function () {
    authenticateExamScheduleAdmin();

    $dept = Department::find(1) ?? Department::create([
        'name' => 'Computer',
        'slug' => 'computer-practical-test',
        'is_active' => true,
    ]);

    $gradeA = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Stage 1',
        'class_description' => 'Grade A with practical subjects',
        'department_id' => $dept->id,
    ]);
    $gradeB = Grade::create([
        'class_numeric' => 2,
        'class_name' => 'Stage 2',
        'class_description' => 'Grade B with practical subjects',
        'department_id' => $dept->id,
    ]);
    $theoryOnlyGrade = Grade::create([
        'class_numeric' => 3,
        'class_name' => 'Stage 3',
        'class_description' => 'Grade C with theory-only subjects',
        'department_id' => $dept->id,
    ]);

    $studentA1 = createExamScheduleStudent($gradeA, $dept->id, 'Student A1');
    $studentA1->update(['group' => 'A']);
    $studentA2 = createExamScheduleStudent($gradeA, $dept->id, 'Student A2');
    $studentA2->update(['group' => 'B']);
    $studentB1 = createExamScheduleStudent($gradeB, $dept->id, 'Student B1');
    $studentB1->update(['group' => 'A']);
    createExamScheduleStudent($theoryOnlyGrade, $dept->id, 'Student C');

    $sharedTeacher = createExamScheduleTeacher('Hewa Karim', 'hewa@pcir.info');
    $otherTeacher = createExamScheduleTeacher('Sara Ahmed', 'sara@pcir.info');

    $practicalA1 = createExamScheduleSubject($sharedTeacher, $dept->id, 'Web Lab', true);
    $theoryA = createExamScheduleSubject($otherTeacher, $dept->id, 'Math Theory', false);
    $gradeA->subjects()->attach([$practicalA1->id, $theoryA->id]);

    $practicalB1 = createExamScheduleSubject($sharedTeacher, $dept->id, 'Database Lab', true);
    $practicalB2 = createExamScheduleSubject($otherTeacher, $dept->id, 'Network Lab', true);
    $gradeB->subjects()->attach([$practicalB1->id, $practicalB2->id]);

    $theoryC = createExamScheduleSubject($otherTeacher, $dept->id, 'History Theory', false);
    $theoryOnlyGrade->subjects()->attach([$theoryC->id]);

    // 1) Generating practical schedule for theory-only grade returns 422
    $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-17',
        'selected_grade_ids' => [$theoryOnlyGrade->id],
    ])->assertStatus(422)
        ->assertJson(['ok' => false]);

    // 2) Generating practical schedule across all 3 grades:
    $response = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-17',
        'selected_grade_ids' => [$gradeA->id, $gradeB->id, $theoryOnlyGrade->id],
        'practical_time_slots' => ['3:00', '4:30', '5:30'],
        'practical_labs' => ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4'],
        'max_groups_per_teacher_slot' => 2,
    ])->assertOk();

    $payload = $response->json();
    expect($payload['ok'])->toBeTrue();
    expect($payload['schedule_data']['exam_type'])->toBe('practical');
    expect($payload['schedule_data']['layout'])->toBe('practical_grid');

    // Grade A has groups A & B -> 2 columns; Grade B has group A -> 1 column; theoryOnlyGrade dropped
    $colKeys = collect($payload['schedule_data']['columns'])->pluck('col_key')->all();
    expect($colKeys)->toBe([
        $gradeA->id . '_A',
        $gradeA->id . '_B',
        $gradeB->id . '_A',
    ]);

    $placedByCol = [];
    foreach ($payload['schedule_data']['rows'] as $row) {
        $labSlots = [];
        $teacherSlots = [];

        foreach ($row['cells'] as $colKey => $cell) {
            if (!$cell) {
                continue;
            }
            expect($cell['time'])->not->toBeEmpty();
            expect($cell['lab'])->not->toBeEmpty();
            expect($cell['subjects'][0]['practically'])->toBeTrue();

            $placedByCol[$colKey][] = $cell['subject_id'];

            // Assert zero lab collision at (day, time, lab)
            $labKey = $cell['time'] . '|' . $cell['lab'];
            expect(isset($labSlots[$labKey]))->toBeFalse("Lab collision on {$row['date']} at {$labKey}");
            $labSlots[$labKey] = true;

            // Assert zero teacher different-subject collision at (day, time)
            if ($cell['teacher_id']) {
                $tKey = $cell['time'] . '|' . $cell['teacher_id'];
                if (isset($teacherSlots[$tKey])) {
                    expect($teacherSlots[$tKey])->toBe($cell['subject_id']);
                }
                $teacherSlots[$tKey] = $cell['subject_id'];
            }
        }
    }

    expect($placedByCol[$gradeA->id . '_A'] ?? [])->toBe([$practicalA1->id]);
    expect($placedByCol[$gradeA->id . '_B'] ?? [])->toBe([$practicalA1->id]);
    $gradeBPlaced = $placedByCol[$gradeB->id . '_A'] ?? [];
    sort($gradeBPlaced);
    $expectedB = [$practicalB1->id, $practicalB2->id];
    sort($expectedB);
    expect($gradeBPlaced)->toBe($expectedB);

    expect($payload['stats']['lab_conflicts_count'])->toBe(0);
    expect($payload['stats']['same_slot_conflicts_count'])->toBe(0);

    // 3) Verify practical_grid Word .docx export produces valid OOXML with exact practical labels
    $schedule = new ExamSchedule([
        'institute_name' => 'پەیمانگەی ڕانیەی ناحکومی',
        'title' => 'خشتەی تاقیکردنەوەی پراکتیکی وەرزی یەکەم ساڵی خوێندنی ( ٢٠٢٦ – ٢٠٢٧ )',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-17',
        'config' => ['exam_type' => 'practical', 'shift' => 'evening'],
        'schedule_data' => $payload['schedule_data'],
    ]);

    $docxBinary = app(ExamWordExportService::class)->exportScheduleDocx($schedule);
    $tmp = tempnam(sys_get_temp_dir(), 'test_practical_grid_docx_');
    file_put_contents($tmp, $docxBinary);

    $zip = new ZipArchive();
    expect($zip->open($tmp))->toBeTrue();
    $docXml = $zip->getFromName('word/document.xml');
    $dom = new DOMDocument();
    expect($dom->loadXML($docXml))->toBeTrue();
    expect($docXml)->toContain('کات و بەروار');
    expect($dom->textContent)->toContain('LAB تاقیگە');
    expect($docXml)->toContain('<w:rtl w:val="0"/></w:rPr><w:t xml:space="preserve">LAB</w:t>');
    expect($docXml)->toContain('<w:rtl/></w:rPr><w:t xml:space="preserve"> تاقیگە</w:t>');
    expect($docXml)->toContain('تێبینی/');
    expect($docXml)->toContain('NRT Reg');
    expect($docXml)->toContain('Web Lab');
    $zip->close();
    @unlink($tmp);
});

test('practical exam schedule supports custom per-grade groups (A,B,C,D) and synced multi-group exams (e.g. 1A + 1B + 1Cyber together)', function () {
    authenticateExamScheduleAdmin();

    $compDept = Department::find(1) ?? Department::create([
        'name' => 'Computer',
        'slug' => 'computer-sync-test',
        'is_active' => true,
    ]);
    $cyberDept = Department::create([
        'name' => 'Cyber Security',
        'slug' => 'cyber-sync-test',
        'is_active' => true,
    ]);

    $gradeComp1 = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Stage 1',
        'class_description' => 'Stage 1 Computer',
        'department_id' => $compDept->id,
    ]);
    $gradeCyber1 = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Stage 1 Cyber',
        'class_description' => 'Stage 1 Cyber',
        'department_id' => $cyberDept->id,
    ]);

    // DB only has 1 student in group A for each grade, but user overrides Comp1 to A, B, C, D
    createExamScheduleStudent($gradeComp1, $compDept->id, 'Comp Student');
    createExamScheduleStudent($gradeCyber1, $cyberDept->id, 'Cyber Student');

    $teacher = createExamScheduleTeacher('Karwan Ali', 'karwan@pcir.info');
    // Intentionally different subject names across departments (e.g. 'IT' in Computer + 'ICT' in Cyber)
    $subComp = createExamScheduleSubject($teacher, $compDept->id, 'IT', true);
    $subCyber = createExamScheduleSubject($teacher, $cyberDept->id, 'ICT', true);
    $gradeComp1->subjects()->attach([$subComp->id]);
    $gradeCyber1->subjects()->attach([$subCyber->id]);

    $syncCols = [
        $gradeComp1->id . '_A',
        $gradeComp1->id . '_B',
        $gradeCyber1->id . '_A',
    ];

    $response = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-17',
        'selected_grade_ids' => [$gradeComp1->id, $gradeCyber1->id],
        'practical_time_slots' => ['3:00', '4:30'],
        'practical_labs' => ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4', 'Lab 5', 'Lab 6'],
        'max_groups_per_teacher_slot' => 2,
        'practical_grade_groups' => [
            (string) $gradeComp1->id => ['A', 'B', 'C', 'D'],
            (string) $gradeCyber1->id => ['A'],
        ],
        'practical_sync_groups' => [
            [
                'id' => 'psync-1',
                'label' => 'IT + ICT',
                'same_time' => true,
                'items' => [
                    ['col_key' => $gradeComp1->id . '_A', 'grade_id' => $gradeComp1->id, 'subject_id' => $subComp->id, 'subject_name' => 'IT'],
                    ['col_key' => $gradeComp1->id . '_B', 'grade_id' => $gradeComp1->id, 'subject_id' => $subComp->id, 'subject_name' => 'IT'],
                    ['col_key' => $gradeCyber1->id . '_A', 'grade_id' => $gradeCyber1->id, 'subject_id' => $subCyber->id, 'subject_name' => 'ICT'],
                ],
            ],
        ],
    ])->assertOk();

    $payload = $response->json();
    expect($payload['ok'])->toBeTrue();

    // Custom A, B, C, D columns created for gradeComp1 + 1 column for gradeCyber1
    $colKeys = collect($payload['schedule_data']['columns'])->pluck('col_key')->all();
    expect($colKeys)->toBe([
        $gradeComp1->id . '_A',
        $gradeComp1->id . '_B',
        $gradeComp1->id . '_C',
        $gradeComp1->id . '_D',
        $gradeCyber1->id . '_A',
    ]);

    // Find placements of the 3 synced columns: must share exact same day, exact same time, and 3 distinct labs
    $found = [];
    foreach ($payload['schedule_data']['rows'] as $row) {
        foreach ($syncCols as $ck) {
            if (!empty($row['cells'][$ck])) {
                $found[$ck] = [
                    'date' => $row['date'],
                    'time' => $row['cells'][$ck]['time'],
                    'lab' => $row['cells'][$ck]['lab'],
                    'is_synced' => $row['cells'][$ck]['is_synced'],
                ];
            }
        }
    }

    expect($found)->toHaveCount(3);
    expect(array_unique(array_column($found, 'date')))->toHaveCount(1);
    expect(array_unique(array_column($found, 'time')))->toHaveCount(1);
    expect(array_unique(array_column($found, 'lab')))->toHaveCount(3);
    expect($payload['stats']['lab_conflicts_count'])->toBe(0);
    expect($payload['stats']['same_slot_conflicts_count'])->toBe(0);
});

test('practical exam schedule model label and docx exports use practical Kurdish wording', function () {
    $schedule = new ExamSchedule([
        'institute_name' => 'پەیمانگەی ڕانیەی ناحکومی',
        'title' => 'خشتەی تاقیکردنەوەی پراکتیکی نیوەی وەرزی یەکەم ساڵی خوێندنی (٢٠٢٦ - ٢٠٢٧)',
        'start_date' => '2026-12-14',
        'end_date' => '2026-12-15',
        'config' => ['exam_type' => 'practical', 'shift' => 'evening'],
        'schedule_data' => [
            'exam_type' => 'practical',
            'columns' => [
                ['grade_id' => 1, 'class_name' => '1', 'stage_title' => 'قۆناغی یەکەم', 'department_label' => 'کۆمپیوتەر', 'bg_color' => '#FFFFFF', 'header_bg' => '#1E3A5F', 'header_text' => '#FFFFFF'],
            ],
            'header_groups' => [
                'has_sub_header' => false,
                'groups' => [
                    [
                        'title' => 'قۆناغی یەکەم',
                        'colspan' => 1,
                        'header_bg' => '#1E3A5F',
                        'header_text' => '#FFFFFF',
                        'columns' => [
                            ['department_label' => 'کۆمپیوتەر', 'header_bg' => '#1E3A5F', 'header_text' => '#FFFFFF'],
                        ],
                    ],
                ],
            ],
            'time_groups' => [
                ['id' => 'slot-0', 'time' => '٣:٠٠', 'bg_color' => '#FEF9C3', 'header_bg' => '#FDE047', 'header_text' => '#111827', 'grade_ids' => [1], 'label' => 'کاتژمێر ٣:٠٠'],
            ],
            'rows' => [
                [
                    'date' => '2026-12-14',
                    'day_name' => '٢ شەممە',
                    'formatted_date' => '١٤/١٢/٢٠٢٦',
                    'cells' => [
                        '1' => ['subjects' => [['name' => 'Web Lab', 'teacher_name' => 'م.محمد', 'practically' => true]]],
                    ],
                ],
            ],
            'notes' => ExamScheduleGeneratorService::defaultPracticalNotes(),
            'time_notes' => [],
        ],
    ]);

    expect($schedule->isPractical())->toBeTrue();
    expect($schedule->examTypeLabel())->toBe('پراکتیکی');

    $exporter = app(ExamWordExportService::class);
    $proctoringService = app(ProctoringScheduleGeneratorService::class);
    $teacherPages = $proctoringService->buildTeacherBookletLogs($schedule->schedule_data);
    $binary = $exporter->exportTeacherBookletLogDocx($schedule, $teacherPages);

    $tmp = tempnam(sys_get_temp_dir(), 'test_practical_docx_');
    file_put_contents($tmp, $binary);

    $zip = new ZipArchive();
    expect($zip->open($tmp))->toBeTrue();
    $docXml = $zip->getFromName('word/document.xml');
    expect($docXml)->toContain('پراکتیکی');
    expect($docXml)->not->toContain('تیۆری');
    $zip->close();
    @unlink($tmp);
});

test('practical schedule avoids putting the same teacher in two time slots on the same day unless unavoidable', function () {
    authenticateExamScheduleAdmin();

    $dept = Department::create([
        'name' => 'Computer Science',
        'slug' => 'comp-cross-slot-test',
        'is_active' => true,
    ]);

    $grade = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Stage 1',
        'class_description' => 'Stage 1 Computer',
        'department_id' => $dept->id,
    ]);
    createExamScheduleStudent($grade, $dept->id, 'Student 1');

    $teacher = createExamScheduleTeacher('Hastyar Ahmad', 'hastyar-cross@pcir.info');
    $sub1 = createExamScheduleSubject($teacher, $dept->id, 'Programming Lab', true);
    $sub2 = createExamScheduleSubject($teacher, $dept->id, 'Database Lab', true);
    $grade->subjects()->attach([$sub1->id, $sub2->id]);

    // Case 1: Enough days (4 days) -> teacher with 4 groups (2 batches per subject) should NEVER have both 3:00 and 4:30 on the same day
    $resEnoughDays = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-16',
        'selected_grade_ids' => [$grade->id],
        'practical_time_slots' => ['3:00', '4:30'],
        'practical_labs' => ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4'],
        'max_groups_per_teacher_slot' => 2,
        'avoid_teacher_other_time_slot' => true,
        'practical_grade_groups' => [
            (string) $grade->id => ['A', 'B', 'C', 'D'],
        ],
    ])->assertOk()->json();

    expect($resEnoughDays['ok'])->toBeTrue();
    expect($resEnoughDays['stats']['unplaced_count'])->toBe(0);
    expect($resEnoughDays['stats']['lab_conflicts_count'])->toBe(0);
    expect($resEnoughDays['stats']['same_slot_conflicts_count'])->toBe(0);
    expect($resEnoughDays['stats']['cross_slot_conflicts_count'])->toBe(0);

    // Case 2: Only 1 day for 1 subject with 4 groups (2 batches) -> soft constraint allows 3:00 & 4:30 rather than leaving exams unplaced
    $resTight = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-13',
        'selected_grade_ids' => [$grade->id],
        'excluded_subject_ids' => [$sub2->id],
        'practical_time_slots' => ['3:00', '4:30'],
        'practical_labs' => ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4'],
        'max_groups_per_teacher_slot' => 2,
        'avoid_teacher_other_time_slot' => true,
        'practical_grade_groups' => [
            (string) $grade->id => ['A', 'B', 'C', 'D'],
        ],
    ])->assertOk()->json();

    expect($resTight['ok'])->toBeTrue();
    expect($resTight['stats']['unplaced_count'])->toBe(0);
    expect($resTight['stats']['cross_slot_conflicts_count'])->toBe(1);
});

test('practical schedule honors exclusive labs and required subject labs while available', function () {
    authenticateExamScheduleAdmin();

    $dept = Department::create([
        'name' => 'Computer Science',
        'slug' => 'comp-lab-rules-test',
        'is_active' => true,
    ]);

    $grade = Grade::create([
        'class_numeric' => 2,
        'class_name' => 'Stage 2',
        'class_description' => 'Stage 2 Computer',
        'department_id' => $dept->id,
    ]);
    createExamScheduleStudent($grade, $dept->id, 'Student A');

    $t1 = createExamScheduleTeacher('Teacher One', 't1-labrule@pcir.info');
    $t2 = createExamScheduleTeacher('Teacher Two', 't2-labrule@pcir.info');
    $t3 = createExamScheduleTeacher('Teacher Three', 't3-labrule@pcir.info');

    $subNet = createExamScheduleSubject($t1, $dept->id, 'Networking', true);
    $subDb = createExamScheduleSubject($t2, $dept->id, 'Database', true);
    $subWeb = createExamScheduleSubject($t3, $dept->id, 'Web Design', true);
    $grade->subjects()->attach([$subNet->id, $subDb->id, $subWeb->id]);

    $payload = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-18',
        'selected_grade_ids' => [$grade->id],
        'practical_time_slots' => ['3:00', '4:30'],
        'practical_labs' => ['Lab 1', 'Lab 2', 'Lab 3', 'Cisco Hall 1', 'Cisco Hall 2'],
        'max_groups_per_teacher_slot' => 2,
        'practical_grade_groups' => [
            (string) $grade->id => ['A', 'B', 'C', 'D'],
        ],
        'practical_lab_rules' => [
            [
                'id' => 'rule-net',
                'scope' => 'all',
                'subject_name' => 'Networking',
                'labs' => ['Cisco Hall 1', 'Cisco Hall 2'],
                'exclusive_lab' => true,
                'prefer_assigned_labs' => true,
            ],
            [
                'id' => 'rule-db',
                'scope' => 'grade',
                'grade_id' => $grade->id,
                'subject_id' => $subDb->id,
                'subject_name' => 'Database',
                'labs' => ['Lab 2', 'Lab 3'],
                'exclusive_lab' => false,
                'prefer_assigned_labs' => true,
            ],
        ],
    ])->assertOk()->json();

    expect($payload['ok'])->toBeTrue();
    expect($payload['stats']['unplaced_count'])->toBe(0);
    expect($payload['stats']['lab_conflicts_count'])->toBe(0);

    $labsBySubject = ['Networking' => [], 'Database' => [], 'Web Design' => []];
    foreach ($payload['schedule_data']['rows'] as $row) {
        // Default pairwise grouping rule: (A, B) ALWAYS share same subject & same time; (C, D) ALWAYS share same subject & same time
        $cellA = $row['cells'][$grade->id . '_A'] ?? null;
        $cellB = $row['cells'][$grade->id . '_B'] ?? null;
        $cellC = $row['cells'][$grade->id . '_C'] ?? null;
        $cellD = $row['cells'][$grade->id . '_D'] ?? null;

        expect($cellA['subject_name'] ?? null)->toBe($cellB['subject_name'] ?? null);
        expect($cellA['time'] ?? null)->toBe($cellB['time'] ?? null);
        expect($cellC['subject_name'] ?? null)->toBe($cellD['subject_name'] ?? null);
        expect($cellC['time'] ?? null)->toBe($cellD['time'] ?? null);

        foreach ($row['cells'] as $cell) {
            if (!empty($cell['subject_name'])) {
                $labsBySubject[$cell['subject_name']][] = $cell['lab'];
            }
        }
    }

    // All 4 groups of Networking must be in Cisco Hall 1 or Cisco Hall 2
    foreach ($labsBySubject['Networking'] as $lab) {
        expect(['Cisco Hall 1', 'Cisco Hall 2'])->toContain($lab);
    }
    expect($labsBySubject['Networking'])->toHaveCount(4);

    // No other subject may ever be placed in exclusive Cisco Hall 1 or Cisco Hall 2
    expect($labsBySubject['Database'])->not->toContain('Cisco Hall 1');
    expect($labsBySubject['Database'])->not->toContain('Cisco Hall 2');
    expect($labsBySubject['Web Design'])->not->toContain('Cisco Hall 1');
    expect($labsBySubject['Web Design'])->not->toContain('Cisco Hall 2');

    // All 4 groups of Database must be in Lab 2 or Lab 3 since both are available across days
    foreach ($labsBySubject['Database'] as $lab) {
        expect(['Lab 2', 'Lab 3'])->toContain($lab);
    }
    expect($labsBySubject['Database'])->toHaveCount(4);
});

test('practical schedule places all synced or paired groups into a single assigned hall without falling back to another lab', function () {
    authenticateExamScheduleAdmin();

    $aiDept = Department::create([
        'name' => 'Artificial Intelligence',
        'slug' => 'ai-shared-hall-test',
        'is_active' => true,
    ]);
    $cyberDept = Department::create([
        'name' => 'Cyber Security',
        'slug' => 'cyber-shared-hall-test',
        'is_active' => true,
    ]);
    $compDept = Department::create([
        'name' => 'Computer Science',
        'slug' => 'comp-shared-hall-test',
        'is_active' => true,
    ]);

    $gradeAi = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Stage 1 AI',
        'class_description' => 'Stage 1 AI',
        'department_id' => $aiDept->id,
    ]);
    $gradeCyber = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Stage 1 Cyber',
        'class_description' => 'Stage 1 Cyber',
        'department_id' => $cyberDept->id,
    ]);
    $gradeComp = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Stage 1 Comp',
        'class_description' => 'Stage 1 Comp',
        'department_id' => $compDept->id,
    ]);

    createExamScheduleStudent($gradeAi, $aiDept->id, 'AI Student');
    createExamScheduleStudent($gradeCyber, $cyberDept->id, 'Cyber Student');
    createExamScheduleStudent($gradeComp, $compDept->id, 'Comp Student');

    $tKeywan = createExamScheduleTeacher('Keywan Abbas', 'keywan-hall@pcir.info');
    $tOther = createExamScheduleTeacher('Dana Ali', 'dana-hall@pcir.info');

    $subIctAi = createExamScheduleSubject($tKeywan, $aiDept->id, 'ICT', true);
    $subIctCyber = createExamScheduleSubject($tKeywan, $cyberDept->id, 'ICT', true);
    $subBasicIt = createExamScheduleSubject($tOther, $compDept->id, 'Basic Concepts of IT', true);
    $subWord = createExamScheduleSubject($tOther, $compDept->id, 'Word Processing', true);

    $gradeAi->subjects()->attach([$subIctAi->id]);
    $gradeCyber->subjects()->attach([$subIctCyber->id]);
    $gradeComp->subjects()->attach([$subBasicIt->id, $subWord->id]);

    $payload = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-18',
        'selected_grade_ids' => [$gradeComp->id, $gradeAi->id, $gradeCyber->id],
        'practical_time_slots' => ['3:00', '4:30'],
        'practical_labs' => ['Lab 1', 'Lab 2', 'Lab 3', 'Hall 1'],
        'max_groups_per_teacher_slot' => 2,
        'practical_grade_groups' => [
            (string) $gradeComp->id => ['A', 'B', 'C', 'D'],
            (string) $gradeAi->id => ['A'],
            (string) $gradeCyber->id => ['A'],
        ],
        'practical_sync_groups' => [
            [
                'id' => 'sync-ict',
                'label' => 'ICT',
                'same_time' => true,
                'items' => [
                    ['col_key' => $gradeAi->id . '_A', 'grade_id' => $gradeAi->id, 'subject_id' => $subIctAi->id, 'subject_name' => 'ICT'],
                    ['col_key' => $gradeCyber->id . '_A', 'grade_id' => $gradeCyber->id, 'subject_id' => $subIctCyber->id, 'subject_name' => 'ICT'],
                ],
            ],
        ],
        'practical_lab_rules' => [
            [
                'id' => 'rule-ict',
                'scope' => 'all',
                'subject_name' => 'ICT',
                'labs' => ['Hall 1'],
                'exclusive_lab' => true,
                'prefer_assigned_labs' => true,
            ],
            [
                'id' => 'rule-basic-it',
                'scope' => 'grade',
                'grade_id' => $gradeComp->id,
                'subject_id' => $subBasicIt->id,
                'subject_name' => 'Basic Concepts of IT',
                'labs' => ['Hall 1'],
                'exclusive_lab' => true,
                'prefer_assigned_labs' => true,
            ],
        ],
    ])->assertOk()->json();

    expect($payload['ok'])->toBeTrue();
    expect($payload['stats']['unplaced_count'])->toBe(0);
    expect($payload['stats']['lab_conflicts_count'])->toBe(0);

    $ictPlacements = [];
    $basicItPlacements = [];
    $wordLabs = [];

    foreach ($payload['schedule_data']['rows'] as $row) {
        foreach ($row['cells'] as $colKey => $cell) {
            if (empty($cell['subject_name'])) {
                continue;
            }
            if ($cell['subject_name'] === 'ICT') {
                $ictPlacements[$colKey] = ['date' => $row['date'], 'time' => $cell['time'], 'lab' => $cell['lab'], 'shared_lab' => $cell['shared_lab'] ?? false];
            } elseif ($cell['subject_name'] === 'Basic Concepts of IT') {
                $basicItPlacements[$colKey] = ['date' => $row['date'], 'time' => $cell['time'], 'lab' => $cell['lab'], 'shared_lab' => $cell['shared_lab'] ?? false];
            } elseif ($cell['subject_name'] === 'Word Processing') {
                $wordLabs[] = $cell['lab'];
            }
        }
    }

    // Both synced 1AI: ICT and 1Cyber: ICT must be on the same day, same time, and BOTH in Hall 1 (not Lab 1!)
    expect($ictPlacements)->toHaveCount(2);
    expect($ictPlacements[$gradeAi->id . '_A']['date'])->toBe($ictPlacements[$gradeCyber->id . '_A']['date']);
    expect($ictPlacements[$gradeAi->id . '_A']['time'])->toBe($ictPlacements[$gradeCyber->id . '_A']['time']);
    expect($ictPlacements[$gradeAi->id . '_A']['lab'])->toBe('Hall 1');
    expect($ictPlacements[$gradeCyber->id . '_A']['lab'])->toBe('Hall 1');
    expect($ictPlacements[$gradeAi->id . '_A']['shared_lab'])->toBeTrue();
    expect($ictPlacements[$gradeCyber->id . '_A']['shared_lab'])->toBeTrue();

    // All 4 groups (A, B, C, D) of Basic Concepts of IT must be in Hall 1, with (A, B) together and (C, D) together
    expect($basicItPlacements)->toHaveCount(4);
    foreach ($basicItPlacements as $p) {
        expect($p['lab'])->toBe('Hall 1');
        expect($p['shared_lab'])->toBeTrue();
    }
    expect($basicItPlacements[$gradeComp->id . '_A']['date'])->toBe($basicItPlacements[$gradeComp->id . '_B']['date']);
    expect($basicItPlacements[$gradeComp->id . '_A']['time'])->toBe($basicItPlacements[$gradeComp->id . '_B']['time']);
    expect($basicItPlacements[$gradeComp->id . '_C']['date'])->toBe($basicItPlacements[$gradeComp->id . '_D']['date']);
    expect($basicItPlacements[$gradeComp->id . '_C']['time'])->toBe($basicItPlacements[$gradeComp->id . '_D']['time']);

    // Word Processing must NEVER be placed in exclusive Hall 1
    expect($wordLabs)->toHaveCount(4);
    expect($wordLabs)->not->toContain('Hall 1');
});

test('practical schedule repairs tight multi-grade schedules with zero unplaced exams via relocation and conflict-directed restarts', function () {
    authenticateExamScheduleAdmin();

    $progDept = Department::create([
        'name' => 'Programming',
        'slug' => 'prog-tight-test',
        'is_active' => true,
    ]);
    $cyberDept = Department::create([
        'name' => 'Cyber Security',
        'slug' => 'cyber-tight-test',
        'is_active' => true,
    ]);

    $grade5Prog = Grade::create([
        'class_numeric' => 5,
        'class_name' => 'قۆناغی پێنجەم',
        'class_description' => 'Stage 5 Programming',
        'department_id' => $progDept->id,
    ]);
    $grade3Prog = Grade::create([
        'class_numeric' => 3,
        'class_name' => 'قۆناغی سێیەم',
        'class_description' => 'Stage 3 Programming',
        'department_id' => $progDept->id,
    ]);
    $grade1Cyber = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'قۆناغی یەکەم',
        'class_description' => 'Stage 1 Cyber',
        'department_id' => $cyberDept->id,
    ]);

    createExamScheduleStudent($grade5Prog, $progDept->id, 'Student P5');
    createExamScheduleStudent($grade3Prog, $progDept->id, 'Student P3');
    createExamScheduleStudent($grade1Cyber, $cyberDept->id, 'Student C1');

    $t1 = createExamScheduleTeacher('Teacher CSharp', 't-csharp@pcir.info');
    $t2 = createExamScheduleTeacher('Teacher Cyber', 't-cyber@pcir.info');
    $t3 = createExamScheduleTeacher('Teacher Shared', 't-shared@pcir.info');

    // Tight schedule: 3 days, 2 slots, 2 labs -> 12 total lab-slot capacities, 12 total exams to place!
    // Grade 3 has 4 groups (A,B,C,D) x 1 subject = 4 cells
    // Grade 5 has 2 groups (A,B) x 3 subjects = 6 cells (100% full across all 3 days)
    // Grade 1 Cyber has 1 group (A) x 2 subjects = 2 cells
    // Total = 12 cells into 12 lab-slots -> 100% capacity packing, requires relocation/reordering to avoid deadlocks!
    $sub3A = createExamScheduleSubject($t3, $progDept->id, 'Adobe', true);
    $grade3Prog->subjects()->attach([$sub3A->id]);

    $sub5CSharp = createExamScheduleSubject($t1, $progDept->id, 'C#', true);
    $sub5Cpp = createExamScheduleSubject($t2, $progDept->id, 'C++', true);
    $sub5Db = createExamScheduleSubject($t3, $progDept->id, 'Database', true);
    $grade5Prog->subjects()->attach([$sub5CSharp->id, $sub5Cpp->id, $sub5Db->id]);

    $subCyberOs = createExamScheduleSubject($t2, $cyberDept->id, 'Cybersecurity & OS Fundamentals', true);
    $subCyberPy = createExamScheduleSubject($t1, $cyberDept->id, 'Python', true);
    $grade1Cyber->subjects()->attach([$subCyberOs->id, $subCyberPy->id]);

    $payload = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-15', // 3 exam days
        'selected_grade_ids' => [$grade3Prog->id, $grade5Prog->id, $grade1Cyber->id],
        'practical_time_slots' => ['3:00', '4:30'],
        'practical_labs' => ['Lab 1', 'Lab 2', 'Lab 3'],
        'max_groups_per_teacher_slot' => 2,
        'avoid_teacher_other_time_slot' => true,
        'practical_grade_groups' => [
            (string) $grade3Prog->id => ['A', 'B', 'C', 'D'],
            (string) $grade5Prog->id => ['A', 'B'],
            (string) $grade1Cyber->id => ['A'],
        ],
    ])->assertOk()->json();

    expect($payload['ok'])->toBeTrue();
    expect($payload['stats']['unplaced_count'])->toBe(0);
    expect($payload['stats']['lab_conflicts_count'])->toBe(0);
    expect($payload['stats']['same_slot_conflicts_count'])->toBe(0);

    // Adjacent pairs (A,B) and (C,D) must NEVER be split across different days or times
    foreach ($payload['schedule_data']['rows'] as $row) {
        $c3A = $row['cells'][$grade3Prog->id . '_A'] ?? null;
        $c3B = $row['cells'][$grade3Prog->id . '_B'] ?? null;
        $c3C = $row['cells'][$grade3Prog->id . '_C'] ?? null;
        $c3D = $row['cells'][$grade3Prog->id . '_D'] ?? null;
        expect($c3A['subject_name'] ?? null)->toBe($c3B['subject_name'] ?? null);
        expect($c3A['time'] ?? null)->toBe($c3B['time'] ?? null);
        expect($c3C['subject_name'] ?? null)->toBe($c3D['subject_name'] ?? null);
        expect($c3C['time'] ?? null)->toBe($c3D['time'] ?? null);

        $c5A = $row['cells'][$grade5Prog->id . '_A'] ?? null;
        $c5B = $row['cells'][$grade5Prog->id . '_B'] ?? null;
        expect($c5A['subject_name'] ?? null)->toBe($c5B['subject_name'] ?? null);
        expect($c5A['time'] ?? null)->toBe($c5B['time'] ?? null);
    }
});

test('practical schedule reserves the last time slot strictly for overflow when 3 or more time slots are configured', function () {
    authenticateExamScheduleAdmin();

    $dept = Department::create([
        'name' => 'Computer Science',
        'slug' => 'comp-overflow-slot-test',
        'is_active' => true,
    ]);

    $grade1 = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'قۆناغی یەکەم',
        'class_description' => 'Stage 1 Overflow Test',
        'department_id' => $dept->id,
    ]);
    $grade2 = Grade::create([
        'class_numeric' => 2,
        'class_name' => 'قۆناغی دووەم',
        'class_description' => 'Stage 2 Overflow Test',
        'department_id' => $dept->id,
    ]);
    $grade3 = Grade::create([
        'class_numeric' => 3,
        'class_name' => 'قۆناغی سێیەم',
        'class_description' => 'Stage 3 Overflow Test',
        'department_id' => $dept->id,
    ]);

    createExamScheduleStudent($grade1, $dept->id, 'S1');
    createExamScheduleStudent($grade2, $dept->id, 'S2');
    createExamScheduleStudent($grade3, $dept->id, 'S3');

    $t1 = createExamScheduleTeacher('Teacher One', 't1-overflow@pcir.info');
    $t2 = createExamScheduleTeacher('Teacher Two', 't2-overflow@pcir.info');
    $t3 = createExamScheduleTeacher('Teacher Three', 't3-overflow@pcir.info');

    $sub1 = createExamScheduleSubject($t1, $dept->id, 'Word Processing', true);
    $sub2 = createExamScheduleSubject($t2, $dept->id, 'Spreadsheet (MS Excel)', true);
    $sub3 = createExamScheduleSubject($t3, $dept->id, 'Presentation (MS Power Point)', true);

    $grade1->subjects()->attach([$sub1->id]);
    $grade2->subjects()->attach([$sub2->id]);
    $grade3->subjects()->attach([$sub3->id]);

    // Case 1: 2 days x 2 earlier slots (3:00, 4:30) x 2 labs = 8 earlier lab-slots for 6 exam cells -> 0 cells should use 5:30
    $resFits = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-14', // 2 exam days
        'selected_grade_ids' => [$grade1->id, $grade2->id, $grade3->id],
        'practical_time_slots' => ['3:00', '4:30', '5:30'],
        'practical_labs' => ['Lab 1', 'Lab 2'],
        'max_groups_per_teacher_slot' => 2,
        'practical_grade_groups' => [
            (string) $grade1->id => ['A', 'B'],
            (string) $grade2->id => ['A', 'B'],
            (string) $grade3->id => ['A', 'B'],
        ],
    ])->assertOk()->json();

    expect($resFits['ok'])->toBeTrue();
    expect($resFits['stats']['unplaced_count'])->toBe(0);
    expect($resFits['stats']['lab_conflicts_count'])->toBe(0);

    $fitsByTime = ['3:00' => 0, '4:30' => 0, '5:30' => 0];
    foreach ($resFits['schedule_data']['rows'] as $row) {
        foreach ($row['cells'] as $cell) {
            if (!empty($cell['time'])) {
                $fitsByTime[$cell['time']] = ($fitsByTime[$cell['time']] ?? 0) + 1;
            }
        }
    }
    expect($fitsByTime['5:30'])->toBe(0);
    expect($fitsByTime['3:00'] + $fitsByTime['4:30'])->toBe(6);

    // Case 2: 1 day x 2 labs -> earlier slots (3:00, 4:30) hold at most 4 cells, so ONLY the 2 overflow cells spill into 5:30
    $resOverflow = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-13', // 1 exam day
        'selected_grade_ids' => [$grade1->id, $grade2->id, $grade3->id],
        'practical_time_slots' => ['3:00', '4:30', '5:30'],
        'practical_labs' => ['Lab 1', 'Lab 2'],
        'max_groups_per_teacher_slot' => 2,
        'practical_grade_groups' => [
            (string) $grade1->id => ['A', 'B'],
            (string) $grade2->id => ['A', 'B'],
            (string) $grade3->id => ['A', 'B'],
        ],
    ])->assertOk()->json();

    expect($resOverflow['ok'])->toBeTrue();
    expect($resOverflow['stats']['unplaced_count'])->toBe(0);
    expect($resOverflow['stats']['lab_conflicts_count'])->toBe(0);

    $overflowByTime = ['3:00' => 0, '4:30' => 0, '5:30' => 0];
    foreach ($resOverflow['schedule_data']['rows'] as $row) {
        foreach ($row['cells'] as $cell) {
            if (!empty($cell['time'])) {
                $overflowByTime[$cell['time']] = ($overflowByTime[$cell['time']] ?? 0) + 1;
            }
        }
    }
    expect($overflowByTime['3:00'])->toBe(2);
    expect($overflowByTime['4:30'])->toBe(2);
    expect($overflowByTime['5:30'])->toBe(2);
});

test('practical proctoring schedule uses exact practical labs, assigns fair conflict-free proctors, merges lab helpers, leaves hall helpers empty, and exports valid docx', function () {
    authenticateExamScheduleAdmin();

    $dept = Department::create([
        'name' => 'Computer Science',
        'slug' => 'comp-prac-proctor-test',
        'is_active' => true,
    ]);

    $grade1 = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'قۆناغی یەکەم',
        'class_description' => 'Stage 1 Practical Proctoring',
        'department_id' => $dept->id,
    ]);
    createExamScheduleStudent($grade1, $dept->id, 'Student PP1');

    // Create 6 active teachers (all with at least one subject so getActiveTeachers returns all 6)
    $t1 = createExamScheduleTeacher('ئەحمەد کەریم', 't1-pp@pcir.info');
    $t2 = createExamScheduleTeacher('سارا عەلی', 't2-pp@pcir.info');
    $t3 = createExamScheduleTeacher('کاروان حسێن', 't3-pp@pcir.info');
    $t4 = createExamScheduleTeacher('شێرزاد مەحموود', 't4-pp@pcir.info');
    $t5 = createExamScheduleTeacher('دانا عومەر', 't5-pp@pcir.info');
    $t6 = createExamScheduleTeacher('هێمن ڕەشید', 't6-pp@pcir.info');

    $subWord = createExamScheduleSubject($t1, $dept->id, 'Word Processing', true);
    $subIct = createExamScheduleSubject($t2, $dept->id, 'Basic Concepts of IT', true);
    $subExtra1 = createExamScheduleSubject($t3, $dept->id, 'Theory A', false);
    $subExtra2 = createExamScheduleSubject($t4, $dept->id, 'Theory B', false);
    $subExtra3 = createExamScheduleSubject($t5, $dept->id, 'Theory C', false);
    $subExtra4 = createExamScheduleSubject($t6, $dept->id, 'Theory D', false);
    $grade1->subjects()->attach([$subWord->id, $subIct->id, $subExtra1->id, $subExtra2->id, $subExtra3->id, $subExtra4->id]);

    // 1) Generate practical exam schedule with Lab 1, Lab 2 + shared Hall 1 for Basic Concepts of IT
    $genRes = $this->postJson(route('exam-schedule.generate'), [
        'exam_type' => 'practical',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-15',
        'selected_grade_ids' => [$grade1->id],
        'practical_time_slots' => ['3:00', '4:30'],
        'practical_labs' => ['Lab 1', 'Lab 2', 'Hall 1'],
        'max_groups_per_teacher_slot' => 2,
        'practical_grade_groups' => [
            (string) $grade1->id => ['A', 'B'],
        ],
        'practical_lab_rules' => [
            [
                'id' => 'rule-ict-hall',
                'scope' => 'all',
                'subject_name' => 'Basic Concepts of IT',
                'labs' => ['Hall 1'],
                'exclusive_lab' => true,
                'prefer_assigned_labs' => true,
            ],
        ],
    ])->assertOk()->json();

    expect($genRes['ok'])->toBeTrue();
    expect($genRes['schedule_data']['layout'])->toBe('practical_grid');

    // 2) Generate practical proctoring schedule from the practical_grid schedule_data
    // $t6 is excluded from proctoring -> forms the م.هاوکار (helper) pool
    $procRes = $this->postJson(route('exam-schedule.proctoring.generate'), [
        'schedule_data' => $genRes['schedule_data'],
        'add_honorific_prefix' => true,
        'avoid_committee' => true,
        'avoid_same_day_other_slot' => true,
        'allow_proctoring_other_slot_on_exam_day' => true,
        'committee_teacher_ids' => [$t5->id],
        'excluded_teacher_ids' => [$t6->id],
        'notes' => ['ئامادەبوونی مامۆستایانی چاودێر ١٥ خولەک پێش تاقیکردنەوە.'],
    ])->assertOk()->json();

    expect($procRes['ok'])->toBeTrue();
    $proctoring = $procRes['proctoring_data'];
    expect($proctoring['layout'])->toBe('practical_proctoring');
    expect($proctoring['rows'])->not->toBeEmpty();

    $colA = $grade1->id . '_A';
    $colB = $grade1->id . '_B';
    $foundWord = false;
    $foundHallIct = false;

    foreach ($proctoring['rows'] as $rowIdx => $row) {
        $origCells = $genRes['schedule_data']['rows'][$rowIdx]['cells'] ?? [];
        $ownersByTime = [];
        foreach ($origCells as $origCell) {
            if (!empty($origCell['time']) && !empty($origCell['teacher_id'])) {
                $ownersByTime[$origCell['time']][(int) $origCell['teacher_id']] = true;
            }
        }

        $proctorBySlot = [];
        $cellA = $row['cells'][$colA] ?? null;
        $cellB = $row['cells'][$colB] ?? null;

        if ($cellA && $cellB && ($cellA['subject_name'] ?? '') === 'Word Processing') {
            $foundWord = true;
            // Two separate labs (Lab 1 & Lab 2) -> two distinct proctors at the same time
            expect($cellA['lab'])->not->toBe($cellB['lab']);
            expect($cellA['proctor_id'])->not->toBeNull();
            expect($cellB['proctor_id'])->not->toBeNull();
            expect($cellA['proctor_id'])->not->toBe($cellB['proctor_id']);
            // Neither proctor may be the subject's own teacher ($t1) or the excluded helper ($t6)
            expect($cellA['proctor_id'])->not->toBe($t1->id);
            expect($cellB['proctor_id'])->not->toBe($t1->id);
            expect($cellA['proctor_id'])->not->toBe($t6->id);
            expect($cellB['proctor_id'])->not->toBe($t6->id);
            // Helper for lab exams MUST come from excluded-from-proctoring teachers ($t6),
            // shared across paired columns (so they merge!), NEVER the subject's own teacher ($t1)
            expect($cellA['helper_id'])->toBe($t6->id);
            expect($cellB['helper_id'])->toBe($t6->id);
            expect($cellA['helper_name'])->not->toBeEmpty();
            expect($cellA['helper_name'])->toBe($cellB['helper_name']);
        }

        if ($cellA && $cellB && ($cellA['subject_name'] ?? '') === 'Basic Concepts of IT') {
            $foundHallIct = true;
            // Shared Hall 1 -> BOTH columns share the EXACT same proctor
            expect($cellA['lab'])->toBe('Hall 1');
            expect($cellB['lab'])->toBe('Hall 1');
            expect($cellA['proctor_id'])->not->toBeNull();
            expect($cellA['proctor_id'])->toBe($cellB['proctor_id']);
            expect($cellA['proctor_id'])->not->toBe($t2->id);
            // Hall exams MUST have empty م.هاوکار (helper)
            expect($cellA['helper_id'])->toBeNull();
            expect($cellA['helper_name'])->toBe('');
            expect($cellB['helper_id'])->toBeNull();
            expect($cellB['helper_name'])->toBe('');
        }

        // Verify no teacher is assigned to 2 different labs at the exact same (day, time),
        // and NO teacher who has an exam in that time slot is ever assigned as proctor OR helper
        foreach ($row['cells'] as $c) {
            if (empty($c['time']) || empty($c['lab'])) {
                continue;
            }
            $slotOwners = $ownersByTime[$c['time']] ?? [];
            if (!empty($c['proctor_id'])) {
                expect(isset($slotOwners[(int) $c['proctor_id']]))->toBeFalse();
                $slotKey = $c['time'] . '|' . $c['proctor_id'];
                if (isset($proctorBySlot[$slotKey])) {
                    expect($proctorBySlot[$slotKey])->toBe($c['lab']);
                }
                $proctorBySlot[$slotKey] = $c['lab'];
            }
            if (!empty($c['helper_id'])) {
                expect(isset($slotOwners[(int) $c['helper_id']]))->toBeFalse();
            }
        }
    }

    expect($foundWord)->toBeTrue();
    expect($foundHallIct)->toBeTrue();

    // Committee member ($t5) should have 0 shifts when enough non-committee teachers exist
    $t5Summary = collect($proctoring['teacher_summary'])->firstWhere('id', $t5->id);
    expect($t5Summary['total_shifts'])->toBe(0);

    // 3) Export Practical Proctoring Word .docx and verify OOXML validity + labels + red چاودێری + gridSpan merge
    $scheduleDataWithProctoring = $genRes['schedule_data'];
    $scheduleDataWithProctoring['proctoring'] = $proctoring;

    $schedule = new ExamSchedule([
        'institute_name' => 'پەیمانگەی ڕانیەی ناحکومی',
        'title' => 'خشتەی تاقیکردنەوەی پراکتیکی وەرزی یەکەم ساڵی خوێندنی ( ٢٠٢٦ – ٢٠٢٧ )',
        'start_date' => '2026-12-13',
        'end_date' => '2026-12-15',
        'config' => ['exam_type' => 'practical', 'shift' => 'evening'],
        'schedule_data' => $scheduleDataWithProctoring,
    ]);

    $docxBinary = app(ExamWordExportService::class)->exportProctoringDocx($schedule);
    $tmp = tempnam(sys_get_temp_dir(), 'test_prac_proctoring_docx_');
    file_put_contents($tmp, $docxBinary);

    $zip = new ZipArchive();
    expect($zip->open($tmp))->toBeTrue();
    $docXml = $zip->getFromName('word/document.xml');
    $dom = new DOMDocument();
    expect($dom->loadXML($docXml))->toBeTrue();

    expect($docXml)->toContain('م.چاودێر');
    expect($docXml)->toContain('م.هاوکار');
    expect($docXml)->toContain('w:color w:val="DC2626"');
    expect($docXml)->toContain('چاودێری');
    expect($docXml)->toContain('w:gridSpan w:val="2"');
    expect($docXml)->toContain('NRT Reg');
    $zip->close();
    @unlink($tmp);
});




