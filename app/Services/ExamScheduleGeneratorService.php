<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Grade;
use App\Models\Scopes\DepartmentScope;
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
     * Load all active grades with their subjects, teachers, and department info.
     */
    public function getGradesWithSubjects(): Collection
    {
        $hasDepartments = Schema::hasTable('departments') && Schema::hasColumn('grades', 'department_id');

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

        return $grades->map(function ($grade) use ($hasDepartments) {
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
        $startDate = $options['start_date'];
        $endDate = $options['end_date'];
        $excludedDates = $options['excluded_dates'] ?? [];
        $useKurdishDigits = (bool) ($options['use_kurdish_digits'] ?? true);
        $selectedGradeIds = array_map('intval', $options['selected_grade_ids'] ?? []);
        $excludedSubjectIds = array_map('intval', $options['excluded_subject_ids'] ?? []);
        $pairs = $options['pairs'] ?? []; // [['grade_id' => 1, 'subject_a_id' => 1, 'subject_b_id' => 2], ...]
        $syncSameTeacherSameSubject = (bool) ($options['sync_same_teacher_same_subject'] ?? true);
        $syncStageOneCommon = (bool) ($options['sync_stage_one_common'] ?? true);
        $syncSameTeacherAll = (bool) ($options['sync_same_teacher_all'] ?? false);
        $avoidTeacherOtherTimeSlot = (bool) ($options['avoid_teacher_other_time_slot'] ?? true);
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

        $allGrades = $this->getGradesWithSubjects();
        $selectedGrades = $allGrades
            ->filter(fn ($g) => empty($selectedGradeIds) ? count($g['subjects']) > 0 : in_array($g['id'], $selectedGradeIds, true))
            ->values();

        if ($selectedGrades->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'تکایە لانیکەم یەک قۆناغ هەڵبژێرە کە بابەتی تێدابێت.',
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
        $excludedSubjectSet = array_flip($excludedSubjectIds);
        $units = []; // unit_id => [...]
        $gradeUnits = []; // grade_id => [unit_id, ...]
        $unitCounter = 0;

        foreach ($selectedGrades as $grade) {
            $gradeId = $grade['id'];
            $gradeUnits[$gradeId] = [];

            $subjectsById = [];
            foreach ($grade['subjects'] as $sub) {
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

        // Helper: check if two units are in the same time slot (or if cross-slot avoidance is disabled)
        $canSyncAcrossSlots = function (array $u1, array $u2) use ($avoidTeacherOtherTimeSlot, $getGradeSlot): bool {
            if (!$avoidTeacherOtherTimeSlot) {
                return true;
            }
            return $getGradeSlot($u1['grade_id']) === $getGradeSlot($u2['grade_id']);
        };

        // Priority 1: Same teacher + same normalized subject across different grades (within same time slot)
        if ($syncSameTeacherSameSubject) {
            for ($i = 0; $i < $totalUnits; $i++) {
                for ($j = $i + 1; $j < $totalUnits; $j++) {
                    $u1 = $units[$unitIds[$i]];
                    $u2 = $units[$unitIds[$j]];
                    if ($u1['grade_id'] === $u2['grade_id'] || !$canSyncAcrossSlots($u1, $u2)) {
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
                    if ($u1['grade_id'] === $u2['grade_id'] || !$canSyncAcrossSlots($u1, $u2)) {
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
                    if ($u1['grade_id'] === $u2['grade_id'] || !$canSyncAcrossSlots($u1, $u2)) {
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
        $dayTeachers = array_fill(0, $numDays, []);
        $dayTeacherSlots = array_fill(0, $numDays, []); // day => [teacher_id => [slotKey => count]]
        $unplacedUnits = [];
        $syncedGroupsCount = 0;

        $recordUnitOnDay = function (int $dayIdx, array $unit) use (&$dayTotalExams, &$dayTeachers, &$dayTeacherSlots, $getGradeSlot): void {
            $dayTotalExams[$dayIdx]++;
            $slotKey = $getGradeSlot($unit['grade_id']);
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
                $dayTeachers,
                $dayTeacherSlots,
                $getGradeSlot,
                $avoidTeacherOtherTimeSlot,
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
                        $dayTeachers,
                        $dayTeacherSlots,
                        $getGradeSlot,
                        $avoidTeacherOtherTimeSlot,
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

        // Step 4: Post-placement swap optimization to eliminate any remaining avoidable cross-time-slot teacher conflicts
        if ($avoidTeacherOtherTimeSlot && count($timeGroups) > 1) {
            $grid = $this->optimizeCrossSlotConflicts($grid, $columns, $numDays, $getGradeSlot, $subjectRules);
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

        // Step 5: Audit cross-time-slot teacher conflicts
        $crossSlotConflicts = $this->auditCrossSlotConflicts($grid, $days, $columns, $getGradeSlot, $timeSlotLabel);
        if ($avoidTeacherOtherTimeSlot && !empty($crossSlotConflicts)) {
            $warnings[] = 'تێبینی عەدالەتی مامۆستایان: ' . count($crossSlotConflicts) . ' حاڵەتی ناچاری هەیە کە مامۆستایەک لە دوو کاتی جیاوازی هەمان ڕۆژدا تاقیکردنەوەی هەیە (بەهۆی زۆری وانەکان یان کەمی ڕۆژەکان).';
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
                ? 'خشتەی تاقیکردنەوەکان بە سەرکەوتوویی و بە عەدالەت و بێ هیچ پێکدادانێک دروستکرا.'
                : 'خشتەکە دروستکرا، بەڵام چەند تێبینییەک هەیە.',
            'warnings' => $warnings,
            'stats' => [
                'total_days' => $numDays,
                'total_columns' => count($columns),
                'total_units' => count($units),
                'max_units_needed' => $maxUnitsNeeded,
                'synced_groups' => $syncedGroupsCount,
                'unplaced_count' => count($unplacedUnits),
                'unplaced_items' => $unplacedItems,
                'cross_slot_conflicts_count' => count($crossSlotConflicts),
                'cross_slot_conflicts' => $crossSlotConflicts,
            ],
            'schedule_data' => [
                'columns' => $columns,
                'header_groups' => $headerGroups,
                'rows' => $rows,
                'notes' => $options['notes'] ?? self::defaultNotes(),
                'time_notes' => $options['time_notes'] ?? self::defaultTimeNotes(),
                'time_groups' => $timeGroups,
            ],
        ];
    }

    /**
     * Find the best day for a sync group, strongly avoiding putting the same teacher in two different time slots on the same day.
     */
    private function findBestDayForGroup(
        array $group,
        array $grid,
        int $numDays,
        array $dayTotalExams,
        array $dayTeachers,
        array $dayTeacherSlots,
        callable $getGradeSlot,
        bool $avoidTeacherOtherTimeSlot,
        array $subjectRules,
        bool $shuffle
    ): ?int {
        $bestDay = null;
        $bestScore = PHP_INT_MAX;

        $daysOrder = range(0, $numDays - 1);
        if ($shuffle) {
            shuffle($daysOrder);
        }

        // Precompute teacher => slots for this group
        $groupTeacherSlots = [];
        foreach ($group['units'] as $u) {
            $slotKey = $getGradeSlot($u['grade_id']);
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

            // 4. Teacher fairness & cross-time-slot avoidance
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
                                // Mild penalty for same teacher having another separate exam in the same slot
                                $score += 25;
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
     * whenever it strictly reduces cross-time-slot teacher conflicts without violating subject placement rules.
     */
    private function optimizeCrossSlotConflicts(
        array $grid,
        array $columns,
        int $numDays,
        callable $getGradeSlot,
        array $subjectRules = []
    ): array {
        $countDayConflicts = function (array $dayRow) use ($getGradeSlot): int {
            $teacherSlots = [];
            foreach ($dayRow as $gId => $cell) {
                if (!$cell || empty($cell['subjects'])) {
                    continue;
                }
                $slot = $getGradeSlot((int) $gId);
                foreach ($cell['subjects'] as $sub) {
                    if (!empty($sub['teacher_id'])) {
                        $teacherSlots[(int) $sub['teacher_id']][$slot] = true;
                    }
                }
            }
            $conflicts = 0;
            foreach ($teacherSlots as $slots) {
                if (count($slots) > 1) {
                    $conflicts += count($slots) - 1;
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
