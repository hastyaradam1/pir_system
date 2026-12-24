<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Grade;
use App\Models\Scopes\DepartmentScope;
use App\Models\Student;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ExamScheduleGeneratorService
{
    /**
     * Map English department names/slugs to clean Kurdish labels matching the institute's official schedule.
     */
    private const DEPARTMENT_KURDISH_MAP = [
        'computer' => 'کۆمپیوتەر',
        'ai' => 'ژیری دەستکرد',
        'artificial intelligence' => 'ژیری دەستکرد',
        'cyber-security' => 'سایبەر',
        'cyber security' => 'سایبەر',
        'cyber' => 'سایبەر',
        'accounting' => 'کارگێڕی و ژمێریاری',
        'management' => 'کارگێڕی و ژمێریاری',
    ];

    /**
     * Kurdish weekday names (Carbon dayOfWeek: 0=Sunday ... 6=Saturday).
     */
    private const KURDISH_DAYS = [
        0 => '١ شەممە',
        1 => '٢ شەممە',
        2 => '٣ شەممە',
        3 => '٤ شەممە',
        4 => '٥ شەممە',
        5 => 'هەینی',
        6 => 'شەممە',
    ];

    /**
     * Full Kurdish weekday names used in the official practical exam schedule.
     */
    private const PRACTICAL_KURDISH_DAYS = [
        0 => 'یەک شەممە',
        1 => 'دوو شەممە',
        2 => 'سێ شەممە',
        3 => 'چوار شەممە',
        4 => 'پێنج شەممە',
        5 => 'هەینی',
        6 => 'شەممە',
    ];

    /**
     * Stage pastel colors matching the official practical exam table (عەمەلی وەرزی یەکەم.docx).
     */
    private const PRACTICAL_STAGE_COLORS = [
        1 => '#DEEAF6',
        2 => '#E2EFD9',
        3 => '#FBE4D5',
        4 => '#D5DCE4',
        5 => '#D0CECE',
    ];

    /**
     * Load all active grades with their subjects, teachers, student groups, and department info.
     */
    public function getGradesWithSubjects(): Collection
    {
        $hasDepartments = Schema::hasTable('departments') && Schema::hasColumn('grades', 'department_id');

        $groupsByGrade = Student::withoutGlobalScope(DepartmentScope::class)
            ->select('class_id', 'group')
            ->whereNotNull('group')
            ->where('group', '!=', '')
            ->distinct()
            ->orderBy('group', 'asc')
            ->get()
            ->groupBy('class_id')
            ->map(fn ($rows) => $rows->pluck('group')->map(fn ($g) => trim((string) $g))->filter()->unique()->values()->all());

        $query = Grade::withoutGlobalScope(DepartmentScope::class)
            ->where('id', '!=', 10) // Exclude graduated students class
            ->whereHas('students', function ($studentQuery) {
                $studentQuery->withoutGlobalScope(DepartmentScope::class);
            })
            ->withCount([
                'students' => function ($studentQuery) {
                    $studentQuery->withoutGlobalScope(DepartmentScope::class);
                },
            ])
            ->with([
                'subjects' => function ($q) {
                    $q->withoutGlobalScope(DepartmentScope::class)
                        ->whereDoesntHave('teacher.user', function ($uq) {
                            $uq->withTrashed()
                                ->where(function ($wq) {
                                    $wq->whereRaw('LOWER(TRIM(name)) IN (?, ?)', ['teacher', 'pcir'])
                                        ->orWhereRaw("LOWER(TRIM(COALESCE(email, ''))) IN (?, ?)", ['teacher@pcir.info', 'pcir@pcir.info']);
                                });
                        })
                        ->with(['teacher.user:id,name'])
                        ->orderBy('sort', 'asc')
                        ->orderBy('id', 'asc');
                },
            ]);

        if ($hasDepartments) {
            $query->with('department:id,name,slug,description')
                ->orderBy('department_id', 'asc');
        }

        $grades = $query->orderBy('id', 'asc')->get();

        // Sort naturally by stage order (یەکەم, دووەم, سێیەم, چوارەم, پێنجەم), then department_id
        $grades = $grades->sortBy(function ($grade) {
            $stageRank = $this->detectStageRank($grade->class_name);
            $deptId = $grade->department_id ?? 1;
            return sprintf('%02d-%04d-%04d', $stageRank, $deptId, $grade->id);
        })->values();

        return $grades->map(function ($grade) use ($hasDepartments, $groupsByGrade) {
            $deptName = null;
            $deptKurdish = null;
            $deptShort = null;
            $shift = 'evening';

            if ($hasDepartments && $grade->department) {
                $deptName = $grade->department->name;
                $deptKurdish = $this->toKurdishDepartment($grade->department->name);
                $shift = $this->detectShift($grade->department->name, $grade->department->slug ?? '');
                $deptShort = $this->stripShiftSuffix($deptKurdish);
            }

            $stageTitle = $this->normalizeStageTitle($grade->class_name);
            $studentGroups = $groupsByGrade->get($grade->id, []);
            if (empty($studentGroups)) {
                $studentGroups = ['A'];
            }

            return [
                'id' => $grade->id,
                'class_name' => $grade->class_name,
                'stage_title' => $stageTitle,
                'stage_rank' => $this->detectStageRank($grade->class_name),
                'shift' => $shift,
                'department_id' => $hasDepartments ? $grade->department_id : null,
                'department_name' => $deptName,
                'department_kurdish' => $deptKurdish,
                'department_short' => $deptShort,
                'students_count' => (int) ($grade->students_count ?? 0),
                'groups' => $studentGroups,
                'subjects' => $grade->subjects->map(function ($subject) {
                    return [
                        'id' => $subject->id,
                        'name' => $subject->name,
                        'slug' => $subject->slug,
                        'teacher_id' => $subject->teacher_id,
                        'teacher_name' => $subject->teacher?->user?->name ?? 'نەدیاریکراو',
                        'practically' => (bool) $subject->practically,
                        'sort' => $subject->sort ?? 0,
                    ];
                })->values()->all(),
            ];
        });
    }

    /**
     * Build the list of exam days between start_date and end_date, skipping Fridays and custom holidays.
     */
    public function buildExamDays(string $startDate, string $endDate, array $excludedDates = [], bool $useKurdishDigits = true): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lt($start)) {
            return [];
        }

        $excludedSet = array_flip(array_map(fn ($d) => Carbon::parse($d)->format('Y-m-d'), $excludedDates));
        $period = CarbonPeriod::create($start, $end);
        $days = [];

        foreach ($period as $date) {
            // Always skip Friday (هەینی)
            if ($date->dayOfWeek === Carbon::FRIDAY) {
                continue;
            }

            $iso = $date->format('Y-m-d');
            if (isset($excludedSet[$iso])) {
                continue;
            }

            $formattedDate = $date->format('d/m/Y');
            $days[] = [
                'date' => $iso,
                'day_name' => self::KURDISH_DAYS[$date->dayOfWeek] ?? '',
                'formatted_date' => $useKurdishDigits ? $this->toKurdishDigits($formattedDate) : $formattedDate,
                'day_of_week' => $date->dayOfWeek,
            ];
        }

        return $days;
    }

    /**
     * Generate the automatic exam schedule.
     */
    public function generate(array $options): array
    {
        $examType = (($options['exam_type'] ?? 'theory') === 'practical') ? 'practical' : 'theory';
        if ($examType === 'practical') {
            return $this->generatePractical($options);
        }
        $isPractical = false;

        $startDate = $options['start_date'];
        $endDate = $options['end_date'];
        $excludedDates = $options['excluded_dates'] ?? [];
        $useKurdishDigits = (bool) ($options['use_kurdish_digits'] ?? true);
        $selectedGradeIds = array_map('intval', $options['selected_grade_ids'] ?? []);
        $excludedSubjectIds = array_map('intval', $options['excluded_subject_ids'] ?? []);
        $pairs = $options['pairs'] ?? []; // [['grade_id' => 1, 'subject_a_id' => 1, 'subject_b_id' => 2], ...]
        $syncSameTeacherSameSubject = array_key_exists('sync_same_teacher_same_subject', $options)
            ? (bool) $options['sync_same_teacher_same_subject']
            : !$isPractical;
        $syncStageOneCommon = array_key_exists('sync_stage_one_common', $options)
            ? (bool) $options['sync_stage_one_common']
            : !$isPractical;
        $syncSameTeacherAll = (bool) ($options['sync_same_teacher_all'] ?? false);
        $avoidTeacherOtherTimeSlot = (bool) ($options['avoid_teacher_other_time_slot'] ?? true);
        $avoidTeacherSameSlot = array_key_exists('avoid_teacher_same_slot', $options)
            ? (bool) $options['avoid_teacher_same_slot']
            : $isPractical;
        $maxLabsPerSlot = max(0, (int) ($options['max_labs_per_slot'] ?? 0));
        $subjectRules = $options['subject_rules'] ?? [];
        $shuffle = (bool) ($options['shuffle'] ?? false);

        $days = $this->buildExamDays($startDate, $endDate, $excludedDates, $useKurdishDigits);
        $numDays = count($days);

        if ($numDays === 0) {
            $daysWithoutExclusions = $this->buildExamDays($startDate, $endDate, [], $useKurdishDigits);
            $errorMessage = count($daysWithoutExclusions) > 0
                ? 'هەموو ڕۆژەکانی ئەم مەودایە وەک پشوو لابراون. تکایە لە تابی "بەروار و ناونیشان" ڕۆژەکان چالاک بکەرەوە (ڕۆژەکان خۆکارانە چالاکن، تەنها بۆ پشوو کلیکیان لەسەر بکە).'
                : 'هیچ ڕۆژێکی گونجاو لە نێوان ئەم بەروارانەدا نییە (تەنها ڕۆژی هەینی کەوتووەتە ئەم مەودایە یان بەرواری کۆتایی لە پێش دەستپێکە).';

            return [
                'ok' => false,
                'message' => $errorMessage,
                'warnings' => [],
                'schedule_data' => null,
            ];
        }

        $excludedSubjectSet = array_flip($excludedSubjectIds);
        $allGrades = $this->getGradesWithSubjects();
        if ($isPractical) {
            $allGrades = $allGrades->map(function (array $g) {
                $g['subjects'] = array_values(array_filter(
                    $g['subjects'] ?? [],
                    fn (array $sub) => !empty($sub['practically'])
                ));
                return $g;
            });
        }

        $selectedGrades = $allGrades
            ->filter(function (array $g) use ($selectedGradeIds, $isPractical, $excludedSubjectSet) {
                if (!empty($selectedGradeIds) && !in_array($g['id'], $selectedGradeIds, true)) {
                    return false;
                }
                $eligible = array_filter(
                    $g['subjects'] ?? [],
                    fn (array $sub) => !isset($excludedSubjectSet[$sub['id']])
                );
                if ($isPractical) {
                    return count($eligible) > 0;
                }
                return empty($selectedGradeIds) ? count($g['subjects']) > 0 : true;
            })
            ->values();

        if ($selectedGrades->isEmpty()) {
            return [
                'ok' => false,
                'message' => $isPractical
                    ? 'هیچ وانەیەکی پراکتیکی بۆ قۆناغە هەڵبژێردراوەکان نەدۆزرایەوە (تەنها وانە پراکتیکییەکان دەتوانن لە خشتەی پراکتیکیدا بن).'
                    : 'تکایە لانیکەم یەک قۆناغ هەڵبژێرە کە بابەتی تێدابێت.',
                'warnings' => [],
                'schedule_data' => null,
            ];
        }

        // Preserve user's grade order if provided
        if (!empty($selectedGradeIds)) {
            $orderMap = array_flip($selectedGradeIds);
            $selectedGrades = $selectedGrades->sortBy(fn ($g) => $orderMap[$g['id']] ?? 9999)->values();
        }

        // Build column metadata & grouped headers (matching 1.docx)
        $timeGroups = $options['time_groups'] ?? [];
        $columns = $this->buildColumns($selectedGrades, $timeGroups);
        $headerGroups = $this->buildHeaderGroups($columns);

        // Map each grade_id to its time slot identifier & display label
        $gradeTimeSlot = [];
        $timeSlotLabel = [];
        foreach ($timeGroups as $idx => $tg) {
            $slotKey = (string) ($tg['id'] ?? ('slot-' . $idx));
            $timeSlotLabel[$slotKey] = trim((string) ($tg['time'] ?? '')) ?: ('کات ' . ($idx + 1));
            foreach ($tg['grade_ids'] ?? [] as $gId) {
                $gradeTimeSlot[(int) $gId] = $slotKey;
            }
        }
        $getGradeSlot = fn (int $gId): string => $gradeTimeSlot[$gId] ?? 'default';

        // Step 1: Build Exam Units per grade (merging paired subjects)
        $units = []; // unit_id => [...]
        $gradeUnits = []; // grade_id => [unit_id, ...]
        $unitCounter = 0;

        foreach ($selectedGrades as $grade) {
            $gradeId = $grade['id'];
            $gradeUnits[$gradeId] = [];

            $subjectsById = [];
            foreach ($grade['subjects'] as $sub) {
                if ($isPractical && empty($sub['practically'])) {
                    continue;
                }
                if (isset($excludedSubjectSet[$sub['id']])) {
                    continue;
                }
                $subjectsById[$sub['id']] = $sub;
            }

            $usedInPair = [];

            // Apply pairs for this grade
            foreach ($pairs as $pair) {
                if ((int) ($pair['grade_id'] ?? 0) !== $gradeId) {
                    continue;
                }
                $aId = (int) ($pair['subject_a_id'] ?? 0);
                $bId = (int) ($pair['subject_b_id'] ?? 0);

                if ($aId === $bId || !isset($subjectsById[$aId]) || !isset($subjectsById[$bId])) {
                    continue;
                }
                if (isset($usedInPair[$aId]) || isset($usedInPair[$bId])) {
                    continue;
                }

                $usedInPair[$aId] = true;
                $usedInPair[$bId] = true;

                $unitId = $unitCounter++;
                $units[$unitId] = [
                    'id' => $unitId,
                    'grade_id' => $gradeId,
                    'stage_rank' => $grade['stage_rank'],
                    'subjects' => [$subjectsById[$aId], $subjectsById[$bId]],
                    'is_paired' => true,
                ];
                $gradeUnits[$gradeId][] = $unitId;
            }

            // Remaining single subjects
            foreach ($subjectsById as $subId => $sub) {
                if (isset($usedInPair[$subId])) {
                    continue;
                }
                $unitId = $unitCounter++;
                $units[$unitId] = [
                    'id' => $unitId,
                    'grade_id' => $gradeId,
                    'stage_rank' => $grade['stage_rank'],
                    'subjects' => [$sub],
                    'is_paired' => false,
                ];
                $gradeUnits[$gradeId][] = $unitId;
            }
        }

        // Calculate max units needed & prepare grade lookup for exact warnings
        $warnings = [];
        $maxUnitsNeeded = 0;
        $gradesById = [];
        foreach ($selectedGrades as $grade) {
            $gradesById[$grade['id']] = $grade;
            $count = count($gradeUnits[$grade['id']] ?? []);
            if ($count > $maxUnitsNeeded) {
                $maxUnitsNeeded = $count;
            }
        }

        // Step 2: Union-Find to create Same-Day Sync Groups
        $parent = [];
        $groupGrades = []; // root => [grade_id => true]
        foreach ($units as $uId => $unit) {
            $parent[$uId] = $uId;
            $groupGrades[$uId] = [$unit['grade_id'] => true];
        }

        $find = function (int $x) use (&$parent, &$find): int {
            if ($parent[$x] !== $x) {
                $parent[$x] = $find($parent[$x]);
            }
            return $parent[$x];
        };

        $tryUnion = function (int $a, int $b) use (&$parent, &$groupGrades, $find): bool {
            $ra = $find($a);
            $rb = $find($b);
            if ($ra === $rb) {
                return true;
            }
            // Never merge two groups that contain the SAME grade (a grade can't have 2 exam units on the same day)
            foreach ($groupGrades[$rb] as $gId => $_) {
                if (isset($groupGrades[$ra][$gId])) {
                    return false;
                }
            }
            $parent[$rb] = $ra;
            foreach ($groupGrades[$rb] as $gId => $_) {
                $groupGrades[$ra][$gId] = true;
            }
            unset($groupGrades[$rb]);
            return true;
        };

        $unitIds = array_keys($units);
        $totalUnits = count($unitIds);

        // Helper: check if two units can safely be synced on the same day under teacher-slot constraints
        $canSyncUnits = function (array $u1, array $u2) use ($avoidTeacherOtherTimeSlot, $avoidTeacherSameSlot, $getGradeSlot): bool {
            $sameSlot = $getGradeSlot($u1['grade_id']) === $getGradeSlot($u2['grade_id']);
            if ($avoidTeacherOtherTimeSlot && !$sameSlot) {
                return false;
            }
            if ($avoidTeacherSameSlot && $sameSlot && $this->unitsShareTeacher($u1, $u2)) {
                return false;
            }
            return true;
        };

        // Priority 1: Same teacher + same normalized subject across different grades (within same time slot)
        if ($syncSameTeacherSameSubject) {
            for ($i = 0; $i < $totalUnits; $i++) {
                for ($j = $i + 1; $j < $totalUnits; $j++) {
                    $u1 = $units[$unitIds[$i]];
                    $u2 = $units[$unitIds[$j]];
                    if ($u1['grade_id'] === $u2['grade_id'] || !$canSyncUnits($u1, $u2)) {
                        continue;
                    }
                    if ($this->unitsShareTeacherAndSubject($u1, $u2)) {
                        $tryUnion($u1['id'], $u2['id']);
                    }
                }
            }
        }

        // Priority 2: Common subjects across Stage 1 departments (e.g. Computer, AI, Cyber, Accounting)
        if ($syncStageOneCommon) {
            for ($i = 0; $i < $totalUnits; $i++) {
                for ($j = $i + 1; $j < $totalUnits; $j++) {
                    $u1 = $units[$unitIds[$i]];
                    $u2 = $units[$unitIds[$j]];
                    if ($u1['grade_id'] === $u2['grade_id'] || !$canSyncUnits($u1, $u2)) {
                        continue;
                    }
                    if ($u1['stage_rank'] === 1 && $u2['stage_rank'] === 1 && $this->unitsShareSubjectName($u1, $u2)) {
                        $tryUnion($u1['id'], $u2['id']);
                    }
                }
            }
        }

        // Priority 3 (Optional): Same teacher across different grades even for different subjects (same time slot)
        if ($syncSameTeacherAll) {
            for ($i = 0; $i < $totalUnits; $i++) {
                for ($j = $i + 1; $j < $totalUnits; $j++) {
                    $u1 = $units[$unitIds[$i]];
                    $u2 = $units[$unitIds[$j]];
                    if ($u1['grade_id'] === $u2['grade_id'] || !$canSyncUnits($u1, $u2)) {
                        continue;
                    }
                    if ($this->unitsShareTeacher($u1, $u2)) {
                        $tryUnion($u1['id'], $u2['id']);
                    }
                }
            }
        }

        // Collect final sync groups
        $groupsMap = [];
        foreach ($units as $uId => $unit) {
            $root = $find($uId);
            $groupsMap[$root][] = $unit;
        }

        $syncGroups = [];
        foreach ($groupsMap as $root => $groupUnits) {
            $gradeIdsInGroup = array_values(array_unique(array_map(fn ($u) => $u['grade_id'], $groupUnits)));
            $teacherIdsInGroup = [];
            foreach ($groupUnits as $u) {
                foreach ($u['subjects'] as $s) {
                    if (!empty($s['teacher_id'])) {
                        $teacherIdsInGroup[$s['teacher_id']] = true;
                    }
                }
            }
            $maxLoad = 0;
            foreach ($gradeIdsInGroup as $gId) {
                $maxLoad = max($maxLoad, count($gradeUnits[$gId] ?? []));
            }

            $hasRule = false;
            if (!empty($subjectRules)) {
                foreach ($groupUnits as $u) {
                    if ($this->unitMatchesAnySubjectRule($u, $subjectRules)) {
                        $hasRule = true;
                        break;
                    }
                }
            }

            $syncGroups[] = [
                'root' => $root,
                'units' => $groupUnits,
                'grade_ids' => $gradeIdsInGroup,
                'teacher_ids' => array_keys($teacherIdsInGroup),
                'span' => count($gradeIdsInGroup),
                'max_load' => $maxLoad,
                'has_rule' => $hasRule ? 1 : 0,
                'rand' => $shuffle ? random_int(1, 100000) : $root,
            ];
        }

        // Sort groups: groups with explicit day placement rules first, then largest multi-grade sync groups, then highest grade workload
        usort($syncGroups, function ($a, $b) {
            if ($b['has_rule'] !== $a['has_rule']) {
                return $b['has_rule'] <=> $a['has_rule'];
            }
            if ($b['span'] !== $a['span']) {
                return $b['span'] <=> $a['span'];
            }
            if ($b['max_load'] !== $a['max_load']) {
                return $b['max_load'] <=> $a['max_load'];
            }
            return $a['rand'] <=> $b['rand'];
        });

        // Step 3: Place Sync Groups onto Days
        $grid = []; // dayIndex => [grade_id => cell]
        for ($d = 0; $d < $numDays; $d++) {
            $grid[$d] = [];
        }

        $dayTotalExams = array_fill(0, $numDays, 0);
        $daySlotExamCount = array_fill(0, $numDays, []); // day => [slotKey => count]
        $dayTeachers = array_fill(0, $numDays, []);
        $dayTeacherSlots = array_fill(0, $numDays, []); // day => [teacher_id => [slotKey => count]]
        $unplacedUnits = [];
        $syncedGroupsCount = 0;

        $recordUnitOnDay = function (int $dayIdx, array $unit) use (&$dayTotalExams, &$daySlotExamCount, &$dayTeachers, &$dayTeacherSlots, $getGradeSlot): void {
            $dayTotalExams[$dayIdx]++;
            $slotKey = $getGradeSlot($unit['grade_id']);
            $daySlotExamCount[$dayIdx][$slotKey] = ($daySlotExamCount[$dayIdx][$slotKey] ?? 0) + 1;
            foreach ($unit['subjects'] as $sub) {
                if (!empty($sub['teacher_id'])) {
                    $tId = (int) $sub['teacher_id'];
                    $dayTeachers[$dayIdx][$tId] = true;
                    $dayTeacherSlots[$dayIdx][$tId][$slotKey] = ($dayTeacherSlots[$dayIdx][$tId][$slotKey] ?? 0) + 1;
                }
            }
        };

        foreach ($syncGroups as $group) {
            $bestDay = $this->findBestDayForGroup(
                $group,
                $grid,
                $numDays,
                $dayTotalExams,
                $daySlotExamCount,
                $dayTeachers,
                $dayTeacherSlots,
                $getGradeSlot,
                $avoidTeacherOtherTimeSlot,
                $avoidTeacherSameSlot,
                $maxLabsPerSlot,
                $subjectRules,
                $shuffle
            );

            if ($bestDay !== null) {
                if ($group['span'] > 1) {
                    $syncedGroupsCount++;
                }
                foreach ($group['units'] as $unit) {
                    $grid[$bestDay][$unit['grade_id']] = $this->formatCell($unit, $group['span'] > 1);
                    $recordUnitOnDay($bestDay, $unit);
                }
            } else {
                // Fallback: place individual units of this group on the best available day for their grade
                foreach ($group['units'] as $unit) {
                    $singleGroup = [
                        'units' => [$unit],
                        'grade_ids' => [$unit['grade_id']],
                        'teacher_ids' => array_values(array_unique(array_filter(array_map(fn ($s) => $s['teacher_id'] ?? null, $unit['subjects'])))),
                    ];
                    $bestSingleDay = $this->findBestDayForGroup(
                        $singleGroup,
                        $grid,
                        $numDays,
                        $dayTotalExams,
                        $daySlotExamCount,
                        $dayTeachers,
                        $dayTeacherSlots,
                        $getGradeSlot,
                        $avoidTeacherOtherTimeSlot,
                        $avoidTeacherSameSlot,
                        $maxLabsPerSlot,
                        $subjectRules,
                        $shuffle
                    );

                    if ($bestSingleDay !== null) {
                        $grid[$bestSingleDay][$unit['grade_id']] = $this->formatCell($unit, false);
                        $recordUnitOnDay($bestSingleDay, $unit);
                    } else {
                        $unplacedUnits[] = $unit;
                    }
                }
            }
        }

        // Step 4: Post-placement swap optimization to eliminate avoidable teacher-slot and lab-capacity conflicts
        if (($avoidTeacherOtherTimeSlot && count($timeGroups) > 1) || $avoidTeacherSameSlot || $maxLabsPerSlot > 0) {
            $grid = $this->optimizeTeacherSlotConflicts(
                $grid,
                $columns,
                $numDays,
                $getGradeSlot,
                $avoidTeacherOtherTimeSlot && count($timeGroups) > 1,
                $avoidTeacherSameSlot,
                $maxLabsPerSlot,
                $subjectRules
            );
        }

        $unplacedItems = [];
        if (!empty($unplacedUnits)) {
            foreach ($unplacedUnits as $u) {
                $gId = $u['grade_id'];
                $grade = $gradesById[$gId] ?? null;
                $dept = $grade['department_short'] ?? $grade['department_kurdish'] ?? '';
                $gradeLabel = $grade
                    ? ($dept ? "{$grade['stage_title']} - {$dept}" : $grade['stage_title'])
                    : "قۆناغی #{$gId}";

                $subjectNames = implode(' + ', array_map(fn ($s) => $s['name'], $u['subjects']));
                $gradeTotal = count($gradeUnits[$gId] ?? []);

                if ($gradeTotal > $numDays) {
                    $reason = "بەهۆی نەبوونی ڕۆژی پێویست ({$gradeTotal} تاقیکردنەوە هەیە بەڵام تەنها {$numDays} ڕۆژ بەردەستە)";
                } else {
                    $reason = 'بەهۆی پڕبوونی هەموو ڕۆژە بەردەستەکانی ئەم قۆناغە';
                }

                $prefix = count($u['subjects']) > 1 ? 'وانەکانی' : 'وانەی';
                $verb = count($u['subjects']) > 1 ? 'دانەنران' : 'دانەنرا';
                $warningText = "{$prefix} «{$subjectNames}» بۆ ({$gradeLabel}) لە خشتەکە {$verb} {$reason}.";

                $warnings[] = $warningText;
                $unplacedItems[] = [
                    'grade_id' => $gId,
                    'grade_label' => $gradeLabel,
                    'subject_names' => $subjectNames,
                    'reason' => $reason,
                    'message' => $warningText,
                ];
            }
        }

        // Step 5: Audit cross-time-slot, same-slot teacher, and lab-capacity conflicts
        $crossSlotConflicts = $this->auditCrossSlotConflicts($grid, $days, $columns, $getGradeSlot, $timeSlotLabel);
        if ($avoidTeacherOtherTimeSlot && !empty($crossSlotConflicts)) {
            $warnings[] = 'تێبینی عەدالەتی مامۆستایان: ' . count($crossSlotConflicts) . ' حاڵەتی ناچاری هەیە کە مامۆستایەک لە دوو کاتی جیاوازی هەمان ڕۆژدا تاقیکردنەوەی هەیە (بەهۆی زۆری وانەکان یان کەمی ڕۆژەکان).';
        }

        $sameSlotConflicts = $avoidTeacherSameSlot
            ? $this->auditSameSlotConflicts($grid, $days, $columns, $getGradeSlot, $timeSlotLabel)
            : [];
        if ($avoidTeacherSameSlot && !empty($sameSlotConflicts)) {
            $warnings[] = 'تێبینی پێکدادانی مامۆستای تاقیگە: ' . count($sameSlotConflicts) . ' حاڵەتی ناچاری هەیە کە هەمان مامۆستا لە هەمان کاتدا لە دوو قۆناغی جیاوازدا تاقیکردنەوەی پراکتیکی هەیە (بەهۆی کەمی ڕۆژەکان).';
        }

        $labOverflows = $maxLabsPerSlot > 0
            ? $this->auditLabCapacityOverflows($grid, $days, $columns, $getGradeSlot, $timeSlotLabel, $maxLabsPerSlot)
            : [];
        if ($maxLabsPerSlot > 0 && !empty($labOverflows)) {
            $warnings[] = 'تێبینی ژمارەی تاقیگەکان: ' . count($labOverflows) . " حاڵەت هەیە کە ژمارەی تاقیکردنەوە هاوکاتەکان لە سنووری ({$maxLabsPerSlot} تاقیگە) زیاترە.";
        }

        // Build final rows matching days
        $rows = [];
        foreach ($days as $dIdx => $dayInfo) {
            $cells = [];
            foreach ($columns as $col) {
                $gId = $col['grade_id'];
                $cells[(string) $gId] = $grid[$dIdx][$gId] ?? null;
            }
            $rows[] = [
                'date' => $dayInfo['date'],
                'day_name' => $dayInfo['day_name'],
                'formatted_date' => $dayInfo['formatted_date'],
                'cells' => $cells,
            ];
        }

        return [
            'ok' => true,
            'message' => empty($warnings)
                ? ($isPractical
                    ? 'خشتەی تاقیکردنەوەی پراکتیکی بە سەرکەوتوویی تەنها بۆ وانە پراکتیکییەکان و بێ هیچ پێکدادانێک دروستکرا.'
                    : 'خشتەی تاقیکردنەوەکان بە سەرکەوتوویی و بە عەدالەت و بێ هیچ پێکدادانێک دروستکرا.')
                : 'خشتەکە دروستکرا، بەڵام چەند تێبینییەک هەیە.',
            'warnings' => $warnings,
            'stats' => [
                'exam_type' => $examType,
                'total_days' => $numDays,
                'total_columns' => count($columns),
                'total_units' => count($units),
                'max_units_needed' => $maxUnitsNeeded,
                'synced_groups' => $syncedGroupsCount,
                'unplaced_count' => count($unplacedUnits),
                'unplaced_items' => $unplacedItems,
                'cross_slot_conflicts_count' => count($crossSlotConflicts),
                'cross_slot_conflicts' => $crossSlotConflicts,
                'same_slot_conflicts_count' => count($sameSlotConflicts),
                'same_slot_conflicts' => $sameSlotConflicts,
                'lab_overflow_count' => count($labOverflows),
                'lab_overflows' => $labOverflows,
            ],
            'schedule_data' => [
                'exam_type' => $examType,
                'columns' => $columns,
                'header_groups' => $headerGroups,
                'rows' => $rows,
                'notes' => $options['notes'] ?? ($isPractical ? self::defaultPracticalNotes() : self::defaultNotes()),
                'time_notes' => $options['time_notes'] ?? self::defaultTimeNotes(),
                'time_groups' => $timeGroups,
            ],
        ];
    }

    /**
     * Find the best day for a sync group, strongly avoiding teacher-slot conflicts and lab capacity overflows.
     */
    private function findBestDayForGroup(
        array $group,
        array $grid,
        int $numDays,
        array $dayTotalExams,
        array $daySlotExamCount,
        array $dayTeachers,
        array $dayTeacherSlots,
        callable $getGradeSlot,
        bool $avoidTeacherOtherTimeSlot,
        bool $avoidTeacherSameSlot,
        int $maxLabsPerSlot,
        array $subjectRules,
        bool $shuffle
    ): ?int {
        $bestDay = null;
        $bestScore = PHP_INT_MAX;

        $daysOrder = range(0, $numDays - 1);
        if ($shuffle) {
            shuffle($daysOrder);
        }

        // Precompute teacher => slots and slot => units count for this group
        $groupTeacherSlots = [];
        $groupSlotCounts = [];
        foreach ($group['units'] as $u) {
            $slotKey = $getGradeSlot($u['grade_id']);
            $groupSlotCounts[$slotKey] = ($groupSlotCounts[$slotKey] ?? 0) + 1;
            foreach ($u['subjects'] as $s) {
                if (!empty($s['teacher_id'])) {
                    $groupTeacherSlots[(int) $s['teacher_id']][$slotKey] = true;
                }
            }
        }

        foreach ($daysOrder as $d) {
            // Hard constraint: all grades in this group must be free on day $d
            $conflict = false;
            foreach ($group['grade_ids'] as $gId) {
                if (isset($grid[$d][$gId])) {
                    $conflict = true;
                    break;
                }
            }
            if ($conflict) {
                continue;
            }

            // Score: lower is better
            // 1. Prefer balanced days (fewer total exams currently on this day)
            $score = $dayTotalExams[$d] * 10;

            // 2. Slight preference to pack from earlier days (or add controlled randomness when regenerating)
            if ($shuffle) {
                $score += random_int(0, 18);
            } else {
                $score += $d * 2;
            }

            // 3. Explicit subject placement rules (avoid_start / prefer_start / prefer_end)
            if (!empty($subjectRules)) {
                foreach ($group['units'] as $u) {
                    $score += $this->evaluateUnitRulePenalty($u['grade_id'], $u['subjects'], $d, $numDays, $subjectRules);
                }
            }

            // 4. Lab capacity constraint (practical mode)
            if ($maxLabsPerSlot > 0) {
                foreach ($groupSlotCounts as $slotKey => $addCount) {
                    $projected = ($daySlotExamCount[$d][$slotKey] ?? 0) + $addCount;
                    if ($projected > $maxLabsPerSlot) {
                        $score += ($projected - $maxLabsPerSlot) * 8000;
                    }
                }
            }

            // 5. Teacher fairness, cross-time-slot & same-slot (lab) conflict avoidance
            foreach ($groupTeacherSlots as $tId => $slotsInGroup) {
                if (!empty($dayTeacherSlots[$d][$tId])) {
                    foreach ($dayTeacherSlots[$d][$tId] as $existingSlot => $_count) {
                        foreach ($slotsInGroup as $newSlot => $_true) {
                            if ($existingSlot !== $newSlot) {
                                // Huge penalty: same teacher in TWO DIFFERENT time slots on the SAME day
                                if ($avoidTeacherOtherTimeSlot) {
                                    $score += 10000;
                                }
                            } else {
                                // Same teacher in the SAME time slot on the SAME day (critical lab conflict in practical exams)
                                $score += $avoidTeacherSameSlot ? 10000 : 25;
                            }
                        }
                    }
                }

                // Fairness: spread teacher's exams so they don't pile up on consecutive days
                if ($d > 0 && isset($dayTeachers[$d - 1][$tId])) {
                    $score += 15;
                }
                if ($d < $numDays - 1 && isset($dayTeachers[$d + 1][$tId])) {
                    $score += 15;
                }
            }

            if ($score < $bestScore) {
                $bestScore = $score;
                $bestDay = $d;
            }
        }

        return $bestDay;
    }

    private function unitMatchesAnySubjectRule(array $unit, array $subjectRules): bool
    {
        foreach ($unit['subjects'] as $sub) {
            $subNorm = $this->normalizeSubjectKey($sub);
            foreach ($subjectRules as $rule) {
                if ($this->subjectMatchesRule($unit['grade_id'], $sub, $subNorm, $rule)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function subjectMatchesRule(int $gradeId, array $subject, string $subNorm, array $rule): bool
    {
        $scope = $rule['scope'] ?? 'all';
        if ($scope === 'grade') {
            if ((int) ($rule['grade_id'] ?? 0) !== $gradeId) {
                return false;
            }
            if (!empty($rule['subject_id']) && !empty($subject['id'])) {
                return (int) $rule['subject_id'] === (int) $subject['id'];
            }
        }

        $ruleNorm = $this->normalizeSubjectKey(['name' => $rule['subject_name'] ?? '']);
        return $ruleNorm !== '' && $subNorm === $ruleNorm;
    }

    private function evaluateUnitRulePenalty(int $gradeId, array $subjects, int $dayIndex, int $numDays, array $subjectRules): int
    {
        $penalty = 0;

        foreach ($subjects as $sub) {
            $subNorm = $this->normalizeSubjectKey($sub);
            foreach ($subjectRules as $rule) {
                if (!$this->subjectMatchesRule($gradeId, $sub, $subNorm, $rule)) {
                    continue;
                }

                $type = $rule['rule_type'] ?? 'avoid_start';
                $k = max(1, min($numDays, (int) ($rule['days_count'] ?? 2)));

                if ($type === 'avoid_start') {
                    if ($dayIndex < $k) {
                        $penalty += 50000 + (($k - $dayIndex) * 100);
                    }
                } elseif ($type === 'prefer_start') {
                    if ($dayIndex >= $k) {
                        $penalty += 50000 + (($dayIndex - $k + 1) * 100);
                    } else {
                        $penalty += $dayIndex * 5;
                    }
                } elseif ($type === 'prefer_end') {
                    $endStart = max(0, $numDays - $k);
                    if ($dayIndex < $endStart) {
                        $penalty += 50000 + (($endStart - $dayIndex) * 100);
                    } else {
                        // Prefer days closer to the end inside the target window
                        $penalty += (($numDays - 1 - $dayIndex) * 5) - ($dayIndex * 2);
                    }
                }
            }
        }

        return $penalty;
    }

    /**
     * Local search pass: swap non-synced cells within the same grade column across days
     * whenever it strictly reduces teacher-slot or lab-capacity conflicts without violating subject placement rules.
     */
    private function optimizeTeacherSlotConflicts(
        array $grid,
        array $columns,
        int $numDays,
        callable $getGradeSlot,
        bool $checkCrossSlot,
        bool $checkSameSlot,
        int $maxLabsPerSlot = 0,
        array $subjectRules = []
    ): array {
        $countDayConflicts = function (array $dayRow) use ($getGradeSlot, $checkCrossSlot, $checkSameSlot, $maxLabsPerSlot): int {
            $teacherSlots = [];
            $teacherSlotGrades = [];
            $slotExamCount = [];

            foreach ($dayRow as $gId => $cell) {
                if (!$cell || empty($cell['subjects'])) {
                    continue;
                }
                $slot = $getGradeSlot((int) $gId);
                $slotExamCount[$slot] = ($slotExamCount[$slot] ?? 0) + 1;

                foreach ($cell['subjects'] as $sub) {
                    if (!empty($sub['teacher_id'])) {
                        $tId = (int) $sub['teacher_id'];
                        $teacherSlots[$tId][$slot] = true;
                        $teacherSlotGrades[$tId][$slot][(int) $gId] = true;
                    }
                }
            }

            $conflicts = 0;
            if ($checkCrossSlot) {
                foreach ($teacherSlots as $slots) {
                    if (count($slots) > 1) {
                        $conflicts += (count($slots) - 1) * 10;
                    }
                }
            }
            if ($checkSameSlot) {
                foreach ($teacherSlotGrades as $slots) {
                    foreach ($slots as $grades) {
                        if (count($grades) > 1) {
                            $conflicts += (count($grades) - 1) * 10;
                        }
                    }
                }
            }
            if ($maxLabsPerSlot > 0) {
                foreach ($slotExamCount as $cnt) {
                    if ($cnt > $maxLabsPerSlot) {
                        $conflicts += ($cnt - $maxLabsPerSlot) * 8;
                    }
                }
            }

            return $conflicts;
        };

        $cellRulePenalty = function (int $gradeId, ?array $cell, int $dayIndex) use ($numDays, $subjectRules): int {
            if (empty($subjectRules) || !$cell || empty($cell['subjects'])) {
                return 0;
            }
            return $this->evaluateUnitRulePenalty($gradeId, $cell['subjects'], $dayIndex, $numDays, $subjectRules);
        };

        $improved = true;
        $passes = 0;

        while ($improved && $passes < 15) {
            $improved = false;
            $passes++;

            for ($d1 = 0; $d1 < $numDays; $d1++) {
                $c1 = $countDayConflicts($grid[$d1]);
                if ($c1 === 0) {
                    continue;
                }

                foreach ($columns as $col) {
                    $gId = $col['grade_id'];
                    $cell1 = $grid[$d1][$gId] ?? null;
                    // Only swap non-synced single-grade cells so we never break intentional multi-grade sync groups
                    if ($cell1 && !empty($cell1['is_synced'])) {
                        continue;
                    }

                    for ($d2 = 0; $d2 < $numDays; $d2++) {
                        if ($d1 === $d2) {
                            continue;
                        }
                        $cell2 = $grid[$d2][$gId] ?? null;
                        if ($cell2 && !empty($cell2['is_synced'])) {
                            continue;
                        }

                        // Respect explicit subject placement rules
                        $ruleBefore = $cellRulePenalty($gId, $cell1, $d1) + $cellRulePenalty($gId, $cell2, $d2);
                        $ruleAfter = $cellRulePenalty($gId, $cell2, $d1) + $cellRulePenalty($gId, $cell1, $d2);
                        if ($ruleAfter > $ruleBefore) {
                            continue;
                        }

                        $before = $c1 + $countDayConflicts($grid[$d2]);

                        // Try swapping
                        $grid[$d1][$gId] = $cell2;
                        $grid[$d2][$gId] = $cell1;

                        $after = $countDayConflicts($grid[$d1]) + $countDayConflicts($grid[$d2]);

                        if ($after < $before) {
                            $c1 = $countDayConflicts($grid[$d1]);
                            $improved = true;
                            if ($c1 === 0) {
                                break 2;
                            }
                        } else {
                            // Revert
                            $grid[$d1][$gId] = $cell1;
                            $grid[$d2][$gId] = $cell2;
                        }
                    }
                }
            }
        }

        return $grid;
    }

    /**
     * Audit the final grid for any teacher who has exams in 2+ different time slots on the same day.
     */
    private function auditCrossSlotConflicts(
        array $grid,
        array $days,
        array $columns,
        callable $getGradeSlot,
        array $timeSlotLabel
    ): array {
        $conflicts = [];

        foreach ($days as $dIdx => $dayInfo) {
            $teacherSlots = []; // teacher_id => ['name' => ..., 'slots' => [slotKey => [subjectNames...]]]

            foreach ($columns as $col) {
                $gId = $col['grade_id'];
                $cell = $grid[$dIdx][$gId] ?? null;
                if (!$cell || empty($cell['subjects'])) {
                    continue;
                }
                $slotKey = $getGradeSlot($gId);
                foreach ($cell['subjects'] as $sub) {
                    if (empty($sub['teacher_id'])) {
                        continue;
                    }
                    $tId = (int) $sub['teacher_id'];
                    if (!isset($teacherSlots[$tId])) {
                        $teacherSlots[$tId] = [
                            'teacher_id' => $tId,
                            'teacher_name' => $sub['teacher_name'] ?? 'نەدیاریکراو',
                            'slots' => [],
                        ];
                    }
                    $teacherSlots[$tId]['slots'][$slotKey][] = $sub['name'];
                }
            }

            foreach ($teacherSlots as $info) {
                if (count($info['slots']) > 1) {
                    $slotDescriptions = [];
                    foreach ($info['slots'] as $sKey => $subNames) {
                        $label = $timeSlotLabel[$sKey] ?? $sKey;
                        $slotDescriptions[] = $label . ' (' . implode('، ', array_unique($subNames)) . ')';
                    }
                    $conflicts[] = [
                        'date' => $dayInfo['date'],
                        'day_name' => $dayInfo['day_name'],
                        'formatted_date' => $dayInfo['formatted_date'],
                        'teacher_id' => $info['teacher_id'],
                        'teacher_name' => $info['teacher_name'],
                        'details' => implode('  |  ', $slotDescriptions),
                    ];
                }
            }
        }

        return $conflicts;
    }

    /**
     * Audit the final grid for any teacher who has exams in 2+ different grades in the SAME time slot on the same day.
     */
    private function auditSameSlotConflicts(
        array $grid,
        array $days,
        array $columns,
        callable $getGradeSlot,
        array $timeSlotLabel
    ): array {
        $conflicts = [];
        $colByGrade = [];
        foreach ($columns as $col) {
            $colByGrade[(int) $col['grade_id']] = $col;
        }

        foreach ($days as $dIdx => $dayInfo) {
            $teacherSlotItems = []; // teacher_id => [slotKey => ['name' => ..., 'entries' => [...]]]

            foreach ($columns as $col) {
                $gId = (int) $col['grade_id'];
                $cell = $grid[$dIdx][$gId] ?? null;
                if (!$cell || empty($cell['subjects'])) {
                    continue;
                }
                $slotKey = $getGradeSlot($gId);
                $gradeLabel = !empty($col['department_label'])
                    ? "{$col['stage_title']} - {$col['department_label']}"
                    : ($col['stage_title'] ?? "قۆناغی #{$gId}");

                foreach ($cell['subjects'] as $sub) {
                    if (empty($sub['teacher_id'])) {
                        continue;
                    }
                    $tId = (int) $sub['teacher_id'];
                    $teacherSlotItems[$tId][$slotKey]['teacher_id'] = $tId;
                    $teacherSlotItems[$tId][$slotKey]['teacher_name'] = $sub['teacher_name'] ?? 'نەدیاریکراو';
                    $teacherSlotItems[$tId][$slotKey]['grades'][$gId][] = $sub['name'];
                    $teacherSlotItems[$tId][$slotKey]['labels'][$gId] = $gradeLabel;
                }
            }

            foreach ($teacherSlotItems as $slots) {
                foreach ($slots as $slotKey => $info) {
                    if (count($info['grades'] ?? []) > 1) {
                        $parts = [];
                        foreach ($info['grades'] as $gId => $subNames) {
                            $gLabel = $info['labels'][$gId] ?? "قۆناغی #{$gId}";
                            $parts[] = $gLabel . ' (' . implode('، ', array_unique($subNames)) . ')';
                        }
                        $slotTime = $timeSlotLabel[$slotKey] ?? $slotKey;
                        $conflicts[] = [
                            'date' => $dayInfo['date'],
                            'day_name' => $dayInfo['day_name'],
                            'formatted_date' => $dayInfo['formatted_date'],
                            'slot_key' => $slotKey,
                            'slot_time' => $slotTime,
                            'teacher_id' => $info['teacher_id'],
                            'teacher_name' => $info['teacher_name'],
                            'details' => "کاتژمێر {$slotTime}: " . implode('  |  ', $parts),
                        ];
                    }
                }
            }
        }

        return $conflicts;
    }

    /**
     * Audit the final grid for any day+slot exceeding the configured lab capacity limit.
     */
    private function auditLabCapacityOverflows(
        array $grid,
        array $days,
        array $columns,
        callable $getGradeSlot,
        array $timeSlotLabel,
        int $maxLabsPerSlot
    ): array {
        $overflows = [];

        foreach ($days as $dIdx => $dayInfo) {
            $slotCount = [];
            foreach ($columns as $col) {
                $gId = (int) $col['grade_id'];
                $cell = $grid[$dIdx][$gId] ?? null;
                if (!$cell || empty($cell['subjects'])) {
                    continue;
                }
                $slotKey = $getGradeSlot($gId);
                $slotCount[$slotKey] = ($slotCount[$slotKey] ?? 0) + 1;
            }

            foreach ($slotCount as $slotKey => $cnt) {
                if ($cnt > $maxLabsPerSlot) {
                    $slotTime = $timeSlotLabel[$slotKey] ?? $slotKey;
                    $overflows[] = [
                        'date' => $dayInfo['date'],
                        'day_name' => $dayInfo['day_name'],
                        'formatted_date' => $dayInfo['formatted_date'],
                        'slot_key' => $slotKey,
                        'slot_time' => $slotTime,
                        'count' => $cnt,
                        'limit' => $maxLabsPerSlot,
                    ];
                }
            }
        }

        return $overflows;
    }

    private function formatCell(array $unit, bool $isSynced): array
    {
        return [
            'is_paired' => $unit['is_paired'],
            'is_synced' => $isSynced,
            'subjects' => array_map(fn ($s) => [
                'id' => $s['id'],
                'name' => $s['name'],
                'teacher_id' => $s['teacher_id'],
                'teacher_name' => $s['teacher_name'],
                'practically' => (bool) ($s['practically'] ?? false),
            ], $unit['subjects']),
        ];
    }

    private function buildColumns(Collection $selectedGrades, array $timeGroups = []): array
    {
        $gradeTimeMap = [];
        foreach ($timeGroups as $group) {
            foreach ($group['grade_ids'] ?? [] as $gId) {
                $gradeTimeMap[(int) $gId] = [
                    'time' => $group['time'] ?? '',
                    'bg_color' => $group['bg_color'] ?? null,
                    'header_bg' => $group['header_bg'] ?? null,
                    'header_text' => $group['header_text'] ?? null,
                ];
            }
        }

        return $selectedGrades->map(function ($grade) use ($gradeTimeMap) {
            $tg = $gradeTimeMap[(int) $grade['id']] ?? null;

            return [
                'grade_id' => $grade['id'],
                'class_name' => $grade['class_name'],
                'stage_title' => $grade['stage_title'],
                'department_id' => $grade['department_id'],
                'department_label' => $grade['department_short'] ?? $grade['department_kurdish'] ?? $grade['department_name'] ?? '',
                'exam_time' => $tg['time'] ?? null,
                'bg_color' => $tg['bg_color'] ?? null,
                'header_bg' => $tg['header_bg'] ?? null,
                'header_text' => $tg['header_text'] ?? null,
            ];
        })->values()->all();
    }

    /**
     * Group consecutive columns sharing the same stage_title (e.g. قۆناغی یەکەم with 4 departments -> colspan=4).
     */
    private function buildHeaderGroups(array $columns): array
    {
        $groups = [];
        $hasMultiColGroup = false;

        foreach ($columns as $col) {
            $count = count($groups);
            if (
                $count > 0
                && $groups[$count - 1]['title'] === $col['stage_title']
                && !empty($col['department_label'])
            ) {
                $groups[$count - 1]['columns'][] = $col;
                $groups[$count - 1]['colspan'] = count($groups[$count - 1]['columns']);
                $hasMultiColGroup = true;
            } else {
                $groups[] = [
                    'title' => $col['stage_title'],
                    'colspan' => 1,
                    'columns' => [$col],
                    'header_bg' => $col['header_bg'] ?? null,
                    'header_text' => $col['header_text'] ?? null,
                ];
            }
        }

        // For multi-column groups, only keep group-level header color if all sub-columns share the same color
        foreach ($groups as &$g) {
            if ($g['colspan'] > 1) {
                $bgs = array_values(array_unique(array_map(fn ($c) => $c['header_bg'] ?? '', $g['columns'])));
                if (count($bgs) === 1 && $bgs[0] !== '') {
                    $g['header_bg'] = $g['columns'][0]['header_bg'];
                    $g['header_text'] = $g['columns'][0]['header_text'];
                } else {
                    $g['header_bg'] = null;
                    $g['header_text'] = null;
                }
            }
        }
        unset($g);

        return [
            'has_sub_header' => $hasMultiColGroup,
            'groups' => $groups,
        ];
    }

    private function unitsShareTeacherAndSubject(array $u1, array $u2): bool
    {
        foreach ($u1['subjects'] as $s1) {
            foreach ($u2['subjects'] as $s2) {
                if (
                    !empty($s1['teacher_id'])
                    && (int) $s1['teacher_id'] === (int) $s2['teacher_id']
                    && $this->normalizeSubjectKey($s1) === $this->normalizeSubjectKey($s2)
                ) {
                    return true;
                }
            }
        }
        return false;
    }

    private function unitsShareSubjectName(array $u1, array $u2): bool
    {
        foreach ($u1['subjects'] as $s1) {
            foreach ($u2['subjects'] as $s2) {
                if ($this->normalizeSubjectKey($s1) === $this->normalizeSubjectKey($s2)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function unitsShareTeacher(array $u1, array $u2): bool
    {
        foreach ($u1['subjects'] as $s1) {
            foreach ($u2['subjects'] as $s2) {
                if (!empty($s1['teacher_id']) && (int) $s1['teacher_id'] === (int) $s2['teacher_id']) {
                    return true;
                }
            }
        }
        return false;
    }

    private function normalizeSubjectKey(array $subject): string
    {
        $name = mb_strtolower(trim($subject['name'] ?? ''));
        // Normalize common Kurdish/Arabic spelling variations
        $name = str_replace(['ي', 'ك', 'ە', 'ة', '  '], ['ی', 'ک', 'ه', 'ه', ' '], $name);
        return $name;
    }

    private function normalizeStageTitle(string $className): string
    {
        $trimmed = trim($className);
        if (str_starts_with($trimmed, 'قۆناغی')) {
            return $trimmed;
        }
        return 'قۆناغی ' . $trimmed;
    }

    private function detectStageRank(string $className): int
    {
        if (str_contains($className, 'یەکەم') || str_contains($className, '1')) {
            return 1;
        }
        if (str_contains($className, 'دووەم') || str_contains($className, '2')) {
            return 2;
        }
        if (str_contains($className, 'سێیەم') || str_contains($className, 'سێەم') || str_contains($className, '3')) {
            return 3;
        }
        if (str_contains($className, 'چوارەم') || str_contains($className, '4')) {
            return 4;
        }
        if (str_contains($className, 'پێنجەم') || str_contains($className, '5')) {
            return 5;
        }
        return 9;
    }

    private function toKurdishDepartment(string $value): string
    {
        $key = mb_strtolower(trim($value));
        return self::DEPARTMENT_KURDISH_MAP[$key] ?? $value;
    }

    private function detectShift(string $name, string $slug = ''): string
    {
        $nameLower = mb_strtolower($name);
        $slugLower = mb_strtolower($slug);

        if (str_contains($nameLower, 'بەیانی') || str_contains($slugLower, 'byany') || str_ends_with($slugLower, '-am')) {
            return 'morning';
        }

        if (str_contains($nameLower, 'ئێوارە') || str_contains($slugLower, 'yoar') || str_ends_with($slugLower, '-pm')) {
            return 'evening';
        }

        return 'evening';
    }

    private function stripShiftSuffix(string $name): string
    {
        $cleaned = preg_replace('/\s*[-–—]\s*(بەیانی|ئێوارە)\s*$/u', '', trim($name));
        return trim($cleaned ?: $name);
    }

    public function toKurdishDigits(string $text): string
    {
        $western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $kurdish = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        return str_replace($western, $kurdish, $text);
    }

    public static function defaultNotes(): array
    {
        return [
            'تێبینی: پێویستە خوێندکار ( ٢٠ ) خوولەک پێش دەستپێکی تاقیکردنەوەکان ئامادەبێت.',
            'پێویستە خوێندکار پێش دەستپێکی تاقیکردنەوە و دوای تەواوبوونی لە تاقیکردنەوە، ( فەیس ئایدی ) کردبێت.',
            'لەدوای تەنها ( ٣٠ ) خوولەک خوێندکار دەتوانێ داوای چوونەدەرەوە بکات لە هۆڵی تاقیکردنەوەکان.',
        ];
    }

    public static function defaultPracticalNotes(): array
    {
        return [
            '1- پێویستە خوێندکار لە کاتی دیاریکراوی بەپێی خشتەی تاقیکردنەوەکان ئامادەبێت.',
            '2- پێویستە خوێندکار لە هەمان گروپی خۆیدا تاقیکردنەوە ئەنجام بدات.',
            '3- هێنانی مۆبایل و گشت ئامێرە زیرەکەکان بۆ ناو تاقیگەکان قەدەغەیە.',
        ];
    }

    public static function defaultPracticalTimeSlots(string $shift = 'evening'): array
    {
        return $shift === 'morning'
            ? ['9:00', '10:30']
            : ['3:00', '4:30'];
    }

    public static function defaultPracticalLabs(): array
    {
        return ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4', 'Lab 5', 'Lab 6'];
    }

    /**
     * Generate the official Practical Exam Schedule (group columns, 3 sub-rows per day: Subject / Time / Lab).
     */
    public function generatePractical(array $options): array
    {
        $startDate = $options['start_date'];
        $endDate = $options['end_date'];
        $excludedDates = $options['excluded_dates'] ?? [];
        $useKurdishDigits = (bool) ($options['use_kurdish_digits'] ?? true);
        $selectedGradeIds = array_map('intval', $options['selected_grade_ids'] ?? []);
        $excludedSubjectIds = array_map('intval', $options['excluded_subject_ids'] ?? []);
        $subjectRules = $options['subject_rules'] ?? [];
        $shuffle = (bool) ($options['shuffle'] ?? false);
        $avoidTeacherOtherTimeSlot = (bool) ($options['avoid_teacher_other_time_slot'] ?? true);
        $maxGroupsPerTeacherSlot = max(1, min(6, (int) ($options['max_groups_per_teacher_slot'] ?? 2)));

        $rawTimeSlots = array_values(array_filter(
            array_map(fn ($t) => trim((string) $t), $options['practical_time_slots'] ?? []),
            fn ($t) => $t !== ''
        ));
        $timeSlots = !empty($rawTimeSlots) ? $rawTimeSlots : self::defaultPracticalTimeSlots('evening');

        $rawLabs = array_values(array_filter(
            array_map(fn ($l) => trim((string) $l), $options['practical_labs'] ?? []),
            fn ($l) => $l !== ''
        ));
        $labs = !empty($rawLabs) ? $rawLabs : self::defaultPracticalLabs();

        // Optional override for max labs per slot (enforced as per-slot capacity cap so dedicated labs are never dropped)
        $maxLabsOverride = max(0, (int) ($options['max_labs_per_slot'] ?? 0));

        // Parse Subject <-> Lab rules (exclusive labs & preferred/required labs per subject)
        $labIndexByNorm = [];
        foreach ($labs as $lIdx => $labName) {
            $labIndexByNorm[mb_strtolower(trim($labName))] = $lIdx;
        }

        $rawLabRules = is_array($options['practical_lab_rules'] ?? null) ? $options['practical_lab_rules'] : [];
        $practicalLabRules = [];
        $exclusiveLabRulesByIdx = []; // labIdx => [rule, ...]
        foreach ($rawLabRules as $rIdx => $rawRule) {
            if (!is_array($rawRule)) {
                continue;
            }
            $subName = trim((string) ($rawRule['subject_name'] ?? ''));
            $ruleLabNames = array_values(array_filter(
                array_map(fn ($l) => trim((string) $l), is_array($rawRule['labs'] ?? null) ? $rawRule['labs'] : []),
                fn ($l) => $l !== ''
            ));
            if ($subName === '' || empty($ruleLabNames)) {
                continue;
            }
            $resolvedLabIndices = [];
            foreach ($ruleLabNames as $ln) {
                $normLn = mb_strtolower($ln);
                if (isset($labIndexByNorm[$normLn])) {
                    $resolvedLabIndices[] = $labIndexByNorm[$normLn];
                }
            }
            $resolvedLabIndices = array_values(array_unique($resolvedLabIndices));
            if (empty($resolvedLabIndices)) {
                continue;
            }
            $scope = ($rawRule['scope'] ?? 'all') === 'grade' ? 'grade' : 'all';
            $cleanRule = [
                'id' => (string) ($rawRule['id'] ?? ('plabrule-' . $rIdx)),
                'scope' => $scope,
                'grade_id' => $scope === 'grade' && !empty($rawRule['grade_id']) ? (int) $rawRule['grade_id'] : null,
                'subject_id' => $scope === 'grade' && !empty($rawRule['subject_id']) ? (int) $rawRule['subject_id'] : null,
                'subject_name' => $subName,
                'subject_norm' => mb_strtolower(trim($subName)),
                'labs' => $ruleLabNames,
                'lab_indices' => $resolvedLabIndices,
                'exclusive_lab' => (bool) ($rawRule['exclusive_lab'] ?? false),
                'prefer_assigned_labs' => (bool) ($rawRule['prefer_assigned_labs'] ?? true),
            ];
            $practicalLabRules[] = $cleanRule;
            if ($cleanRule['exclusive_lab']) {
                foreach ($resolvedLabIndices as $lIdx) {
                    $exclusiveLabRulesByIdx[$lIdx][] = $cleanRule;
                }
            }
        }

        $subjectMatchesLabRule = function (int $gradeId, array $sub, array $rule): bool {
            if ($rule['scope'] === 'grade') {
                if ($rule['grade_id'] !== null && (int) $rule['grade_id'] !== $gradeId) {
                    return false;
                }
                if ($rule['subject_id'] !== null) {
                    return (int) ($sub['id'] ?? 0) === (int) $rule['subject_id'];
                }
            }
            return mb_strtolower(trim((string) ($sub['name'] ?? ''))) === $rule['subject_norm'];
        };

        $getSubjectLabConstraints = function (int $gradeId, array $sub) use ($labs, $practicalLabRules, $exclusiveLabRulesByIdx, $subjectMatchesLabRule): array {
            $assigned = [];
            $preferAssigned = false;
            foreach ($practicalLabRules as $rule) {
                if ($subjectMatchesLabRule($gradeId, $sub, $rule)) {
                    foreach ($rule['lab_indices'] as $lIdx) {
                        $assigned[$lIdx] = true;
                    }
                    if ($rule['prefer_assigned_labs'] || $rule['exclusive_lab']) {
                        $preferAssigned = true;
                    }
                }
            }

            $allowed = [];
            foreach (array_keys($labs) as $lIdx) {
                if (empty($exclusiveLabRulesByIdx[$lIdx])) {
                    $allowed[] = $lIdx;
                } else {
                    foreach ($exclusiveLabRulesByIdx[$lIdx] as $exRule) {
                        if ($subjectMatchesLabRule($gradeId, $sub, $exRule)) {
                            $allowed[] = $lIdx;
                            break;
                        }
                    }
                }
            }

            return [
                'allowed' => $allowed,
                'assigned' => array_keys($assigned),
                'prefer_assigned' => $preferAssigned,
            ];
        };

        $days = $this->buildExamDays($startDate, $endDate, $excludedDates, $useKurdishDigits);
        $numDays = count($days);
        if ($numDays === 0) {
            $daysWithoutExclusions = $this->buildExamDays($startDate, $endDate, [], $useKurdishDigits);
            $errorMessage = count($daysWithoutExclusions) > 0
                ? 'هەموو ڕۆژەکانی ئەم مەودایە وەک پشوو لابراون. تکایە لە تابی "بەروار و ناونیشان" ڕۆژەکان چالاک بکەرەوە.'
                : 'هیچ ڕۆژێکی گونجاو لە نێوان ئەم بەروارانەدا نییە (تەنها ڕۆژی هەینی کەوتووەتە ئەم مەودایە یان بەرواری کۆتایی لە پێش دەستپێکە).';

            return [
                'ok' => false,
                'message' => $errorMessage,
                'warnings' => [],
                'schedule_data' => null,
            ];
        }

        // Enrich days with full weekday name & short j/n English-digit date (no leading zero, e.g. 7/12)
        foreach ($days as &$dInfo) {
            $carbon = Carbon::parse($dInfo['date']);
            $dInfo['practical_day_name'] = self::PRACTICAL_KURDISH_DAYS[$carbon->dayOfWeek] ?? $dInfo['day_name'];
            $dInfo['short_date'] = $carbon->format('j/n');
        }
        unset($dInfo);

        $excludedSubjectSet = array_flip($excludedSubjectIds);
        $allGrades = $this->getGradesWithSubjects()->map(function (array $g) use ($excludedSubjectSet) {
            $g['subjects'] = array_values(array_filter(
                $g['subjects'] ?? [],
                fn (array $sub) => !empty($sub['practically']) && !isset($excludedSubjectSet[$sub['id']])
            ));
            return $g;
        });

        $selectedGrades = $allGrades
            ->filter(function (array $g) use ($selectedGradeIds) {
                if (!empty($selectedGradeIds) && !in_array($g['id'], $selectedGradeIds, true)) {
                    return false;
                }
                return count($g['subjects']) > 0;
            })
            ->values();

        if ($selectedGrades->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'هیچ وانەیەکی پراکتیکی بۆ قۆناغە هەڵبژێردراوەکان نەدۆزرایەوە (تەنها وانە پراکتیکییەکان دەتوانن لە خشتەی پراکتیکیدا بن).',
                'warnings' => [],
                'schedule_data' => null,
            ];
        }

        if (!empty($selectedGradeIds)) {
            $orderMap = array_flip($selectedGradeIds);
            $selectedGrades = $selectedGrades->sortBy(fn ($g) => $orderMap[$g['id']] ?? 9999)->values();
        }

        // Apply user-configured per-grade practical groups (e.g. A, B, C, D) if provided
        $rawGradeGroups = is_array($options['practical_grade_groups'] ?? null) ? $options['practical_grade_groups'] : [];
        $practicalGradeGroups = [];
        $selectedGrades = $selectedGrades->map(function (array $g) use ($rawGradeGroups, &$practicalGradeGroups) {
            $gKey = (string) $g['id'];
            $override = $rawGradeGroups[$gKey] ?? $rawGradeGroups[$g['id']] ?? null;
            if (is_array($override)) {
                $clean = array_values(array_unique(array_filter(
                    array_map(fn ($v) => trim((string) $v), $override),
                    fn ($v) => $v !== ''
                )));
                if (!empty($clean)) {
                    $g['groups'] = $clean;
                }
            }
            $practicalGradeGroups[$gKey] = !empty($g['groups']) ? $g['groups'] : ['A'];
            return $g;
        })->values();

        // Build per-group columns & grouped headers matching عەمەلی وەرزی یەکەم.docx
        [$columns, $headerGroups] = $this->buildPracticalColumnsAndHeaders($selectedGrades);

        // Map grade_id => [col_key, ...]
        $gradeColKeys = [];
        $colByKey = [];
        foreach ($columns as $col) {
            $gradeColKeys[$col['grade_id']][] = $col['col_key'];
            $colByKey[$col['col_key']] = $col;
        }

        // Build lookups of (grade_id, subject_id) and (grade_id, normalized_subject_name) => subject
        $gradeSubjectById = [];
        $gradeSubjectByNorm = [];
        foreach ($selectedGrades as $grade) {
            $gId = (int) $grade['id'];
            foreach ($grade['subjects'] as $sub) {
                $gradeSubjectById[$gId][(int) $sub['id']] = $sub;
                $norm = mb_strtolower(trim((string) ($sub['name'] ?? '')));
                if ($norm !== '' && !isset($gradeSubjectByNorm[$gId][$norm])) {
                    $gradeSubjectByNorm[$gId][$norm] = $sub;
                }
            }
        }

        // Build synced group exam tasks from user-configured practical_sync_groups
        // Supports BOTH:
        //   (a) Explicit cross-subject / cross-department items: ['items' => [['col_key' => '1_A', 'subject_id' => 10], ['col_key' => '2_A', 'subject_id' => 25]]]
        //   (b) Legacy same-subject format: ['subject_name' => '...', 'col_keys' => ['1_A', '2_A']]
        $practicalSyncGroups = array_values(array_filter(
            is_array($options['practical_sync_groups'] ?? null) ? $options['practical_sync_groups'] : [],
            function ($r) {
                if (!is_array($r)) {
                    return false;
                }
                if (is_array($r['items'] ?? null) && count($r['items']) >= 2) {
                    return true;
                }
                return !empty($r['subject_name']) && is_array($r['col_keys'] ?? null) && count($r['col_keys']) >= 2;
            }
        ));

        $consumedColSubject = []; // "{$colKey}|{$subjectId}" => true
        $syncedTasks = [];

        foreach ($practicalSyncGroups as $sRuleIdx => $sRule) {
            $sameTime = (bool) ($sRule['same_time'] ?? true);
            $items = []; // [['col_key' => ..., 'grade_id' => ..., 'subject' => ...]]
            $seenColInBundle = [];

            if (is_array($sRule['items'] ?? null) && count($sRule['items']) >= 2) {
                foreach ($sRule['items'] as $rawItem) {
                    $ck = (string) ($rawItem['col_key'] ?? '');
                    $subId = (int) ($rawItem['subject_id'] ?? 0);
                    if ($ck === '' || $subId <= 0 || isset($seenColInBundle[$ck]) || !isset($colByKey[$ck])) {
                        continue;
                    }
                    $gId = (int) $colByKey[$ck]['grade_id'];
                    $matchedSub = $gradeSubjectById[$gId][$subId] ?? null;
                    if (!$matchedSub) {
                        continue;
                    }
                    $consumeKey = $ck . '|' . $matchedSub['id'];
                    if (isset($consumedColSubject[$consumeKey])) {
                        continue;
                    }
                    $seenColInBundle[$ck] = true;
                    $items[] = [
                        'col_key' => $ck,
                        'grade_id' => $gId,
                        'subject' => $matchedSub,
                    ];
                }
            } else {
                $normKey = mb_strtolower(trim((string) ($sRule['subject_key'] ?? $sRule['subject_name'] ?? '')));
                foreach (array_unique($sRule['col_keys'] ?? []) as $ck) {
                    $ck = (string) $ck;
                    if (isset($seenColInBundle[$ck]) || !isset($colByKey[$ck])) {
                        continue;
                    }
                    $gId = (int) $colByKey[$ck]['grade_id'];
                    $matchedSub = $gradeSubjectByNorm[$gId][$normKey] ?? null;
                    if (!$matchedSub) {
                        continue;
                    }
                    $consumeKey = $ck . '|' . $matchedSub['id'];
                    if (isset($consumedColSubject[$consumeKey])) {
                        continue;
                    }
                    $seenColInBundle[$ck] = true;
                    $items[] = [
                        'col_key' => $ck,
                        'grade_id' => $gId,
                        'subject' => $matchedSub,
                    ];
                }
            }

            if (count($items) >= 2) {
                foreach ($items as $it) {
                    $consumedColSubject[$it['col_key'] . '|' . $it['subject']['id']] = true;
                }
                $uniqueNames = array_values(array_unique(array_map(fn ($it) => (string) $it['subject']['name'], $items)));
                $label = trim((string) ($sRule['label'] ?? $sRule['subject_name'] ?? implode(' + ', $uniqueNames)));
                $syncedTasks[] = [
                    'sync_id' => (string) ($sRule['id'] ?? ('sync-' . $sRuleIdx)),
                    'subject_name' => $label,
                    'same_time' => $sameTime,
                    'items' => $items,
                    'priority' => $sRuleIdx,
                ];
            }
        }

        // Build practical exam tasks for remaining (unconsumed) (grade, practical subject) group columns
        $baseSubjectTasks = [];
        $maxUnitsNeeded = 0;
        $gradeSubjectCount = [];
        $teacherBatchLoad = [];

        foreach ($syncedTasks as $sTask) {
            foreach ($sTask['items'] as $it) {
                $tId = !empty($it['subject']['teacher_id']) ? (int) $it['subject']['teacher_id'] : null;
                if ($tId) {
                    $teacherBatchLoad[$tId] = ($teacherBatchLoad[$tId] ?? 0) + 1;
                }
            }
        }

        foreach ($selectedGrades as $grade) {
            $gId = (int) $grade['id'];
            $gCols = $gradeColKeys[$gId] ?? [];
            $subCount = count($grade['subjects']);
            $gradeSubjectCount[$gId] = $subCount;
            $maxUnitsNeeded = max($maxUnitsNeeded, $subCount);

            foreach ($grade['subjects'] as $sub) {
                // Default pairwise grouping rule: keep sequential group pairs together
                // e.g. (1st & 2nd = A,B), (3rd & 4th = C,D), (5th & 6th = E,F) at the same day & same time,
                // unless specific groups were overridden by an explicit user practical_sync_groups rule.
                $pairChunks = array_chunk($gCols, $maxGroupsPerTeacherSlot);
                $batches = [];
                $remainingCount = 0;
                foreach ($pairChunks as $chunk) {
                    $unconsumedInChunk = array_values(array_filter(
                        $chunk,
                        fn ($ck) => !isset($consumedColSubject[$ck . '|' . $sub['id']])
                    ));
                    if (!empty($unconsumedInChunk)) {
                        $batches[] = $unconsumedInChunk;
                        $remainingCount += count($unconsumedInChunk);
                    }
                }
                if (empty($batches)) {
                    continue;
                }

                $tId = !empty($sub['teacher_id']) ? (int) $sub['teacher_id'] : null;
                if ($tId) {
                    $teacherBatchLoad[$tId] = ($teacherBatchLoad[$tId] ?? 0) + count($batches);
                }

                $labConstraints = $getSubjectLabConstraints($gId, $sub);
                $hasLabRule = !empty($labConstraints['assigned']) ? 1 : 0;

                $hasRule = $this->unitMatchesAnySubjectRule([
                    'grade_id' => $gId,
                    'subjects' => [$sub],
                ], $subjectRules);

                $baseSubjectTasks[] = [
                    'task_key' => $gId . ':' . (int) $sub['id'],
                    'grade_id' => $gId,
                    'grade' => $grade,
                    'subject' => $sub,
                    'batches' => $batches,
                    'total_groups' => $remainingCount,
                    'grade_subject_count' => $subCount,
                    'allowed_lab_count' => count($labConstraints['allowed']),
                    'has_rule' => $hasRule ? 1 : 0,
                    'has_lab_rule' => $hasLabRule,
                    'lab_constraints' => $labConstraints,
                    'base_order' => $gId * 1000 + (int) $sub['id'],
                ];
            }
        }

        foreach ($baseSubjectTasks as &$bt) {
            $tId = !empty($bt['subject']['teacher_id']) ? (int) $bt['subject']['teacher_id'] : null;
            $bt['teacher_load'] = $tId ? ($teacherBatchLoad[$tId] ?? 0) : 0;
        }
        unset($bt);

        $numSlots = count($timeSlots);
        $numLabs = count($labs);
        // When 3+ time slots are configured (e.g. 3:00, 4:30, 5:30), treat the last slot strictly as an overflow slot
        // so exams fill earlier slots first and only spill into the last slot when earlier slots cannot fit them.
        $overflowSlotIdx = $numSlots >= 3 ? ($numSlots - 1) : null;

        // Multi-attempt conflict-directed solver with backtracking/relocation repair pass.
        // Solves tight practical schedules (e.g. 6 labs, 2-3 time slots, many groups) without leaving exams unplaced.
        $runAttempt = function (array $failWeights, int $attemptIdx, bool $attemptShuffle) use (
            $baseSubjectTasks,
            $syncedTasks,
            $numDays,
            $numSlots,
            $numLabs,
            $overflowSlotIdx,
            $timeSlots,
            $labs,
            $maxLabsOverride,
            $maxGroupsPerTeacherSlot,
            $avoidTeacherOtherTimeSlot,
            $subjectRules,
            $getSubjectLabConstraints,
            $colByKey,
            $gradeSubjectCount
        ): array {
            $subjectTasks = $baseSubjectTasks;
            foreach ($subjectTasks as &$st) {
                $st['rand'] = $attemptShuffle ? random_int(1, 100000) : $st['base_order'];
                $fw = (int) ($failWeights[$st['task_key']] ?? 0);
                foreach ($st['batches'] as $bc) {
                    foreach ($bc as $ck) {
                        $fw += (int) ($failWeights['col:' . $ck] ?? 0);
                    }
                }
                $st['fail_weight'] = $fw;
            }
            unset($st);

            // Sort: conflict-boosted tasks first, then explicit day rules, dedicated lab rules,
            // tightest grades (subject count closest to numDays), tightest lab pool, heavily loaded teachers, then group count.
            usort($subjectTasks, function ($a, $b) use ($attemptIdx) {
                if ($b['fail_weight'] !== $a['fail_weight']) {
                    return $b['fail_weight'] <=> $a['fail_weight'];
                }
                if ($b['has_rule'] !== $a['has_rule']) {
                    return $b['has_rule'] <=> $a['has_rule'];
                }
                if (($b['has_lab_rule'] ?? 0) !== ($a['has_lab_rule'] ?? 0)) {
                    return ($b['has_lab_rule'] ?? 0) <=> ($a['has_lab_rule'] ?? 0);
                }
                // Always prefer multi-group atomic batches (e.g. A+B pairs) before single-group exams
                // so single groups fill leftover holes instead of fragmenting paired lab slots.
                $aPair = (!empty($a['batches']) && max(array_map('count', $a['batches'])) > 1) ? 1 : 0;
                $bPair = (!empty($b['batches']) && max(array_map('count', $b['batches'])) > 1) ? 1 : 0;
                if ($bPair !== $aPair) {
                    return $bPair <=> $aPair;
                }
                if ($attemptIdx % 3 === 1) {
                    // Alternate heuristic: prioritize grades with the most practical subjects (fewest free days) first
                    if ($b['grade_subject_count'] !== $a['grade_subject_count']) {
                        return $b['grade_subject_count'] <=> $a['grade_subject_count'];
                    }
                    if ($b['teacher_load'] !== $a['teacher_load']) {
                        return $b['teacher_load'] <=> $a['teacher_load'];
                    }
                } elseif ($attemptIdx % 3 === 2) {
                    // Alternate heuristic: prioritize heavily loaded teachers and restricted lab pools first
                    if ($a['allowed_lab_count'] !== $b['allowed_lab_count']) {
                        return $a['allowed_lab_count'] <=> $b['allowed_lab_count'];
                    }
                    if ($b['teacher_load'] !== $a['teacher_load']) {
                        return $b['teacher_load'] <=> $a['teacher_load'];
                    }
                    if ($b['grade_subject_count'] !== $a['grade_subject_count']) {
                        return $b['grade_subject_count'] <=> $a['grade_subject_count'];
                    }
                } else {
                    // Primary heuristic: tightest grades (subject count) -> group count -> teacher load
                    if ($b['grade_subject_count'] !== $a['grade_subject_count']) {
                        return $b['grade_subject_count'] <=> $a['grade_subject_count'];
                    }
                    if ($b['total_groups'] !== $a['total_groups']) {
                        return $b['total_groups'] <=> $a['total_groups'];
                    }
                    if ($b['teacher_load'] !== $a['teacher_load']) {
                        return $b['teacher_load'] <=> $a['teacher_load'];
                    }
                }
                return $a['rand'] <=> $b['rand'];
            });

            // Scheduling state (ref-counted labBusy for clean, lossless commit/uncommit during repair)
            $grid = []; // dayIdx => [colKey => cell]
            $labBusy = []; // dayIdx => [slotIdx => [labIdx => refCount]]
            $teacherSlotSubject = []; // dayIdx => [slotIdx => [teacherId => ['subject_id' => id, 'subject_norm' => str, 'count' => int]]]
            $dayExamCount = array_fill(0, $numDays, 0);
            for ($d = 0; $d < $numDays; $d++) {
                $grid[$d] = [];
                $labBusy[$d] = [];
                $teacherSlotSubject[$d] = [];
            }

            $units = []; // unitId => metadata for movable (non-synced) units
            $nextUnitId = 0;
            $unplacedItems = [];
            $unplacedRecords = [];
            $warnings = [];
            $failedSyncCount = 0;
            $splitPairCount = 0;

            // Helper: find $needed free labs respecting exclusive_lab (hard block) and prefer_assigned_labs (strict priority)
            $pickFreeLabs = function (int $d, int $sIdx, int $needed, array $preferredLabIndices = [], ?array $labConstraints = null) use (&$labBusy, $numLabs, $maxLabsOverride): ?array {
                $allowedSet = $labConstraints !== null
                    ? array_flip($labConstraints['allowed'])
                    : null;
                $assignedList = ($labConstraints !== null && !empty($labConstraints['prefer_assigned']))
                    ? ($labConstraints['assigned'] ?? [])
                    : [];
                $assignedSet = array_flip($assignedList);

                $currentlyBusyCount = count($labBusy[$d][$sIdx] ?? []);
                $minDistinctNeeded = (!empty($assignedList) && count($assignedList) < $needed)
                    ? count($assignedList)
                    : $needed;
                if ($maxLabsOverride > 0 && ($currentlyBusyCount + $minDistinctNeeded) > $maxLabsOverride) {
                    return null;
                }

                $free = [];
                $freeAssigned = [];
                $freeOther = [];
                for ($l = 0; $l < $numLabs; $l++) {
                    if (!empty($labBusy[$d][$sIdx][$l])) {
                        continue;
                    }
                    if ($allowedSet !== null && !isset($allowedSet[$l])) {
                        continue;
                    }
                    $free[] = $l;
                    if (isset($assignedSet[$l])) {
                        $freeAssigned[] = $l;
                    } else {
                        $freeOther[] = $l;
                    }
                }

                // When subject has assigned/required labs (e.g. a single Hall 1 for a 2-group pair [A, B]),
                // share the free assigned hall(s) round-robin instead of kicking the 2nd group into another lab.
                if (!empty($assignedList)) {
                    if (!empty($freeAssigned) && count($assignedList) < $needed) {
                        $picked = [];
                        $freeAssignedCount = count($freeAssigned);
                        for ($i = 0; $i < $needed; $i++) {
                            $picked[] = $freeAssigned[$i % $freeAssignedCount];
                        }
                        return ['labs' => $picked, 'non_assigned' => 0];
                    }
                    if (count($free) < $needed) {
                        return null;
                    }
                    if ($maxLabsOverride > 0 && ($currentlyBusyCount + $needed) > $maxLabsOverride) {
                        return null;
                    }
                    $picked = array_slice($freeAssigned, 0, $needed);
                    $nonAssigned = 0;
                    if (count($picked) < $needed) {
                        $rem = $needed - count($picked);
                        $extra = array_slice($freeOther, 0, $rem);
                        $nonAssigned = count($extra);
                        $picked = array_merge($picked, $extra);
                    }
                    return ['labs' => $picked, 'non_assigned' => $nonAssigned];
                }

                if (count($free) < $needed) {
                    return null;
                }

                // Prefer exact same labs as previous batch of the same subject (if all allowed & free)
                if (count($preferredLabIndices) === $needed) {
                    $allPrefFree = true;
                    foreach ($preferredLabIndices as $pl) {
                        if (!empty($labBusy[$d][$sIdx][$pl]) || ($allowedSet !== null && !isset($allowedSet[$pl]))) {
                            $allPrefFree = false;
                            break;
                        }
                    }
                    if ($allPrefFree) {
                        return ['labs' => $preferredLabIndices, 'non_assigned' => 0];
                    }
                }
                // Prefer adjacent allowed labs (e.g. Lab 1 & Lab 2, Lab 3 & Lab 4)
                if ($needed > 1) {
                    for ($start = 0; $start <= $numLabs - $needed; $start++) {
                        $run = [];
                        $ok = true;
                        for ($k = 0; $k < $needed; $k++) {
                            $cand = $start + $k;
                            if (!empty($labBusy[$d][$sIdx][$cand]) || ($allowedSet !== null && !isset($allowedSet[$cand]))) {
                                $ok = false;
                                break;
                            }
                            $run[] = $cand;
                        }
                        if ($ok) {
                            return ['labs' => $run, 'non_assigned' => 0];
                        }
                    }
                }
                return ['labs' => array_slice($free, 0, $needed), 'non_assigned' => 0];
            };

            $canTeacherUseSlot = function (int $d, int $sIdx, ?int $teacherId, int $subjectId, int $batchSize) use (&$teacherSlotSubject, $maxGroupsPerTeacherSlot): bool {
                if (empty($teacherId)) {
                    return true;
                }
                $existing = $teacherSlotSubject[$d][$sIdx][$teacherId] ?? null;
                if ($existing === null) {
                    return true;
                }
                // Teacher can only supervise the SAME subject in the same slot up to $maxGroupsPerTeacherSlot
                return $existing['subject_id'] === $subjectId && ($existing['count'] + $batchSize) <= $maxGroupsPerTeacherSlot;
            };

            // Soft high-penalty check: avoid scheduling the same teacher in two different time slots on the same day
            $teacherCrossSlotPenalty = function (int $d, int $sIdx, ?int $teacherId) use (&$teacherSlotSubject, $avoidTeacherOtherTimeSlot, $numDays): int {
                if (!$avoidTeacherOtherTimeSlot || empty($teacherId)) {
                    return 0;
                }
                $hasOtherSlotToday = false;
                foreach ($teacherSlotSubject[$d] ?? [] as $otherSIdx => $teachersInSlot) {
                    if ($otherSIdx !== $sIdx && isset($teachersInSlot[$teacherId])) {
                        $hasOtherSlotToday = true;
                        break;
                    }
                }
                if (!$hasOtherSlotToday) {
                    return 0;
                }
                $existingCrossSlotDays = 0;
                for ($dayCheck = 0; $dayCheck < $numDays; $dayCheck++) {
                    if ($dayCheck === $d) {
                        continue;
                    }
                    $slotsUsed = 0;
                    foreach ($teacherSlotSubject[$dayCheck] ?? [] as $tMap) {
                        if (isset($tMap[$teacherId])) {
                            $slotsUsed++;
                        }
                    }
                    if ($slotsUsed >= 2) {
                        $existingCrossSlotDays++;
                    }
                }

                return 2000 + ($existingCrossSlotDays * 600);
            };

            $commitUnit = function (
                int $d,
                int $sIdx,
                array $batchCols,
                array $labIndices,
                array $sub,
                int $gId,
                array $labConstraints,
                int $nonAssigned = 0,
                int $rulePenalty = 0
            ) use (&$grid, &$labBusy, &$teacherSlotSubject, &$dayExamCount, &$units, &$nextUnitId, $timeSlots, $labs): int {
                $unitId = ++$nextUnitId;
                $tId = !empty($sub['teacher_id']) ? (int) $sub['teacher_id'] : null;
                $norm = mb_strtolower(trim((string) ($sub['name'] ?? '')));
                $labCounts = array_count_values($labIndices);

                foreach ($batchCols as $idx => $colKey) {
                    $labIdx = $labIndices[$idx];
                    $labBusy[$d][$sIdx][$labIdx] = ($labBusy[$d][$sIdx][$labIdx] ?? 0) + 1;
                    $dayExamCount[$d]++;
                    $grid[$d][$colKey] = [
                        '_unit_id' => $unitId,
                        'subject_id' => $sub['id'],
                        'subject_name' => $sub['name'],
                        'teacher_id' => $sub['teacher_id'],
                        'teacher_name' => $sub['teacher_name'],
                        'time' => $timeSlots[$sIdx],
                        'lab' => $labs[$labIdx],
                        'shared_lab' => ($labCounts[$labIdx] ?? 0) > 1,
                        'is_paired' => false,
                        'is_synced' => false,
                        'subjects' => [
                            [
                                'id' => $sub['id'],
                                'name' => $sub['name'],
                                'teacher_id' => $sub['teacher_id'],
                                'teacher_name' => $sub['teacher_name'],
                                'practically' => true,
                            ],
                        ],
                    ];
                }
                if ($tId) {
                    if (!isset($teacherSlotSubject[$d][$sIdx][$tId])) {
                        $teacherSlotSubject[$d][$sIdx][$tId] = [
                            'subject_id' => (int) $sub['id'],
                            'subject_norm' => $norm,
                            'count' => 0,
                        ];
                    }
                    $teacherSlotSubject[$d][$sIdx][$tId]['count'] += count($batchCols);
                }

                $units[$unitId] = [
                    'id' => $unitId,
                    'grade_id' => $gId,
                    'subject' => $sub,
                    'col_keys' => array_values($batchCols),
                    'day' => $d,
                    'slot' => $sIdx,
                    'labs' => array_values($labIndices),
                    'lab_constraints' => $labConstraints,
                    'non_assigned' => $nonAssigned,
                    'rule_penalty' => $rulePenalty,
                ];

                return $unitId;
            };

            $uncommitUnit = function (int $unitId) use (&$grid, &$labBusy, &$teacherSlotSubject, &$dayExamCount, &$units): ?array {
                if (!isset($units[$unitId])) {
                    return null;
                }
                $u = $units[$unitId];
                unset($units[$unitId]);

                $d = $u['day'];
                $sIdx = $u['slot'];
                $sub = $u['subject'];
                $tId = !empty($sub['teacher_id']) ? (int) $sub['teacher_id'] : null;

                foreach ($u['col_keys'] as $idx => $colKey) {
                    $labIdx = $u['labs'][$idx];
                    unset($grid[$d][$colKey]);
                    if (isset($labBusy[$d][$sIdx][$labIdx])) {
                        $labBusy[$d][$sIdx][$labIdx]--;
                        if ($labBusy[$d][$sIdx][$labIdx] <= 0) {
                            unset($labBusy[$d][$sIdx][$labIdx]);
                        }
                    }
                    $dayExamCount[$d] = max(0, $dayExamCount[$d] - 1);
                }

                if ($tId && isset($teacherSlotSubject[$d][$sIdx][$tId])) {
                    $teacherSlotSubject[$d][$sIdx][$tId]['count'] -= count($u['col_keys']);
                    if ($teacherSlotSubject[$d][$sIdx][$tId]['count'] <= 0) {
                        unset($teacherSlotSubject[$d][$sIdx][$tId]);
                    }
                }

                return $u;
            };

            $findBestPlacement = function (
                array $batchCols,
                int $gId,
                array $sub,
                array $labConstraints,
                ?int $lastPlacedDay = null,
                ?int $lastPlacedSlot = null,
                array $lastPlacedLabs = [],
                ?int $onlyDay = null,
                ?int $onlySlot = null,
                bool $useShuffle = false
            ) use (
                &$grid,
                &$dayExamCount,
                $numDays,
                $numSlots,
                $overflowSlotIdx,
                $subjectRules,
                $canTeacherUseSlot,
                $pickFreeLabs,
                $teacherCrossSlotPenalty,
                $avoidTeacherOtherTimeSlot
            ): ?array {
                $batchSize = count($batchCols);
                $tId = !empty($sub['teacher_id']) ? (int) $sub['teacher_id'] : null;
                $bestChoice = null;

                $dayOrder = $onlyDay !== null ? [$onlyDay] : range(0, $numDays - 1);
                if ($useShuffle && $onlyDay === null) {
                    shuffle($dayOrder);
                }
                $slotOrder = $onlySlot !== null ? [$onlySlot] : range(0, $numSlots - 1);

                foreach ($dayOrder as $d) {
                    // Hard constraint: every group in this batch must be free on day $d
                    $groupBusy = false;
                    foreach ($batchCols as $colKey) {
                        if (isset($grid[$d][$colKey])) {
                            $groupBusy = true;
                            break;
                        }
                    }
                    if ($groupBusy) {
                        continue;
                    }

                    $rulePenalty = !empty($subjectRules)
                        ? $this->evaluateUnitRulePenalty($gId, [$sub], $d, $numDays, $subjectRules)
                        : 0;

                    // Soft rest-day spacing: prefer leaving a gap day between exams for the same group/stage when room allows
                    $adjacentDayPenalty = 0;
                    foreach ($batchCols as $colKey) {
                        if ($d > 0 && isset($grid[$d - 1][$colKey])) {
                            $adjacentDayPenalty += 350;
                        }
                        if ($d < $numDays - 1 && isset($grid[$d + 1][$colKey])) {
                            $adjacentDayPenalty += 350;
                        }
                    }

                    foreach ($slotOrder as $sIdx) {
                        if (!$canTeacherUseSlot($d, $sIdx, $tId, (int) $sub['id'], $batchSize)) {
                            continue;
                        }
                        $prefLabs = ($lastPlacedDay === $d) ? $lastPlacedLabs : [];
                        $labPick = $pickFreeLabs($d, $sIdx, $batchSize, $prefLabs, $labConstraints);
                        if ($labPick === null) {
                            continue;
                        }
                        $pickedLabs = $labPick['labs'];
                        $nonAssignedLabs = $labPick['non_assigned'];
                        $overflowPenalty = ($overflowSlotIdx !== null && $sIdx === $overflowSlotIdx) ? 3500 : 0;

                        $score = $rulePenalty
                            + ($nonAssignedLabs * 15000)
                            + $overflowPenalty
                            + $teacherCrossSlotPenalty($d, $sIdx, $tId)
                            + $adjacentDayPenalty
                            + ($dayExamCount[$d] * 12)
                            + ($sIdx * 6);
                        if ($useShuffle) {
                            $score += random_int(0, 15);
                        } else {
                            $score += $d * 4;
                        }

                        // Only cluster consecutive slots on the same day when teacher cross-slot avoidance is disabled
                        if (!$avoidTeacherOtherTimeSlot && $lastPlacedDay !== null && $d === $lastPlacedDay) {
                            $score -= 120;
                            if ($lastPlacedSlot !== null && $sIdx === $lastPlacedSlot + 1) {
                                $score -= 60;
                            }
                        }

                        if ($bestChoice === null || $score < $bestChoice['score']) {
                            $bestChoice = [
                                'day' => $d,
                                'slot' => $sIdx,
                                'labs' => $pickedLabs,
                                'non_assigned' => $nonAssignedLabs,
                                'rule_penalty' => $rulePenalty,
                                'score' => $score,
                            ];
                        }
                    }
                }

                return $bestChoice;
            };

            // 1. Place user-defined synced group exam bundles FIRST (e.g. subject 'a' for 1A + 1B + 1Cyber together)
            foreach ($syncedTasks as $sTask) {
                $items = $sTask['items'];
                $sameTime = (bool) $sTask['same_time'];
                $placedSynced = false;

                $dayOrder = range(0, $numDays - 1);
                if ($attemptShuffle) {
                    shuffle($dayOrder);
                }

                if ($sameTime) {
                    $bestChoice = null;
                    foreach ($dayOrder as $d) {
                        $anyBusy = false;
                        foreach ($items as $it) {
                            if (isset($grid[$d][$it['col_key']])) {
                                $anyBusy = true;
                                break;
                            }
                        }
                        if ($anyBusy) {
                            continue;
                        }

                        $rulePenalty = 0;
                        if (!empty($subjectRules)) {
                            $rulePenalty = $this->evaluateUnitRulePenalty($items[0]['grade_id'], [$items[0]['subject']], $d, $numDays, $subjectRules);
                        }

                        for ($sIdx = 0; $sIdx < $numSlots; $sIdx++) {
                            // Check no involved teacher has a DIFFERENT subject at (d, sIdx)
                            $teacherConflict = false;
                            foreach ($items as $it) {
                                $tId = !empty($it['subject']['teacher_id']) ? (int) $it['subject']['teacher_id'] : null;
                                if ($tId && isset($teacherSlotSubject[$d][$sIdx][$tId])) {
                                    $existingNorm = $teacherSlotSubject[$d][$sIdx][$tId]['subject_norm'] ?? '';
                                    $curNorm = mb_strtolower(trim((string) ($it['subject']['name'] ?? '')));
                                    if ($existingNorm !== '' && $existingNorm !== $curNorm) {
                                        $teacherConflict = true;
                                        break;
                                    }
                                }
                            }
                            if ($teacherConflict) {
                                continue;
                            }

                            $existingBusy = $labBusy[$d][$sIdx] ?? [];
                            $tempBusy = $existingBusy;
                            $bundleAssignedUsed = [];
                            $pickedLabs = [];
                            $nonAssignedTotal = 0;
                            $labsOk = true;
                            foreach ($items as $it) {
                                $lc = $getSubjectLabConstraints((int) $it['grade_id'], $it['subject']);
                                $allowedSet = array_flip($lc['allowed']);
                                $assignedList = !empty($lc['prefer_assigned']) ? ($lc['assigned'] ?? []) : [];
                                $chosenLab = null;
                                if (!empty($assignedList)) {
                                    foreach ($assignedList as $al) {
                                        if (empty($tempBusy[$al]) && isset($allowedSet[$al])) {
                                            $chosenLab = $al;
                                            $bundleAssignedUsed[$al] = true;
                                            break;
                                        }
                                    }
                                    if ($chosenLab === null) {
                                        foreach ($assignedList as $al) {
                                            if (empty($existingBusy[$al]) && isset($allowedSet[$al]) && !empty($bundleAssignedUsed[$al])) {
                                                $chosenLab = $al;
                                                break;
                                            }
                                        }
                                    }
                                }
                                if ($chosenLab === null) {
                                    for ($l = 0; $l < $numLabs; $l++) {
                                        if (empty($tempBusy[$l]) && isset($allowedSet[$l])) {
                                            $chosenLab = $l;
                                            if (!empty($assignedList)) {
                                                $nonAssignedTotal++;
                                            }
                                            break;
                                        }
                                    }
                                }
                                if ($chosenLab === null) {
                                    $labsOk = false;
                                    break;
                                }
                                $tempBusy[$chosenLab] = ($tempBusy[$chosenLab] ?? 0) + 1;
                                $pickedLabs[] = $chosenLab;
                            }
                            if (!$labsOk || ($maxLabsOverride > 0 && count($tempBusy) > $maxLabsOverride)) {
                                continue;
                            }

                            $crossSlotPen = 0;
                            $seenBundleTeachers = [];
                            foreach ($items as $it) {
                                $tId = !empty($it['subject']['teacher_id']) ? (int) $it['subject']['teacher_id'] : null;
                                if ($tId && !isset($seenBundleTeachers[$tId])) {
                                    $seenBundleTeachers[$tId] = true;
                                    $crossSlotPen += $teacherCrossSlotPenalty($d, $sIdx, $tId);
                                }
                            }

                            $overflowPen = ($overflowSlotIdx !== null && $sIdx === $overflowSlotIdx) ? 3500 : 0;
                            $score = $rulePenalty + ($nonAssignedTotal * 15000) + $overflowPen + $crossSlotPen + ($dayExamCount[$d] * 12) + ($sIdx * 6) + ($attemptShuffle ? random_int(0, 15) : $d * 4);
                            if ($bestChoice === null || $score < $bestChoice['score']) {
                                $bestChoice = ['day' => $d, 'slot' => $sIdx, 'labs' => $pickedLabs, 'score' => $score];
                            }
                        }
                    }

                    if ($bestChoice !== null) {
                        $d = $bestChoice['day'];
                        $sIdx = $bestChoice['slot'];
                        $syncedLabCounts = array_count_values($bestChoice['labs']);
                        foreach ($items as $idx => $it) {
                            $sub = $it['subject'];
                            $labIdx = $bestChoice['labs'][$idx];
                            $labBusy[$d][$sIdx][$labIdx] = ($labBusy[$d][$sIdx][$labIdx] ?? 0) + 1;
                            $dayExamCount[$d]++;
                            $grid[$d][$it['col_key']] = [
                                'subject_id' => $sub['id'],
                                'subject_name' => $sub['name'],
                                'teacher_id' => $sub['teacher_id'],
                                'teacher_name' => $sub['teacher_name'],
                                'time' => $timeSlots[$sIdx],
                                'lab' => $labs[$labIdx],
                                'shared_lab' => ($syncedLabCounts[$labIdx] ?? 0) > 1,
                                'is_paired' => false,
                                'is_synced' => true,
                                'sync_group_id' => $sTask['sync_id'],
                                'subjects' => [[
                                    'id' => $sub['id'],
                                    'name' => $sub['name'],
                                    'teacher_id' => $sub['teacher_id'],
                                    'teacher_name' => $sub['teacher_name'],
                                    'practically' => true,
                                ]],
                            ];
                            $tId = !empty($sub['teacher_id']) ? (int) $sub['teacher_id'] : null;
                            if ($tId) {
                                $norm = mb_strtolower(trim((string) ($sub['name'] ?? '')));
                                if (!isset($teacherSlotSubject[$d][$sIdx][$tId])) {
                                    $teacherSlotSubject[$d][$sIdx][$tId] = ['subject_id' => (int) $sub['id'], 'subject_norm' => $norm, 'count' => 0];
                                }
                                $teacherSlotSubject[$d][$sIdx][$tId]['count']++;
                            }
                        }
                        $placedSynced = true;
                    }
                } else {
                    // Same day (can use consecutive time slots on that same day)
                    foreach ($dayOrder as $d) {
                        $anyBusy = false;
                        foreach ($items as $it) {
                            if (isset($grid[$d][$it['col_key']])) {
                                $anyBusy = true;
                                break;
                            }
                        }
                        if ($anyBusy) {
                            continue;
                        }

                        $plan = [];
                        $tempLabBusy = $labBusy[$d];
                        $allFit = true;
                        foreach ($items as $it) {
                            $lc = $getSubjectLabConstraints((int) $it['grade_id'], $it['subject']);
                            $allowedSet = array_flip($lc['allowed']);
                            $assignedList = !empty($lc['prefer_assigned']) ? ($lc['assigned'] ?? []) : [];
                            $foundSlot = null;
                            $foundLab = null;
                            if (!empty($assignedList)) {
                                for ($sIdx = 0; $sIdx < $numSlots; $sIdx++) {
                                    if ($maxLabsOverride > 0 && count($tempLabBusy[$sIdx] ?? []) >= $maxLabsOverride) {
                                        continue;
                                    }
                                    foreach ($assignedList as $al) {
                                        if (empty($tempLabBusy[$sIdx][$al]) && isset($allowedSet[$al])) {
                                            $foundSlot = $sIdx;
                                            $foundLab = $al;
                                            $tempLabBusy[$sIdx][$al] = ($tempLabBusy[$sIdx][$al] ?? 0) + 1;
                                            break 2;
                                        }
                                    }
                                }
                            }
                            if ($foundSlot === null) {
                                for ($sIdx = 0; $sIdx < $numSlots; $sIdx++) {
                                    if ($maxLabsOverride > 0 && count($tempLabBusy[$sIdx] ?? []) >= $maxLabsOverride) {
                                        continue;
                                    }
                                    for ($l = 0; $l < $numLabs; $l++) {
                                        if (empty($tempLabBusy[$sIdx][$l]) && isset($allowedSet[$l])) {
                                            $foundSlot = $sIdx;
                                            $foundLab = $l;
                                            $tempLabBusy[$sIdx][$l] = ($tempLabBusy[$sIdx][$l] ?? 0) + 1;
                                            break 2;
                                        }
                                    }
                                }
                            }
                            if ($foundSlot === null) {
                                $allFit = false;
                                break;
                            }
                            $plan[] = ['item' => $it, 'slot' => $foundSlot, 'lab' => $foundLab];
                        }

                        if ($allFit) {
                            foreach ($plan as $p) {
                                $it = $p['item'];
                                $sub = $it['subject'];
                                $sIdx = $p['slot'];
                                $labIdx = $p['lab'];
                                $labBusy[$d][$sIdx][$labIdx] = ($labBusy[$d][$sIdx][$labIdx] ?? 0) + 1;
                                $dayExamCount[$d]++;
                                $grid[$d][$it['col_key']] = [
                                    'subject_id' => $sub['id'],
                                    'subject_name' => $sub['name'],
                                    'teacher_id' => $sub['teacher_id'],
                                    'teacher_name' => $sub['teacher_name'],
                                    'time' => $timeSlots[$sIdx],
                                    'lab' => $labs[$labIdx],
                                    'is_paired' => false,
                                    'is_synced' => true,
                                    'subjects' => [[
                                        'id' => $sub['id'],
                                        'name' => $sub['name'],
                                        'teacher_id' => $sub['teacher_id'],
                                        'teacher_name' => $sub['teacher_name'],
                                        'practically' => true,
                                    ]],
                                ];
                                $tId = !empty($sub['teacher_id']) ? (int) $sub['teacher_id'] : null;
                                if ($tId) {
                                    $norm = mb_strtolower(trim((string) ($sub['name'] ?? '')));
                                    if (!isset($teacherSlotSubject[$d][$sIdx][$tId])) {
                                        $teacherSlotSubject[$d][$sIdx][$tId] = ['subject_id' => (int) $sub['id'], 'subject_norm' => $norm, 'count' => 0];
                                    }
                                    $teacherSlotSubject[$d][$sIdx][$tId]['count']++;
                                }
                            }
                            $placedSynced = true;
                            break;
                        }
                    }
                }

                if (!$placedSynced) {
                    $failedSyncCount++;
                    $warnings[] = "نەتوانرا گرووپە پێکەوەبەستراوەکانی وانەی «{$sTask['subject_name']}» بەیەکەوە دابنرێن (ژمارەی تاقیگە یان ڕۆژەکان بەش ناکات)؛ بە شێوەی جیاواز دانران.";
                    foreach ($items as $it) {
                        $lc = $getSubjectLabConstraints((int) $it['grade_id'], $it['subject']);
                        $subjectTasks[] = [
                            'task_key' => $it['grade_id'] . ':' . (int) $it['subject']['id'],
                            'grade_id' => $it['grade_id'],
                            'grade' => null,
                            'subject' => $it['subject'],
                            'batches' => [[$it['col_key']]],
                            'total_groups' => 1,
                            'grade_subject_count' => $gradeSubjectCount[$it['grade_id']] ?? 1,
                            'allowed_lab_count' => count($lc['allowed']),
                            'teacher_load' => 0,
                            'has_rule' => 0,
                            'has_lab_rule' => !empty($lc['assigned']) ? 1 : 0,
                            'lab_constraints' => $lc,
                            'rand' => 99999,
                            'fail_weight' => 0,
                        ];
                    }
                }
            }

            // 2. Place each remaining subject's group batches
            foreach ($subjectTasks as $task) {
                $gId = $task['grade_id'];
                $sub = $task['subject'];
                $taskLabConstraints = $task['lab_constraints'] ?? $getSubjectLabConstraints($gId, $sub);
                $lastPlacedDay = null;
                $lastPlacedSlot = null;
                $lastPlacedLabs = [];

                foreach ($task['batches'] as $batchCols) {
                    $bestChoice = $findBestPlacement(
                        $batchCols,
                        $gId,
                        $sub,
                        $taskLabConstraints,
                        $lastPlacedDay,
                        $lastPlacedSlot,
                        $lastPlacedLabs,
                        null,
                        null,
                        $attemptShuffle
                    );

                    if ($bestChoice !== null) {
                        $commitUnit(
                            $bestChoice['day'],
                            $bestChoice['slot'],
                            $batchCols,
                            $bestChoice['labs'],
                            $sub,
                            $gId,
                            $taskLabConstraints,
                            $bestChoice['non_assigned'],
                            $bestChoice['rule_penalty']
                        );
                        $lastPlacedDay = $bestChoice['day'];
                        $lastPlacedSlot = $bestChoice['slot'];
                        $lastPlacedLabs = $bestChoice['labs'];
                    } else {
                        // NEVER split adjacent group pairs (e.g. A & B, C & D, E & F).
                        // Keep the entire batch atomic and pass it to the relocation/swap repair pass.
                        $unplacedRecords[] = [
                            'task_key' => $task['task_key'] ?? ($gId . ':' . (int) $sub['id']),
                            'grade_id' => $gId,
                            'col_keys' => array_values($batchCols),
                            'subject' => $sub,
                            'lab_constraints' => $taskLabConstraints,
                        ];
                    }
                }
            }

            // 3. Atomic Relocation & Swap Repair Pass for any unplaced batches (NEVER splits adjacent pairs)
            if (!empty($unplacedRecords)) {
                $tryRelocateUnit = function (array $savedUnit) use ($findBestPlacement, $commitUnit): bool {
                    $choice = $findBestPlacement(
                        $savedUnit['col_keys'],
                        $savedUnit['grade_id'],
                        $savedUnit['subject'],
                        $savedUnit['lab_constraints'],
                        null,
                        null,
                        [],
                        null,
                        null,
                        false
                    );
                    if ($choice !== null) {
                        $commitUnit(
                            $choice['day'],
                            $choice['slot'],
                            $savedUnit['col_keys'],
                            $choice['labs'],
                            $savedUnit['subject'],
                            $savedUnit['grade_id'],
                            $savedUnit['lab_constraints'],
                            $choice['non_assigned'],
                            $choice['rule_penalty']
                        );
                        return true;
                    }
                    return false;
                };

                $stillUnplaced = [];
                foreach ($unplacedRecords as $uRec) {
                    $gId = $uRec['grade_id'];
                    $batchCols = $uRec['col_keys'];
                    $sub = $uRec['subject'];
                    $lc = $uRec['lab_constraints'];
                    $repaired = false;

                    // Strategy R1: Direct atomic placement (in case an earlier repair opened a slot)
                    $direct = $findBestPlacement($batchCols, $gId, $sub, $lc, null, null, [], null, null, false);
                    if ($direct !== null) {
                        $commitUnit($direct['day'], $direct['slot'], $batchCols, $direct['labs'], $sub, $gId, $lc, $direct['non_assigned'], $direct['rule_penalty']);
                        $repaired = true;
                    }

                    // Strategy R2: Same-column(s) day swap (move an existing atomic unit E covering batchCols on dOther -> another day, place U on dOther)
                    if (!$repaired) {
                        $sortedBatch = $batchCols;
                        sort($sortedBatch);
                        for ($dOther = 0; $dOther < $numDays; $dOther++) {
                            $occupantIds = [];
                            $valid = true;
                            foreach ($batchCols as $ck) {
                                $cell = $grid[$dOther][$ck] ?? null;
                                if ($cell === null) {
                                    continue;
                                }
                                if (empty($cell['_unit_id']) || !isset($units[$cell['_unit_id']])) {
                                    $valid = false;
                                    break;
                                }
                                $occupantIds[(int) $cell['_unit_id']] = true;
                            }
                            if (!$valid || empty($occupantIds) || count($occupantIds) > 2) {
                                continue;
                            }

                            $savedList = [];
                            foreach (array_keys($occupantIds) as $eId) {
                                $s = $uncommitUnit($eId);
                                if ($s !== null) {
                                    $savedList[] = $s;
                                }
                            }
                            if (empty($savedList)) {
                                continue;
                            }

                            $uChoice = $findBestPlacement($batchCols, $gId, $sub, $lc, null, null, [], $dOther, null, false);
                            if ($uChoice !== null) {
                                $tmpUId = $commitUnit($uChoice['day'], $uChoice['slot'], $batchCols, $uChoice['labs'], $sub, $gId, $lc, $uChoice['non_assigned'], $uChoice['rule_penalty']);
                                $relocatedIds = [];
                                $allOk = true;
                                foreach ($savedList as $savedE) {
                                    $cE = $findBestPlacement($savedE['col_keys'], $savedE['grade_id'], $savedE['subject'], $savedE['lab_constraints'], null, null, [], null, null, false);
                                    if ($cE === null) {
                                        $allOk = false;
                                        break;
                                    }
                                    $relocatedIds[] = $commitUnit($cE['day'], $cE['slot'], $savedE['col_keys'], $cE['labs'], $savedE['subject'], $savedE['grade_id'], $savedE['lab_constraints'], $cE['non_assigned'], $cE['rule_penalty']);
                                }
                                if ($allOk) {
                                    $repaired = true;
                                    break;
                                }
                                foreach ($relocatedIds as $rid) {
                                    $uncommitUnit($rid);
                                }
                                $uncommitUnit($tmpUId);
                            }

                            // Restore all temporarily removed units
                            foreach ($savedList as $savedE) {
                                $commitUnit($savedE['day'], $savedE['slot'], $savedE['col_keys'], $savedE['labs'], $savedE['subject'], $savedE['grade_id'], $savedE['lab_constraints'], $savedE['non_assigned'], $savedE['rule_penalty']);
                            }
                        }
                    }

                    // Strategy R3: Atomic blocker eviction on free days of batchCols (relocate a blocking unit at (dFree, sIdx) to another (d2, s2))
                    if (!$repaired) {
                        $allowedSet = array_flip($lc['allowed']);
                        $uTeacherId = !empty($sub['teacher_id']) ? (int) $sub['teacher_id'] : null;

                        for ($dFree = 0; $dFree < $numDays; $dFree++) {
                            $busy = false;
                            foreach ($batchCols as $ck) {
                                if (isset($grid[$dFree][$ck])) {
                                    $busy = true;
                                    break;
                                }
                            }
                            if ($busy) {
                                continue;
                            }
                            for ($sIdx = 0; $sIdx < $numSlots; $sIdx++) {
                                $blockerIds = [];
                                foreach ($units as $uid => $uInfo) {
                                    if ($uInfo['day'] !== $dFree || $uInfo['slot'] !== $sIdx) {
                                        continue;
                                    }
                                    $uTId = !empty($uInfo['subject']['teacher_id']) ? (int) $uInfo['subject']['teacher_id'] : null;
                                    $blocksTeacher = $uTeacherId !== null && $uTId === $uTeacherId;
                                    $blocksLab = $maxLabsOverride > 0;
                                    if (!$blocksLab) {
                                        foreach ($uInfo['labs'] as $lIdx) {
                                            if (isset($allowedSet[$lIdx])) {
                                                $blocksLab = true;
                                                break;
                                            }
                                        }
                                    }
                                    if ($blocksTeacher || $blocksLab) {
                                        $blockerIds[] = $uid;
                                    }
                                }

                                foreach ($blockerIds as $bId) {
                                    $savedB = $uncommitUnit($bId);
                                    if ($savedB === null) {
                                        continue;
                                    }
                                    $uChoice = $findBestPlacement($batchCols, $gId, $sub, $lc, null, null, [], $dFree, $sIdx, false);
                                    if ($uChoice !== null) {
                                        $tmpUId = $commitUnit($uChoice['day'], $uChoice['slot'], $batchCols, $uChoice['labs'], $sub, $gId, $lc, $uChoice['non_assigned'], $uChoice['rule_penalty']);
                                        if ($tryRelocateUnit($savedB)) {
                                            $repaired = true;
                                            break 3;
                                        }
                                        $uncommitUnit($tmpUId);
                                    }
                                    // Restore B
                                    $commitUnit($savedB['day'], $savedB['slot'], $savedB['col_keys'], $savedB['labs'], $savedB['subject'], $savedB['grade_id'], $savedB['lab_constraints'], $savedB['non_assigned'], $savedB['rule_penalty']);
                                }
                            }
                        }
                    }

                    if (!$repaired) {
                        $stillUnplaced[] = $uRec;
                    }
                }

                foreach ($stillUnplaced as $uRec) {
                    $sub = $uRec['subject'];
                    $gId = $uRec['grade_id'];
                    foreach ($uRec['col_keys'] as $singleCol) {
                        $colInfo = $colByKey[$singleCol] ?? null;
                        $label = $colInfo
                            ? "{$colInfo['header_title']} ({$colInfo['sub_label']})"
                            : $singleCol;
                        $tooManySubjects = ($gradeSubjectCount[$gId] ?? 0) > $numDays;
                        $warningText = $tooManySubjects
                            ? "وانەی «{$sub['name']}» بۆ ({$label}) دانەنرا چونکە ژمارەی وانە پراکتیکییەکان ({$gradeSubjectCount[$gId]}) لە ژمارەی ڕۆژە بەردەستەکان ({$numDays}) زیاترە."
                            : "وانەی «{$sub['name']}» بۆ ({$label}) دانەنرا بەهۆی پڕبوونی ڕۆژەکان یان تاقیگەکان.";
                        $warnings[] = $warningText;
                        $unplacedItems[] = [
                            'task_key' => $uRec['task_key'],
                            'grade_id' => $gId,
                            'col_key' => $singleCol,
                            'grade_label' => $label,
                            'subject_names' => $sub['name'],
                            'message' => $warningText,
                        ];
                    }
                }
            }

            // Helper: compute current cross-slot teacher conflicts & offending (day, teacherId) pairs
            $getCrossSlotInfo = function () use (&$teacherSlotSubject, $numDays): array {
                $pairs = [];
                $teachers = [];
                for ($d = 0; $d < $numDays; $d++) {
                    $tSlots = [];
                    foreach ($teacherSlotSubject[$d] ?? [] as $sIdx => $tMap) {
                        foreach ($tMap as $tId => $_) {
                            $tSlots[$tId][$sIdx] = true;
                        }
                    }
                    foreach ($tSlots as $tId => $sMap) {
                        if (count($sMap) > 1) {
                            $pairs[] = ['day' => $d, 'teacher_id' => (int) $tId];
                            $teachers[(int) $tId] = true;
                        }
                    }
                }
                return [
                    'count' => count($pairs),
                    'pairs' => $pairs,
                    'teachers' => array_keys($teachers),
                ];
            };

            // 4. Cross-Slot Teacher Conflict Optimizer (Move C1: direct relocate, C2: same-column swap, C3: lab-blocker eviction)
            // Never introduces unplaced exams, lab collisions, same-slot conflicts, or extra non-assigned labs.
            if ($avoidTeacherOtherTimeSlot && empty($unplacedRecords)) {
                $maxOptPasses = 20;
                for ($optPass = 0; $optPass < $maxOptPasses; $optPass++) {
                    $curInfo = $getCrossSlotInfo();
                    $curCross = $curInfo['count'];
                    if ($curCross === 0) {
                        break;
                    }

                    $improved = false;

                    foreach ($curInfo['pairs'] as $conflictPair) {
                        $cDay = $conflictPair['day'];
                        $cTeacherId = $conflictPair['teacher_id'];

                        // Collect movable units for this teacher on the conflicting day
                        $candidateUnitIds = [];
                        foreach ($units as $uid => $uInfo) {
                            if ($uInfo['day'] === $cDay && !empty($uInfo['subject']['teacher_id']) && (int) $uInfo['subject']['teacher_id'] === $cTeacherId) {
                                $candidateUnitIds[] = $uid;
                            }
                        }

                        foreach ($candidateUnitIds as $uid) {
                            if (!isset($units[$uid])) {
                                continue;
                            }
                            $savedU = $uncommitUnit($uid);
                            if ($savedU === null) {
                                continue;
                            }
                            $baseNonAssigned = (int) ($savedU['non_assigned'] ?? 0);

                            // Strategy C1: Relocate $savedU directly to another (day, slot) with strictly fewer cross-slot conflicts
                            $bestMove = null;
                            for ($d2 = 0; $d2 < $numDays; $d2++) {
                                $busy = false;
                                foreach ($savedU['col_keys'] as $ck) {
                                    if (isset($grid[$d2][$ck])) {
                                        $busy = true;
                                        break;
                                    }
                                }
                                if ($busy) {
                                    continue;
                                }
                                for ($s2 = 0; $s2 < $numSlots; $s2++) {
                                    if ($d2 === $savedU['day'] && $s2 === $savedU['slot']) {
                                        continue;
                                    }
                                    if (!$canTeacherUseSlot($d2, $s2, $cTeacherId, (int) $savedU['subject']['id'], count($savedU['col_keys']))) {
                                        continue;
                                    }
                                    if ($teacherCrossSlotPenalty($d2, $s2, $cTeacherId) > 0) {
                                        continue;
                                    }
                                    $labPick = $pickFreeLabs($d2, $s2, count($savedU['col_keys']), [], $savedU['lab_constraints']);
                                    if ($labPick === null || $labPick['non_assigned'] > $baseNonAssigned) {
                                        continue;
                                    }
                                    $tmpId = $commitUnit($d2, $s2, $savedU['col_keys'], $labPick['labs'], $savedU['subject'], $savedU['grade_id'], $savedU['lab_constraints'], $labPick['non_assigned'], $savedU['rule_penalty']);
                                    $newCross = $getCrossSlotInfo()['count'];
                                    $uncommitUnit($tmpId);
                                    if ($newCross < $curCross) {
                                        $overflowPen = ($overflowSlotIdx !== null && $s2 === $overflowSlotIdx) ? 500 : 0;
                                        $score = ($newCross * 1000) + $overflowPen + ($labPick['non_assigned'] * 100) + ($dayExamCount[$d2] * 5) + $s2;
                                        if ($bestMove === null || $score < $bestMove['score']) {
                                            $bestMove = ['day' => $d2, 'slot' => $s2, 'labs' => $labPick['labs'], 'non_assigned' => $labPick['non_assigned'], 'score' => $score];
                                        }
                                    }
                                }
                            }

                            if ($bestMove !== null) {
                                $commitUnit($bestMove['day'], $bestMove['slot'], $savedU['col_keys'], $bestMove['labs'], $savedU['subject'], $savedU['grade_id'], $savedU['lab_constraints'], $bestMove['non_assigned'], $savedU['rule_penalty']);
                                $improved = true;
                                break 2;
                            }

                            // Strategy C2: Swap $savedU with a matching movable unit $savedV occupying the same column(s) on another day
                            $uColKeySet = $savedU['col_keys'];
                            sort($uColKeySet);
                            for ($d2 = 0; $d2 < $numDays; $d2++) {
                                if ($d2 === $savedU['day']) {
                                    continue;
                                }
                                // Find distinct movable units occupying $savedU's columns on $d2
                                $partnerIds = [];
                                $covered = true;
                                foreach ($savedU['col_keys'] as $ck) {
                                    $cell = $grid[$d2][$ck] ?? null;
                                    if (!$cell || empty($cell['_unit_id']) || !isset($units[$cell['_unit_id']])) {
                                        $covered = false;
                                        break;
                                    }
                                    $partnerIds[(int) $cell['_unit_id']] = true;
                                }
                                if (!$covered || count($partnerIds) !== 1) {
                                    continue;
                                }
                                $vId = array_key_first($partnerIds);
                                $vCols = $units[$vId]['col_keys'];
                                sort($vCols);
                                if ($vCols !== $uColKeySet) {
                                    continue;
                                }

                                $savedV = $uncommitUnit($vId);
                                if ($savedV === null) {
                                    continue;
                                }
                                $vBaseNonAssigned = (int) ($savedV['non_assigned'] ?? 0);

                                $uChoice = $findBestPlacement($savedU['col_keys'], $savedU['grade_id'], $savedU['subject'], $savedU['lab_constraints'], null, null, [], $d2, null, false);
                                if ($uChoice !== null && $uChoice['non_assigned'] <= $baseNonAssigned) {
                                    $tmpUId = $commitUnit($uChoice['day'], $uChoice['slot'], $savedU['col_keys'], $uChoice['labs'], $savedU['subject'], $savedU['grade_id'], $savedU['lab_constraints'], $uChoice['non_assigned'], $uChoice['rule_penalty']);
                                    $vChoice = $findBestPlacement($savedV['col_keys'], $savedV['grade_id'], $savedV['subject'], $savedV['lab_constraints'], null, null, [], $savedU['day'], null, false);
                                    if ($vChoice !== null && $vChoice['non_assigned'] <= $vBaseNonAssigned) {
                                        $tmpVId = $commitUnit($vChoice['day'], $vChoice['slot'], $savedV['col_keys'], $vChoice['labs'], $savedV['subject'], $savedV['grade_id'], $savedV['lab_constraints'], $vChoice['non_assigned'], $vChoice['rule_penalty']);
                                        $newCross = $getCrossSlotInfo()['count'];
                                        if ($newCross < $curCross) {
                                            $improved = true;
                                            break 3;
                                        }
                                        $uncommitUnit($tmpVId);
                                    }
                                    $uncommitUnit($tmpUId);
                                }
                                // Restore V
                                $commitUnit($savedV['day'], $savedV['slot'], $savedV['col_keys'], $savedV['labs'], $savedV['subject'], $savedV['grade_id'], $savedV['lab_constraints'], $savedV['non_assigned'], $savedV['rule_penalty']);
                            }

                            // Strategy C3: Evict a lab-blocking unit $savedB on a clean (d2, s2) where $savedU has no cross-slot conflict
                            $allowedSet = array_flip($savedU['lab_constraints']['allowed']);
                            for ($d2 = 0; $d2 < $numDays; $d2++) {
                                if ($d2 === $savedU['day']) {
                                    continue;
                                }
                                $busy = false;
                                foreach ($savedU['col_keys'] as $ck) {
                                    if (isset($grid[$d2][$ck])) {
                                        $busy = true;
                                        break;
                                    }
                                }
                                if ($busy) {
                                    continue;
                                }
                                for ($s2 = 0; $s2 < $numSlots; $s2++) {
                                    if (!$canTeacherUseSlot($d2, $s2, $cTeacherId, (int) $savedU['subject']['id'], count($savedU['col_keys']))) {
                                        continue;
                                    }
                                    if ($teacherCrossSlotPenalty($d2, $s2, $cTeacherId) > 0) {
                                        continue;
                                    }
                                    // Find movable units occupying an allowed lab at (d2, s2)
                                    $blockerIds = [];
                                    foreach ($units as $bId => $bInfo) {
                                        if ($bInfo['day'] !== $d2 || $bInfo['slot'] !== $s2) {
                                            continue;
                                        }
                                        foreach ($bInfo['labs'] as $lIdx) {
                                            if (isset($allowedSet[$lIdx])) {
                                                $blockerIds[] = $bId;
                                                break;
                                            }
                                        }
                                    }
                                    foreach ($blockerIds as $bId) {
                                        if (!isset($units[$bId])) {
                                            continue;
                                        }
                                        $savedB = $uncommitUnit($bId);
                                        if ($savedB === null) {
                                            continue;
                                        }
                                        $bBaseNonAssigned = (int) ($savedB['non_assigned'] ?? 0);
                                        $uChoice = $findBestPlacement($savedU['col_keys'], $savedU['grade_id'], $savedU['subject'], $savedU['lab_constraints'], null, null, [], $d2, $s2, false);
                                        if ($uChoice !== null && $uChoice['non_assigned'] <= $baseNonAssigned) {
                                            $tmpUId = $commitUnit($uChoice['day'], $uChoice['slot'], $savedU['col_keys'], $uChoice['labs'], $savedU['subject'], $savedU['grade_id'], $savedU['lab_constraints'], $uChoice['non_assigned'], $uChoice['rule_penalty']);
                                            $bChoice = $findBestPlacement($savedB['col_keys'], $savedB['grade_id'], $savedB['subject'], $savedB['lab_constraints'], null, null, [], null, null, false);
                                            if ($bChoice !== null && $bChoice['non_assigned'] <= $bBaseNonAssigned) {
                                                $tmpBId = $commitUnit($bChoice['day'], $bChoice['slot'], $savedB['col_keys'], $bChoice['labs'], $savedB['subject'], $savedB['grade_id'], $savedB['lab_constraints'], $bChoice['non_assigned'], $bChoice['rule_penalty']);
                                                $newCross = $getCrossSlotInfo()['count'];
                                                if ($newCross < $curCross) {
                                                    $improved = true;
                                                    break 5;
                                                }
                                                $uncommitUnit($tmpBId);
                                            }
                                            $uncommitUnit($tmpUId);
                                        }
                                        // Restore B
                                        $commitUnit($savedB['day'], $savedB['slot'], $savedB['col_keys'], $savedB['labs'], $savedB['subject'], $savedB['grade_id'], $savedB['lab_constraints'], $savedB['non_assigned'], $savedB['rule_penalty']);
                                    }
                                }
                            }

                            // Restore U if no improving move was found
                            $commitUnit($savedU['day'], $savedU['slot'], $savedU['col_keys'], $savedU['labs'], $savedU['subject'], $savedU['grade_id'], $savedU['lab_constraints'], $savedU['non_assigned'], $savedU['rule_penalty']);
                        }
                    }

                    if (!$improved) {
                        break;
                    }
                }
            }

            // 5. Overflow Slot Compaction Pass: when 3+ time slots exist, move any unit out of the last (overflow) slot
            // back into an earlier slot whenever space exists without worsening lab rules, subject rules, or cross-slot conflicts.
            if ($overflowSlotIdx !== null && empty($unplacedItems)) {
                $curCross = $avoidTeacherOtherTimeSlot ? $getCrossSlotInfo()['count'] : 0;
                $overflowUnitIds = [];
                foreach ($units as $uid => $uInfo) {
                    if ($uInfo['slot'] === $overflowSlotIdx) {
                        $overflowUnitIds[] = $uid;
                    }
                }
                foreach ($overflowUnitIds as $uid) {
                    if (!isset($units[$uid]) || $units[$uid]['slot'] !== $overflowSlotIdx) {
                        continue;
                    }
                    $savedU = $uncommitUnit($uid);
                    if ($savedU === null) {
                        continue;
                    }
                    $uTId = !empty($savedU['subject']['teacher_id']) ? (int) $savedU['subject']['teacher_id'] : null;
                    $baseNonAssigned = (int) ($savedU['non_assigned'] ?? 0);
                    $baseRulePenalty = (int) ($savedU['rule_penalty'] ?? 0);
                    $bestEarlier = null;

                    for ($d2 = 0; $d2 < $numDays; $d2++) {
                        $busy = false;
                        foreach ($savedU['col_keys'] as $ck) {
                            if (isset($grid[$d2][$ck])) {
                                $busy = true;
                                break;
                            }
                        }
                        if ($busy) {
                            continue;
                        }
                        $rPen = !empty($subjectRules)
                            ? $this->evaluateUnitRulePenalty($savedU['grade_id'], [$savedU['subject']], $d2, $numDays, $subjectRules)
                            : 0;
                        if ($rPen > $baseRulePenalty) {
                            continue;
                        }
                        $adjPen = 0;
                        foreach ($savedU['col_keys'] as $ck) {
                            if ($d2 > 0 && isset($grid[$d2 - 1][$ck])) {
                                $adjPen += 350;
                            }
                            if ($d2 < $numDays - 1 && isset($grid[$d2 + 1][$ck])) {
                                $adjPen += 350;
                            }
                        }

                        for ($s2 = 0; $s2 < $overflowSlotIdx; $s2++) {
                            if (!$canTeacherUseSlot($d2, $s2, $uTId, (int) $savedU['subject']['id'], count($savedU['col_keys']))) {
                                continue;
                            }
                            $labPick = $pickFreeLabs($d2, $s2, count($savedU['col_keys']), [], $savedU['lab_constraints']);
                            if ($labPick === null || $labPick['non_assigned'] > $baseNonAssigned) {
                                continue;
                            }
                            $tmpId = $commitUnit($d2, $s2, $savedU['col_keys'], $labPick['labs'], $savedU['subject'], $savedU['grade_id'], $savedU['lab_constraints'], $labPick['non_assigned'], $rPen);
                            $newCross = $avoidTeacherOtherTimeSlot ? $getCrossSlotInfo()['count'] : 0;
                            $uncommitUnit($tmpId);

                            if ($avoidTeacherOtherTimeSlot && $newCross > $curCross) {
                                continue;
                            }
                            $score = ($newCross * 2000) + ($labPick['non_assigned'] * 15000) + $rPen + $adjPen + ($dayExamCount[$d2] * 12) + ($s2 * 6) + ($d2 * 4);
                            if ($bestEarlier === null || $score < $bestEarlier['score']) {
                                $bestEarlier = [
                                    'day' => $d2,
                                    'slot' => $s2,
                                    'labs' => $labPick['labs'],
                                    'non_assigned' => $labPick['non_assigned'],
                                    'rule_penalty' => $rPen,
                                    'new_cross' => $newCross,
                                    'score' => $score,
                                ];
                            }
                        }
                    }

                    if ($bestEarlier !== null) {
                        $commitUnit($bestEarlier['day'], $bestEarlier['slot'], $savedU['col_keys'], $bestEarlier['labs'], $savedU['subject'], $savedU['grade_id'], $savedU['lab_constraints'], $bestEarlier['non_assigned'], $bestEarlier['rule_penalty']);
                        $curCross = $bestEarlier['new_cross'];
                    } else {
                        $commitUnit($savedU['day'], $savedU['slot'], $savedU['col_keys'], $savedU['labs'], $savedU['subject'], $savedU['grade_id'], $savedU['lab_constraints'], $savedU['non_assigned'], $savedU['rule_penalty']);
                    }
                }
            }

            // Compute quality metrics for attempt selection
            $nonAssignedTotal = 0;
            $rulePenaltyTotal = 0;
            $overflowTaskKeys = [];
            foreach ($units as $uInfo) {
                $nonAssignedTotal += (int) ($uInfo['non_assigned'] ?? 0);
                $rulePenaltyTotal += (int) ($uInfo['rule_penalty'] ?? 0);
                if ($overflowSlotIdx !== null && $uInfo['slot'] === $overflowSlotIdx) {
                    $overflowTaskKeys[$uInfo['grade_id'] . ':' . (int) $uInfo['subject']['id']] = true;
                }
            }
            $overflowSlotCount = 0;
            if ($overflowSlotIdx !== null) {
                $overflowTimeLabel = $timeSlots[$overflowSlotIdx];
                for ($d = 0; $d < $numDays; $d++) {
                    foreach ($grid[$d] as $cell) {
                        if (($cell['time'] ?? null) === $overflowTimeLabel) {
                            $overflowSlotCount++;
                        }
                    }
                }
            }
            $crossInfo = $getCrossSlotInfo();
            $crossTaskKeys = [];
            if (!empty($crossInfo['pairs'])) {
                $crossDayTeacher = [];
                foreach ($crossInfo['pairs'] as $cp) {
                    $crossDayTeacher[$cp['day'] . ':' . $cp['teacher_id']] = true;
                }
                foreach ($units as $uInfo) {
                    $tId = !empty($uInfo['subject']['teacher_id']) ? (int) $uInfo['subject']['teacher_id'] : 0;
                    if ($tId && isset($crossDayTeacher[$uInfo['day'] . ':' . $tId])) {
                        $crossTaskKeys[$uInfo['grade_id'] . ':' . (int) $uInfo['subject']['id']] = true;
                    }
                }
            }

            $adjacentDayCount = 0;
            for ($d = 0; $d < $numDays - 1; $d++) {
                foreach ($grid[$d] as $ck => $_) {
                    if (isset($grid[$d + 1][$ck])) {
                        $adjacentDayCount++;
                    }
                }
            }

            return [
                'grid' => $grid,
                'warnings' => $warnings,
                'unplaced_items' => $unplacedItems,
                'unplaced_count' => count($unplacedItems),
                'failed_sync_count' => $failedSyncCount,
                'split_pair_count' => $splitPairCount,
                'non_assigned_labs' => $nonAssignedTotal,
                'cross_slot_count' => $crossInfo['count'],
                'cross_slot_task_keys' => array_keys($crossTaskKeys),
                'rule_penalty_total' => $rulePenaltyTotal,
                'overflow_slot_count' => $overflowSlotCount,
                'overflow_slot_task_keys' => array_keys($overflowTaskKeys),
                'adjacent_day_count' => $adjacentDayCount,
            ];
        };

        $isBetterAttempt = function (array $cand, array $best) use ($avoidTeacherOtherTimeSlot): bool {
            $cTuple = [
                $cand['unplaced_count'],
                $cand['failed_sync_count'],
                $cand['split_pair_count'],
                $cand['non_assigned_labs'],
                $avoidTeacherOtherTimeSlot ? $cand['cross_slot_count'] : 0,
                $cand['rule_penalty_total'],
                $cand['overflow_slot_count'],
                $cand['adjacent_day_count'],
            ];
            $bTuple = [
                $best['unplaced_count'],
                $best['failed_sync_count'],
                $best['split_pair_count'],
                $best['non_assigned_labs'],
                $avoidTeacherOtherTimeSlot ? $best['cross_slot_count'] : 0,
                $best['rule_penalty_total'],
                $best['overflow_slot_count'],
                $best['adjacent_day_count'],
            ];
            return $cTuple < $bTuple;
        };

        $failWeights = [];
        $bestAttempt = null;
        $maxAttempts = 24;

        for ($attemptIdx = 0; $attemptIdx < $maxAttempts; $attemptIdx++) {
            $attemptShuffle = $shuffle || ($attemptIdx >= 3);
            $result = $runAttempt($failWeights, $attemptIdx, $attemptShuffle);

            if ($bestAttempt === null || $isBetterAttempt($result, $bestAttempt)) {
                $bestAttempt = $result;
            }

            // Early exit as soon as we have a spotless schedule with ideal rest-day spacing and zero overflow-slot usage
            $zeroCrossOrIgnored = !$avoidTeacherOtherTimeSlot || $bestAttempt['cross_slot_count'] === 0;
            if (
                $bestAttempt['unplaced_count'] === 0
                && $bestAttempt['failed_sync_count'] === 0
                && $bestAttempt['split_pair_count'] === 0
                && $bestAttempt['non_assigned_labs'] === 0
                && $zeroCrossOrIgnored
                && $bestAttempt['rule_penalty_total'] === 0
                && $bestAttempt['overflow_slot_count'] === 0
                && $bestAttempt['adjacent_day_count'] === 0
            ) {
                break;
            }

            // Conflict-directed weighting: boost any tasks/columns that failed to place or caused cross-slot conflicts
            foreach ($result['unplaced_items'] as $uItem) {
                if (!empty($uItem['task_key'])) {
                    $failWeights[$uItem['task_key']] = ($failWeights[$uItem['task_key']] ?? 0) + 10;
                }
                if (!empty($uItem['col_key'])) {
                    $failWeights['col:' . $uItem['col_key']] = ($failWeights['col:' . $uItem['col_key']] ?? 0) + 3;
                }
            }
            if ($avoidTeacherOtherTimeSlot && !empty($result['cross_slot_task_keys'])) {
                foreach ($result['cross_slot_task_keys'] as $cTaskKey) {
                    $failWeights[$cTaskKey] = ($failWeights[$cTaskKey] ?? 0) + 4;
                }
            }
            if ($overflowSlotIdx !== null && !empty($result['overflow_slot_task_keys'])) {
                foreach ($result['overflow_slot_task_keys'] as $oTaskKey) {
                    $failWeights[$oTaskKey] = ($failWeights[$oTaskKey] ?? 0) + 2;
                }
            }
        }

        $grid = $bestAttempt['grid'];
        $warnings = $bestAttempt['warnings'];
        $unplacedItems = array_map(function (array $item) {
            unset($item['task_key']);
            return $item;
        }, $bestAttempt['unplaced_items']);

        // Build final rows (strip internal _unit_id)
        $rows = [];
        foreach ($days as $dIdx => $dayInfo) {
            $cells = [];
            foreach ($columns as $col) {
                $k = $col['col_key'];
                $cell = $grid[$dIdx][$k] ?? null;
                if (is_array($cell)) {
                    unset($cell['_unit_id']);
                }
                $cells[$k] = $cell;
            }
            $rows[] = [
                'date' => $dayInfo['date'],
                'day_name' => $dayInfo['practical_day_name'],
                'formatted_date' => $dayInfo['short_date'],
                'full_formatted_date' => $dayInfo['formatted_date'],
                'cells' => $cells,
            ];
        }

        // Audit lab, same-slot teacher, and cross-slot teacher conflicts
        $labConflicts = [];
        $teacherConflicts = [];
        $crossSlotConflicts = [];
        foreach ($rows as $row) {
            $usedLabSlot = [];
            $usedTeacherSlot = [];
            $teacherDaySlots = [];
            foreach ($columns as $col) {
                $cell = $row['cells'][$col['col_key']] ?? null;
                if (!$cell || empty($cell['subject_name'])) {
                    continue;
                }
                $slotTime = trim((string) ($cell['time'] ?? ''));
                $labName = trim((string) ($cell['lab'] ?? ''));
                if ($slotTime !== '' && $labName !== '') {
                    $lk = mb_strtolower($slotTime . '::' . $labName);
                    $usedLabSlot[$lk][] = [
                        'label' => "{$col['header_title']} {$col['sub_label']} ({$cell['subject_name']})",
                        'shared_lab' => !empty($cell['shared_lab']),
                        'group_key' => !empty($cell['sync_group_id'])
                            ? ('sync::' . $cell['sync_group_id'])
                            : ('sub::' . mb_strtolower(trim((string) ($cell['subject_name'] ?? '')))),
                    ];
                }
                if (!empty($cell['teacher_id']) && $slotTime !== '') {
                    $tk = $cell['teacher_id'] . '::' . $slotTime;
                    $usedTeacherSlot[$tk]['teacher_name'] = $cell['teacher_name'] ?? 'نەدیاریکراو';
                    $normSubKey = !empty($cell['sync_group_id'])
                        ? ('sync::' . $cell['sync_group_id'])
                        : (mb_strtolower(trim((string) ($cell['subject_name'] ?? ''))) ?: (string) $cell['subject_id']);
                    $usedTeacherSlot[$tk]['subjects'][$normSubKey] = $cell['subject_name'];

                    $tIdKey = (string) $cell['teacher_id'];
                    $teacherDaySlots[$tIdKey]['teacher_name'] = $cell['teacher_name'] ?? 'نەدیاریکراو';
                    $teacherDaySlots[$tIdKey]['slots'][$slotTime][] = "{$col['header_title']} {$col['sub_label']} ({$cell['subject_name']})";
                }
            }
            foreach ($usedLabSlot as $lk => $entries) {
                if (count($entries) > 1) {
                    $firstKey = $entries[0]['group_key'];
                    $allIntentionalShared = true;
                    foreach ($entries as $ent) {
                        if (!$ent['shared_lab'] || $ent['group_key'] !== $firstKey) {
                            $allIntentionalShared = false;
                            break;
                        }
                    }
                    if (!$allIntentionalShared) {
                        $labConflicts[] = [
                            'date' => $row['date'],
                            'details' => implode(' | ', array_column($entries, 'label')),
                        ];
                    }
                }
            }
            foreach ($usedTeacherSlot as $info) {
                if (count($info['subjects']) > 1) {
                    $teacherConflicts[] = [
                        'date' => $row['date'],
                        'teacher_name' => $info['teacher_name'],
                        'details' => implode(' | ', $info['subjects']),
                    ];
                }
            }
            foreach ($teacherDaySlots as $tInfo) {
                if (count($tInfo['slots']) > 1) {
                    $slotParts = [];
                    foreach ($tInfo['slots'] as $st => $entries) {
                        $slotParts[] = "{$st}: " . implode('، ', $entries);
                    }
                    $crossSlotConflicts[] = [
                        'date' => $row['date'],
                        'day_name' => $row['day_name'],
                        'formatted_date' => $row['formatted_date'],
                        'teacher_name' => $tInfo['teacher_name'],
                        'details' => implode(' | ', $slotParts),
                    ];
                }
            }
        }

        $totalPlaced = 0;
        foreach ($rows as $row) {
            foreach ($row['cells'] as $c) {
                if ($c !== null) {
                    $totalPlaced++;
                }
            }
        }

        return [
            'ok' => true,
            'message' => empty($warnings)
                ? 'خشتەی تاقیکردنەوەی پراکتیکی بە سەرکەوتوویی بەپێی گرووپ، کات و تاقیگە بێ هیچ پێکدادانێک دروستکرا.'
                : 'خشتەی پراکتیکی دروستکرا، بەڵام چەند تێبینییەک هەیە.',
            'warnings' => $warnings,
            'stats' => [
                'exam_type' => 'practical',
                'total_days' => $numDays,
                'total_columns' => count($columns),
                'total_units' => $totalPlaced + count($unplacedItems),
                'max_units_needed' => $maxUnitsNeeded,
                'synced_groups' => count($syncedTasks),
                'unplaced_count' => count($unplacedItems),
                'unplaced_items' => $unplacedItems,
                'cross_slot_conflicts_count' => count($crossSlotConflicts),
                'cross_slot_conflicts' => $crossSlotConflicts,
                'same_slot_conflicts_count' => count($teacherConflicts),
                'same_slot_conflicts' => $teacherConflicts,
                'lab_conflicts_count' => count($labConflicts),
                'lab_conflicts' => $labConflicts,
                'lab_overflow_count' => 0,
                'lab_overflows' => [],
            ],
            'schedule_data' => [
                'exam_type' => 'practical',
                'layout' => 'practical_grid',
                'columns' => $columns,
                'header_groups' => $headerGroups,
                'rows' => $rows,
                'practical_time_slots' => $timeSlots,
                'practical_labs' => $labs,
                'max_groups_per_teacher_slot' => $maxGroupsPerTeacherSlot,
                'practical_grade_groups' => $practicalGradeGroups,
                'practical_sync_groups' => $practicalSyncGroups,
                'practical_lab_rules' => array_map(fn ($r) => [
                    'id' => $r['id'],
                    'scope' => $r['scope'],
                    'grade_id' => $r['grade_id'],
                    'subject_id' => $r['subject_id'],
                    'subject_name' => $r['subject_name'],
                    'labs' => $r['labs'],
                    'exclusive_lab' => $r['exclusive_lab'],
                    'prefer_assigned_labs' => $r['prefer_assigned_labs'],
                ], $practicalLabRules),
                'notes' => !empty($options['notes']) ? array_values($options['notes']) : self::defaultPracticalNotes(),
                'time_notes' => [],
                'time_groups' => [],
            ],
        ];
    }

    /**
     * Build per-group columns and stage header groups matching عەمەلی وەرزی یەکەم.docx.
     */
    private function buildPracticalColumnsAndHeaders(Collection $selectedGrades): array
    {
        $columns = [];

        foreach ($selectedGrades as $grade) {
            $rank = (int) ($grade['stage_rank'] ?? 1);
            $bgColor = self::PRACTICAL_STAGE_COLORS[$rank] ?? '#E2E8F0';
            $deptShort = trim((string) ($grade['department_short'] ?? $grade['department_kurdish'] ?? ''));
            $deptLower = mb_strtolower((string) ($grade['department_name'] ?? '') . ' ' . $deptShort);
            $groups = !empty($grade['groups']) ? $grade['groups'] : ['A'];

            // Short stage title like 'یەکەم', 'دووەم', 'سێیەم', 'چوارەم', 'پێنجەم'
            $shortStage = trim(preg_replace('/^قۆناغی\s+/u', '', (string) $grade['stage_title']));
            $isAccounting = str_contains($deptLower, 'کارگێڕی') || str_contains($deptLower, 'ژمێریاری') || str_contains($deptLower, 'accounting') || str_contains($deptLower, 'management');
            $isCyberOrAi = str_contains($deptLower, 'سایبەر') || str_contains($deptLower, 'cyber') || str_contains($deptLower, 'ژیری') || str_contains($deptLower, 'ai');

            // Match official header grouping:
            // - Accounting gets its own header 'کارگێڕی' with groups A, B...
            // - Single-group Stage 1 Cyber/AI merges under 'یەکەم' with sub-label 'سایبەر' / 'ژیری'
            // - Other stages use shortStage (e.g. 'یەکەم', 'دووەم', 'سێیەم', 'چوارەم', 'پێنجەم')
            $headerTitle = $isAccounting ? 'کارگێڕی' : $shortStage;

            foreach ($groups as $grp) {
                $subLabel = $grp;
                if ($rank === 1 && $isCyberOrAi && count($groups) === 1) {
                    $subLabel = str_contains($deptLower, 'ژیری') || str_contains($deptLower, 'ai') ? 'ژیری' : 'سایبەر';
                } elseif ($rank === 1 && $isCyberOrAi && count($groups) > 1) {
                    $shortDept = str_contains($deptLower, 'ژیری') || str_contains($deptLower, 'ai') ? 'ژیری' : 'سایبەر';
                    $subLabel = "{$shortDept} {$grp}";
                }

                $columns[] = [
                    'col_key' => $grade['id'] . '_' . $grp,
                    'grade_id' => (int) $grade['id'],
                    'group' => $grp,
                    'sub_label' => $subLabel,
                    'header_title' => $headerTitle,
                    'class_name' => $grade['class_name'],
                    'stage_title' => $grade['stage_title'],
                    'stage_rank' => $rank,
                    'department_id' => $grade['department_id'],
                    'department_label' => $deptShort,
                    'bg_color' => $bgColor,
                    'header_bg' => $bgColor,
                    'header_text' => '#111827',
                ];
            }
        }

        // Group consecutive columns sharing the same header_title
        $headerGroupList = [];
        foreach ($columns as $col) {
            $count = count($headerGroupList);
            if ($count > 0 && $headerGroupList[$count - 1]['title'] === $col['header_title']) {
                $headerGroupList[$count - 1]['columns'][] = $col;
                $headerGroupList[$count - 1]['colspan'] = count($headerGroupList[$count - 1]['columns']);
            } else {
                $headerGroupList[] = [
                    'title' => $col['header_title'],
                    'colspan' => 1,
                    'columns' => [$col],
                    'header_bg' => $col['header_bg'],
                    'header_text' => $col['header_text'],
                ];
            }
        }

        return [
            $columns,
            [
                'has_sub_header' => true,
                'groups' => $headerGroupList,
            ],
        ];
    }

    public static function defaultTimeNotes(): array
    {
        return [
            'قۆناغەکانی ( یەکەم و چوارەم ) کاتژمێر ( ٣:٠٠ ) تاقیکردنەوەکانیان دەستپێدەکات.',
            'قۆناغەکانی ( دووەم و سێیەم و پێنجەم ) کاتژمێر ( ٣:٠٠ ) تاقیکردنەوەکانیان دەستپێدەکات.',
        ];
    }

    public static function defaultMorningTimeNotes(): array
    {
        return [
            'قۆناغەکانی دەوامی بەیانیان کاتژمێر ( ٩:٠٠ ) تاقیکردنەوەکانیان دەستپێدەکات.',
        ];
    }
}
