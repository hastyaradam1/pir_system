<?php

namespace App\Http\Controllers;

use App\Models\ExamSchedule;
use App\Services\ExamScheduleGeneratorService;
use App\Services\ExamWordExportService;
use App\Services\ProctoringScheduleGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ExamScheduleController extends Controller
{
    public function __construct(
        protected ExamScheduleGeneratorService $generator,
        protected ProctoringScheduleGeneratorService $proctoringGenerator,
        protected ExamWordExportService $wordExporter
    ) {}

    public function index()
    {
        $grades = $this->generator->getGradesWithSubjects();
        $teachers = $this->proctoringGenerator->getActiveTeachers();
        $roomSummary = $this->proctoringGenerator->getRoomAllocationSummary();
        $schedules = ExamSchedule::with('creator:id,name')
            ->latest()
            ->get();

        return Inertia::render('ExamSchedule/Index', [
            'grades' => $grades,
            'teachers' => $teachers,
            'schedules' => $schedules,
            'roomSummary' => $roomSummary,
            'defaults' => [
                'institute_name' => 'پەیمانگەی ڕانیەی ناحکومی',
                'title' => 'خشتەی تاقیکردنەوی تیۆری نیوەی وەرزی یەکەم ساڵی خوێندنی (٢٠٢٦ - ٢٠٢٧)',
                'practical_title' => 'خشتەی تاقیکردنەوەی پراکتیکی وەرزی یەکەم ساڵی خوێندنی ( ٢٠٢٦ – ٢٠٢٧ )',
                'start_date' => now()->addDays(7)->format('Y-m-d'),
                'end_date' => now()->addDays(18)->format('Y-m-d'),
                'notes' => ExamScheduleGeneratorService::defaultNotes(),
                'practical_notes' => ExamScheduleGeneratorService::defaultPracticalNotes(),
                'practical_time_slots_evening' => ExamScheduleGeneratorService::defaultPracticalTimeSlots('evening'),
                'practical_time_slots_morning' => ExamScheduleGeneratorService::defaultPracticalTimeSlots('morning'),
                'practical_labs' => ExamScheduleGeneratorService::defaultPracticalLabs(),
                'time_notes' => ExamScheduleGeneratorService::defaultTimeNotes(),
                'morning_time_notes' => ExamScheduleGeneratorService::defaultMorningTimeNotes(),
                'proctoring_notes' => ProctoringScheduleGeneratorService::defaultNotes(),
            ],
        ]);
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'exam_type' => 'nullable|in:theory,practical',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'excluded_dates' => 'nullable|array',
            'excluded_dates.*' => 'date',
            'use_kurdish_digits' => 'nullable|boolean',
            'selected_grade_ids' => 'required|array|min:1',
            'selected_grade_ids.*' => 'integer',
            'excluded_subject_ids' => 'nullable|array',
            'excluded_subject_ids.*' => 'integer',
            'pairs' => 'nullable|array',
            'pairs.*.grade_id' => 'required|integer',
            'pairs.*.subject_a_id' => 'required|integer',
            'pairs.*.subject_b_id' => 'required|integer',
            'sync_same_teacher_same_subject' => 'nullable|boolean',
            'sync_stage_one_common' => 'nullable|boolean',
            'sync_same_teacher_all' => 'nullable|boolean',
            'avoid_teacher_other_time_slot' => 'nullable|boolean',
            'avoid_teacher_same_slot' => 'nullable|boolean',
            'max_labs_per_slot' => 'nullable|integer|min:0|max:50',
            'practical_time_slots' => 'nullable|array',
            'practical_time_slots.*' => 'string|max:30',
            'practical_labs' => 'nullable|array',
            'practical_labs.*' => 'string|max:50',
            'max_groups_per_teacher_slot' => 'nullable|integer|min:1|max:6',
            'practical_grade_groups' => 'nullable|array',
            'practical_grade_groups.*' => 'array',
            'practical_grade_groups.*.*' => 'string|max:30',
            'practical_sync_groups' => 'nullable|array',
            'practical_sync_groups.*.id' => 'nullable|string|max:80',
            'practical_sync_groups.*.label' => 'nullable|string|max:255',
            'practical_sync_groups.*.subject_name' => 'nullable|string|max:255',
            'practical_sync_groups.*.subject_key' => 'nullable|string|max:255',
            'practical_sync_groups.*.col_keys' => 'nullable|array',
            'practical_sync_groups.*.col_keys.*' => 'string|max:60',
            'practical_sync_groups.*.items' => 'nullable|array',
            'practical_sync_groups.*.items.*.col_key' => 'required_with:practical_sync_groups.*.items|string|max:60',
            'practical_sync_groups.*.items.*.grade_id' => 'nullable|integer',
            'practical_sync_groups.*.items.*.subject_id' => 'required_with:practical_sync_groups.*.items|integer',
            'practical_sync_groups.*.items.*.subject_name' => 'nullable|string|max:255',
            'practical_sync_groups.*.same_time' => 'nullable|boolean',
            'practical_lab_rules' => 'nullable|array',
            'practical_lab_rules.*.id' => 'nullable|string|max:80',
            'practical_lab_rules.*.scope' => 'nullable|in:all,grade',
            'practical_lab_rules.*.grade_id' => 'nullable|integer',
            'practical_lab_rules.*.subject_id' => 'nullable|integer',
            'practical_lab_rules.*.subject_name' => 'required|string|max:255',
            'practical_lab_rules.*.labs' => 'required|array|min:1',
            'practical_lab_rules.*.labs.*' => 'string|max:50',
            'practical_lab_rules.*.exclusive_lab' => 'nullable|boolean',
            'practical_lab_rules.*.prefer_assigned_labs' => 'nullable|boolean',
            'shuffle' => 'nullable|boolean',
            'notes' => 'nullable|array',
            'time_notes' => 'nullable|array',
            'time_groups' => 'nullable|array',
            'time_groups.*.id' => 'nullable|string',
            'time_groups.*.time' => 'nullable|string|max:50',
            'time_groups.*.bg_color' => 'nullable|string|max:30',
            'time_groups.*.header_bg' => 'nullable|string|max:30',
            'time_groups.*.header_text' => 'nullable|string|max:30',
            'time_groups.*.grade_ids' => 'nullable|array',
            'time_groups.*.grade_ids.*' => 'integer',
            'time_groups.*.label' => 'nullable|string|max:500',
            'subject_rules' => 'nullable|array',
            'subject_rules.*.id' => 'nullable|string',
            'subject_rules.*.scope' => 'required|in:all,grade',
            'subject_rules.*.grade_id' => 'nullable|integer',
            'subject_rules.*.subject_id' => 'nullable|integer',
            'subject_rules.*.subject_name' => 'required|string|max:255',
            'subject_rules.*.rule_type' => 'required|in:avoid_start,prefer_start,prefer_end',
            'subject_rules.*.days_count' => 'required|integer|min:1|max:30',
        ]);

        $result = $this->generator->generate($validated);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'institute_name' => 'required|string|max:255',
            'title' => 'required|string|max:500',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'config' => 'nullable|array',
            'schedule_data' => 'required|array',
        ]);

        $schedule = ExamSchedule::create([
            'institute_name' => $validated['institute_name'],
            'title' => $validated['title'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'config' => $validated['config'] ?? [],
            'schedule_data' => $validated['schedule_data'],
            'created_by' => Auth::id(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'خشتەی تاقیکردنەوەکان بە سەرکەوتوویی پاشەکەوتکرا.',
            'schedule' => $schedule->load('creator:id,name'),
        ]);
    }

    public function update(Request $request, ExamSchedule $examSchedule)
    {
        $validated = $request->validate([
            'institute_name' => 'required|string|max:255',
            'title' => 'required|string|max:500',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'config' => 'nullable|array',
            'schedule_data' => 'required|array',
        ]);

        $examSchedule->update($validated);

        return response()->json([
            'ok' => true,
            'message' => 'خشتەکە بە سەرکەوتوویی نوێکرایەوە.',
            'schedule' => $examSchedule->fresh()->load('creator:id,name'),
        ]);
    }

    public function destroy(ExamSchedule $examSchedule)
    {
        $examSchedule->delete();

        return response()->json([
            'ok' => true,
            'message' => 'خشتەکە بە سەرکەوتوویی سڕایەوە.',
        ]);
    }

    public function print(ExamSchedule $examSchedule)
    {
        return view('print.exam_schedule_print', [
            'schedule' => $examSchedule,
            'data' => $examSchedule->schedule_data ?? [],
            'isWord' => false,
        ]);
    }

    public function exportWord(ExamSchedule $examSchedule)
    {
        $binary = $this->wordExporter->exportScheduleDocx($examSchedule);
        return $this->docxResponse($binary, 'exam-schedule-' . $examSchedule->id . '.docx');
    }

    public function generateProctoring(Request $request)
    {
        $validated = $request->validate([
            'schedule_data' => 'required|array',
            'sectors_count' => 'nullable|integer|min:1|max:40',
            'proctors_per_sector' => 'nullable|integer|min:1|max:3',
            'add_honorific_prefix' => 'nullable|boolean',
            'avoid_committee' => 'nullable|boolean',
            'avoid_same_day_other_slot' => 'nullable|boolean',
            'allow_proctoring_other_slot_on_exam_day' => 'nullable|boolean',
            'use_kurdish_digits' => 'nullable|boolean',
            'committee_teacher_ids' => 'nullable|array',
            'committee_teacher_ids.*' => 'integer',
            'excluded_teacher_ids' => 'nullable|array',
            'excluded_teacher_ids.*' => 'integer',
            'notes' => 'nullable|array',
            'shuffle' => 'nullable|boolean',
        ]);

        $result = $this->proctoringGenerator->generate($validated);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function printProctoring(ExamSchedule $examSchedule)
    {
        $data = $examSchedule->schedule_data ?? [];
        $proctoring = $data['proctoring'] ?? null;

        return view('print.exam_proctoring_print', [
            'schedule' => $examSchedule,
            'proctoring' => $proctoring ?? ['tables' => [], 'notes' => []],
            'isWord' => false,
        ]);
    }

    public function exportProctoringWord(ExamSchedule $examSchedule)
    {
        $binary = $this->wordExporter->exportProctoringDocx($examSchedule);
        return $this->docxResponse($binary, 'exam-proctoring-' . $examSchedule->id . '.docx');
    }

    public function printBookletLog(Request $request, ExamSchedule $examSchedule)
    {
        $slotId = $request->query('slot');
        $pages = $this->proctoringGenerator->buildBookletLogs(
            $examSchedule->schedule_data ?? [],
            is_string($slotId) && $slotId !== '' ? $slotId : null
        );

        return view('print.exam_booklet_log_print', [
            'schedule' => $examSchedule,
            'pages' => $pages,
            'columnsByGrade' => $this->indexScheduleColumns($examSchedule),
            'isWord' => false,
        ]);
    }

    public function exportBookletLogWord(Request $request, ExamSchedule $examSchedule)
    {
        $slotId = $request->query('slot');
        $pages = $this->proctoringGenerator->buildBookletLogs(
            $examSchedule->schedule_data ?? [],
            is_string($slotId) && $slotId !== '' ? $slotId : null
        );

        $suffix = is_string($slotId) && $slotId !== '' ? ('-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $slotId)) : '-all';
        $binary = $this->wordExporter->exportBookletLogDocx($examSchedule, $pages);

        return $this->docxResponse($binary, 'booklet-log-' . $examSchedule->id . $suffix . '.docx');
    }

    private function indexScheduleColumns(ExamSchedule $examSchedule): array
    {
        $map = [];
        foreach ($examSchedule->schedule_data['columns'] ?? [] as $col) {
            $map[(int) ($col['grade_id'] ?? 0)] = $col;
        }
        return $map;
    }

    public function printTeacherBookletLog(ExamSchedule $examSchedule)
    {
        $pages = $this->proctoringGenerator->buildTeacherBookletLogs(
            $examSchedule->schedule_data ?? []
        );

        return view('print.exam_teacher_booklet_log_print', [
            'schedule' => $examSchedule,
            'pages' => $pages,
            'isWord' => false,
        ]);
    }

    public function exportTeacherBookletLogWord(ExamSchedule $examSchedule)
    {
        $pages = $this->proctoringGenerator->buildTeacherBookletLogs(
            $examSchedule->schedule_data ?? []
        );

        $binary = $this->wordExporter->exportTeacherBookletLogDocx($examSchedule, $pages);
        return $this->docxResponse($binary, 'teacher-booklet-log-' . $examSchedule->id . '.docx');
    }

    public function printSectorAbsenceLog(Request $request, ExamSchedule $examSchedule)
    {
        $slotId = $request->query('slot');
        $pages = $this->proctoringGenerator->buildSectorAbsenceLogs(
            $examSchedule->schedule_data ?? [],
            is_string($slotId) && $slotId !== '' ? $slotId : null
        );

        return view('print.exam_sector_absence_log_print', [
            'schedule' => $examSchedule,
            'pages' => $pages,
            'isWord' => false,
        ]);
    }

    public function exportSectorAbsenceLogWord(Request $request, ExamSchedule $examSchedule)
    {
        $slotId = $request->query('slot');
        $pages = $this->proctoringGenerator->buildSectorAbsenceLogs(
            $examSchedule->schedule_data ?? [],
            is_string($slotId) && $slotId !== '' ? $slotId : null
        );

        $suffix = is_string($slotId) && $slotId !== '' ? ('-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $slotId)) : '-all';
        $binary = $this->wordExporter->exportSectorAbsenceLogDocx($examSchedule, $pages);

        return $this->docxResponse($binary, 'sector-absence-log-' . $examSchedule->id . $suffix . '.docx');
    }

    public function printStudentAbsenceLog(Request $request, ExamSchedule $examSchedule)
    {
        if ($examSchedule->isPractical()) {
            $timeFilter = $request->query('time');
            $groups = $this->proctoringGenerator->buildPracticalStudentAbsenceLogs(
                $examSchedule->schedule_data ?? [],
                is_string($timeFilter) && $timeFilter !== '' ? $timeFilter : null
            );

            return view('print.exam_practical_student_absence_log_print', [
                'schedule' => $examSchedule,
                'groups' => $groups,
            ]);
        }

        $slotId = $request->query('slot');
        $pages = $this->proctoringGenerator->buildBookletLogs(
            $examSchedule->schedule_data ?? [],
            is_string($slotId) && $slotId !== '' ? $slotId : null
        );

        return view('print.exam_student_absence_log_print', [
            'schedule' => $examSchedule,
            'pages' => $pages,
            'isWord' => false,
        ]);
    }

    public function exportStudentAbsenceLogWord(Request $request, ExamSchedule $examSchedule)
    {
        $slotId = $request->query('slot');
        $pages = $this->proctoringGenerator->buildBookletLogs(
            $examSchedule->schedule_data ?? [],
            is_string($slotId) && $slotId !== '' ? $slotId : null
        );

        $suffix = is_string($slotId) && $slotId !== '' ? ('-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $slotId)) : '-all';
        $binary = $this->wordExporter->exportStudentAbsenceLogDocx($examSchedule, $pages);

        return $this->docxResponse($binary, 'student-absence-log-' . $examSchedule->id . $suffix . '.docx');
    }

    public function printSectorCovers(Request $request, ExamSchedule $examSchedule)
    {
        $slotId = $request->query('slot');
        $pages = $this->proctoringGenerator->buildSectorCovers(
            $examSchedule->schedule_data ?? [],
            is_string($slotId) && $slotId !== '' ? $slotId : null
        );

        return view('print.exam_sector_covers_print', [
            'schedule' => $examSchedule,
            'pages' => $pages,
        ]);
    }

    public function exportSectorCoversWord(Request $request, ExamSchedule $examSchedule)
    {
        $slotId = $request->query('slot');
        $pages = $this->proctoringGenerator->buildSectorCovers(
            $examSchedule->schedule_data ?? [],
            is_string($slotId) && $slotId !== '' ? $slotId : null
        );

        $suffix = is_string($slotId) && $slotId !== '' ? ('-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $slotId)) : '-all';
        $binary = $this->wordExporter->exportSectorCoversDocx($examSchedule, $pages);

        return $this->docxResponse($binary, 'sector-covers-' . $examSchedule->id . $suffix . '.docx');
    }

    public function printEnvelopeCovers(Request $request, ExamSchedule $examSchedule)
    {
        $date = $request->query('date');
        $dateParam = is_string($date) && $date !== '' ? $date : null;
        $bundle = $this->proctoringGenerator->buildEnvelopeCovers(
            $examSchedule->schedule_data ?? [],
            $dateParam
        );
        $allBundle = $dateParam !== null
            ? $this->proctoringGenerator->buildEnvelopeCovers($examSchedule->schedule_data ?? [], null)
            : $bundle;

        return view('print.exam_envelope_covers_print', [
            'schedule' => $examSchedule,
            'dates' => $allBundle['dates'] ?? [],
            'pages' => $bundle['pages'] ?? [],
            'selectedDate' => $dateParam ?? 'all',
        ]);
    }

    public function exportEnvelopeCoversWord(Request $request, ExamSchedule $examSchedule)
    {
        $date = $request->query('date');
        $dateParam = is_string($date) && $date !== '' ? $date : null;
        $bundle = $this->proctoringGenerator->buildEnvelopeCovers(
            $examSchedule->schedule_data ?? [],
            $dateParam
        );

        $suffix = ($dateParam !== null && $dateParam !== 'all')
            ? ('-' . preg_replace('/[^a-zA-Z0-9_-]/', '', str_replace('/', '-', $dateParam)))
            : '-all';
        $binary = $this->wordExporter->exportEnvelopeCoversDocx($examSchedule, $bundle['pages'] ?? []);

        return $this->docxResponse($binary, 'envelope-covers-' . $examSchedule->id . $suffix . '.docx');
    }

    private function docxResponse(string $binary, string $filename)
    {
        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($binary),
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
