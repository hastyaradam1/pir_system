<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamStudentAbsence;
use App\Models\Scopes\DepartmentScope;
use App\Models\Student;
use App\Models\StudentRoomAssignment;
use App\Services\ProctoringScheduleGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ExamAbsenceController extends Controller
{
    public function index(Request $request)
    {
        $allSchedules = ExamSchedule::query()
            ->latest()
            ->get();

        $schedules = $allSchedules->map(function (ExamSchedule $sch) {
            $shift = $sch->config['shift'] ?? null;
            $shiftLabel = $shift === 'evening' ? 'ئێواران' : ($shift === 'morning' ? 'بەیانیان' : null);

            return [
                'id' => $sch->id,
                'institute_name' => $sch->institute_name,
                'title' => $sch->title,
                'exam_type' => $sch->examType(),
                'exam_type_label' => $sch->examTypeLabel(),
                'shift' => $shift,
                'shift_label' => $shiftLabel,
                'start_date' => $sch->start_date?->format('Y-m-d'),
                'end_date' => $sch->end_date?->format('Y-m-d'),
            ];
        })->values();

        $selectedScheduleId = $request->integer('schedule_id');
        $selectedSchedule = null;

        if ($selectedScheduleId > 0) {
            $selectedSchedule = $allSchedules->firstWhere('id', $selectedScheduleId);
        }

        if (!$selectedSchedule && $allSchedules->isNotEmpty()) {
            $selectedDeptId = $request->session()->get('selected_department_id');
            if ($selectedDeptId) {
                $dept = Department::find($selectedDeptId);
                $deptName = (string) ($dept?->name ?? '');
                $preferredShift = str_contains($deptName, 'ئێوارە') ? 'evening' : (str_contains($deptName, 'بەیانی') ? 'morning' : null);
                if ($preferredShift) {
                    $selectedSchedule = $allSchedules->first(fn (ExamSchedule $s) => ($s->config['shift'] ?? null) === $preferredShift);
                }
            }
            $selectedSchedule ??= $allSchedules->first();
        }

        $examDays = [];
        $selectedDate = null;
        $selectedDayInfo = [];
        $roomsData = [];
        $practicalSessions = [];
        $absentRecords = [];
        $isPractical = false;
        $stats = [
            'total_seated' => 0,
            'total_exam_today' => 0,
            'total_absent' => 0,
            'total_excused' => 0,
            'total_present' => 0,
        ];

        if ($selectedSchedule) {
            $isPractical = $selectedSchedule->isPractical();
            $scheduleData = $selectedSchedule->schedule_data ?? [];
            $rows = $scheduleData['rows'] ?? [];

            $absenceCountsByDate = ExamStudentAbsence::query()
                ->where('exam_schedule_id', $selectedSchedule->id)
                ->selectRaw('exam_date, COUNT(*) as total, SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as absent_cnt, SUM(CASE WHEN status = "excused" THEN 1 ELSE 0 END) as excused_cnt')
                ->groupBy('exam_date')
                ->get()
                ->keyBy(fn ($r) => is_string($r->exam_date) ? substr($r->exam_date, 0, 10) : $r->exam_date->format('Y-m-d'));

            $rowsByDate = [];
            foreach ($rows as $row) {
                $dateStr = (string) ($row['date'] ?? '');
                if ($dateStr === '') {
                    continue;
                }
                $rowsByDate[$dateStr] = $row;

                $subjectsTodayCount = 0;
                $previewNames = [];
                foreach ($row['cells'] ?? [] as $cell) {
                    if ($isPractical) {
                        $sName = trim((string) ($cell['subject_name'] ?? ''));
                        if ($sName !== '') {
                            $subjectsTodayCount++;
                            if (!in_array($sName, $previewNames, true)) {
                                $previewNames[] = $sName;
                            }
                        }
                    } elseif (!empty($cell['subjects'])) {
                        $subjectsTodayCount++;
                        foreach ($cell['subjects'] as $sub) {
                            $sName = trim((string) preg_replace('/\s+/u', ' ', (string) ($sub['name'] ?? '')));
                            if ($sName !== '' && !in_array($sName, $previewNames, true)) {
                                $previewNames[] = $sName;
                            }
                        }
                    }
                }

                $cntObj = $absenceCountsByDate->get($dateStr);
                $examDays[] = [
                    'date' => $dateStr,
                    'day_name' => (string) ($row['day_name'] ?? ''),
                    'formatted_date' => (string) ($row['formatted_date'] ?? $dateStr),
                    'subjects_preview' => !empty($previewNames) ? implode('، ', array_slice($previewNames, 0, 3)) : '',
                    'active_grades_count' => $subjectsTodayCount,
                    'absence_count' => (int) ($cntObj->total ?? 0),
                    'absent_only_count' => (int) ($cntObj->absent_cnt ?? 0),
                    'excused_only_count' => (int) ($cntObj->excused_cnt ?? 0),
                ];
            }

            $requestedDate = (string) $request->query('date', '');
            $today = now()->format('Y-m-d');
            if ($requestedDate !== '' && isset($rowsByDate[$requestedDate])) {
                $selectedDate = $requestedDate;
            } elseif (isset($rowsByDate[$today])) {
                $selectedDate = $today;
            } elseif (!empty($examDays)) {
                $selectedDate = $examDays[0]['date'];
            } else {
                $selectedDate = $today;
            }

            foreach ($examDays as $d) {
                if ($d['date'] === $selectedDate) {
                    $selectedDayInfo = $d;
                    break;
                }
            }

            $dayAbsences = ExamStudentAbsence::query()
                ->with([
                    'student' => fn ($q) => $q
                        ->withoutGlobalScope(DepartmentScope::class)
                        ->with([
                            'class' => fn ($cq) => $cq->withoutGlobalScope(DepartmentScope::class),
                            'department',
                        ]),
                    'examRoom' => fn ($q) => $q->withoutGlobalScope(DepartmentScope::class),
                    'recorder:id,name',
                ])
                ->where('exam_schedule_id', $selectedSchedule->id)
                ->whereDate('exam_date', $selectedDate)
                ->orderBy('exam_time')
                ->orderBy('sector_number')
                ->orderBy('id')
                ->get();

            $absencesByStudentId = $dayAbsences->keyBy('student_id');

            if ($isPractical) {
                $practicalSessions = $this->buildPracticalSessionsForDate(
                    $selectedSchedule,
                    $selectedDate,
                    $absencesByStudentId
                );

                $totalStudents = 0;
                foreach ($practicalSessions as $ps) {
                    $totalStudents += (int) ($ps['student_count'] ?? 0);
                }

                $absentRecords = $dayAbsences->map(function (ExamStudentAbsence $absence) {
                    return [
                        'absence_id' => $absence->id,
                        'id' => $absence->id,
                        'student_id' => $absence->student_id,
                        'student_name' => $absence->student?->name ?? '—',
                        'serial_number' => $absence->student?->serial_number,
                        'phone_number' => $absence->student?->phone_number,
                        'class_id' => $absence->grade_id ?? $absence->student?->class_id,
                        'class_name' => $absence->student?->class?->class_name ?? '—',
                        'department_name' => $absence->student?->department?->name ?? null,
                        'group' => $absence->student?->group,
                        'room_id' => $absence->exam_room_id,
                        'exam_room_id' => $absence->exam_room_id,
                        'room_name' => $absence->sector_name ?: ($absence->examRoom?->name ?? '—'),
                        'sector_number' => $absence->sector_number,
                        'sector_name' => $absence->sector_name,
                        'seat_label' => $absence->student?->group ? ('گروپ ' . $absence->student->group) : '—',
                        'slot_id' => $absence->slot_id,
                        'exam_time' => $absence->exam_time,
                        'row_number' => null,
                        'column_number' => null,
                        'subject_name' => $absence->subject_name ?: '—',
                        'proctor_names' => $absence->proctor_names ?: '—',
                        'status' => $absence->status,
                        'note' => $absence->note,
                        'recorded_by_name' => $absence->recorder?->name,
                        'updated_at' => $absence->updated_at?->format('H:i'),
                    ];
                })->values()->all();

                $totalAbsent = $dayAbsences->where('status', 'absent')->count();
                $totalExcused = $dayAbsences->where('status', 'excused')->count();

                $stats = [
                    'total_seated' => $totalStudents,
                    'total_exam_today' => $totalStudents,
                    'total_absent' => $totalAbsent,
                    'total_excused' => $totalExcused,
                    'total_present' => max(0, $totalStudents - $totalAbsent - $totalExcused),
                ];
            } else {
                $rooms = $this->sortRoomsNaturally(
                    ExamRoom::withoutGlobalScope(DepartmentScope::class)
                        ->where('is_active', true)
                        ->get()
                );

                // Merge subjects, columns, and proctoring across the selected schedule AND any other saved schedule covering $selectedDate
                // (so both Morning and Evening shifts/departments resolve automatically)
                $dateCtx = $this->buildMergedScheduleContextForDate($selectedSchedule, $allSchedules, $selectedDate, $rooms);
                $gradeSubjectsMap = $dateCtx['grade_subjects'];
                $columnsByGrade = $dateCtx['columns_by_grade'];
                $slotsMeta = $dateCtx['slots_meta'];

                $allAssignments = StudentRoomAssignment::withoutGlobalScope(DepartmentScope::class)
                    ->with([
                        'student' => fn ($q) => $q
                            ->withoutGlobalScope(DepartmentScope::class)
                            ->with([
                                'class' => fn ($cq) => $cq->withoutGlobalScope(DepartmentScope::class),
                                'department',
                            ]),
                    ])
                    ->orderBy('exam_time')
                    ->get()
                    ->filter(fn ($a) => $a->student !== null)
                    ->values();

                $assignmentsByRoom = $allAssignments->groupBy('exam_room_id');
                $roomsData = $this->buildRoomsAttendanceData(
                    $rooms,
                    $assignmentsByRoom,
                    $gradeSubjectsMap,
                    $columnsByGrade,
                    $slotsMeta,
                    $absencesByStudentId
                );

                $absentRecords = $dayAbsences->map(function (ExamStudentAbsence $absence) use ($dateCtx, $rooms) {
                    $seatLabel = ($absence->row_number && $absence->column_number)
                        ? chr(64 + (int) $absence->row_number) . $absence->column_number
                        : '—';

                    $resolved = $this->resolveAbsenceDetailsFromContext($absence, $dateCtx, $rooms);

                    return [
                        'absence_id' => $absence->id,
                        'id' => $absence->id,
                        'student_id' => $absence->student_id,
                        'student_name' => $absence->student?->name ?? '—',
                        'serial_number' => $absence->student?->serial_number,
                        'phone_number' => $absence->student?->phone_number,
                        'class_id' => $absence->grade_id ?? $absence->student?->class_id,
                        'class_name' => $absence->student?->class?->class_name ?? '—',
                        'department_name' => $absence->student?->department?->name ?? null,
                        'group' => $absence->student?->group,
                        'room_id' => $absence->exam_room_id,
                        'exam_room_id' => $absence->exam_room_id,
                        'room_name' => $absence->examRoom?->name ?? $absence->sector_name ?? '—',
                        'sector_number' => $absence->sector_number,
                        'sector_name' => $absence->sector_name,
                        'seat_label' => $seatLabel,
                        'slot_id' => $absence->slot_id,
                        'exam_time' => $absence->exam_time,
                        'row_number' => $absence->row_number,
                        'column_number' => $absence->column_number,
                        'subject_name' => $resolved['subject_name'] ?: '—',
                        'proctor_names' => $resolved['proctor_names'] ?: '—',
                        'status' => $absence->status,
                        'note' => $absence->note,
                        'recorded_by_name' => $absence->recorder?->name,
                        'updated_at' => $absence->updated_at?->format('H:i'),
                    ];
                })->values()->all();

                $totalSeated = 0;
                $totalExamToday = 0;
                foreach ($roomsData as $rData) {
                    foreach ($rData['time_slots'] as $ts) {
                        $totalSeated += (int) ($ts['student_count'] ?? 0);
                        $totalExamToday += (int) ($ts['exam_student_count'] ?? 0);
                    }
                }

                $totalAbsent = $dayAbsences->where('status', 'absent')->count();
                $totalExcused = $dayAbsences->where('status', 'excused')->count();

                $stats = [
                    'total_seated' => $totalSeated,
                    'total_exam_today' => $totalExamToday,
                    'total_absent' => $totalAbsent,
                    'total_excused' => $totalExcused,
                    'total_present' => max(0, $totalExamToday - $totalAbsent - $totalExcused),
                ];
            }
        }

        return Inertia::render('ExamAbsence/Index', [
            'schedules' => $schedules,
            'selectedScheduleId' => $selectedSchedule?->id,
            'selectedSchedule' => $selectedSchedule ? [
                'id' => $selectedSchedule->id,
                'institute_name' => $selectedSchedule->institute_name,
                'title' => $selectedSchedule->title,
                'exam_type' => $selectedSchedule->examType(),
                'exam_type_label' => $selectedSchedule->examTypeLabel(),
                'start_date' => $selectedSchedule->start_date?->format('Y-m-d'),
                'end_date' => $selectedSchedule->end_date?->format('Y-m-d'),
            ] : null,
            'isPractical' => $isPractical,
            'examDays' => $examDays,
            'selectedDate' => $selectedDate ?? now()->format('Y-m-d'),
            'selectedDayInfo' => $selectedDayInfo,
            'rooms' => $roomsData,
            'practicalSessions' => $practicalSessions,
            'absentRecords' => $absentRecords,
            'stats' => $stats,
        ]);
    }

    public function toggle(Request $request)
    {
        $validated = $request->validate([
            'exam_schedule_id' => 'required|integer|exists:exam_schedules,id',
            'exam_date' => 'required|date',
            'student_id' => 'required|integer|exists:students,id',
            'slot_id' => 'nullable|string|max:64',
            'exam_time' => 'nullable|string|max:32',
            'exam_room_id' => 'nullable|integer',
            'sector_number' => 'nullable|integer',
            'sector_name' => 'nullable|string|max:255',
            'grade_id' => 'nullable|integer',
            'subject_name' => 'nullable|string|max:255',
            'proctor_names' => 'nullable|string|max:500',
            'row_number' => 'nullable|integer',
            'column_number' => 'nullable|integer',
        ]);

        $existing = ExamStudentAbsence::query()
            ->where('exam_schedule_id', $validated['exam_schedule_id'])
            ->whereDate('exam_date', $validated['exam_date'])
            ->where('student_id', $validated['student_id'])
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json([
                'ok' => true,
                'action' => 'deleted',
                'status' => 'present',
                'message' => 'خوێندکار وەک ئامادەبوو گەڕێندرایەوە.',
            ]);
        }

        $enriched = $this->enrichPayloadWithScheduleData($validated);

        $absence = ExamStudentAbsence::create([
            'exam_schedule_id' => $enriched['exam_schedule_id'],
            'exam_date' => $enriched['exam_date'],
            'student_id' => $enriched['student_id'],
            'slot_id' => $enriched['slot_id'] ?? null,
            'exam_time' => $enriched['exam_time'] ?? null,
            'exam_room_id' => $enriched['exam_room_id'] ?? null,
            'sector_number' => $enriched['sector_number'] ?? null,
            'sector_name' => $enriched['sector_name'] ?? null,
            'grade_id' => $enriched['grade_id'] ?? null,
            'subject_name' => $enriched['subject_name'] ?? null,
            'proctor_names' => $enriched['proctor_names'] ?? null,
            'row_number' => $enriched['row_number'] ?? null,
            'column_number' => $enriched['column_number'] ?? null,
            'status' => 'absent',
            'note' => null,
            'recorded_by' => Auth::id(),
        ]);

        return response()->json([
            'ok' => true,
            'action' => 'created',
            'status' => 'absent',
            'id' => $absence->id,
            'message' => 'خوێندکار وەک نەهاتوو تۆمارکرا.',
        ]);
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'exam_schedule_id' => 'required|integer|exists:exam_schedules,id',
            'exam_date' => 'required|date',
            'student_id' => 'required|integer|exists:students,id',
            'status' => 'required|in:present,absent,excused',
            'note' => 'nullable|string|max:1000',
            'slot_id' => 'nullable|string|max:64',
            'exam_time' => 'nullable|string|max:32',
            'exam_room_id' => 'nullable|integer',
            'sector_number' => 'nullable|integer',
            'sector_name' => 'nullable|string|max:255',
            'grade_id' => 'nullable|integer',
            'subject_name' => 'nullable|string|max:255',
            'proctor_names' => 'nullable|string|max:500',
            'row_number' => 'nullable|integer',
            'column_number' => 'nullable|integer',
        ]);

        if ($validated['status'] === 'present') {
            ExamStudentAbsence::query()
                ->where('exam_schedule_id', $validated['exam_schedule_id'])
                ->whereDate('exam_date', $validated['exam_date'])
                ->where('student_id', $validated['student_id'])
                ->delete();

            return response()->json([
                'ok' => true,
                'status' => 'present',
                'message' => 'خوێندکار وەک ئامادەبوو پاشەکەوتکرا.',
            ]);
        }

        $enriched = $this->enrichPayloadWithScheduleData($validated);

        $absence = ExamStudentAbsence::updateOrCreate(
            [
                'exam_schedule_id' => $enriched['exam_schedule_id'],
                'exam_date' => $enriched['exam_date'],
                'student_id' => $enriched['student_id'],
            ],
            [
                'slot_id' => $enriched['slot_id'] ?? null,
                'exam_time' => $enriched['exam_time'] ?? null,
                'exam_room_id' => $enriched['exam_room_id'] ?? null,
                'sector_number' => $enriched['sector_number'] ?? null,
                'sector_name' => $enriched['sector_name'] ?? null,
                'grade_id' => $enriched['grade_id'] ?? null,
                'subject_name' => $enriched['subject_name'] ?? null,
                'proctor_names' => $enriched['proctor_names'] ?? null,
                'row_number' => $enriched['row_number'] ?? null,
                'column_number' => $enriched['column_number'] ?? null,
                'status' => $enriched['status'],
                'note' => isset($enriched['note']) && trim((string) $enriched['note']) !== ''
                    ? trim((string) $enriched['note'])
                    : null,
                'recorded_by' => Auth::id(),
            ]
        );

        return response()->json([
            'ok' => true,
            'id' => $absence->id,
            'status' => $absence->status,
            'message' => $absence->status === 'excused'
                ? 'خوێندکار وەک مۆڵەتدار پاشەکەوتکرا.'
                : 'خوێندکار وەک نەهاتوو پاشەکەوتکرا.',
        ]);
    }

    public function destroy(ExamStudentAbsence $examStudentAbsence)
    {
        $examStudentAbsence->delete();

        return response()->json([
            'ok' => true,
            'message' => 'تۆماری نەهاتن سڕایەوە.',
        ]);
    }

    public function print(Request $request)
    {
        $allSchedules = ExamSchedule::query()->latest()->get();
        $scheduleId = $request->integer('schedule_id');
        $schedule = $scheduleId > 0
            ? ($allSchedules->firstWhere('id', $scheduleId) ?? ExamSchedule::findOrFail($scheduleId))
            : ($allSchedules->first() ?? ExamSchedule::latest()->firstOrFail());

        $date = (string) $request->query('date', 'all');
        $examTime = (string) ($request->query('time') ?: $request->query('exam_time', 'all'));
        $roomId = (int) ($request->query('room_id') ?: $request->integer('exam_room_id'));
        $statusFilter = (string) $request->query('status', 'all');

        $query = ExamStudentAbsence::query()
            ->with([
                'student' => fn ($q) => $q
                    ->withoutGlobalScope(DepartmentScope::class)
                    ->with([
                        'class' => fn ($cq) => $cq->withoutGlobalScope(DepartmentScope::class),
                        'department',
                    ]),
                'examRoom' => fn ($q) => $q->withoutGlobalScope(DepartmentScope::class),
                'recorder:id,name',
            ])
            ->where('exam_schedule_id', $schedule->id);

        if ($date !== '' && $date !== 'all') {
            $query->whereDate('exam_date', $date);
        }

        if ($examTime !== '' && $examTime !== 'all') {
            $query->where('exam_time', $examTime);
        }

        if ($roomId > 0) {
            $query->where('exam_room_id', $roomId);
        }

        if (in_array($statusFilter, ['absent', 'excused'], true)) {
            $query->where('status', $statusFilter);
        }

        $absences = $query
            ->orderBy('exam_date')
            ->orderBy('exam_time')
            ->orderBy('sector_number')
            ->orderBy('exam_room_id')
            ->orderBy('row_number')
            ->orderBy('column_number')
            ->get();

        // Practical Exam Print: reuse the exact official practical log layout and inject recorded absent students
        if ($schedule->isPractical()) {
            $proctoringService = app(ProctoringScheduleGeneratorService::class);
            $timeFilter = ($examTime !== '' && $examTime !== 'all') ? $examTime : null;
            $groups = $proctoringService->buildPracticalStudentAbsenceLogs($schedule->schedule_data ?? [], $timeFilter);

            $absByDate = $absences->groupBy(fn (ExamStudentAbsence $a) => $a->exam_date?->format('Y-m-d') ?? '');

            foreach ($groups as $gIdx => $group) {
                $gTime = trim((string) ($group['time'] ?? ''));
                $filteredDays = [];
                foreach ($group['days'] ?? [] as $day) {
                    $dStr = (string) ($day['date'] ?? '');
                    if ($date !== '' && $date !== 'all' && $dStr !== $date) {
                        continue;
                    }
                    $dayAbs = $absByDate->get($dStr, collect())->filter(function (ExamStudentAbsence $a) use ($gTime) {
                        $aTime = trim((string) ($a->exam_time ?? ''));
                        return $aTime === '' || $aTime === $gTime;
                    });

                    $dayRows = $day['rows'] ?? [];
                    foreach ($dayRows as $rIdx => $r) {
                        $labDisplay = trim((string) ($r['lab_display'] ?? ''));
                        $subject = trim((string) ($r['subject'] ?? ''));
                        $matched = $dayAbs->filter(function (ExamStudentAbsence $a) use ($labDisplay, $subject) {
                            $aLab = trim((string) ($a->sector_name ?? ''));
                            $aSub = trim((string) ($a->subject_name ?? ''));
                            $labOk = $aLab === '' || $aLab === $labDisplay;
                            $subOk = $aSub === '' || mb_strtolower($aSub) === mb_strtolower($subject);
                            return $labOk && $subOk;
                        })->map(fn (ExamStudentAbsence $a) => [
                            'name' => $a->student?->name ?? '—',
                            'status' => $a->status,
                        ])->values()->all();
                        $dayRows[$rIdx]['absent_students'] = $matched;
                    }
                    $day['rows'] = $dayRows;
                    $filteredDays[] = $day;
                }
                if (!empty($filteredDays)) {
                    $groups[$gIdx]['days'] = $filteredDays;
                } else {
                    unset($groups[$gIdx]);
                }
            }

            return view('print.exam_practical_student_absence_log_print', [
                'schedule' => $schedule,
                'groups' => array_values($groups),
            ]);
        }

        $rooms = $this->sortRoomsNaturally(
            ExamRoom::withoutGlobalScope(DepartmentScope::class)
                ->where('is_active', true)
                ->get()
        );

        // Dynamically resolve missing subject_name or proctor_names from saved schedules for each absence date
        $contextCacheByDate = [];
        foreach ($absences as $absence) {
            $dKey = $absence->exam_date?->format('Y-m-d') ?? '';
            if ($dKey === '') {
                continue;
            }
            if (!isset($contextCacheByDate[$dKey])) {
                $contextCacheByDate[$dKey] = $this->buildMergedScheduleContextForDate($schedule, $allSchedules, $dKey, $rooms);
            }
            $resolved = $this->resolveAbsenceDetailsFromContext($absence, $contextCacheByDate[$dKey], $rooms);
            if ($resolved['subject_name'] !== '') {
                $absence->subject_name = $resolved['subject_name'];
            }
            if ($resolved['proctor_names'] !== '') {
                $absence->proctor_names = $resolved['proctor_names'];
            }
        }

        $dayInfoByDate = [];
        foreach (($schedule->schedule_data['rows'] ?? []) as $row) {
            if (!empty($row['date'])) {
                $dayInfoByDate[(string) $row['date']] = [
                    'day_name' => (string) ($row['day_name'] ?? ''),
                    'formatted_date' => (string) ($row['formatted_date'] ?? $row['date']),
                ];
            }
        }

        $groupedByDate = $absences->groupBy(fn (ExamStudentAbsence $a) => $a->exam_date?->format('Y-m-d') ?? '');

        // Build official "تۆماری نەهاتنی خوێندکاران" pages using ProctoringScheduleGeneratorService
        // and inject recorded absent/excused students into each sector + grade row
        $proctoringService = app(ProctoringScheduleGeneratorService::class);
        $pages = $this->buildOfficialAbsenceLogPages(
            $schedule,
            $allSchedules,
            $proctoringService,
            $absences,
            $date,
            $examTime,
            $roomId
        );

        return view('print.exam_absence_report_print', [
            'schedule' => $schedule,
            'pages' => $pages,
            'absences' => $absences,
            'groupedByDate' => $groupedByDate,
            'dayInfoByDate' => $dayInfoByDate,
            'selectedDate' => $date,
            'selectedTime' => $examTime,
            'selectedStatus' => $statusFilter,
            'totalAbsent' => $absences->where('status', 'absent')->count(),
            'totalExcused' => $absences->where('status', 'excused')->count(),
        ]);
    }

    private function buildOfficialAbsenceLogPages(
        ExamSchedule $primarySchedule,
        Collection $allSchedules,
        ProctoringScheduleGeneratorService $proctoringService,
        Collection $absences,
        string $dateFilter,
        string $examTimeFilter,
        int $roomIdFilter
    ): array {
        $orderedSchedules = collect([$primarySchedule])
            ->merge($allSchedules->filter(fn (ExamSchedule $s) => $s->id !== $primarySchedule->id))
            ->values();

        $normalizedTimeFilter = ($examTimeFilter !== '' && $examTimeFilter !== 'all')
            ? substr(trim($examTimeFilter), 0, 5)
            : '';

        $rawPages = [];
        foreach ($orderedSchedules as $sch) {
            $schPages = $proctoringService->buildBookletLogs($sch->schedule_data ?? [], null);
            if (empty($schPages)) {
                continue;
            }

            foreach ($schPages as $p) {
                $pDate = (string) ($p['date'] ?? '');
                if ($dateFilter !== '' && $dateFilter !== 'all' && $pDate !== $dateFilter) {
                    continue;
                }

                if ($normalizedTimeFilter !== '') {
                    $pCandidates = $this->slotTimeCandidates((string) ($p['time'] ?? ''));
                    if (!empty($pCandidates) && !in_array($normalizedTimeFilter, $pCandidates, true)) {
                        continue;
                    }
                }

                $p['schedule_title'] = $sch->title;
                $p['institute_name'] = $sch->institute_name;
                $rawPages[] = $p;
            }

            // If primary schedule already yielded matching pages (and no absences belong to grades outside them), stop here
            if ($sch->id === $primarySchedule->id && !empty($rawPages)) {
                $coveredGradeIds = [];
                foreach ($rawPages as $rp) {
                    foreach ($rp['grade_ids'] ?? [] as $gId) {
                        $coveredGradeIds[(int) $gId] = true;
                    }
                }
                $hasUncoveredAbsence = $absences->contains(function (ExamStudentAbsence $a) use ($coveredGradeIds) {
                    $gId = (int) ($a->grade_id ?: ($a->student?->class_id ?? 0));
                    return $gId > 0 && !isset($coveredGradeIds[$gId]);
                });
                if (!$hasUncoveredAbsence) {
                    break;
                }
            }
        }

        // Index absences by date for fast matching
        $absencesByDate = $absences->groupBy(fn (ExamStudentAbsence $a) => $a->exam_date?->format('Y-m-d') ?? '');

        $finalPages = [];
        foreach ($rawPages as $page) {
            $pDate = (string) ($page['date'] ?? '');
            $pSlotId = (string) ($page['slot_id'] ?? '');
            $pGradeIds = array_map('intval', $page['grade_ids'] ?? []);
            $pTimeCandidates = $this->slotTimeCandidates((string) ($page['time'] ?? ''));

            $dateAbsences = $absencesByDate->get($pDate, collect());

            // Filter date absences belonging to this page's time slot / grade group
            $slotAbsences = $dateAbsences->filter(function (ExamStudentAbsence $a) use ($pSlotId, $pGradeIds, $pTimeCandidates) {
                $aGradeId = (int) ($a->grade_id ?: ($a->student?->class_id ?? 0));
                if ($aGradeId > 0 && !empty($pGradeIds) && in_array($aGradeId, $pGradeIds, true)) {
                    return true;
                }
                $aTime = substr(trim((string) ($a->exam_time ?? '')), 0, 5);
                if ($aTime !== '' && !empty($pTimeCandidates) && in_array($aTime, $pTimeCandidates, true)) {
                    return true;
                }
                if ($pSlotId !== '' && (string) ($a->slot_id ?? '') === $pSlotId) {
                    return true;
                }
                return empty($pGradeIds) && empty($pTimeCandidates);
            })->values();

            $rows = [];
            foreach ($page['rows'] ?? [] as $sRow) {
                $matchedRoomId = (int) ($sRow['matched_room_id'] ?? 0);
                $secNum = (int) ($sRow['sector_number'] ?? 0);
                $secNameNorm = $this->normalizeDigitsAndText((string) ($sRow['sector_name'] ?? ''));

                if ($roomIdFilter > 0 && $matchedRoomId !== $roomIdFilter) {
                    continue;
                }

                // Find absences belonging to this sector/room
                $sectorAbsences = $slotAbsences->filter(function (ExamStudentAbsence $a) use ($matchedRoomId, $secNum, $secNameNorm) {
                    if ($matchedRoomId > 0 && (int) ($a->exam_room_id ?? 0) === $matchedRoomId) {
                        return true;
                    }
                    if ($secNum > 0 && (int) ($a->sector_number ?? 0) === $secNum) {
                        return true;
                    }
                    $aRoomName = $this->normalizeDigitsAndText((string) ($a->examRoom?->name ?? $a->sector_name ?? ''));
                    if ($secNameNorm !== '' && $aRoomName !== '' && $aRoomName === $secNameNorm) {
                        return true;
                    }
                    return false;
                })->values();

                $subjectLines = !empty($sRow['subject_lines'])
                    ? $sRow['subject_lines']
                    : [['grade_id' => 0, 'subject' => '—', 'stage' => '—']];

                $usedAbsenceIds = [];
                foreach ($subjectLines as $lIdx => $line) {
                    $lineGradeId = (int) ($line['grade_id'] ?? 0);
                    $lineStudents = [];

                    foreach ($sectorAbsences as $a) {
                        $aGradeId = (int) ($a->grade_id ?: ($a->student?->class_id ?? 0));
                        if ($lineGradeId > 0 && $aGradeId === $lineGradeId) {
                            $lineStudents[] = [
                                'name' => $a->student?->name ?? '—',
                                'status' => $a->status,
                            ];
                            $usedAbsenceIds[$a->id] = true;
                        }
                    }

                    $subjectLines[$lIdx]['absent_students'] = $lineStudents;
                }

                // Attach any remaining unmatched absences in this sector to the first line so nothing is lost
                foreach ($sectorAbsences as $a) {
                    if (!isset($usedAbsenceIds[$a->id])) {
                        $subjectLines[0]['absent_students'][] = [
                            'name' => $a->student?->name ?? '—',
                            'status' => $a->status,
                        ];
                    }
                }

                $sRow['subject_lines'] = $subjectLines;
                $rows[] = $sRow;
            }

            if (!empty($rows)) {
                $page['rows'] = $rows;
                $finalPages[] = $page;
            }
        }

        return $finalPages;
    }

    /**
     * Build merged grade-subjects, columns, and proctoring slots across the primary schedule
     * and any other saved schedules that cover $selectedDate (so Morning & Evening shifts both resolve).
     */
    private function buildMergedScheduleContextForDate(
        ExamSchedule $primarySchedule,
        Collection $allSchedules,
        string $selectedDate,
        Collection $rooms
    ): array {
        $orderedSchedules = collect([$primarySchedule])
            ->merge($allSchedules->filter(fn (ExamSchedule $s) => $s->id !== $primarySchedule->id))
            ->values();

        $mergedGradeSubjects = [];
        $mergedColumnsByGrade = [];
        $mergedSlotsMeta = [];

        foreach ($orderedSchedules as $sch) {
            $data = $sch->schedule_data ?? [];
            $rows = $data['rows'] ?? [];
            $columns = $data['columns'] ?? [];
            $timeGroups = $data['time_groups'] ?? [];
            $proctoring = $data['proctoring'] ?? [];
            $proctoringTables = $proctoring['tables'] ?? [];
            $sectorNames = $proctoring['sector_names'] ?? ($proctoring['config']['sector_names'] ?? []);

            $matchingRow = null;
            foreach ($rows as $r) {
                if ((string) ($r['date'] ?? '') === $selectedDate) {
                    $matchingRow = $r;
                    break;
                }
            }

            if ($matchingRow !== null) {
                $rowSubjects = $this->extractGradeSubjectsForRow($matchingRow);
                foreach ($rowSubjects as $gId => $info) {
                    if (!isset($mergedGradeSubjects[$gId])) {
                        $mergedGradeSubjects[$gId] = $info;
                    }
                }
            }

            foreach ($columns as $col) {
                $gId = (int) ($col['grade_id'] ?? 0);
                if ($gId > 0 && !isset($mergedColumnsByGrade[$gId])) {
                    $mergedColumnsByGrade[$gId] = $col;
                }
            }

            if ($matchingRow !== null || !empty($proctoringTables)) {
                $slots = $this->buildSlotsMeta($timeGroups, $proctoringTables, $rooms, $sectorNames, $selectedDate);
                foreach ($slots as $slot) {
                    $mergedSlotsMeta[] = $slot;
                }
            }
        }

        return [
            'grade_subjects' => $mergedGradeSubjects,
            'columns_by_grade' => $mergedColumnsByGrade,
            'slots_meta' => $mergedSlotsMeta,
        ];
    }

    private function resolveAbsenceDetailsFromContext(
        ExamStudentAbsence $absence,
        array $dateCtx,
        Collection $rooms
    ): array {
        $gradeId = (int) ($absence->grade_id ?: ($absence->student?->class_id ?? 0));
        $subjectName = trim((string) ($absence->subject_name ?? ''));
        if ($subjectName === '' && $gradeId > 0 && isset($dateCtx['grade_subjects'][$gradeId])) {
            $subjectName = (string) ($dateCtx['grade_subjects'][$gradeId]['subject_name'] ?? '');
        }

        $proctorNames = trim((string) ($absence->proctor_names ?? ''));
        if ($proctorNames === '' && !empty($dateCtx['slots_meta'])) {
            $normalizedTime = substr(trim((string) ($absence->exam_time ?? '')), 0, 5);
            $roomId = (int) ($absence->exam_room_id ?? 0);
            $sectorNum = (int) ($absence->sector_number ?? 0);

            if ($roomId === 0 && $sectorNum > 0) {
                $matchedRoom = $this->matchSectorToExamRoom($sectorNum, (string) $sectorNum, (string) ($absence->sector_name ?? ''), $rooms);
                if ($matchedRoom) {
                    $roomId = (int) $matchedRoom->id;
                }
            }

            $bestProctors = '';
            $bestScore = -1;

            foreach ($dateCtx['slots_meta'] as $slot) {
                $roomProctorInfo = null;
                if ($roomId > 0 && isset($slot['room_proctors'][$roomId])) {
                    $roomProctorInfo = $slot['room_proctors'][$roomId];
                } elseif ($sectorNum > 0) {
                    foreach ($slot['room_proctors'] as $rp) {
                        if ((int) ($rp['sector_number'] ?? 0) === $sectorNum) {
                            $roomProctorInfo = $rp;
                            break;
                        }
                    }
                }

                if (!$roomProctorInfo || trim((string) ($roomProctorInfo['proctor_names'] ?? '')) === '') {
                    continue;
                }

                $score = 1;
                if ($gradeId > 0 && in_array($gradeId, $slot['grade_ids'], true)) {
                    $score += 20;
                }
                if ($normalizedTime !== '' && in_array($normalizedTime, $slot['time_candidates'], true)) {
                    $score += 50;
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestProctors = (string) $roomProctorInfo['proctor_names'];
                }
            }

            if ($bestProctors !== '') {
                $proctorNames = $bestProctors;
            }
        }

        return [
            'subject_name' => $subjectName,
            'proctor_names' => $proctorNames,
        ];
    }

    private function enrichPayloadWithScheduleData(array $validated): array
    {
        $needSubject = trim((string) ($validated['subject_name'] ?? '')) === '';
        $needProctor = trim((string) ($validated['proctor_names'] ?? '')) === '';

        if (!$needSubject && !$needProctor) {
            return $validated;
        }

        $allSchedules = ExamSchedule::query()->latest()->get();
        $primary = $allSchedules->firstWhere('id', (int) $validated['exam_schedule_id']) ?? $allSchedules->first();
        if (!$primary) {
            return $validated;
        }

        $rooms = $this->sortRoomsNaturally(
            ExamRoom::withoutGlobalScope(DepartmentScope::class)
                ->where('is_active', true)
                ->get()
        );

        $dateStr = substr((string) $validated['exam_date'], 0, 10);
        $dateCtx = $this->buildMergedScheduleContextForDate($primary, $allSchedules, $dateStr, $rooms);

        $gradeId = (int) ($validated['grade_id'] ?? 0);
        if ($gradeId === 0 && !empty($validated['student_id'])) {
            $student = Student::withoutGlobalScope(DepartmentScope::class)->find($validated['student_id']);
            $gradeId = (int) ($student?->class_id ?? 0);
            if ($gradeId > 0) {
                $validated['grade_id'] = $gradeId;
            }
        }

        $tempAbsence = new ExamStudentAbsence([
            'grade_id' => $gradeId,
            'exam_time' => $validated['exam_time'] ?? null,
            'exam_room_id' => $validated['exam_room_id'] ?? null,
            'sector_number' => $validated['sector_number'] ?? null,
            'sector_name' => $validated['sector_name'] ?? null,
            'subject_name' => $validated['subject_name'] ?? null,
            'proctor_names' => $validated['proctor_names'] ?? null,
        ]);

        $resolved = $this->resolveAbsenceDetailsFromContext($tempAbsence, $dateCtx, $rooms);

        if ($needSubject && $resolved['subject_name'] !== '') {
            $validated['subject_name'] = $resolved['subject_name'];
        }
        if ($needProctor && $resolved['proctor_names'] !== '') {
            $validated['proctor_names'] = $resolved['proctor_names'];
        }

        return $validated;
    }

    private function extractGradeSubjectsForRow(?array $examRow): array
    {
        if (!$examRow || empty($examRow['cells'])) {
            return [];
        }

        $map = [];
        foreach ($examRow['cells'] as $gradeIdKey => $cell) {
            $gradeId = (int) $gradeIdKey;
            $subjects = $cell['subjects'] ?? [];
            $names = [];
            $teachers = [];

            foreach ($subjects as $s) {
                $sName = trim((string) preg_replace('/\s+/u', ' ', (string) ($s['name'] ?? '')));
                if ($sName !== '' && !in_array($sName, $names, true)) {
                    $names[] = $sName;
                }
                $tName = trim((string) preg_replace('/\s+/u', ' ', (string) ($s['teacher_name'] ?? '')));
                if ($tName !== '' && $tName !== 'نەدیاریکراو' && !in_array($tName, $teachers, true)) {
                    $teachers[] = $tName;
                }
            }

            if (!empty($names)) {
                $map[$gradeId] = [
                    'subject_name' => implode(' + ', $names),
                    'teacher_names' => implode('، ', $teachers),
                ];
            }
        }

        return $map;
    }

    private function buildSlotsMeta(
        array $timeGroups,
        array $proctoringTables,
        Collection $rooms,
        array $sectorNames,
        string $selectedDate
    ): array {
        $tablesBySlotId = [];
        foreach ($proctoringTables as $table) {
            $sId = (string) ($table['slot_id'] ?? 'default');
            $tablesBySlotId[$sId] = $table;
        }

        $slots = [];
        $sources = !empty($timeGroups) ? $timeGroups : $proctoringTables;

        foreach ($sources as $idx => $src) {
            $sId = (string) ($src['id'] ?? $src['slot_id'] ?? ('slot-' . $idx));
            $table = $tablesBySlotId[$sId] ?? ($proctoringTables[$idx] ?? null);
            $timeDisplay = (string) ($table['time'] ?? $src['time'] ?? '');
            $gradeIds = array_map('intval', $src['grade_ids'] ?? []);

            $roomProctors = [];
            if ($table) {
                $sectors = $table['sectors'] ?? [];
                $grid = $table['grid'] ?? [];

                foreach ($sectors as $sector) {
                    $secNum = (int) ($sector['number'] ?? 0);
                    $secLabel = (string) ($sector['label'] ?? (string) $secNum);
                    $customName = trim((string) ($sectorNames[$secNum] ?? $sectorNames[(string) $secNum] ?? ''));
                    $matchedRoom = $this->matchSectorToExamRoom($secNum, $secLabel, $customName, $rooms);

                    $sectorGrid = $grid[$secNum] ?? $grid[(string) $secNum] ?? [];
                    $entries = $sectorGrid[$selectedDate] ?? [];
                    if (empty($entries) && is_array($sectorGrid)) {
                        foreach ($sectorGrid as $gDateKey => $gEntries) {
                            if (substr(trim((string) $gDateKey), 0, 10) === $selectedDate) {
                                $entries = $gEntries;
                                break;
                            }
                        }
                    }

                    $proctors = [];
                    $proctorDisplayNames = [];
                    foreach ($entries as $entry) {
                        $rawName = trim((string) ($entry['display_name'] ?? $entry['name'] ?? ''));
                        if ($rawName !== '') {
                            $proctors[] = [
                                'id' => $entry['id'] ?? $entry['teacher_id'] ?? null,
                                'name' => (string) ($entry['name'] ?? $rawName),
                                'display_name' => $rawName,
                            ];
                            $proctorDisplayNames[] = $rawName;
                        }
                    }

                    if ($matchedRoom) {
                        $roomProctors[(int) $matchedRoom->id] = [
                            'sector_number' => $secNum,
                            'sector_name' => $customName !== '' ? $customName : $matchedRoom->name,
                            'proctors' => $proctors,
                            'proctor_names' => implode(' + ', $proctorDisplayNames),
                        ];
                    }
                }
            }

            $slots[] = [
                'slot_id' => $sId,
                'time_display' => $timeDisplay,
                'time_candidates' => $this->slotTimeCandidates($timeDisplay),
                'title' => (string) ($table['title'] ?? $src['label'] ?? ''),
                'header_bg' => (string) ($table['header_bg'] ?? $src['header_bg'] ?? ''),
                'header_text' => (string) ($table['header_text'] ?? $src['header_text'] ?? ''),
                'grade_ids' => $gradeIds,
                'room_proctors' => $roomProctors,
            ];
        }

        return $slots;
    }

    private function matchTimeSlotToScheduleSlot(string $rawExamTime, Collection $timeAssignments, array $slotsMeta): ?array
    {
        if (empty($slotsMeta)) {
            return null;
        }

        $slotGradeCounts = [];
        foreach ($timeAssignments as $assignment) {
            $classId = (int) ($assignment->student?->class_id ?? 0);
            if ($classId > 0) {
                $slotGradeCounts[$classId] = ($slotGradeCounts[$classId] ?? 0) + 1;
            }
        }

        $normalizedTime = substr(trim($rawExamTime), 0, 5);
        $bestSlot = null;
        $bestScore = -1;

        foreach ($slotsMeta as $slot) {
            $score = 0;
            foreach ($slotGradeCounts as $gId => $cnt) {
                if (in_array($gId, $slot['grade_ids'], true)) {
                    $score += $cnt * 10;
                }
            }
            if ($normalizedTime !== '' && in_array($normalizedTime, $slot['time_candidates'], true)) {
                $score += 50;
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestSlot = $slot;
            }
        }

        return $bestScore > 0 ? $bestSlot : ($slotsMeta[0] ?? null);
    }

    private function buildRoomsAttendanceData(
        Collection $rooms,
        Collection $assignmentsByRoom,
        array $gradeSubjectsMap,
        array $columnsByGrade,
        array $slotsMeta,
        Collection $absencesByStudentId
    ): array {
        return $rooms->map(function (ExamRoom $room) use (
            $assignmentsByRoom,
            $gradeSubjectsMap,
            $columnsByGrade,
            $slotsMeta,
            $absencesByStudentId
        ) {
            $assignments = $assignmentsByRoom->get($room->id, collect());
            if ($assignments->isEmpty()) {
                return null;
            }

            $timeSlots = $assignments->groupBy('exam_time')->map(function (Collection $timeAssignments, $time) use (
                $room,
                $gradeSubjectsMap,
                $columnsByGrade,
                $slotsMeta,
                $absencesByStudentId
            ) {
                $rawTime = (string) $time;
                $matchedSlot = $this->matchTimeSlotToScheduleSlot($rawTime, $timeAssignments, $slotsMeta);
                $roomProctorInfo = $matchedSlot['room_proctors'][(int) $room->id] ?? null;

                $seatMap = [];
                $examStudentCount = 0;
                $absentCount = 0;
                $excusedCount = 0;
                $roomSubjectsMap = [];

                $byRowCol = [];
                foreach ($timeAssignments as $a) {
                    $byRowCol[$a->row_number . '-' . $a->column_number] = $a;
                }

                for ($row = 1; $row <= $room->rows; $row++) {
                    for ($col = 1; $col <= $room->columns; $col++) {
                        $assignment = $byRowCol[$row . '-' . $col] ?? null;
                        $studentData = null;

                        if ($assignment && $assignment->student) {
                            $st = $assignment->student;
                            $classId = (int) $st->class_id;
                            $subjectInfo = $gradeSubjectsMap[$classId] ?? null;
                            $subjectName = $subjectInfo['subject_name'] ?? null;
                            $teacherNames = $subjectInfo['teacher_names'] ?? '';
                            $hasExamToday = $subjectName !== null;

                            if ($hasExamToday) {
                                $examStudentCount++;
                            }

                            $absenceRecord = $absencesByStudentId->get($st->id);
                            $absenceData = null;
                            if ($absenceRecord) {
                                if ($absenceRecord->status === 'excused') {
                                    $excusedCount++;
                                } else {
                                    $absentCount++;
                                }

                                $absenceData = [
                                    'id' => $absenceRecord->id,
                                    'status' => $absenceRecord->status,
                                    'note' => $absenceRecord->note,
                                    'recorded_by_name' => $absenceRecord->recorder?->name,
                                    'updated_at' => $absenceRecord->updated_at?->format('H:i'),
                                ];
                            }

                            $className = $st->class?->class_name
                                ?? ($columnsByGrade[$classId]['class_name'] ?? 'N/A');
                            $departmentName = $st->department?->name
                                ?? ($columnsByGrade[$classId]['department_name'] ?? null);

                            if ($hasExamToday && !isset($roomSubjectsMap[$classId])) {
                                $stageLabel = $className . ($departmentName ? " ({$departmentName})" : '');
                                $roomSubjectsMap[$classId] = [
                                    'grade_id' => $classId,
                                    'stage_label' => $stageLabel,
                                    'subject_name' => $subjectName,
                                    'teacher_names' => $teacherNames,
                                ];
                            }

                            $studentData = [
                                'id' => $st->id,
                                'name' => $st->name,
                                'serial_number' => $st->serial_number,
                                'phone_number' => $st->phone_number,
                                'class_id' => $classId,
                                'class_name' => $className,
                                'department_name' => $departmentName,
                                'group' => $st->group,
                                'has_exam_today' => $hasExamToday,
                                'subject_name' => $subjectName,
                                'absence' => $absenceData,
                            ];
                        }

                        $seatMap[] = [
                            'row' => $row,
                            'column' => $col,
                            'seat_label' => chr(64 + $row) . $col,
                            'student' => $studentData,
                        ];
                    }
                }

                ksort($roomSubjectsMap);

                return [
                    'time' => $rawTime,
                    'slot_id' => $matchedSlot['slot_id'] ?? null,
                    'slot_time_display' => $matchedSlot['time_display'] ?? '',
                    'slot_title' => $matchedSlot['title'] ?? '',
                    'sector_number' => $roomProctorInfo['sector_number'] ?? null,
                    'sector_name' => $roomProctorInfo['sector_name'] ?? $room->name,
                    'proctors' => $roomProctorInfo['proctors'] ?? [],
                    'proctor_names' => $roomProctorInfo['proctor_names'] ?? '',
                    'room_subjects' => array_values($roomSubjectsMap),
                    'seat_map' => $seatMap,
                    'student_count' => $timeAssignments->count(),
                    'exam_student_count' => $examStudentCount,
                    'absent_count' => $absentCount,
                    'excused_count' => $excusedCount,
                    'present_count' => max(0, $examStudentCount - $absentCount - $excusedCount),
                ];
            })->values()->all();

            return [
                'id' => $room->id,
                'name' => $room->name,
                'location' => $room->location,
                'rows' => $room->rows,
                'columns' => $room->columns,
                'capacity' => $room->capacity,
                'total_assigned' => $assignments->count(),
                'time_slots' => $timeSlots,
            ];
        })->filter()->values()->all();
    }

    private function normalizeDigitsForSorting(?string $value): string
    {
        return strtr((string) $value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    private function sortRoomsNaturally(Collection $rooms): Collection
    {
        return $rooms->sort(function ($a, $b) {
            $comparison = strnatcasecmp(
                $this->normalizeDigitsForSorting($a->name),
                $this->normalizeDigitsForSorting($b->name)
            );

            return $comparison !== 0 ? $comparison : ($a->id <=> $b->id);
        })->values();
    }

    private function normalizeDigitsAndText(string $value): string
    {
        $converted = $this->normalizeDigitsForSorting($value);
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

        foreach ($indexed as $item) {
            if (preg_match('/^کەرت.*\b' . $secNum . '$/u', $item['norm'])) {
                return $item['room'];
            }
        }

        return $rooms->values()->get($secNum - 1);
    }

    private function buildPracticalSessionsForDate(
        ExamSchedule $schedule,
        string $selectedDate,
        Collection $absencesByStudentId
    ): array {
        $data = $schedule->schedule_data ?? [];
        $columns = $data['columns'] ?? [];
        $rows = $data['rows'] ?? [];
        if (empty($columns) || empty($rows)) {
            return [];
        }

        $matchingRow = null;
        foreach ($rows as $row) {
            if ((string) ($row['date'] ?? '') === $selectedDate) {
                $matchingRow = $row;
                break;
            }
        }
        if (!$matchingRow || empty($matchingRow['cells'])) {
            return [];
        }

        $proctoringService = app(ProctoringScheduleGeneratorService::class);

        // Build proctor lookup for this date
        $proctorByCol = [];
        foreach (($data['proctoring']['rows'] ?? []) as $pRow) {
            if ((string) ($pRow['date'] ?? '') !== $selectedDate) {
                continue;
            }
            foreach (($pRow['cells'] ?? []) as $ck => $pCell) {
                if (is_array($pCell) && !empty($pCell['proctor_name'])) {
                    $proctorByCol[(string) $ck] = trim((string) $pCell['proctor_name']);
                }
            }
            break;
        }

        // Order of labs & times
        $labOrder = [];
        foreach (($data['practical_labs'] ?? []) as $ln) {
            $clean = mb_strtolower(trim((string) $ln));
            if ($clean !== '' && !isset($labOrder[$clean])) {
                $labOrder[$clean] = count($labOrder);
            }
        }

        $timeOrder = [];
        foreach (($data['practical_time_slots'] ?? []) as $t) {
            $ct = trim((string) $t);
            if ($ct !== '' && !in_array($ct, $timeOrder, true)) {
                $timeOrder[] = $ct;
            }
        }

        // Preload students for all grades appearing today
        $gradeIds = collect($columns)->pluck('grade_id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        $studentsByGrade = Student::withoutGlobalScope(DepartmentScope::class)
            ->with([
                'class' => fn ($cq) => $cq->withoutGlobalScope(DepartmentScope::class),
                'department',
            ])
            ->whereIn('class_id', $gradeIds)
            ->orderBy('name')
            ->get()
            ->groupBy('class_id');

        $gradeGroupCounts = [];
        foreach ($columns as $col) {
            $gId = (int) ($col['grade_id'] ?? 0);
            $gradeGroupCounts[$gId] = ($gradeGroupCounts[$gId] ?? 0) + 1;
        }

        // Group cells by (time, lab, subject)
        $buckets = [];
        $cells = $matchingRow['cells'];
        foreach ($columns as $col) {
            $ck = (string) ($col['col_key'] ?? (($col['grade_id'] ?? '') . '_' . ($col['group'] ?? 'A')));
            $cell = $cells[$ck] ?? null;
            if (!is_array($cell) || empty($cell['subject_name'])) {
                continue;
            }

            $time = trim((string) ($cell['time'] ?? ''));
            $labRaw = trim((string) ($cell['lab'] ?? ''));
            $subject = trim((string) ($cell['subject_name'] ?? ''));
            $bucketKey = $time . '||' . mb_strtolower($labRaw) . '||' . mb_strtolower($subject);

            if (!isset($buckets[$bucketKey])) {
                $isHall = (bool) preg_match('/^\s*hall\b|هۆڵ/iu', $labRaw);
                $labDisplay = $labRaw;
                if (preg_match('/^lab\s*(\d+)$/iu', $labRaw, $m)) {
                    $labDisplay = 'تاقیگەی ' . $proctoringService->toKurdishDigits($m[1]);
                } elseif (preg_match('/^hall\s*(\d+)$/iu', $labRaw, $m)) {
                    $labDisplay = 'هۆڵی ' . $proctoringService->toKurdishDigits($m[1]);
                }
                $labSort = $labOrder[mb_strtolower($labRaw)] ?? (preg_match('/(\d+)/', $labRaw, $m) ? (int) $m[1] : 500);

                $buckets[$bucketKey] = [
                    'session_key' => md5($selectedDate . '|' . $bucketKey),
                    'time' => $time,
                    'time_display' => $proctoringService->toKurdishDigits($time),
                    'time_sort' => array_search($time, $timeOrder, true) !== false ? array_search($time, $timeOrder, true) : 99,
                    'lab_raw' => $labRaw,
                    'lab_display' => $labDisplay,
                    'lab_sort' => ($isHall ? 1000 : 0) + $labSort,
                    'subject_name' => $subject,
                    'proctors' => [],
                    'cols' => [],
                    'students_map' => [],
                ];
            }

            $buckets[$bucketKey]['cols'][] = $col;
            if (!empty($proctorByCol[$ck]) && !in_array($proctorByCol[$ck], $buckets[$bucketKey]['proctors'], true)) {
                $buckets[$bucketKey]['proctors'][] = $proctorByCol[$ck];
            }

            // Collect matching students for this column (grade_id + group)
            $gId = (int) ($col['grade_id'] ?? 0);
            $colGroup = strtoupper(trim((string) ($col['group'] ?? '')));
            $gradeStudents = $studentsByGrade->get($gId, collect());
            $matchedStudents = $colGroup !== ''
                ? $gradeStudents->filter(fn ($s) => strtoupper(trim((string) ($s->group ?? ''))) === $colGroup)
                : $gradeStudents;

            if ($matchedStudents->isEmpty() && ($gradeGroupCounts[$gId] ?? 1) === 1) {
                $matchedStudents = $gradeStudents;
            }

            foreach ($matchedStudents as $stu) {
                if (isset($buckets[$bucketKey]['students_map'][$stu->id])) {
                    continue;
                }
                $abs = $absencesByStudentId->get($stu->id);
                $buckets[$bucketKey]['students_map'][$stu->id] = [
                    'id' => $stu->id,
                    'name' => $stu->name,
                    'serial_number' => $stu->serial_number,
                    'phone_number' => $stu->phone_number,
                    'class_id' => $stu->class_id,
                    'class_name' => $stu->class?->class_name ?? ($col['stage_title'] ?? '—'),
                    'department_name' => $stu->department?->name ?? null,
                    'group' => $stu->group ?: $colGroup,
                    'subject_name' => $subject,
                    'absence' => $abs ? [
                        'id' => $abs->id,
                        'status' => $abs->status,
                        'note' => $abs->note,
                    ] : null,
                ];
            }
        }

        usort($buckets, function ($a, $b) {
            if ($a['time_sort'] !== $b['time_sort']) {
                return $a['time_sort'] <=> $b['time_sort'];
            }
            if ($a['time'] !== $b['time']) {
                return strcmp($a['time'], $b['time']);
            }
            return $a['lab_sort'] <=> $b['lab_sort'];
        });

        $sessions = [];
        foreach ($buckets as $b) {
            $students = array_values($b['students_map']);
            usort($students, fn ($a, $b) => strcmp((string) $a['name'], (string) $b['name']));

            $absentCount = 0;
            $excusedCount = 0;
            foreach ($students as $s) {
                if (($s['absence']['status'] ?? '') === 'absent') {
                    $absentCount++;
                } elseif (($s['absence']['status'] ?? '') === 'excused') {
                    $excusedCount++;
                }
            }

            // Build compact stage/group label
            $stageParts = [];
            foreach ($b['cols'] as $col) {
                $lbl = trim((string) ($col['header_title'] ?? $col['class_name'] ?? ''));
                $grp = trim((string) ($col['sub_label'] ?? $col['group'] ?? ''));
                $text = $grp !== '' ? "{$lbl} ({$grp})" : $lbl;
                if ($text !== '' && !in_array($text, $stageParts, true)) {
                    $stageParts[] = $text;
                }
            }

            $sessions[] = [
                'session_key' => $b['session_key'],
                'time' => $b['time'],
                'time_display' => $b['time_display'],
                'lab_raw' => $b['lab_raw'],
                'lab_display' => $b['lab_display'],
                'subject_name' => $b['subject_name'],
                'stage_label' => implode(' • ', $stageParts),
                'proctor_names' => implode(' + ', $b['proctors']),
                'student_count' => count($students),
                'absent_count' => $absentCount,
                'excused_count' => $excusedCount,
                'present_count' => max(0, count($students) - $absentCount - $excusedCount),
                'students' => $students,
            ];
        }

        return $sessions;
    }
}
