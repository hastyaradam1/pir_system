<?php

namespace App\Services;

use App\Models\ExamRoom;
use App\Models\Scopes\DepartmentScope;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProctoringScheduleGeneratorService
{
    /**
     * Load all active teachers with subjects, excluding placeholder accounts.
     */
    public function getActiveTeachers(): Collection
    {
        return Teacher::with('user:id,name')
            ->whereHas('subjects', function ($query) {
                $query->whereNull('subjects.deleted_at');
            })
            ->whereHas('user', function ($query) {
                $query->whereRaw("TRIM(COALESCE(name, '')) != ''")
                    ->whereRaw('LOWER(TRIM(name)) NOT IN (?, ?)', ['Teacher', 'pcir'])
                    ->whereRaw("LOWER(TRIM(COALESCE(email, ''))) NOT IN (?, ?)", ['teacher@pcir.info', 'pcir@pcir.info']);
            })
            ->withCount([
                'subjects' => fn ($query) => $query->whereNull('subjects.deleted_at'),
            ])
            ->get()
            ->filter(fn ($t) => $t->user && trim((string) $t->user->name) !== '')
            ->map(function ($t) {
                $name = trim($t->user->name);
                return [
                    'id' => $t->id,
                    'name' => $name,
                    'display_name' => $this->formatTeacherName($name, true),
                    'subjects_count' => (int) ($t->subjects_count ?? 0),
                ];
            })
            ->sortBy('name', SORT_NATURAL)
            ->values();
    }

    /**
     * Generate fair, conflict-free proctoring schedules for each time slot in the exam schedule.
     */
    public function generate(array $options): array
    {
        $scheduleData = $options['schedule_data'] ?? [];
        $rows = $scheduleData['rows'] ?? [];
        $columns = $scheduleData['columns'] ?? [];
        $timeGroups = $scheduleData['time_groups'] ?? [];

        if (empty($rows) || empty($columns)) {
            return [
                'ok' => false,
                'message' => 'سەرەتا پێویستە خشتەی تاقیکردنەوەکان دروست بکەیت.',
                'warnings' => [],
                'proctoring_data' => null,
            ];
        }

        if (($scheduleData['layout'] ?? '') === 'practical_grid') {
            return $this->generatePractical($options);
        }

        $sectorsCount = max(1, min(40, (int) ($options['sectors_count'] ?? 10)));
        $proctorsPerSector = max(1, min(3, (int) ($options['proctors_per_sector'] ?? 1)));
        $addHonorific = (bool) ($options['add_honorific_prefix'] ?? true);
        $avoidCommittee = (bool) ($options['avoid_committee'] ?? true);
        $avoidSameDayOtherSlot = (bool) ($options['avoid_same_day_other_slot'] ?? true);
        $allowOtherSlotOnExamDay = (bool) ($options['allow_proctoring_other_slot_on_exam_day'] ?? true);
        $useKurdishDigits = (bool) ($options['use_kurdish_digits'] ?? true);
        $shuffle = (bool) ($options['shuffle'] ?? false);

        $committeeIds = array_map('intval', $options['committee_teacher_ids'] ?? []);
        $excludedIds = array_map('intval', $options['excluded_teacher_ids'] ?? []);
        $committeeSet = array_flip($committeeIds);
        $excludedSet = array_flip($excludedIds);

        // Load all active teachers
        $allTeachers = $this->getActiveTeachers()->keyBy('id');
        if ($allTeachers->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'هیچ مامۆستایەک لە سیستەمدا نەدۆزرایەوە.',
                'warnings' => [],
                'proctoring_data' => null,
            ];
        }

        // Eligible teachers (excluding explicitly excluded teachers)
        $regularTeachers = [];
        $committeeTeachers = [];
        foreach ($allTeachers as $tId => $teacher) {
            if (isset($excludedSet[$tId])) {
                continue;
            }
            $entry = [
                'id' => $tId,
                'name' => $teacher['name'],
                'display_name' => $this->formatTeacherName($teacher['name'], $addHonorific),
                'is_committee' => isset($committeeSet[$tId]),
            ];
            if ($entry['is_committee']) {
                $committeeTeachers[$tId] = $entry;
            } else {
                $regularTeachers[$tId] = $entry;
            }
        }

        if (empty($regularTeachers) && empty($committeeTeachers)) {
            return [
                'ok' => false,
                'message' => 'هیچ مامۆستایەکی بەردەست بۆ چاودێری نەماوەتەوە.',
                'warnings' => [],
                'proctoring_data' => null,
            ];
        }

        // Build time slots list
        $slots = [];
        $validTimeGroups = array_values(array_filter($timeGroups, fn ($tg) => !empty($tg['grade_ids'])));

        if (!empty($validTimeGroups)) {
            foreach ($validTimeGroups as $idx => $tg) {
                $timeText = trim((string) ($tg['time'] ?? ''));
                $displayTime = $timeText !== ''
                    ? ($useKurdishDigits ? $this->toKurdishDigits($timeText) : $timeText)
                    : ($useKurdishDigits ? $this->toKurdishDigits((string) ($idx + 1)) : (string) ($idx + 1));
                $slots[] = [
                    'slot_id' => (string) ($tg['id'] ?? ('slot-' . $idx)),
                    'time' => $displayTime,
                    'title' => "خشتەی چاودێری مامۆستایان کاتژمێر ( {$displayTime} )",
                    'bg_color' => $tg['bg_color'] ?? '',
                    'header_bg' => $tg['header_bg'] ?? '',
                    'header_text' => $tg['header_text'] ?? '',
                    'grade_ids' => array_map('intval', $tg['grade_ids'] ?? []),
                ];
            }
        } else {
            $slots[] = [
                'slot_id' => 'default',
                'time' => '٣:٠٠',
                'title' => 'خشتەی چاودێری مامۆستایان',
                'bg_color' => '',
                'header_bg' => '',
                'header_text' => '',
                'grade_ids' => array_map(fn ($c) => (int) $c['grade_id'], $columns),
            ];
        }

        // Track fairness & constraints across all slots and days
        $totalShifts = [];
        $slotShifts = [];
        $lastDayIndex = [];
        $sectorHistory = []; // teacher_id => [sectorNum => count]
        $lastSectorOverall = []; // teacher_id => last sector number assigned overall
        $lastSectorInSlot = []; // slot_id => [teacher_id => last sector number in this slot]
        $prevDaySectorInSlot = []; // slot_id => [sectorNum => [teacher_id => true]] (immediately preceding active day)
        $examDaysCount = []; // teacher_id => count of (day, slot) where they have an exam
        $assignedOnDate = []; // date => [teacher_id => true]

        foreach (array_keys($regularTeachers + $committeeTeachers) as $tId) {
            $totalShifts[$tId] = 0;
            $lastDayIndex[$tId] = -99;
            $sectorHistory[$tId] = [];
            $lastSectorOverall[$tId] = null;
            $examDaysCount[$tId] = 0;
        }

        foreach ($slots as $slot) {
            $slotShifts[$slot['slot_id']] = [];
            $lastSectorInSlot[$slot['slot_id']] = [];
            $prevDaySectorInSlot[$slot['slot_id']] = [];
            foreach (array_keys($regularTeachers + $committeeTeachers) as $tId) {
                $slotShifts[$slot['slot_id']][$tId] = 0;
                $lastSectorInSlot[$slot['slot_id']][$tId] = null;
            }
        }

        // Precompute active days & exam owners per (slot, day) and across the entire day
        $slotActiveDays = [];
        $slotExamOwners = [];
        $dayAllExamOwners = [];
        foreach ($slots as $slot) {
            $sId = $slot['slot_id'];
            $slotActiveDays[$sId] = [];
            $slotExamOwners[$sId] = [];

            foreach ($rows as $dayIdx => $row) {
                $date = $row['date'];
                $hasAnyExam = false;
                $owners = [];

                foreach ($slot['grade_ids'] as $gId) {
                    $cell = $row['cells'][(string) $gId] ?? null;
                    if (!$cell || empty($cell['subjects'])) {
                        continue;
                    }
                    $hasAnyExam = true;
                    foreach ($cell['subjects'] as $sub) {
                        if (!empty($sub['teacher_id'])) {
                            $owners[(int) $sub['teacher_id']] = true;
                        }
                    }
                }

                if ($hasAnyExam) {
                    $dashDate = str_replace('/', '-', (string) ($row['formatted_date'] ?? $date));
                    $slotActiveDays[$sId][] = [
                        'day_index' => $dayIdx,
                        'date' => $date,
                        'day_name' => $row['day_name'] ?? '',
                        'formatted_date' => $dashDate,
                    ];
                    $slotExamOwners[$sId][$date] = array_keys($owners);
                    foreach (array_keys($owners) as $ownerId) {
                        $dayAllExamOwners[$date][$ownerId] = true;
                        if (isset($examDaysCount[$ownerId])) {
                            $examDaysCount[$ownerId]++;
                        }
                    }
                }
            }
        }

        // Initialize grids per slot
        $slotGrids = [];
        foreach ($slots as $slot) {
            $sId = $slot['slot_id'];
            $slotGrids[$sId] = [];
            for ($sec = 1; $sec <= $sectorsCount; $sec++) {
                $slotGrids[$sId][$sec] = [];
            }
        }

        $warnings = [];
        $committeeUsedCount = 0;
        $totalCells = 0;
        $filledCells = 0;

        // Assign day by day across all slots for balanced fairness
        foreach ($rows as $dayIdx => $row) {
            $date = $row['date'];
            $assignedOnDate[$date] = [];

            foreach ($slots as $slot) {
                $sId = $slot['slot_id'];
                if (!isset($slotExamOwners[$sId][$date])) {
                    continue; // No exams in this time slot on this day
                }

                $ownersSet = array_flip($slotExamOwners[$sId][$date]);
                $allDayOwnersSet = $dayAllExamOwners[$date] ?? [];
                $needed = $sectorsCount * $proctorsPerSector;
                $totalCells += $needed;

                $picked = [];
                $pickedSet = [];

                // Helper to rank candidates fairly
                $rankCandidates = function (array $pool) use (
                    $ownersSet,
                    $allDayOwnersSet,
                    $allowOtherSlotOnExamDay,
                    &$pickedSet,
                    &$assignedOnDate,
                    $date,
                    $avoidSameDayOtherSlot,
                    &$totalShifts,
                    &$slotShifts,
                    $sId,
                    &$lastDayIndex,
                    $dayIdx,
                    $shuffle
                ): array {
                    $candidates = [];
                    foreach ($pool as $tId => $teacher) {
                        // Hard constraint 1: Never assign a teacher who has their own exam in this slot/day
                        if (isset($ownersSet[$tId])) {
                            continue;
                        }
                        // Optional constraint: If disallowed, skip teachers who have an exam in ANY other slot on this day
                        if (!$allowOtherSlotOnExamDay && isset($allDayOwnersSet[$tId])) {
                            continue;
                        }
                        // Hard constraint 2: Never duplicate a teacher in the same slot/day
                        if (isset($pickedSet[$tId])) {
                            continue;
                        }

                        $otherSlotToday = ($avoidSameDayOtherSlot && isset($assignedOnDate[$date][$tId])) ? 1 : 0;
                        $consecutiveDay = ($lastDayIndex[$tId] === $dayIdx - 1) ? 1 : 0;

                        $candidates[] = [
                            'teacher' => $teacher,
                            'other_slot_today' => $otherSlotToday,
                            'total_shifts' => $totalShifts[$tId] ?? 0,
                            'slot_shifts' => $slotShifts[$sId][$tId] ?? 0,
                            'consecutive' => $consecutiveDay,
                            'rand' => $shuffle ? random_int(1, 100000) : (($tId * 31 + $dayIdx * 17) % 997),
                        ];
                    }

                    usort($candidates, function ($a, $b) {
                        if ($a['other_slot_today'] !== $b['other_slot_today']) {
                            return $a['other_slot_today'] <=> $b['other_slot_today'];
                        }
                        if ($a['total_shifts'] !== $b['total_shifts']) {
                            return $a['total_shifts'] <=> $b['total_shifts'];
                        }
                        if ($a['slot_shifts'] !== $b['slot_shifts']) {
                            return $a['slot_shifts'] <=> $b['slot_shifts'];
                        }
                        if ($a['consecutive'] !== $b['consecutive']) {
                            return $a['consecutive'] <=> $b['consecutive'];
                        }
                        return $a['rand'] <=> $b['rand'];
                    });

                    return $candidates;
                };

                // 1. Pick from Regular (non-committee) teachers first
                $regularPool = $avoidCommittee ? $regularTeachers : ($regularTeachers + $committeeTeachers);
                $regularCandidates = $rankCandidates($regularPool);

                foreach ($regularCandidates as $cand) {
                    if (count($picked) >= $needed) {
                        break;
                    }
                    $t = $cand['teacher'];
                    $picked[] = $t;
                    $pickedSet[$t['id']] = true;
                }

                // 2. Fallback to Committee teachers ONLY if there is a shortage
                if ($avoidCommittee && count($picked) < $needed && !empty($committeeTeachers)) {
                    $committeeCandidates = $rankCandidates($committeeTeachers);
                    $committeePickedNames = [];

                    foreach ($committeeCandidates as $cand) {
                        if (count($picked) >= $needed) {
                            break;
                        }
                        $t = $cand['teacher'];
                        $picked[] = $t;
                        $pickedSet[$t['id']] = true;
                        $committeeUsedCount++;
                        $committeePickedNames[] = $t['display_name'];
                    }

                    if (!empty($committeePickedNames)) {
                        $dashDate = str_replace('/', '-', (string) ($row['formatted_date'] ?? $date));
                        $warnings[] = "لە ڕۆژی {$row['day_name']} ({$dashDate}) - کاتژمێر {$slot['time']} بەهۆی کەمی مامۆستای بەردەست، لە لیژنەی تاقیکردنەوەکان (" . implode('، ', $committeePickedNames) . ") بۆ چاودێری دانرا.";
                    }
                }

                if (count($picked) < $needed) {
                    $dashDate = str_replace('/', '-', (string) ($row['formatted_date'] ?? $date));
                    $shortfall = $needed - count($picked);
                    $warnings[] = "لە ڕۆژی {$row['day_name']} ({$dashDate}) - کاتژمێر {$slot['time']} ژمارەی مامۆستای بەردەست بەشی هەموو کەرتەکانی نەکرد ({$shortfall} شوێن بەتاڵ مایەوە).";
                }

                // 3. Assign picked teachers to sectors avoiding consecutive same-sector assignments and minimizing repeats
                $sectorCost = function (int $tId, int $sec) use (
                    &$prevDaySectorInSlot,
                    &$lastSectorInSlot,
                    &$lastSectorOverall,
                    &$sectorHistory,
                    $sId,
                    $dayIdx,
                    $shuffle
                ): int {
                    $cost = 0;
                    // Highest penalty: same sector on the immediately previous active day of this slot (side-by-side in table)
                    if (isset($prevDaySectorInSlot[$sId][$sec][$tId])) {
                        $cost += 10000;
                    }
                    // High penalty: same sector as this teacher's previous shift in this slot (even with a gap day)
                    if (($lastSectorInSlot[$sId][$tId] ?? null) === $sec) {
                        $cost += 2000;
                    }
                    // Medium-high penalty: same sector as this teacher's previous shift overall (across slots)
                    if (($lastSectorOverall[$tId] ?? null) === $sec) {
                        $cost += 1000;
                    }
                    // General fairness: prefer sectors this teacher has visited fewer times
                    $cost += ($sectorHistory[$tId][$sec] ?? 0) * 50;
                    // Mild tie-breaker for variety
                    $cost += $shuffle ? (($tId * 13 + $sec * 7 + $dayIdx * 3) % 19) : (($tId * 11 + $sec * 5 + $dayIdx) % 17);
                    return $cost;
                };

                // Build ordered sector slots
                $sectorOrder = range(1, $sectorsCount);
                if ($shuffle) {
                    shuffle($sectorOrder);
                } else {
                    // Rotate starting sector each day so teachers don't drift into identical patterns
                    $shiftBy = $dayIdx % $sectorsCount;
                    $sectorOrder = array_merge(array_slice($sectorOrder, $shiftBy), array_slice($sectorOrder, 0, $shiftBy));
                }

                $assignedBySector = []; // sec => [teacherEntry, ...]
                for ($sec = 1; $sec <= $sectorsCount; $sec++) {
                    $assignedBySector[$sec] = [];
                }

                $remainingPicked = $picked;
                for ($p = 0; $p < $proctorsPerSector; $p++) {
                    foreach ($sectorOrder as $sec) {
                        if (empty($remainingPicked)) {
                            break 2;
                        }

                        $bestIdx = 0;
                        $bestCost = PHP_INT_MAX;
                        foreach ($remainingPicked as $idx => $t) {
                            $c = $sectorCost($t['id'], $sec);
                            if ($c < $bestCost) {
                                $bestCost = $c;
                                $bestIdx = $idx;
                            }
                        }

                        $chosen = $remainingPicked[$bestIdx];
                        array_splice($remainingPicked, $bestIdx, 1);
                        $assignedBySector[$sec][] = $chosen;
                    }
                }

                // Local 2-opt swap pass across sectors of this day/slot to eliminate any remaining avoidable consecutive repeats
                $swapImproved = true;
                $swapPasses = 0;
                while ($swapImproved && $swapPasses < 20) {
                    $swapImproved = false;
                    $swapPasses++;

                    for ($secA = 1; $secA <= $sectorsCount; $secA++) {
                        foreach ($assignedBySector[$secA] as $idxA => $tA) {
                            for ($secB = $secA + 1; $secB <= $sectorsCount; $secB++) {
                                foreach ($assignedBySector[$secB] as $idxB => $tB) {
                                    $before = $sectorCost($tA['id'], $secA) + $sectorCost($tB['id'], $secB);
                                    $after = $sectorCost($tA['id'], $secB) + $sectorCost($tB['id'], $secA);
                                    if ($after < $before) {
                                        $assignedBySector[$secA][$idxA] = $tB;
                                        $assignedBySector[$secB][$idxB] = $tA;
                                        $tA = $tB;
                                        $swapImproved = true;
                                    }
                                }
                            }
                        }
                    }
                }

                // Commit finalized sector assignments and update tracking state
                $todaySectorMap = [];
                for ($sec = 1; $sec <= $sectorsCount; $sec++) {
                    $cellEntries = [];
                    $todaySectorMap[$sec] = [];

                    foreach ($assignedBySector[$sec] as $chosen) {
                        $tId = $chosen['id'];
                        $totalShifts[$tId] = ($totalShifts[$tId] ?? 0) + 1;
                        $slotShifts[$sId][$tId] = ($slotShifts[$sId][$tId] ?? 0) + 1;
                        $lastDayIndex[$tId] = $dayIdx;
                        $sectorHistory[$tId][$sec] = ($sectorHistory[$tId][$sec] ?? 0) + 1;
                        $lastSectorOverall[$tId] = $sec;
                        $lastSectorInSlot[$sId][$tId] = $sec;
                        $todaySectorMap[$sec][$tId] = true;
                        $assignedOnDate[$date][$tId] = true;
                        $filledCells++;

                        $cellEntries[] = [
                            'teacher_id' => $tId,
                            'name' => $chosen['display_name'],
                            'raw_name' => $chosen['name'],
                            'is_committee' => $chosen['is_committee'],
                        ];
                    }

                    $slotGrids[$sId][$sec][$date] = $cellEntries;
                }
                $prevDaySectorInSlot[$sId] = $todaySectorMap;
            }
        }

        // Build final output tables
        $tables = [];
        $sectorsList = [];
        for ($sec = 1; $sec <= $sectorsCount; $sec++) {
            $sectorsList[] = [
                'number' => $sec,
                'label' => $useKurdishDigits ? $this->toKurdishDigits((string) $sec) : (string) $sec,
            ];
        }

        foreach ($slots as $slot) {
            $sId = $slot['slot_id'];
            if (empty($slotActiveDays[$sId])) {
                continue;
            }
            $tables[] = [
                'slot_id' => $sId,
                'time' => $slot['time'],
                'title' => $slot['title'],
                'bg_color' => $slot['bg_color'],
                'header_bg' => $slot['header_bg'],
                'header_text' => $slot['header_text'],
                'days' => $slotActiveDays[$sId],
                'sectors' => $sectorsList,
                'grid' => $slotGrids[$sId],
                'exam_owners_by_day' => $slotExamOwners[$sId],
            ];
        }

        // Build fairness summary per teacher
        $teacherSummary = [];
        $regularShiftCounts = [];

        foreach ($regularTeachers + $committeeTeachers as $tId => $teacher) {
            $count = $totalShifts[$tId] ?? 0;
            if (!$teacher['is_committee']) {
                $regularShiftCounts[] = $count;
            }
            $perSlot = [];
            foreach ($slots as $slot) {
                $perSlot[$slot['slot_id']] = $slotShifts[$slot['slot_id']][$tId] ?? 0;
            }
            $teacherSummary[] = [
                'id' => $tId,
                'name' => $teacher['name'],
                'display_name' => $teacher['display_name'],
                'is_committee' => $teacher['is_committee'],
                'total_shifts' => $count,
                'exam_days_count' => $examDaysCount[$tId] ?? 0,
                'per_slot_shifts' => $perSlot,
            ];
        }

        usort($teacherSummary, function ($a, $b) {
            if ($a['is_committee'] !== $b['is_committee']) {
                return (int) $a['is_committee'] <=> (int) $b['is_committee'];
            }
            if ($b['total_shifts'] !== $a['total_shifts']) {
                return $b['total_shifts'] <=> $a['total_shifts'];
            }
            return strcmp($a['name'], $b['name']);
        });

        $regularMin = !empty($regularShiftCounts) ? min($regularShiftCounts) : 0;
        $regularMax = !empty($regularShiftCounts) ? max($regularShiftCounts) : 0;

        return [
            'ok' => true,
            'message' => empty($warnings)
                ? 'خشتەی چاودێری مامۆستایان بە دادپەروەری و بێ هیچ بەریەککەوتن و دووبارەبوونەوەیەک دروستکرا.'
                : 'خشتەی چاودێری دروستکرا، بەڵام چەند تێبینییەک هەیە.',
            'warnings' => $warnings,
            'stats' => [
                'total_cells' => $totalCells,
                'filled_cells' => $filledCells,
                'empty_cells' => max(0, $totalCells - $filledCells),
                'committee_used_count' => $committeeUsedCount,
                'regular_min_shifts' => $regularMin,
                'regular_max_shifts' => $regularMax,
                'teacher_summary' => $teacherSummary,
            ],
            'proctoring_data' => [
                'tables' => $tables,
                'notes' => $options['notes'] ?? self::defaultNotes(),
                'config' => [
                    'sectors_count' => $sectorsCount,
                    'proctors_per_sector' => $proctorsPerSector,
                    'add_honorific_prefix' => $addHonorific,
                    'avoid_committee' => $avoidCommittee,
                    'avoid_same_day_other_slot' => $avoidSameDayOtherSlot,
                    'allow_proctoring_other_slot_on_exam_day' => $allowOtherSlotOnExamDay,
                    'committee_teacher_ids' => $committeeIds,
                    'excluded_teacher_ids' => $excludedIds,
                    'notes' => $options['notes'] ?? self::defaultNotes(),
                ],
                'teacher_summary' => $teacherSummary,
            ],
        ];
    }

    /**
     * Generate fair, conflict-free Practical Proctoring Schedule (م.چاودێر + م.هاوکار)
     * directly from the actual Labs & Time Slots placed in the Practical Exam Schedule.
     */
    public function generatePractical(array $options): array
    {
        $scheduleData = $options['schedule_data'] ?? [];
        $rows = $scheduleData['rows'] ?? [];
        $columns = $scheduleData['columns'] ?? [];
        $headerGroups = $scheduleData['header_groups'] ?? ['has_sub_header' => true, 'groups' => []];

        $addHonorific = (bool) ($options['add_honorific_prefix'] ?? true);
        $avoidCommittee = (bool) ($options['avoid_committee'] ?? true);
        $avoidSameDayOtherSlot = (bool) ($options['avoid_same_day_other_slot'] ?? true);
        $allowOtherSlotOnExamDay = (bool) ($options['allow_proctoring_other_slot_on_exam_day'] ?? true);
        $shuffle = (bool) ($options['shuffle'] ?? false);

        $committeeIds = array_map('intval', $options['committee_teacher_ids'] ?? []);
        $excludedIds = array_map('intval', $options['excluded_teacher_ids'] ?? []);
        $committeeSet = array_flip($committeeIds);
        $excludedSet = array_flip($excludedIds);

        $allTeachers = $this->getActiveTeachers()->keyBy('id');
        if ($allTeachers->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'هیچ مامۆستایەک لە سیستەمدا نەدۆزرایەوە.',
                'warnings' => [],
                'proctoring_data' => null,
            ];
        }

        $regularTeachers = [];
        $committeeTeachers = [];
        $helperTeachers = [];
        foreach ($allTeachers as $tId => $teacher) {
            $entry = [
                'id' => $tId,
                'name' => $teacher['name'],
                'display_name' => $this->formatTeacherName($teacher['name'], $addHonorific),
                'is_committee' => isset($committeeSet[$tId]),
                'is_helper_pool' => isset($excludedSet[$tId]),
            ];
            if ($entry['is_helper_pool']) {
                // In practical proctoring, teachers excluded from proctoring form the م.هاوکار (helper) pool
                $helperTeachers[$tId] = $entry;
            } elseif ($entry['is_committee']) {
                $committeeTeachers[$tId] = $entry;
            } else {
                $regularTeachers[$tId] = $entry;
            }
        }

        if (empty($regularTeachers) && empty($committeeTeachers)) {
            return [
                'ok' => false,
                'message' => 'هیچ مامۆستایەکی بەردەست بۆ چاودێری نەماوەتەوە.',
                'warnings' => [],
                'proctoring_data' => null,
            ];
        }

        // Collect ordered labs & time slots actually used in the practical schedule
        $configuredLabs = array_values(array_filter(
            array_map(fn ($l) => trim((string) $l), $scheduleData['practical_labs'] ?? []),
            fn ($l) => $l !== ''
        ));
        $configuredTimeSlots = array_values(array_filter(
            array_map(fn ($t) => trim((string) $t), $scheduleData['practical_time_slots'] ?? []),
            fn ($t) => $t !== ''
        ));

        $labsSeen = [];
        foreach ($configuredLabs as $l) {
            $labsSeen[mb_strtolower($l)] = $l;
        }
        $timesSeen = [];
        foreach ($configuredTimeSlots as $t) {
            $timesSeen[$t] = $t;
        }
        foreach ($rows as $row) {
            foreach ($row['cells'] ?? [] as $cell) {
                if (!$cell || empty($cell['subject_name'])) {
                    continue;
                }
                $l = trim((string) ($cell['lab'] ?? ''));
                if ($l !== '' && !isset($labsSeen[mb_strtolower($l)])) {
                    $labsSeen[mb_strtolower($l)] = $l;
                }
                $t = trim((string) ($cell['time'] ?? ''));
                if ($t !== '' && !isset($timesSeen[$t])) {
                    $timesSeen[$t] = $t;
                }
            }
        }
        $labsList = array_values($labsSeen);
        $timeSlotsList = array_values($timesSeen);

        // Fairness & anti-repetition trackers
        $allEligible = $regularTeachers + $committeeTeachers;
        $allTracked = $allEligible + $helperTeachers;
        $totalShifts = [];
        $helperShifts = [];
        $examDaysCount = [];
        $lastDayIndex = [];
        $lastLab = [];
        $labHistory = [];

        foreach (array_keys($allTracked) as $tId) {
            $totalShifts[$tId] = 0;
            $helperShifts[$tId] = 0;
            $examDaysCount[$tId] = 0;
            $lastDayIndex[$tId] = -99;
            $lastLab[$tId] = null;
            $labHistory[$tId] = [];
        }

        $warnings = [];
        $committeeUsedCount = 0;
        $totalLabSessions = 0;
        $filledLabSessions = 0;
        $hasAnyHelperSession = false;
        $proctoringRows = [];

        foreach ($rows as $dayIdx => $row) {
            $date = (string) ($row['date'] ?? '');
            $cells = is_array($row['cells'] ?? null) ? $row['cells'] : [];

            // Index active exams on this day by time slot and distinct physical lab
            $slotExamOwners = []; // time => [teacherId => true]
            $dayAllExamOwners = []; // teacherId => true
            $roomBuckets = []; // time => [labNorm => ['lab' => str, 'col_keys' => [...], 'is_hall' => bool]]
            $helperBuckets = []; // time => [['key' => str, 'subject_name' => str, 'owner_id' => ?int, 'col_keys' => [...]], ...]

            // Build helper buckets by contiguous non-Hall columns sharing the same (time, subject)
            $activeHelperBucketIdxByTime = []; // time => int (last bucket index)
            $lastColMetaByTime = []; // time => ['col_index' => int, 'sig' => string]

            foreach ($columns as $colIdx => $col) {
                $colKey = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
                $cell = $cells[$colKey] ?? null;
                if (!$cell || empty($cell['subject_name'])) {
                    continue;
                }

                $time = trim((string) ($cell['time'] ?? ''));
                $lab = trim((string) ($cell['lab'] ?? ''));
                $labKey = mb_strtolower($lab !== '' ? $lab : ('col:' . $colKey));
                $isHall = (bool) preg_match('/^\s*hall\b|هۆڵ/iu', $lab);

                if (!isset($roomBuckets[$time][$labKey])) {
                    $roomBuckets[$time][$labKey] = [
                        'lab' => $lab,
                        'lab_key' => $labKey,
                        'col_keys' => [],
                        'is_hall' => $isHall,
                    ];
                }
                $roomBuckets[$time][$labKey]['col_keys'][] = $colKey;

                $ownerId = !empty($cell['teacher_id']) ? (int) $cell['teacher_id'] : null;
                if ($ownerId) {
                    $slotExamOwners[$time][$ownerId] = true;
                    $dayAllExamOwners[$ownerId] = true;
                }

                // Group non-Hall lab exams into helper sessions (contiguous columns of same subject & time share 1 م.هاوکار)
                if (!$isHall) {
                    $subjectSig = mb_strtolower(trim((string) ($cell['subject_name'] ?? ''))) . '|' . ($ownerId ?? 0);
                    $prevMeta = $lastColMetaByTime[$time] ?? null;
                    if ($prevMeta !== null && $prevMeta['col_index'] === $colIdx - 1 && $prevMeta['sig'] === $subjectSig) {
                        $bIdx = $activeHelperBucketIdxByTime[$time];
                        $helperBuckets[$time][$bIdx]['col_keys'][] = $colKey;
                    } else {
                        $bIdx = count($helperBuckets[$time] ?? []);
                        $helperBuckets[$time][$bIdx] = [
                            'key' => $time . '|h|' . $bIdx . '|' . $subjectSig,
                            'subject_name' => (string) ($cell['subject_name'] ?? ''),
                            'owner_id' => $ownerId,
                            'col_keys' => [$colKey],
                        ];
                        $activeHelperBucketIdxByTime[$time] = $bIdx;
                    }
                    $lastColMetaByTime[$time] = ['col_index' => $colIdx, 'sig' => $subjectSig];
                }
            }

            foreach (array_keys($dayAllExamOwners) as $ownerId) {
                if (isset($examDaysCount[$ownerId])) {
                    $examDaysCount[$ownerId]++;
                }
            }

            // Assign 1 proctor per distinct (time, lab) session + 1 fair helper per non-Hall lab group on this day
            $assignedProctorOnDate = []; // teacherId => true
            $assignedHelperOnDate = []; // teacherId => true
            $assignedProctorByLab = []; // time => [labKey => teacherEntry|null]
            $assignedHelperByCol = []; // colKey => teacherEntry|null

            $orderedTimesForDay = array_values(array_unique(array_merge($timeSlotsList, array_keys($roomBuckets))));
            foreach ($orderedTimesForDay as $time) {
                if (empty($roomBuckets[$time])) {
                    continue;
                }

                $ownersInSlot = $slotExamOwners[$time] ?? [];
                $pickedInSlot = []; // teacherId => true (cannot be in 2 labs or both proctor+helper at the same time)

                $labKeys = array_keys($roomBuckets[$time]);
                if ($shuffle) {
                    shuffle($labKeys);
                }

                foreach ($labKeys as $labKey) {
                    $bucket = $roomBuckets[$time][$labKey];
                    $totalLabSessions++;

                    $rankPool = function (array $pool) use (
                        $ownersInSlot,
                        $dayAllExamOwners,
                        $allowOtherSlotOnExamDay,
                        $avoidSameDayOtherSlot,
                        &$pickedInSlot,
                        &$assignedProctorOnDate,
                        &$assignedHelperOnDate,
                        &$totalShifts,
                        &$helperShifts,
                        &$lastDayIndex,
                        &$lastLab,
                        &$labHistory,
                        $dayIdx,
                        $labKey,
                        $shuffle
                    ): array {
                        $candidates = [];
                        foreach ($pool as $tId => $teacher) {
                            // Hard constraint 1: Never proctor during own subject exam in this time slot
                            if (isset($ownersInSlot[$tId])) {
                                continue;
                            }
                            // Hard constraint 2: Never proctor two different labs at the exact same time
                            if (isset($pickedInSlot[$tId])) {
                                continue;
                            }
                            // Optional constraint: If disallowed, skip teachers who have an exam in any other slot today
                            if (!$allowOtherSlotOnExamDay && isset($dayAllExamOwners[$tId])) {
                                continue;
                            }

                            $otherSlotDutyToday = ($avoidSameDayOtherSlot && (isset($assignedProctorOnDate[$tId]) || isset($assignedHelperOnDate[$tId]))) ? 1 : 0;
                            $otherSlotExamToday = ($avoidSameDayOtherSlot && isset($dayAllExamOwners[$tId])) ? 1 : 0;
                            $sameLabAsLast = ($lastLab[$tId] === $labKey) ? 1 : 0;
                            $labRepeats = $labHistory[$tId][$labKey] ?? 0;
                            $consecutiveDay = ($lastDayIndex[$tId] === $dayIdx - 1) ? 1 : 0;

                            $candidates[] = [
                                'teacher' => $teacher,
                                'other_slot_proctor' => $otherSlotDutyToday,
                                'other_slot_exam' => $otherSlotExamToday,
                                'total_shifts' => $totalShifts[$tId] ?? 0,
                                'combined_shifts' => ($totalShifts[$tId] ?? 0) + ($helperShifts[$tId] ?? 0),
                                'same_lab_last' => $sameLabAsLast,
                                'lab_repeats' => $labRepeats,
                                'consecutive' => $consecutiveDay,
                                'rand' => $shuffle ? random_int(1, 100000) : (($tId * 31 + $dayIdx * 17 + crc32($labKey)) % 997),
                            ];
                        }

                        usort($candidates, function ($a, $b) {
                            foreach (['other_slot_proctor', 'other_slot_exam', 'total_shifts', 'combined_shifts', 'same_lab_last', 'lab_repeats', 'consecutive', 'rand'] as $k) {
                                if ($a[$k] !== $b[$k]) {
                                    return $a[$k] <=> $b[$k];
                                }
                            }
                            return 0;
                        });

                        return $candidates;
                    };

                    $primaryPool = $avoidCommittee ? $regularTeachers : ($regularTeachers + $committeeTeachers);
                    $candidates = $rankPool($primaryPool);
                    $chosen = $candidates[0]['teacher'] ?? null;

                    if ($chosen === null && $avoidCommittee && !empty($committeeTeachers)) {
                        $committeeCandidates = $rankPool($committeeTeachers);
                        $chosen = $committeeCandidates[0]['teacher'] ?? null;
                        if ($chosen !== null) {
                            $committeeUsedCount++;
                            $warnings[] = "لە ڕۆژی {$row['day_name']} ({$row['formatted_date']}) - کاتژمێر {$time} ({$bucket['lab']}) بەهۆی کەمی مامۆستای بەردەست، لە لیژنەی تاقیکردنەوەکان ({$chosen['display_name']}) بۆ چاودێری دانرا.";
                        }
                    }

                    if ($chosen !== null) {
                        $tId = $chosen['id'];
                        $pickedInSlot[$tId] = true;
                        $assignedProctorOnDate[$tId] = true;
                        $totalShifts[$tId] = ($totalShifts[$tId] ?? 0) + 1;
                        $lastDayIndex[$tId] = $dayIdx;
                        $lastLab[$tId] = $labKey;
                        $labHistory[$tId][$labKey] = ($labHistory[$tId][$labKey] ?? 0) + 1;
                        $filledLabSessions++;
                    } else {
                        $warnings[] = "لە ڕۆژی {$row['day_name']} ({$row['formatted_date']}) - کاتژمێر {$time} ({$bucket['lab']}) مامۆستای بەردەست نەدۆزرایەوە بۆ چاودێری.";
                    }

                    $assignedProctorByLab[$time][$labKey] = $chosen;
                }

                // Assign 1 fair م.هاوکار per non-Hall lab subject group in this (day, time) slot:
                // HARD RULES:
                // 1) Drawn EXCLUSIVELY from teachers excluded from proctoring ($helperTeachers)
                // 2) Never the subject's own teacher
                // 3) Never ANY teacher who has an exam (as subject teacher) in this (day, time) slot
                // 4) Never already assigned in this (day, time) slot
                $slotHelperBuckets = $helperBuckets[$time] ?? [];
                if (!empty($slotHelperBuckets)) {
                    $hasAnyHelperSession = true;
                }
                $helperOrder = array_keys($slotHelperBuckets);
                if ($shuffle) {
                    shuffle($helperOrder);
                }

                foreach ($helperOrder as $hbIdx) {
                    $hBucket = $slotHelperBuckets[$hbIdx];
                    $hBucketKey = $hBucket['key'];
                    $hOwnerId = $hBucket['owner_id'];

                    if (empty($helperTeachers)) {
                        foreach ($hBucket['col_keys'] as $ck) {
                            $assignedHelperByCol[$ck] = null;
                        }
                        continue;
                    }

                    $candidates = [];
                    foreach ($helperTeachers as $tId => $teacher) {
                        // Hard rule 2 & 3: Never the subject's teacher, and NEVER any teacher who has an exam in this time slot
                        if ($hOwnerId !== null && $tId === $hOwnerId) {
                            continue;
                        }
                        if (isset($ownersInSlot[$tId])) {
                            continue;
                        }
                        // Hard rule 4: Never already assigned in this exact time slot
                        if (isset($pickedInSlot[$tId])) {
                            continue;
                        }
                        // Optional constraint: If disallowed, skip teachers who have an exam in any other slot today
                        if (!$allowOtherSlotOnExamDay && isset($dayAllExamOwners[$tId])) {
                            continue;
                        }

                        $otherSlotDutyToday = ($avoidSameDayOtherSlot && isset($assignedHelperOnDate[$tId])) ? 1 : 0;
                        $otherSlotExamToday = ($avoidSameDayOtherSlot && isset($dayAllExamOwners[$tId])) ? 1 : 0;
                        $consecutiveDay = ($lastDayIndex[$tId] === $dayIdx - 1) ? 1 : 0;

                        $candidates[] = [
                            'teacher' => $teacher,
                            'other_slot_duty' => $otherSlotDutyToday,
                            'other_slot_exam' => $otherSlotExamToday,
                            'helper_shifts' => $helperShifts[$tId] ?? 0,
                            'consecutive' => $consecutiveDay,
                            'rand' => $shuffle ? random_int(1, 100000) : (($tId * 29 + $dayIdx * 13 + crc32($hBucketKey)) % 997),
                        ];
                    }

                    usort($candidates, function ($a, $b) {
                        foreach (['other_slot_duty', 'other_slot_exam', 'helper_shifts', 'consecutive', 'rand'] as $k) {
                            if ($a[$k] !== $b[$k]) {
                                return $a[$k] <=> $b[$k];
                            }
                        }
                        return 0;
                    });

                    $chosenHelper = $candidates[0]['teacher'] ?? null;

                    if ($chosenHelper !== null) {
                        $htId = $chosenHelper['id'];
                        $pickedInSlot[$htId] = true;
                        $assignedHelperOnDate[$htId] = true;
                        $helperShifts[$htId] = ($helperShifts[$htId] ?? 0) + 1;
                        $lastDayIndex[$htId] = $dayIdx;
                    } else {
                        $warnings[] = "لە ڕۆژی {$row['day_name']} ({$row['formatted_date']}) - کاتژمێر {$time} ({$hBucket['subject_name']}) مامۆستای بەردەست لە لیستی بێبەشکراوەکان (م.هاوکار) نەدۆزرایەوە.";
                    }

                    foreach ($hBucket['col_keys'] as $ck) {
                        $assignedHelperByCol[$ck] = $chosenHelper;
                    }
                }
            }

            // Build enriched cells for this day (preserving exact practical schedule columns & adding proctor + helper)
            $outCells = [];
            foreach ($columns as $col) {
                $colKey = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
                $cell = $cells[$colKey] ?? null;
                if (!$cell || empty($cell['subject_name'])) {
                    $outCells[$colKey] = null;
                    continue;
                }

                $time = trim((string) ($cell['time'] ?? ''));
                $lab = trim((string) ($cell['lab'] ?? ''));
                $labKey = mb_strtolower($lab !== '' ? $lab : ('col:' . $colKey));
                $isHall = (bool) preg_match('/^\s*hall\b|هۆڵ/iu', $lab);
                $proctor = $assignedProctorByLab[$time][$labKey] ?? null;
                $helper = !$isHall ? ($assignedHelperByCol[$colKey] ?? null) : null;

                $outCells[$colKey] = [
                    'subject_id' => $cell['subject_id'] ?? null,
                    'subject_name' => $cell['subject_name'] ?? '',
                    'time' => $time,
                    'lab' => $lab,
                    'shared_lab' => !empty($cell['shared_lab']),
                    'proctor_id' => $proctor['id'] ?? null,
                    'proctor_name' => $proctor['display_name'] ?? '',
                    'proctor_raw_name' => $proctor['name'] ?? '',
                    'proctor_is_committee' => (bool) ($proctor['is_committee'] ?? false),
                    'helper_id' => $helper['id'] ?? null,
                    'helper_name' => $helper['display_name'] ?? '',
                    'helper_raw_name' => $helper['name'] ?? '',
                ];
            }

            $proctoringRows[] = [
                'date' => $date,
                'day_name' => $row['day_name'] ?? '',
                'formatted_date' => $row['formatted_date'] ?? $date,
                'full_formatted_date' => $row['full_formatted_date'] ?? ($row['formatted_date'] ?? $date),
                'cells' => $outCells,
            ];
        }

        if ($hasAnyHelperSession && empty($helperTeachers)) {
            $warnings[] = 'هیچ مامۆستایەک وەک «بێبەش لە چاودێری (م.هاوکار)» دیاری نەکراوە، بۆیە خانەکانی م.هاوکار بە بەتاڵی مانەوە.';
        }

        // Build fairness summary per teacher
        $teacherSummary = [];
        $regularShiftCounts = [];
        foreach ($allTracked as $tId => $teacher) {
            $count = $totalShifts[$tId] ?? 0;
            $isHelperPool = (bool) ($teacher['is_helper_pool'] ?? false);
            if (!$teacher['is_committee'] && !$isHelperPool) {
                $regularShiftCounts[] = $count;
            }
            $teacherSummary[] = [
                'id' => $tId,
                'name' => $teacher['name'],
                'display_name' => $teacher['display_name'],
                'is_committee' => $teacher['is_committee'],
                'is_helper_pool' => $isHelperPool,
                'total_shifts' => $count,
                'helper_shifts' => $helperShifts[$tId] ?? 0,
                'exam_days_count' => $examDaysCount[$tId] ?? 0,
                'per_slot_shifts' => [],
            ];
        }

        usort($teacherSummary, function ($a, $b) {
            $groupA = $a['is_helper_pool'] ? 1 : ($a['is_committee'] ? 2 : 0);
            $groupB = $b['is_helper_pool'] ? 1 : ($b['is_committee'] ? 2 : 0);
            if ($groupA !== $groupB) {
                return $groupA <=> $groupB;
            }
            if ($a['is_helper_pool'] && $b['helper_shifts'] !== $a['helper_shifts']) {
                return $b['helper_shifts'] <=> $a['helper_shifts'];
            }
            if ($b['total_shifts'] !== $a['total_shifts']) {
                return $b['total_shifts'] <=> $a['total_shifts'];
            }
            return strcmp($a['name'], $b['name']);
        });

        $regularMin = !empty($regularShiftCounts) ? min($regularShiftCounts) : 0;
        $regularMax = !empty($regularShiftCounts) ? max($regularShiftCounts) : 0;

        return [
            'ok' => true,
            'message' => empty($warnings)
                ? 'خشتەی چاودێری پراکتیکی بەپێی تاقیگەکان بە دادپەروەری و بێ هیچ بەریەککەوتنێک دروستکرا.'
                : 'خشتەی چاودێری پراکتیکی دروستکرا، بەڵام چەند تێبینییەک هەیە.',
            'warnings' => $warnings,
            'stats' => [
                'total_cells' => $totalLabSessions,
                'filled_cells' => $filledLabSessions,
                'empty_cells' => max(0, $totalLabSessions - $filledLabSessions),
                'committee_used_count' => $committeeUsedCount,
                'regular_min_shifts' => $regularMin,
                'regular_max_shifts' => $regularMax,
                'teacher_summary' => $teacherSummary,
            ],
            'proctoring_data' => [
                'layout' => 'practical_proctoring',
                'labs' => $labsList,
                'time_slots' => $timeSlotsList,
                'columns' => $columns,
                'header_groups' => $headerGroups,
                'rows' => $proctoringRows,
                'tables' => [],
                'notes' => $options['notes'] ?? self::defaultNotes(),
                'config' => [
                    'add_honorific_prefix' => $addHonorific,
                    'avoid_committee' => $avoidCommittee,
                    'avoid_same_day_other_slot' => $avoidSameDayOtherSlot,
                    'allow_proctoring_other_slot_on_exam_day' => $allowOtherSlotOnExamDay,
                    'committee_teacher_ids' => $committeeIds,
                    'excluded_teacher_ids' => $excludedIds,
                    'notes' => $options['notes'] ?? self::defaultNotes(),
                ],
                'teacher_summary' => $teacherSummary,
            ],
        ];
    }

    public function formatTeacherName(string $name, bool $addPrefix = true): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return '';
        }

        // Detect and strip any existing honorific prefix (e.g. م., م , د., د , پ.)
        $existingPrefix = '';
        if (preg_match('/^(م\.|د\.|پ\.|م\s+|د\s+)\s*(.+)$/u', $trimmed, $matches)) {
            $rawPrefix = trim($matches[1]);
            $existingPrefix = str_ends_with($rawPrefix, '.') ? $rawPrefix : ($rawPrefix . '.');
            $trimmed = trim($matches[2]);
        }

        // Keep only the first name
        $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
        $firstName = $parts[0] ?? $trimmed;

        if (!$addPrefix) {
            return $firstName;
        }

        $prefix = $existingPrefix !== '' ? $existingPrefix : 'م.';
        return $prefix . $firstName;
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
            'مامۆستای چاودێر (١٥) خولەک پێش دەستپێکردنی تاقیکردنەوە ئامادەبێت.',
            'بەهیچ شێوەیەک مۆڵەت وەرگرتن نیە.',
            'کەرت گۆڕینەوە بە بێ پرسی لیژنەی تاقیکردنەوەکان ڕێگە پێدراو نیە.',
        ];
    }

    /**
     * Build printable pages for "تۆماری پێدان و وەرگرتنەوەی دەفتەر لە م.چاودێر"
     * One page per active exam day per time slot (for all slots or a specific slot).
     */
    public function buildBookletLogs(array $scheduleData, ?string $slotIdFilter = null): array
    {
        $proctoring = $scheduleData['proctoring'] ?? null;
        $tables = $proctoring['tables'] ?? [];
        if (empty($tables)) {
            return [];
        }

        $columns = $scheduleData['columns'] ?? [];
        $rows = $scheduleData['rows'] ?? [];
        $timeGroups = $scheduleData['time_groups'] ?? [];
        $sectorNames = $proctoring['sector_names'] ?? [];
        $sectorExcludedGrades = $proctoring['sector_excluded_grades'] ?? [];
        $sectorIncludedGrades = $proctoring['sector_included_grades'] ?? [];

        // Index columns by grade_id
        $columnsByGrade = [];
        foreach ($columns as $col) {
            $columnsByGrade[(int) ($col['grade_id'] ?? 0)] = $col;
        }

        // Index rows by date
        $rowsByDate = [];
        foreach ($rows as $r) {
            if (!empty($r['date'])) {
                $rowsByDate[$r['date']] = $r;
            }
        }

        // Map slot_id => grade_ids
        $slotGradeIds = [];
        foreach ($timeGroups as $idx => $tg) {
            $sId = (string) ($tg['id'] ?? ('slot-' . $idx));
            $slotGradeIds[$sId] = array_map('intval', $tg['grade_ids'] ?? []);
        }
        $allGradeIds = array_map(fn ($c) => (int) ($c['grade_id'] ?? 0), $columns);
        $roomCtx = $this->loadRoomStudentCountContext();

        $pages = [];

        foreach ($tables as $tIdx => $table) {
            $sId = (string) ($table['slot_id'] ?? 'default');
            if ($slotIdFilter !== null && $slotIdFilter !== '' && $sId !== $slotIdFilter) {
                continue;
            }

            $gradeIds = !empty($slotGradeIds[$sId]) ? $slotGradeIds[$sId] : $allGradeIds;
            $sectors = $table['sectors'] ?? [];
            $grid = $table['grid'] ?? [];
            $slotExcludedMap = $sectorExcludedGrades[$sId] ?? [];
            $slotIncludedMap = $sectorIncludedGrades[$sId] ?? [];
            $slotSectorInfo = $this->computeSlotSectorGradeCounts(
                $gradeIds,
                $sectors,
                $slotExcludedMap,
                $sectorNames,
                $roomCtx,
                $slotIncludedMap
            );

            // Count total grades per stage in this time slot (for accurate stage/dept labels)
            $slotStageTotals = [];
            foreach ($gradeIds as $gId) {
                $rank = $this->inferStageRank($columnsByGrade[$gId] ?? null);
                $slotStageTotals[$rank] = ($slotStageTotals[$rank] ?? 0) + 1;
            }

            // Build Kurdish stages summary for headers (e.g. "یەکەم و چوارەمی پڕۆگرام")
            $stageGradesByRank = [];
            foreach ($gradeIds as $gId) {
                $col = $columnsByGrade[$gId] ?? null;
                $rank = $this->inferStageRank($col);
                if ($rank > 0) {
                    $stageGradesByRank[$rank][] = $col;
                }
            }
            ksort($stageGradesByRank);
            $stageWords = [];
            foreach ($stageGradesByRank as $r => $rankCols) {
                $baseWord = $this->stageRankToKurdishWord((int) $r);
                if ($baseWord === '') {
                    continue;
                }
                $branchLabels = [];
                foreach ($rankCols as $rc) {
                    $suf = $this->shortDepartmentSuffix($rc);
                    if ($suf !== '' && $suf !== 'کۆمپیوتەر' && !in_array($suf, $branchLabels, true)) {
                        $branchLabels[] = $suf;
                    }
                }
                if (count($rankCols) === 1 && count($branchLabels) === 1) {
                    $stageWords[] = $baseWord . 'ی ' . $branchLabels[0];
                } else {
                    $stageWords[] = $baseWord;
                }
            }
            $stagesSummary = '';
            $swCount = count($stageWords);
            if ($swCount === 1) {
                $stagesSummary = $stageWords[0];
            } elseif ($swCount === 2) {
                $stagesSummary = $stageWords[0] . ' و ' . $stageWords[1];
            } elseif ($swCount > 2) {
                $lastWord = array_pop($stageWords);
                $stagesSummary = implode('، ', $stageWords) . ' و ' . $lastWord;
            }

            foreach ($table['days'] ?? [] as $day) {
                $date = $day['date'] ?? '';
                if ($date === '') {
                    continue;
                }

                $examRow = $rowsByDate[$date] ?? null;
                $subjectLines = $this->extractDaySubjectLines($examRow, $gradeIds, $columnsByGrade, $slotStageTotals);

                $sectorRows = [];
                foreach ($sectors as $sector) {
                    $secNum = (int) ($sector['number'] ?? 0);
                    $secLabel = $sector['label'] ?? $this->toKurdishDigits((string) $secNum);

                    $secInfo = $slotSectorInfo[$secNum] ?? null;
                    $matchedRoomName = trim((string) ($secInfo['matched_room']?->name ?? ''));
                    $customName = trim((string) ($sectorNames[$secNum] ?? $sectorNames[(string) $secNum] ?? ''));
                    $sectorDisplayName = $customName !== ''
                        ? $customName
                        : ($matchedRoomName !== '' ? $matchedRoomName : ('کەرتی ' . $secLabel));

                    $entries = $grid[$secNum][$date] ?? $grid[(string) $secNum][$date] ?? [];
                    $proctorParts = [];
                    foreach ($entries as $entry) {
                        $short = $this->formatTeacherName((string) ($entry['name'] ?? ''), true);
                        if ($short !== '') {
                            $proctorParts[] = $short;
                        }
                    }

                    $sectorGradeIds = $secInfo ? $secInfo['active_grade_ids'] : $gradeIds;
                    $sectorGradeCounts = $secInfo ? $secInfo['grade_counts'] : [];
                    $sectorSubjectLines = !empty($sectorGradeIds)
                        ? $this->extractDaySubjectLines($examRow, $sectorGradeIds, $columnsByGrade, $slotStageTotals, $sectorGradeCounts)
                        : [['subject' => '—', 'stage' => '—', 'booklet_count' => null, 'booklet_count_display' => '—']];

                    $sectorRows[] = [
                        'sector_number' => $secNum,
                        'sector_name' => $sectorDisplayName,
                        'matched_room_id' => $secInfo['matched_room']?->id,
                        'proctor_name' => implode(' + ', $proctorParts),
                        'subject_lines' => $sectorSubjectLines,
                    ];
                }

                $formattedSlashDate = str_replace('-', ' / ', (string) ($day['formatted_date'] ?? $date));
                $formattedCompactDate = str_replace('-', '/', (string) ($day['formatted_date'] ?? $date));

                $pages[] = [
                    'slot_id' => $sId,
                    'slot_index' => $tIdx,
                    'grade_ids' => $gradeIds,
                    'exam_row' => $examRow,
                    'time' => $table['time'] ?? '',
                    'stages_summary' => $stagesSummary,
                    'header_bg' => $table['header_bg'] ?? '',
                    'header_text' => $table['header_text'] ?? '',
                    'date' => $date,
                    'day_name' => $day['day_name'] ?? '',
                    'formatted_date' => $formattedSlashDate,
                    'formatted_date_compact' => $formattedCompactDate,
                    'subject_lines' => $subjectLines,
                    'rows' => $sectorRows,
                ];
            }
        }

        return $pages;
    }

    /**
     * Extract clean deduplicated (subject, stage) lines for a given exam day and time slot's grades.
     * Subject column stays clean (no long department names), while stage column shows short
     * stage+department tags (e.g. ١, ١سایبەر, ١ژیری, ١کارگێڕی).
     */
    private function extractDaySubjectLines(
        ?array $examRow,
        array $gradeIds,
        array $columnsByGrade,
        ?array $slotStageTotals = null,
        ?array $gradeCounts = null
    ): array {
        if (!$examRow || empty($examRow['cells'])) {
            return [['subject' => '—', 'stage' => '—', 'booklet_count' => null, 'booklet_count_display' => '—']];
        }

        // Count how many grades in this slot belong to each stage
        $stageTotalGrades = $slotStageTotals ?? [];
        if (empty($stageTotalGrades)) {
            foreach ($gradeIds as $gId) {
                $col = $columnsByGrade[$gId] ?? null;
                $rank = $this->inferStageRank($col);
                $stageTotalGrades[$rank] = ($stageTotalGrades[$rank] ?? 0) + 1;
            }
        }

        // Group entries by stage number
        $byStage = []; // stageRank => [['grade_id' => int, 'subject' => string, 'suffix' => string], ...]

        foreach ($gradeIds as $gId) {
            $cell = $examRow['cells'][(string) $gId] ?? null;
            if (!$cell || empty($cell['subjects'])) {
                continue;
            }
            $col = $columnsByGrade[$gId] ?? null;
            $stageRank = $this->inferStageRank($col);
            $shortSuffix = $this->shortDepartmentSuffix($col);

            $subNames = array_values(array_filter(array_map(
                fn ($s) => trim((string) preg_replace('/\s+/u', ' ', (string) ($s['name'] ?? ''))),
                $cell['subjects']
            )));
            if (empty($subNames)) {
                continue;
            }

            $joinedSubject = implode(' + ', $subNames);
            $byStage[$stageRank][] = [
                'grade_id' => (int) $gId,
                'subject' => $joinedSubject,
                'subject_count' => count($subNames),
                'suffix' => $shortSuffix,
            ];
        }

        if (empty($byStage)) {
            return [['subject' => '—', 'stage' => '—', 'booklet_count' => null, 'booklet_count_display' => '—']];
        }

        ksort($byStage);
        $lines = [];

        foreach ($byStage as $stageRank => $items) {
            $stageNum = $stageRank > 0 ? $this->toKurdishDigits((string) $stageRank) : '—';

            // Always emit a separate line per department/grade even when subjects match,
            // so every log keeps departments distinct and never merges them into one row.
            foreach ($items as $item) {
                $stageDisplay = $stageRank > 0
                    ? ($item['suffix'] !== '' ? ($stageNum . ' ' . $item['suffix']) : $stageNum)
                    : '—';

                $bookletCount = null;
                $bookletCountDisplay = '';
                if ($gradeCounts !== null) {
                    $deptStudents = (int) ($gradeCounts[$item['grade_id']] ?? 0);
                    $subCount = max(1, (int) ($item['subject_count'] ?? 1));
                    $countStr = $this->toKurdishDigits((string) $deptStudents);
                    $bookletCount = $deptStudents * $subCount;
                    $bookletCountDisplay = $subCount > 1
                        ? implode(' + ', array_fill(0, $subCount, $countStr))
                        : $countStr;
                }

                $lines[] = [
                    'grade_id' => (int) $item['grade_id'],
                    'subject' => $item['subject'],
                    'stage' => $stageDisplay,
                    'booklet_count' => $bookletCount,
                    'booklet_count_display' => $bookletCountDisplay,
                ];
            }
        }

        return $lines;
    }

    private function shortDepartmentSuffix(?array $col): string
    {
        if (!$col) {
            return '';
        }

        $raw = mb_strtolower(trim(
            (string) ($col['department_label'] ?? '') . ' ' .
            (string) ($col['stage_title'] ?? '') . ' ' .
            (string) ($col['class_name'] ?? '')
        ));

        if (str_contains($raw, 'سایبەر') || str_contains($raw, 'سایبه‌ر') || str_contains($raw, 'cyber')) {
            return 'سایبەر';
        }
        if (
            str_contains($raw, 'ژیری')
            || str_contains($raw, 'زیرەکی')
            || str_contains($raw, 'دەستکرد')
            || str_contains($raw, 'ده‌ستکرد')
            || preg_match('/\bai\b/u', $raw)
        ) {
            return 'ژیری';
        }
        if (
            str_contains($raw, 'کارگێڕی')
            || str_contains($raw, 'کارگێری')
            || str_contains($raw, 'کارگیری')
            || str_contains($raw, 'ژمێریاری')
            || str_contains($raw, 'accounting')
            || str_contains($raw, 'admin')
        ) {
            return 'کارگێڕی';
        }
        if (
            str_contains($raw, 'پڕۆگرام')
            || str_contains($raw, 'پرۆگرام')
            || str_contains($raw, 'بەرنامەسازی')
            || str_contains($raw, 'software')
            || str_contains($raw, 'program')
        ) {
            return 'پڕۆگرام';
        }
        if (
            str_contains($raw, 'نێتۆرک')
            || str_contains($raw, 'نێتوۆرک')
            || str_contains($raw, 'نیتۆرک')
            || str_contains($raw, 'نێتۆڕک')
            || str_contains($raw, 'network')
        ) {
            return 'نێتۆرک';
        }
        if (
            str_contains($raw, 'وێب')
            || str_contains($raw, 'ویب')
            || preg_match('/\bweb\b/u', $raw)
        ) {
            return 'وێب';
        }
        if (
            str_contains($raw, 'کۆمپیوتەر')
            || str_contains($raw, 'کۆمپیوته‌ر')
            || str_contains($raw, 'کۆمپیتەر')
            || str_contains($raw, 'computer')
        ) {
            return 'کۆمپیوتەر';
        }

        return '';
    }

    /**
     * Build printable pages for "تۆماری پێدان و وەرگرتنەوەی دەفتەر بەمامۆستای وانە"
     * One page per exam day listing every stage/department, its subject(s), and subject teacher(s).
     */
    public function buildTeacherBookletLogs(array $scheduleData): array
    {
        $columns = $scheduleData['columns'] ?? [];
        $rows = $scheduleData['rows'] ?? [];
        if (empty($columns) || empty($rows)) {
            return [];
        }

        // Group consecutive columns that share the same stage rank (e.g. multiple departments of قۆناغی یەکەم or پێنجەم)
        $stageGroups = [];
        foreach ($columns as $col) {
            $rank = $this->inferStageRank($col);
            $count = count($stageGroups);
            if ($count > 0 && $rank > 0 && $stageGroups[$count - 1]['rank'] === $rank) {
                $stageGroups[$count - 1]['columns'][] = $col;
            } else {
                $stageGroups[] = [
                    'rank' => $rank,
                    'columns' => [$col],
                ];
            }
        }

        $pages = [];
        foreach ($rows as $row) {
            $date = $row['date'] ?? '';
            if ($date === '') {
                continue;
            }

            $entries = [];
            $anyExamOnDay = false;

            foreach ($stageGroups as $grp) {
                $grpCols = $grp['columns'];
                $isGrouped = count($grpCols) > 1;
                $stageWord = $this->stageRankToKurdishWord($grp['rank']);

                foreach ($grpCols as $idx => $col) {
                    $gId = (string) ($col['grade_id'] ?? '');
                    $cell = $row['cells'][$gId] ?? null;
                    $subs = $cell['subjects'] ?? [];
                    $hasExam = !empty($subs);
                    if ($hasExam) {
                        $anyExamOnDay = true;
                    }

                    $subjectNames = [];
                    $teacherNames = [];
                    foreach ($subs as $sub) {
                        $sName = trim((string) ($sub['name'] ?? ''));
                        if ($sName !== '') {
                            $subjectNames[] = $sName;
                        }
                        $tRaw = trim((string) ($sub['teacher_name'] ?? ''));
                        if ($tRaw !== '') {
                            $tShort = $this->formatTeacherName($tRaw, true);
                            if ($tShort !== '' && !in_array($tShort, $teacherNames, true)) {
                                $teacherNames[] = $tShort;
                            }
                        }
                    }

                    if ($isGrouped) {
                        $stageLabel = $stageWord !== '' ? $stageWord : $this->cleanStageTitle($col);
                        $deptLabel = $this->extractDepartmentDisplayLabel($col);
                    } else {
                        $stageLabel = $this->formatStageWithDepartment($col);
                        $deptLabel = '';
                    }

                    $entries[] = [
                        'grade_id' => (int) ($col['grade_id'] ?? 0),
                        'is_grouped' => $isGrouped,
                        'is_group_start' => $idx === 0,
                        'group_rowspan' => count($grpCols),
                        'stage_label' => $stageLabel,
                        'dept_label' => $deptLabel,
                        'has_exam' => $hasExam,
                        'subject_name' => implode(' + ', $subjectNames),
                        'teacher_name' => implode(' + ', $teacherNames),
                    ];
                }
            }

            if (!$anyExamOnDay) {
                continue;
            }

            $formattedDate = str_replace('-', '/', (string) ($row['formatted_date'] ?? $date));

            $pages[] = [
                'date' => $date,
                'day_name' => $row['day_name'] ?? '',
                'formatted_date' => $formattedDate,
                'entries' => $entries,
            ];
        }

        return $pages;
    }

    /**
     * Build printable pages for "تۆماری غیاباتی ناو کەرتەکان"
     * One page per sector per time slot, listing all exam days with subjects, stages, and proctor.
     */
    public function buildSectorAbsenceLogs(array $scheduleData, ?string $slotIdFilter = null): array
    {
        $proctoring = $scheduleData['proctoring'] ?? null;
        $tables = $proctoring['tables'] ?? [];
        if (empty($tables)) {
            return [];
        }

        $columns = $scheduleData['columns'] ?? [];
        $rows = $scheduleData['rows'] ?? [];
        $timeGroups = $scheduleData['time_groups'] ?? [];
        $sectorNames = $proctoring['sector_names'] ?? [];
        $sectorExcludedGrades = $proctoring['sector_excluded_grades'] ?? [];
        $sectorIncludedGrades = $proctoring['sector_included_grades'] ?? [];

        $columnsByGrade = [];
        foreach ($columns as $col) {
            $columnsByGrade[(int) ($col['grade_id'] ?? 0)] = $col;
        }

        $rowsByDate = [];
        foreach ($rows as $r) {
            if (!empty($r['date'])) {
                $rowsByDate[$r['date']] = $r;
            }
        }

        $slotGradeIds = [];
        foreach ($timeGroups as $idx => $tg) {
            $sId = (string) ($tg['id'] ?? ('slot-' . $idx));
            $slotGradeIds[$sId] = array_map('intval', $tg['grade_ids'] ?? []);
        }
        $allGradeIds = array_map(fn ($c) => (int) ($c['grade_id'] ?? 0), $columns);
        $roomCtx = $this->loadRoomStudentCountContext();

        $pages = [];

        foreach ($tables as $tIdx => $table) {
            $sId = (string) ($table['slot_id'] ?? 'default');
            if ($slotIdFilter !== null && $slotIdFilter !== '' && $sId !== $slotIdFilter) {
                continue;
            }

            $gradeIds = !empty($slotGradeIds[$sId]) ? $slotGradeIds[$sId] : $allGradeIds;
            $sectors = $table['sectors'] ?? [];
            $grid = $table['grid'] ?? [];
            $slotExcludedMap = $sectorExcludedGrades[$sId] ?? [];
            $slotIncludedMap = $sectorIncludedGrades[$sId] ?? [];
            $slotSectorInfo = $this->computeSlotSectorGradeCounts(
                $gradeIds,
                $sectors,
                $slotExcludedMap,
                $sectorNames,
                $roomCtx,
                $slotIncludedMap
            );

            $slotStageTotals = [];
            foreach ($gradeIds as $gId) {
                $rank = $this->inferStageRank($columnsByGrade[$gId] ?? null);
                $slotStageTotals[$rank] = ($slotStageTotals[$rank] ?? 0) + 1;
            }

            foreach ($sectors as $sector) {
                $secNum = (int) ($sector['number'] ?? 0);
                $secLabel = $sector['label'] ?? $this->toKurdishDigits((string) $secNum);

                $secInfo = $slotSectorInfo[$secNum] ?? null;
                $matchedRoomName = trim((string) ($secInfo['matched_room']?->name ?? ''));
                $customName = trim((string) ($sectorNames[$secNum] ?? $sectorNames[(string) $secNum] ?? ''));
                $sectorDisplayName = $customName !== ''
                    ? $customName
                    : ($matchedRoomName !== '' ? $matchedRoomName : ('کەرتی ' . $secLabel));

                $sectorGradeIds = $secInfo ? $secInfo['active_grade_ids'] : $gradeIds;

                $dayRows = [];
                foreach ($table['days'] ?? [] as $day) {
                    $date = $day['date'] ?? '';
                    if ($date === '') {
                        continue;
                    }

                    $examRow = $rowsByDate[$date] ?? null;
                    $subjectLines = !empty($sectorGradeIds)
                        ? $this->extractDaySubjectLines($examRow, $sectorGradeIds, $columnsByGrade, $slotStageTotals)
                        : [['subject' => '—', 'stage' => '—']];

                    $entries = $grid[$secNum][$date] ?? $grid[(string) $secNum][$date] ?? [];
                    $proctorParts = [];
                    foreach ($entries as $entry) {
                        $short = $this->formatTeacherName((string) ($entry['name'] ?? ''), true);
                        if ($short !== '') {
                            $proctorParts[] = $short;
                        }
                    }

                    $formattedDate = str_replace('-', '/', (string) ($day['formatted_date'] ?? $date));

                    $dayRows[] = [
                        'date' => $date,
                        'day_name' => $day['day_name'] ?? '',
                        'formatted_date' => $formattedDate,
                        'subject_lines' => $subjectLines,
                        'proctor_name' => implode(' + ', $proctorParts),
                    ];
                }

                if (empty($dayRows)) {
                    continue;
                }

                $pages[] = [
                    'slot_id' => $sId,
                    'slot_index' => $tIdx,
                    'time' => $table['time'] ?? '',
                    'header_bg' => $table['header_bg'] ?? '',
                    'header_text' => $table['header_text'] ?? '',
                    'sector_number' => $secNum,
                    'sector_name' => $sectorDisplayName,
                    'days' => $dayRows,
                ];
            }
        }

        return $pages;
    }

    /**
     * Build printable cover pages for "بەرگی کەرتەکان"
     * One A4 cover page per sector per time slot with real room-assignment student counts
     * from exam_rooms + student_room_assignments (falling back to balanced DB distribution
     * only for grades that have not yet been assigned to rooms).
     */
    public function buildSectorCovers(array $scheduleData, ?string $slotIdFilter = null): array
    {
        $proctoring = $scheduleData['proctoring'] ?? null;
        $tables = $proctoring['tables'] ?? [];
        if (empty($tables)) {
            return [];
        }

        $columns = $scheduleData['columns'] ?? [];
        $timeGroups = $scheduleData['time_groups'] ?? [];
        $sectorNames = $proctoring['sector_names'] ?? [];
        $sectorExcludedGrades = $proctoring['sector_excluded_grades'] ?? [];
        $sectorIncludedGrades = $proctoring['sector_included_grades'] ?? [];

        $columnsByGrade = [];
        foreach ($columns as $col) {
            $columnsByGrade[(int) ($col['grade_id'] ?? 0)] = $col;
        }

        $slotGradeIds = [];
        foreach ($timeGroups as $idx => $tg) {
            $sId = (string) ($tg['id'] ?? ('slot-' . $idx));
            $slotGradeIds[$sId] = array_map('intval', $tg['grade_ids'] ?? []);
        }
        $allGradeIds = array_map(fn ($c) => (int) ($c['grade_id'] ?? 0), $columns);
        $roomCtx = $this->loadRoomStudentCountContext();

        $pages = [];

        foreach ($tables as $tIdx => $table) {
            $sId = (string) ($table['slot_id'] ?? 'default');
            if ($slotIdFilter !== null && $slotIdFilter !== '' && $sId !== $slotIdFilter) {
                continue;
            }

            $gradeIds = !empty($slotGradeIds[$sId]) ? $slotGradeIds[$sId] : $allGradeIds;
            $sectors = $table['sectors'] ?? [];
            $slotExcludedMap = $sectorExcludedGrades[$sId] ?? [];
            $slotIncludedMap = $sectorIncludedGrades[$sId] ?? [];
            $slotSectorInfo = $this->computeSlotSectorGradeCounts(
                $gradeIds,
                $sectors,
                $slotExcludedMap,
                $sectorNames,
                $roomCtx,
                $slotIncludedMap
            );

            $timeDisplay = trim((string) ($table['time'] ?? ''));

            foreach ($sectors as $sector) {
                $secNum = (int) ($sector['number'] ?? 0);
                $secLabel = (string) ($sector['label'] ?? $this->toKurdishDigits((string) $secNum));
                $customName = trim((string) ($sectorNames[$secNum] ?? $sectorNames[(string) $secNum] ?? ''));
                $secInfo = $slotSectorInfo[$secNum] ?? null;
                $matchedRoom = $secInfo['matched_room'] ?? null;
                $effectiveRoomName = $customName !== '' ? $customName : trim((string) ($matchedRoom?->name ?? ''));
                $coverTitle = $this->formatSectorCoverTitle($secNum, $secLabel, $effectiveRoomName);
                $activeGradeIds = $secInfo['active_grade_ids'] ?? [];
                $gradeCounts = $secInfo['grade_counts'] ?? [];

                $gradeLines = [];
                $sectorTotal = 0;

                foreach ($activeGradeIds as $gId) {
                    $count = (int) ($gradeCounts[$gId] ?? 0);

                    $col = $columnsByGrade[$gId] ?? null;
                    $rank = $this->inferStageRank($col);
                    $stageWord = $rank > 0 ? $this->stageRankToKurdishWord($rank) : $this->cleanStageTitle($col ?? []);
                    $stageLabel = 'قۆناغی ' . $stageWord;

                    if ($col) {
                        $deptShort = $this->shortDepartmentSuffix($col);
                        if ($deptShort !== '') {
                            $stageLabel .= ' - ' . $deptShort;
                        }
                    }

                    $sectorTotal += $count;

                    $gradeLines[] = [
                        'grade_id' => $gId,
                        'label' => $stageLabel,
                        'count' => $count,
                        'count_display' => $this->toKurdishDigits((string) $count),
                    ];
                }

                $pages[] = [
                    'slot_id' => $sId,
                    'slot_index' => $tIdx,
                    'time' => $timeDisplay,
                    'header_bg' => $table['header_bg'] ?? '',
                    'header_text' => $table['header_text'] ?? '',
                    'sector_number' => $secNum,
                    'sector_title' => $coverTitle,
                    'room_id' => $matchedRoom?->id,
                    'room_name' => $matchedRoom?->name,
                    'grades' => $gradeLines,
                    'total' => $sectorTotal,
                    'total_display' => $this->toKurdishDigits((string) $sectorTotal),
                ];
            }
        }

        return $pages;
    }

    /**
     * Summarize active exam_rooms and student_room_assignments so the Exam Schedule UI
     * can initialize time groups, grade-to-time mappings, and sector names directly from rooms.
     */
    public function getRoomAllocationSummary(): array
    {
        $activeRooms = ExamRoom::withoutGlobalScope(DepartmentScope::class)
            ->where('is_active', true)
            ->get()
            ->sort(function ($a, $b) {
                $cmp = strnatcasecmp(
                    $this->normalizeDigitsAndText((string) $a->name),
                    $this->normalizeDigitsAndText((string) $b->name)
                );
                return $cmp !== 0 ? $cmp : ($a->id <=> $b->id);
            })
            ->values();

        $rows = DB::table('student_room_assignments as a')
            ->join('students as s', 's.id', '=', 'a.student_id')
            ->join('exam_rooms as r', 'r.id', '=', 'a.exam_room_id')
            ->whereNull('s.deleted_at')
            ->whereNull('r.deleted_at')
            ->where('r.is_active', true)
            ->selectRaw('a.exam_time, a.exam_room_id, s.class_id, COUNT(DISTINCT a.student_id) as cnt')
            ->groupBy('a.exam_time', 'a.exam_room_id', 's.class_id')
            ->orderBy('a.exam_time')
            ->get();

        $gradeTimeCounts = []; // [classId][rawTime] => total students
        $timeStats = [];       // [rawTime] => ['room_ids' => [], 'student_count' => int]
        $roomStudentCounts = []; // [roomId] => int

        foreach ($rows as $row) {
            $rawTime = trim((string) $row->exam_time);
            if ($rawTime === '') {
                continue;
            }
            $rId = (int) $row->exam_room_id;
            $cId = (int) $row->class_id;
            $cnt = (int) $row->cnt;

            $gradeTimeCounts[$cId][$rawTime] = ($gradeTimeCounts[$cId][$rawTime] ?? 0) + $cnt;
            $roomStudentCounts[$rId] = ($roomStudentCounts[$rId] ?? 0) + $cnt;

            if (!isset($timeStats[$rawTime])) {
                $timeStats[$rawTime] = [
                    'room_ids' => [],
                    'student_count' => 0,
                ];
            }
            $timeStats[$rawTime]['room_ids'][$rId] = true;
            $timeStats[$rawTime]['student_count'] += $cnt;
        }

        // Assign each grade to its primary exam_time (where the majority of its students are placed)
        $primaryGradesByTime = [];
        foreach ($gradeTimeCounts as $cId => $timesMap) {
            arsort($timesMap);
            $primaryTime = (string) array_key_first($timesMap);
            if ($primaryTime !== '') {
                $primaryGradesByTime[$primaryTime][] = (int) $cId;
            }
        }

        ksort($timeStats);
        $timeSlots = [];
        foreach ($timeStats as $rawTime => $st) {
            $gradeIds = $primaryGradesByTime[$rawTime] ?? [];
            if (empty($gradeIds)) {
                continue;
            }
            sort($gradeIds);

            $hour24 = 0;
            $minute = '00';
            if (preg_match('/^(\d{1,2}):(\d{2})/', $rawTime, $m)) {
                $hour24 = (int) $m[1];
                $minute = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            }
            $shift = $hour24 < 12 ? 'morning' : 'evening';
            $hour12 = $hour24 % 12;
            if ($hour12 === 0) {
                $hour12 = 12;
            }
            $displayTime = $this->toKurdishDigits($hour12 . ':' . $minute);

            $timeSlots[] = [
                'raw_time' => $rawTime,
                'display_time' => $displayTime,
                'shift' => $shift,
                'grade_ids' => $gradeIds,
                'room_count' => count($st['room_ids']),
                'student_count' => (int) $st['student_count'],
            ];
        }

        // Distinct student counts per (room, grade) across all times for accurate room breakdown
        $roomGradeRows = DB::table('student_room_assignments as a')
            ->join('students as s', 's.id', '=', 'a.student_id')
            ->join('exam_rooms as r', 'r.id', '=', 'a.exam_room_id')
            ->whereNull('s.deleted_at')
            ->whereNull('r.deleted_at')
            ->where('r.is_active', true)
            ->selectRaw('a.exam_room_id, s.class_id, COUNT(DISTINCT a.student_id) as cnt')
            ->groupBy('a.exam_room_id', 's.class_id')
            ->get();

        $roomGradeCounts = [];           // [roomId][classId] => int
        $gradesWithAssignments = [];     // [classId] => true
        foreach ($roomGradeRows as $rg) {
            $rId = (int) $rg->exam_room_id;
            $cId = (int) $rg->class_id;
            $roomGradeCounts[$rId][$cId] = (int) $rg->cnt;
            $gradesWithAssignments[$cId] = true;
        }
        $gradesWithAssignmentsList = array_map('intval', array_keys($gradesWithAssignments));
        sort($gradesWithAssignmentsList);

        // Prefer rooms that have assignments; fall back to all active rooms
        $assignedRooms = $activeRooms->filter(fn ($r) => ($roomStudentCounts[(int) $r->id] ?? 0) > 0)->values();
        $effectiveRooms = $assignedRooms->isNotEmpty() ? $assignedRooms : $activeRooms;

        $roomsList = [];
        $sectorNames = [];
        $sectorGradeCounts = [];
        foreach ($effectiveRooms as $idx => $room) {
            $secNum = $idx + 1;
            $rId = (int) $room->id;
            $rName = trim((string) $room->name);
            $gCounts = $roomGradeCounts[$rId] ?? [];
            $roomsList[] = [
                'id' => $rId,
                'name' => $rName,
                'location' => (string) ($room->location ?? ''),
                'capacity' => (int) $room->capacity,
                'student_count' => (int) ($roomStudentCounts[$rId] ?? 0),
                'grade_counts' => $gCounts,
            ];
            if ($rName !== '') {
                $sectorNames[(string) $secNum] = $rName;
            }
            $sectorGradeCounts[(string) $secNum] = $gCounts;
        }

        return [
            'rooms' => $roomsList,
            'sectors_count' => count($roomsList) > 0 ? count($roomsList) : 10,
            'sector_names' => $sectorNames,
            'sector_grade_counts' => $sectorGradeCounts,
            'grades_with_assignments' => $gradesWithAssignmentsList,
            'time_slots' => $timeSlots,
        ];
    }

    /**
     * Load room assignments and active student counts once for sector covers and booklet logs.
     */
    private function loadRoomStudentCountContext(): array
    {
        $examRooms = ExamRoom::withoutGlobalScope(DepartmentScope::class)->get();
        $roomGradeCounts = [];           // [roomId][classId] => int
        $gradesWithRoomAssignments = []; // [classId] => true

        $roomGradeRows = DB::table('student_room_assignments as a')
            ->join('students as s', 's.id', '=', 'a.student_id')
            ->whereNull('s.deleted_at')
            ->selectRaw('a.exam_room_id, s.class_id, COUNT(DISTINCT a.student_id) as cnt')
            ->groupBy('a.exam_room_id', 's.class_id')
            ->get();

        foreach ($roomGradeRows as $rg) {
            $rId = (int) $rg->exam_room_id;
            $cId = (int) $rg->class_id;
            $roomGradeCounts[$rId][$cId] = (int) $rg->cnt;
            $gradesWithRoomAssignments[$cId] = true;
        }

        $realStudentCounts = Student::withoutGlobalScope(DepartmentScope::class)
            ->selectRaw('class_id, COUNT(*) as cnt')
            ->groupBy('class_id')
            ->pluck('cnt', 'class_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        return [
            'exam_rooms' => $examRooms,
            'room_grade_counts' => $roomGradeCounts,
            'grades_with_room_assignments' => $gradesWithRoomAssignments,
            'real_student_counts' => $realStudentCounts,
        ];
    }

    /**
     * Compute per-sector matched ExamRoom, active grade IDs, and student counts for a time slot.
     * Uses real student_room_assignments when available for a grade; falls back to balanced
     * distribution across non-excluded sectors only for grades without room assignments.
     */
    private function computeSlotSectorGradeCounts(
        array $gradeIds,
        array $sectors,
        array $slotExcludedMap,
        array $sectorNames,
        array $ctx,
        array $slotIncludedMap = []
    ): array {
        $examRooms = $ctx['exam_rooms'];
        $roomGradeCounts = $ctx['room_grade_counts'];
        $gradesWithRoomAssignments = $ctx['grades_with_room_assignments'];
        $realStudentCounts = $ctx['real_student_counts'];

        // Precompute balanced fallback distribution for grades without room assignments
        $autoDist = []; // [secNum][gradeId] => int
        foreach ($gradeIds as $gId) {
            $activeSecNums = [];
            foreach ($sectors as $sector) {
                $secNum = (int) ($sector['number'] ?? 0);
                $excludedForSector = array_map(
                    'intval',
                    $slotExcludedMap[$secNum] ?? $slotExcludedMap[(string) $secNum] ?? []
                );
                if (!in_array($gId, $excludedForSector, true)) {
                    $activeSecNums[] = $secNum;
                }
            }
            $totalStudents = (int) ($realStudentCounts[$gId] ?? 0);
            $activeCount = count($activeSecNums);
            if ($activeCount > 0) {
                $base = intdiv($totalStudents, $activeCount);
                $rem = $totalStudents % $activeCount;
                foreach ($activeSecNums as $idx => $secNum) {
                    $autoDist[$secNum][$gId] = $base + ($idx < $rem ? 1 : 0);
                }
            }
        }

        $result = [];
        foreach ($sectors as $sector) {
            $secNum = (int) ($sector['number'] ?? 0);
            $secLabel = (string) ($sector['label'] ?? $this->toKurdishDigits((string) $secNum));
            $customName = trim((string) ($sectorNames[$secNum] ?? $sectorNames[(string) $secNum] ?? ''));
            $matchedRoom = $this->matchSectorToExamRoom($secNum, $secLabel, $customName, $examRooms);

            $excludedForSector = array_map(
                'intval',
                $slotExcludedMap[$secNum] ?? $slotExcludedMap[(string) $secNum] ?? []
            );
            $includedForSector = array_map(
                'intval',
                $slotIncludedMap[$secNum] ?? $slotIncludedMap[(string) $secNum] ?? []
            );

            $activeGradeIds = [];
            $gradeCounts = [];

            foreach ($gradeIds as $gId) {
                if (in_array($gId, $excludedForSector, true)) {
                    continue;
                }

                $usedRoomData = false;
                if ($matchedRoom !== null && !empty($gradesWithRoomAssignments[$gId])) {
                    $usedRoomData = true;
                    $count = (int) ($roomGradeCounts[(int) $matchedRoom->id][$gId] ?? 0);
                } else {
                    $count = (int) ($autoDist[$secNum][$gId] ?? 0);
                }

                // Skip grades that have real room assignments but 0 students assigned to this room (unless manually enabled)
                if ($usedRoomData && $count === 0 && !in_array($gId, $includedForSector, true)) {
                    continue;
                }

                $activeGradeIds[] = $gId;
                $gradeCounts[$gId] = $count;
            }

            $result[$secNum] = [
                'matched_room' => $matchedRoom,
                'active_grade_ids' => $activeGradeIds,
                'grade_counts' => $gradeCounts,
            ];
        }

        return $result;
    }

    private function normalizeDigitsAndText(string $value): string
    {
        $converted = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $converted = (string) preg_replace('/\s+/u', ' ', trim($converted));
        return mb_strtolower($converted, 'UTF-8');
    }

    private function slotTimeCandidates(string $timeDisplay): array
    {
        $norm = $this->normalizeDigitsAndText($timeDisplay);
        if (!preg_match('/(\d{1,2})\s*:\s*(\d{2})/', $norm, $m)) {
            return [];
        }
        $h = (int) $m[1];
        $min = str_pad($m[2], 2, '0', STR_PAD_LEFT);
        $candidates = [sprintf('%02d:%s', $h, $min)];
        if ($h >= 1 && $h <= 11) {
            $candidates[] = sprintf('%02d:%s', $h + 12, $min);
        } elseif ($h >= 13 && $h <= 23) {
            $candidates[] = sprintf('%02d:%s', $h - 12, $min);
        }
        return array_values(array_unique($candidates));
    }

    private function matchSectorToExamRoom(int $secNum, string $secLabel, string $customName, Collection $rooms): ?ExamRoom
    {
        if ($rooms->isEmpty()) {
            return null;
        }

        $indexed = $rooms->map(fn ($r) => [
            'room' => $r,
            'norm' => $this->normalizeDigitsAndText((string) $r->name),
        ]);

        // 1. Custom sector name match (e.g. "Lab 4" or "هۆڵی چوار")
        if ($customName !== '') {
            $cNorm = $this->normalizeDigitsAndText($customName);
            foreach ($indexed as $item) {
                if (
                    $item['norm'] === $cNorm
                    || $item['norm'] === ('کەرتی ' . $cNorm)
                    || $item['norm'] === ('کەرت ' . $cNorm)
                ) {
                    return $item['room'];
                }
            }
        }

        // 2. Exact sector number name match (e.g. "کەرتی ١" => "کەرتی 1")
        $wordMap = [
            1 => 'یەکەم', 2 => 'دووەم', 3 => 'سێیەم', 4 => 'چوارەم', 5 => 'پێنجەم',
            6 => 'شەشەم', 7 => 'حەوتەم', 8 => 'هەشتەم', 9 => 'نۆیەم', 10 => 'دەیەم',
        ];
        $exactTargets = [
            'کەرتی ' . $secNum,
            'کەرت ' . $secNum,
            (string) $secNum,
        ];
        if (isset($wordMap[$secNum])) {
            $exactTargets[] = 'کەرتی ' . $wordMap[$secNum];
        }
        foreach ($indexed as $item) {
            if (in_array($item['norm'], $exactTargets, true)) {
                return $item['room'];
            }
        }

        // 3. Fallback: room name starting with کەرت and ending with the sector number
        foreach ($indexed as $item) {
            if (preg_match('/^کەرت.*\b' . $secNum . '$/u', $item['norm'])) {
                return $item['room'];
            }
        }

        return null;
    }

    private function formatSectorCoverTitle(int $secNum, string $secLabel, string $customName): string
    {
        if ($customName !== '') {
            if (preg_match('/^کەرت/u', $customName)) {
                return $customName;
            }
            return 'کەرتی (' . $customName . ')';
        }

        $ordinal = $this->sectorNumberToKurdishOrdinal($secNum);
        return $ordinal !== '' ? ('کەرتی ' . $ordinal) : ('کەرتی ' . $secLabel);
    }

    private function sectorNumberToKurdishOrdinal(int $num): string
    {
        return match ($num) {
            1 => 'یەکەم',
            2 => 'دووەم',
            3 => 'سێیەم',
            4 => 'چوارەم',
            5 => 'پێنجەم',
            6 => 'شەشەم',
            7 => 'حەوتەم',
            8 => 'هەشتەم',
            9 => 'نۆیەم',
            10 => 'دەیەم',
            11 => 'یازدەیەم',
            12 => 'دوازدەیەم',
            13 => 'سێزدەیەم',
            14 => 'چواردەیەم',
            15 => 'پازدەیەم',
            16 => 'شازدەیەم',
            17 => 'حەڤدەیەم',
            18 => 'هەژدەیەم',
            19 => 'نۆزدەیەم',
            20 => 'بیستەم',
            default => '',
        };
    }

    /**
     * Build printable envelope cover pages ("بەرگی زەرفەکان") grouped by (date + subject + time)
     * with real student counts per grade and day divider pages.
     *
     * @return array{dates: array<int, array{date: string, day_name: string}>, pages: array<int, array<string, mixed>>}
     */
    public function buildEnvelopeCovers(array $scheduleData, ?string $dateFilter = null): array
    {
        $columns = $scheduleData['columns'] ?? [];
        $rows = $scheduleData['rows'] ?? [];
        if (empty($columns) || empty($rows)) {
            return ['dates' => [], 'pages' => []];
        }

        $timeGroups = $scheduleData['time_groups'] ?? [];
        $tables = $scheduleData['proctoring']['tables'] ?? [];

        $gradeTimeMap = [];
        foreach ($timeGroups as $idx => $tg) {
            $t = trim((string) ($tg['time'] ?? ''));
            foreach ($tg['grade_ids'] ?? [] as $gId) {
                $gradeTimeMap[(int) $gId] = $t;
            }
        }
        foreach ($tables as $tbl) {
            $t = trim((string) ($tbl['time'] ?? ''));
            $sId = (string) ($tbl['slot_id'] ?? '');
            if ($t === '') {
                continue;
            }
            foreach ($timeGroups as $idx => $tg) {
                $tgId = (string) ($tg['id'] ?? ('slot-' . $idx));
                if ($sId !== '' && $sId === $tgId) {
                    foreach ($tg['grade_ids'] ?? [] as $gId) {
                        $gradeTimeMap[(int) $gId] = $t;
                    }
                }
            }
        }

        $realStudentCounts = Student::withoutGlobalScope(DepartmentScope::class)
            ->selectRaw('class_id, COUNT(*) as cnt')
            ->groupBy('class_id')
            ->pluck('cnt', 'class_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $availableDates = [];
        $dayGroups = [];

        foreach ($rows as $row) {
            $rawDate = trim((string) ($row['date'] ?? ''));
            if ($rawDate === '') {
                continue;
            }
            $dayName = trim((string) ($row['day_name'] ?? ''));
            $displayDate = str_replace('-', '/', (string) ($row['formatted_date'] ?? $rawDate));
            $cells = $row['cells'] ?? [];

            $subjectTimeGroups = [];
            foreach ($columns as $col) {
                $gId = (int) ($col['grade_id'] ?? 0);
                $cell = $cells[(string) $gId] ?? null;
                $subs = $cell['subjects'] ?? [];
                if (empty($subs)) {
                    continue;
                }

                $stageLabel = $this->formatStageWithDepartment($col);
                $studentCount = (int) ($realStudentCounts[$gId] ?? 0);
                $slotTime = trim((string) ($cell['time'] ?? ($gradeTimeMap[$gId] ?? '')));

                foreach ($subs as $sub) {
                    $subName = trim((string) ($sub['name'] ?? ''));
                    if ($subName === '') {
                        continue;
                    }
                    $key = $subName . '||' . $slotTime;
                    if (!isset($subjectTimeGroups[$key])) {
                        $subjectTimeGroups[$key] = [
                            'subject' => $subName,
                            'time' => $slotTime,
                            'stages' => [],
                            'total_count' => 0,
                        ];
                    }
                    $subjectTimeGroups[$key]['stages'][] = $stageLabel;
                    $subjectTimeGroups[$key]['total_count'] += $studentCount;
                }
            }

            if (empty($subjectTimeGroups)) {
                continue;
            }

            $availableDates[] = [
                'date' => $displayDate,
                'raw_date' => $rawDate,
                'day_name' => $dayName,
            ];

            $dayGroups[] = [
                'date' => $displayDate,
                'raw_date' => $rawDate,
                'day_name' => $dayName,
                'groups' => array_values($subjectTimeGroups),
            ];
        }

        $selectedGroups = ($dateFilter === null || $dateFilter === '' || $dateFilter === 'all')
            ? $dayGroups
            : array_values(array_filter(
                $dayGroups,
                fn ($dg) => $dg['date'] === $dateFilter || $dg['raw_date'] === $dateFilter
            ));

        $pages = [];

        foreach ($selectedGroups as $dg) {
            $pages[] = [
                'type' => 'day',
                'archive' => true,
                'date' => $dg['date'],
                'day_name' => $dg['day_name'],
            ];
            $pages[] = [
                'type' => 'day',
                'archive' => false,
                'date' => $dg['date'],
                'day_name' => $dg['day_name'],
            ];

            foreach ($dg['groups'] as $grp) {
                $stageText = implode(' + ', $grp['stages']);
                $pages[] = [
                    'type' => 'record',
                    'date' => $dg['date'],
                    'day_name' => $dg['day_name'],
                    'subject' => $grp['subject'],
                    'stage' => $stageText,
                    'time' => $grp['time'],
                    'count' => (int) $grp['total_count'],
                ];
            }
        }

        return [
            'dates' => $availableDates,
            'pages' => $pages,
        ];
    }

    private function stageRankToKurdishWord(int $rank): string
    {
        return match ($rank) {
            1 => 'یەکەم',
            2 => 'دووەم',
            3 => 'سێیەم',
            4 => 'چوارەم',
            5 => 'پێنجەم',
            default => '',
        };
    }

    private function cleanStageTitle(array $col): string
    {
        $title = trim((string) ($col['stage_title'] ?? $col['class_name'] ?? ''));
        $cleaned = preg_replace('/^قۆناغی\s+/u', '', $title);
        return trim((string) ($cleaned !== '' ? $cleaned : $title));
    }

    /**
     * Format stage title ensuring its department/branch is always visible
     * (e.g. "یەکەم" -> "یەکەمی کۆمپیوتەر", "دووەم" -> "دووەمی کۆمپیوتەر",
     * while preserving titles that already include their department/branch).
     */
    private function formatStageWithDepartment(array $col): string
    {
        $cleaned = $this->cleanStageTitle($col);
        if ($cleaned === '') {
            return '';
        }

        $deptShort = $this->shortDepartmentSuffix($col);
        if ($deptShort === '') {
            return $cleaned;
        }

        // Only append department when the stage title is just the bare stage word (e.g. یەکەم / دووەم / سێیەم)
        if (preg_match('/^(یەکەم|دووەم|سێیەم|چوارەم|پێنجەم)$/u', $cleaned)) {
            return $cleaned . 'ی ' . $deptShort;
        }

        return $cleaned;
    }

    private function extractDepartmentDisplayLabel(array $col): string
    {
        $dept = trim((string) ($col['department_label'] ?? ''));
        if ($dept !== '') {
            return $dept;
        }
        $title = trim((string) ($col['stage_title'] ?? $col['class_name'] ?? ''));
        $stripped = preg_replace('/^قۆناغی\s*(یەکەمی|یەکەم|دووەمی|دووەم|سێیەمی|سێیەم|چوارەمی|چوارەم|پێنجەمی|پێنجەم)\s*/u', '', $title);
        $stripped = trim((string) $stripped);
        return $stripped !== '' ? $stripped : 'کۆمپیوتەر';
    }

    private function inferStageRank(?array $col): int
    {
        if (!$col) {
            return 0;
        }
        $text = trim((string) (($col['stage_title'] ?? '') . ' ' . ($col['class_name'] ?? '')));
        if (str_contains($text, 'یەکەم') || preg_match('/\b1\b|١/u', $text)) return 1;
        if (str_contains($text, 'دووەم') || preg_match('/\b2\b|٢/u', $text)) return 2;
        if (str_contains($text, 'سێیەم') || preg_match('/\b3\b|٣/u', $text)) return 3;
        if (str_contains($text, 'چوارەم') || preg_match('/\b4\b|٤/u', $text)) return 4;
        if (str_contains($text, 'پێنجەم') || preg_match('/\b5\b|٥/u', $text)) return 5;
        return 0;
    }

    /**
     * Build Practical Student Absence Logs grouped by exam time slot.
     * Each time group contains: time, time_display, days[] (each with rows ordered by lab).
     */
    public function buildPracticalStudentAbsenceLogs(array $scheduleData, ?string $timeFilter = null): array
    {
        $columns = $scheduleData['columns'] ?? [];
        $rows = $scheduleData['rows'] ?? [];
        if (empty($rows) || empty($columns)) {
            return [];
        }

        // Index columns by col_key
        $colByKey = [];
        $gradeGroupCounts = [];
        foreach ($columns as $col) {
            $ck = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
            $colByKey[$ck] = $col;
            $gId = (int) ($col['grade_id'] ?? 0);
            $gradeGroupCounts[$gId] = ($gradeGroupCounts[$gId] ?? 0) + 1;
        }

        // Build proctor lookup from proctoring_data if generated: [date][col_key] => proctor_name
        $proctorByDateCol = [];
        $proctoring = $scheduleData['proctoring'] ?? null;
        if (is_array($proctoring) && !empty($proctoring['rows'])) {
            foreach ($proctoring['rows'] as $pRow) {
                $pDate = (string) ($pRow['date'] ?? '');
                if ($pDate === '') {
                    continue;
                }
                foreach ($pRow['cells'] ?? [] as $ck => $pCell) {
                    if (!is_array($pCell)) {
                        continue;
                    }
                    $pName = trim((string) ($pCell['proctor_name'] ?? ''));
                    if ($pName !== '') {
                        $proctorByDateCol[$pDate][(string) $ck] = $pName;
                    }
                }
            }
        }

        // Ordered labs (so rows appear Lab 1, Lab 2, ..., Hall 1)
        $labOrder = [];
        foreach ($scheduleData['practical_labs'] ?? [] as $labName) {
            $clean = trim((string) $labName);
            if ($clean !== '' && !isset($labOrder[mb_strtolower($clean)])) {
                $labOrder[mb_strtolower($clean)] = count($labOrder);
            }
        }

        // Collect all time slots in order
        $timeOrder = [];
        foreach ($scheduleData['practical_time_slots'] ?? [] as $t) {
            $cleanT = trim((string) $t);
            if ($cleanT !== '' && !in_array($cleanT, $timeOrder, true)) {
                $timeOrder[] = $cleanT;
            }
        }
        foreach ($rows as $row) {
            foreach ($row['cells'] ?? [] as $cell) {
                if (!is_array($cell) || empty($cell['subject_name'])) {
                    continue;
                }
                $cleanT = trim((string) ($cell['time'] ?? ''));
                if ($cleanT !== '' && !in_array($cleanT, $timeOrder, true)) {
                    $timeOrder[] = $cleanT;
                }
            }
        }

        $filterNormalized = $timeFilter !== null ? trim($timeFilter) : '';
        $groups = [];

        foreach ($timeOrder as $time) {
            if ($filterNormalized !== '' && $time !== $filterNormalized) {
                continue;
            }

            $days = [];

            foreach ($rows as $row) {
                $date = (string) ($row['date'] ?? '');
                $cells = $row['cells'] ?? [];
                if ($date === '' || empty($cells)) {
                    continue;
                }

                // Group exams at this (date, time) by (lab_key, subject_norm)
                $buckets = [];
                foreach ($columns as $col) {
                    $ck = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
                    $cell = $cells[$ck] ?? null;
                    if (!is_array($cell) || empty($cell['subject_name'])) {
                        continue;
                    }
                    $cellTime = trim((string) ($cell['time'] ?? ''));
                    if ($cellTime !== $time) {
                        continue;
                    }

                    $labRaw = trim((string) ($cell['lab'] ?? ''));
                    $labKey = mb_strtolower($labRaw !== '' ? $labRaw : ('col:' . $ck));
                    $subject = trim((string) ($cell['subject_name'] ?? ''));
                    $subKey = mb_strtolower($subject);
                    $bucketKey = $labKey . '||' . $subKey;

                    if (!isset($buckets[$bucketKey])) {
                        $buckets[$bucketKey] = [
                            'lab_raw' => $labRaw,
                            'lab_key' => $labKey,
                            'lab_display' => $this->formatPracticalLabName($labRaw),
                            'subject' => $subject,
                            'cols' => [],
                            'proctors' => [],
                            'order' => $this->practicalLabSortKey($labRaw, $labOrder),
                        ];
                    }

                    $buckets[$bucketKey]['cols'][] = $col;

                    $proctorName = $proctorByDateCol[$date][$ck] ?? '';
                    if ($proctorName !== '' && !in_array($proctorName, $buckets[$bucketKey]['proctors'], true)) {
                        $buckets[$bucketKey]['proctors'][] = $proctorName;
                    }
                }

                if (empty($buckets)) {
                    continue;
                }

                usort($buckets, function ($a, $b) {
                    if ($a['order'] !== $b['order']) {
                        return $a['order'] <=> $b['order'];
                    }
                    return strcmp($a['lab_raw'], $b['lab_raw']);
                });

                $dayRows = [];
                foreach ($buckets as $b) {
                    $dayRows[] = [
                        'lab_display' => $b['lab_display'],
                        'subject' => $b['subject'],
                        'stage_group_lines' => $this->formatPracticalStageGroupLines($b['cols'], $gradeGroupCounts),
                        'proctor_name' => implode(' + ', $b['proctors']),
                    ];
                }

                $formattedDate = $row['full_formatted_date'] ?? $row['formatted_date'] ?? $date;
                // Format YYYY-MM-DD to D/M/YYYY in Kurdish digits if available
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $dm)) {
                    $formattedDate = $this->toKurdishDigits(((int) $dm[3]) . '/' . ((int) $dm[2]) . '/' . $dm[1]);
                } else {
                    $formattedDate = $this->toKurdishDigits((string) $formattedDate);
                }

                $days[] = [
                    'date' => $date,
                    'day_name' => $row['day_name'] ?? '',
                    'formatted_date' => $formattedDate,
                    'rows' => $dayRows,
                ];
            }

            if (!empty($days)) {
                $groups[] = [
                    'time' => $time,
                    'time_display' => $this->toKurdishDigits($time),
                    'days' => $days,
                ];
            }
        }

        return $groups;
    }

    private function formatPracticalLabName(string $lab): string
    {
        $trimmed = trim($lab);
        if ($trimmed === '') {
            return '—';
        }
        if (preg_match('/^lab\s*(\d+)$/iu', $trimmed, $m)) {
            return 'تاقیگەی ' . $this->toKurdishDigits($m[1]);
        }
        if (preg_match('/^hall\s*(\d+)$/iu', $trimmed, $m)) {
            return 'هۆڵی ' . $this->toKurdishDigits($m[1]);
        }
        return $this->toKurdishDigits($trimmed);
    }

    private function practicalLabSortKey(string $lab, array $labOrder): int
    {
        $lower = mb_strtolower(trim($lab));
        $isHall = (bool) preg_match('/^\s*hall\b|هۆڵ/iu', $lower);
        if (isset($labOrder[$lower])) {
            return ($isHall ? 1000 : 0) + $labOrder[$lower];
        }
        if (preg_match('/(\d+)/', $lower, $m)) {
            return ($isHall ? 1000 : 0) + (int) $m[1];
        }
        return $isHall ? 2000 : 500;
    }

    private function formatPracticalStageGroupLines(array $cols, array $gradeGroupCounts): array
    {
        // Group by (prefix) so e.g. 1A and 1B become "1A,B", while 1Cyber and 1AI stay separate lines
        $byPrefix = [];
        foreach ($cols as $col) {
            $rank = (int) ($col['stage_rank'] ?? $this->inferStageRank($col));
            $rankStr = $rank > 0 ? (string) $rank : '';
            $group = trim((string) ($col['group'] ?? ''));
            $gId = (int) ($col['grade_id'] ?? 0);
            $deptText = mb_strtolower(trim((string) (($col['department_label'] ?? '') . ' ' . ($col['header_title'] ?? '') . ' ' . ($col['stage_title'] ?? '') . ' ' . ($col['class_name'] ?? ''))));

            $prefix = $rankStr;
            $useGroup = true;

            if (str_contains($deptText, 'ژیری') || preg_match('/\bai\b/i', $deptText)) {
                $prefix = $rankStr . 'AI';
                $useGroup = ($gradeGroupCounts[$gId] ?? 1) > 1;
            } elseif (str_contains($deptText, 'سایبەر') || str_contains($deptText, 'cyber')) {
                $prefix = $rankStr . 'Cyber';
                $useGroup = ($gradeGroupCounts[$gId] ?? 1) > 1;
            } elseif (str_contains($deptText, 'پڕۆگرام') || str_contains($deptText, 'پرۆگرام') || str_contains($deptText, 'program')) {
                $prefix = $rankStr . 'PRO-';
            } elseif (str_contains($deptText, 'نێت') || str_contains($deptText, 'net')) {
                $prefix = $rankStr . 'NET-';
            } elseif (str_contains($deptText, 'دیزاین') || str_contains($deptText, 'design')) {
                $prefix = $rankStr . 'DES-';
            } elseif (str_contains($deptText, 'وێب') || str_contains($deptText, 'web')) {
                $prefix = $rankStr . 'WEB-';
            }

            if (!isset($byPrefix[$prefix])) {
                $byPrefix[$prefix] = [
                    'use_group' => $useGroup,
                    'groups' => [],
                ];
            }

            if ($useGroup && $group !== '' && !in_array($group, $byPrefix[$prefix]['groups'], true)) {
                $byPrefix[$prefix]['groups'][] = $group;
            }
        }

        $lines = [];
        foreach ($byPrefix as $prefix => $info) {
            if ($info['use_group'] && !empty($info['groups'])) {
                $lines[] = $prefix . implode(',', $info['groups']);
            } else {
                $lines[] = rtrim($prefix, '-');
            }
        }

        return !empty($lines) ? $lines : ['—'];
    }
}
