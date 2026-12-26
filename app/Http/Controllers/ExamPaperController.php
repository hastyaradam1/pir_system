<?php

namespace App\Http\Controllers;

use App\Models\ExamPaper;
use App\Models\Subject;
use App\Services\ExamPaperWordExportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ExamPaperController extends Controller
{
    public function __construct(private readonly ExamPaperWordExportService $wordExportService)
    {
    }

    private function resolveTeacherAndVerifySubject(Subject $subject)
    {
        if (! (bool) (\App\Models\Setting::first()?->allow_teacher_exam_papers ?? true)) {
            $inertiaResponse = Inertia::render('Errors/AccessDenied', [
                'status' => 403,
                'message' => 'دروستکردن و دەستکاریکردنی پرسیارەکانی تاقیکردنەوە لە لایەن بەڕێوەبەرەوە داخراوە.',
                'subjectName' => $subject->name,
            ])->toResponse(request())->setStatusCode(403);

            abort($inertiaResponse);
        }

        $user = Auth::user();
        $teacher = $user?->teacher;

        if (! $teacher || (int) $subject->teacher_id !== (int) $teacher->id) {
            abort(403, 'تۆ مۆڵەتی دەستکاریکردنی ئەم بابەتەت نییە.');
        }

        return $teacher;
    }

    private function verifyPaperBelongsToSubject(Subject $subject, ExamPaper $examPaper): void
    {
        if ((int) $examPaper->subject_id !== (int) $subject->id) {
            abort(404);
        }
    }

    private function currentAcademicYear(): string
    {
        $now = Carbon::now();
        $start = $now->month >= 8 ? $now->year : $now->year - 1;
        return $start . ' – ' . ($start + 1);
    }

    public function index(Subject $subject): Response
    {
        $teacher = $this->resolveTeacherAndVerifySubject($subject);
        $subject->load(['grades', 'department']);

        $papers = ExamPaper::where('subject_id', $subject->id)
            ->where('teacher_id', $teacher->id)
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (ExamPaper $paper) {
                return [
                    'id' => $paper->id,
                    'exam_type' => $paper->exam_type,
                    'language' => $paper->language,
                    'title' => $paper->title,
                    'stage_label' => $paper->stage_label,
                    'subject_label' => $paper->subject_label,
                    'exam_time' => $paper->exam_time,
                    'exam_date' => $paper->exam_date?->format('Y-m-d'),
                    'academic_year' => $paper->academic_year,
                    'total_marks' => (float) $paper->total_marks,
                    'computed_marks' => $paper->computedMarks(),
                    'questions_count' => is_array($paper->questions) ? count($paper->questions) : 0,
                    'status' => $paper->status,
                    'updated_at' => $paper->updated_at?->format('Y-m-d H:i'),
                ];
            });

        $availablePapers = ExamPaper::where('teacher_id', $teacher->id)
            ->where('subject_id', '!=', $subject->id)
            ->with(['subject' => fn ($q) => $q->withoutGlobalScopes()->with('grades')])
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (ExamPaper $paper) use ($subject) {
                $isCompatible = $paper->exam_type !== 'practical' || (bool) $subject->practically;

                return [
                    'id' => $paper->id,
                    'subject_id' => $paper->subject_id,
                    'subject_name' => $paper->subject?->name ?? ($paper->subject_label ?? '—'),
                    'grades' => $paper->subject?->grades?->pluck('class_name')->values()->all() ?? [],
                    'exam_type' => $paper->exam_type,
                    'language' => $paper->language,
                    'title' => $paper->title,
                    'stage_label' => $paper->stage_label,
                    'total_marks' => (float) $paper->total_marks,
                    'questions_count' => is_array($paper->questions) ? count($paper->questions) : 0,
                    'status' => $paper->status,
                    'updated_at' => $paper->updated_at?->format('Y-m-d'),
                    'is_compatible' => $isCompatible,
                ];
            })
            ->values();

        return Inertia::render('ExamPaper/Index', [
            'subject' => [
                'id' => $subject->id,
                'name' => $subject->name,
                'subject_code' => $subject->subject_code,
                'practically' => (bool) $subject->practically,
                'department_name' => $subject->department?->name,
                'grades' => $subject->grades->map(fn ($g) => [
                    'id' => $g->id,
                    'class_name' => $g->class_name,
                ])->values(),
            ],
            'papers' => $papers,
            'availablePapers' => $availablePapers,
            'teacher_name' => $teacher->user?->name ?? '',
        ]);
    }

    public function create(Request $request, Subject $subject): Response
    {
        $teacher = $this->resolveTeacherAndVerifySubject($subject);
        $subject->load(['grades', 'department']);

        $requestedType = $request->query('type', 'theory');
        $examType = ($requestedType === 'practical' && (bool) $subject->practically) ? 'practical' : 'theory';

        $firstGrade = $subject->grades->first();
        $stageLabel = $firstGrade ? $firstGrade->class_name : '';
        if ($subject->department?->name && $stageLabel !== '' && ! str_contains(mb_strtolower($stageLabel), mb_strtolower($subject->department->name))) {
            $stageLabel = $stageLabel . ' - ' . $subject->department->name;
        }

        $defaultPaper = [
            'id' => null,
            'grade_id' => $firstGrade?->id,
            'exam_type' => $examType,
            'language' => 'en',
            'institute_name' => 'Private Institute of Ranya',
            'title' => 'First Course Exam',
            'stage_label' => $stageLabel,
            'subject_label' => $subject->name,
            'exam_time' => $examType === 'practical' ? '1 Hour' : '1 Hour',
            'exam_date' => Carbon::today()->format('Y-m-d'),
            'academic_year' => $this->currentAcademicYear(),
            'total_marks' => $examType === 'practical' ? 40 : 60,
            'show_student_info' => true,
            'note' => '',
            'questions' => [],
            'good_luck_text' => '::Good Luck::',
            'examiner_label' => 'Examiner',
            'examiner_name' => $teacher->user?->name ?? '',
            'member_label' => 'Member',
            'member_name' => '',
            'font_size' => 14,
            'status' => 'draft',
        ];

        return Inertia::render('ExamPaper/Editor', [
            'subject' => [
                'id' => $subject->id,
                'name' => $subject->name,
                'practically' => (bool) $subject->practically,
                'department_name' => $subject->department?->name,
                'grades' => $subject->grades->map(fn ($g) => [
                    'id' => $g->id,
                    'class_name' => $g->class_name,
                ])->values(),
            ],
            'paper' => $defaultPaper,
            'isEdit' => false,
            'logoUrl' => asset('images/logo/images.png'),
        ]);
    }

    public function store(Request $request, Subject $subject): RedirectResponse
    {
        $teacher = $this->resolveTeacherAndVerifySubject($subject);
        $validated = $this->validatePaper($request, $subject);

        $paper = ExamPaper::create([
            ...$validated,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'department_id' => $subject->department_id,
        ]);

        return redirect()
            ->route('teacher.subject.exam-papers.edit', ['subject' => $subject->id, 'examPaper' => $paper->id])
            ->with('success', 'پرسیارەکانی تاقیکردنەوە بە سەرکەوتوویی پاشەکەوت کران.');
    }

    public function edit(Subject $subject, ExamPaper $examPaper): Response
    {
        $this->resolveTeacherAndVerifySubject($subject);
        $this->verifyPaperBelongsToSubject($subject, $examPaper);
        $subject->load(['grades', 'department']);

        return Inertia::render('ExamPaper/Editor', [
            'subject' => [
                'id' => $subject->id,
                'name' => $subject->name,
                'practically' => (bool) $subject->practically,
                'department_name' => $subject->department?->name,
                'grades' => $subject->grades->map(fn ($g) => [
                    'id' => $g->id,
                    'class_name' => $g->class_name,
                ])->values(),
            ],
            'paper' => [
                'id' => $examPaper->id,
                'grade_id' => $examPaper->grade_id,
                'exam_type' => $examPaper->exam_type,
                'language' => $examPaper->language,
                'institute_name' => $examPaper->institute_name,
                'title' => $examPaper->title,
                'stage_label' => $examPaper->stage_label ?? '',
                'subject_label' => $examPaper->subject_label ?? '',
                'exam_time' => $examPaper->exam_time ?? '1 Hour',
                'exam_date' => $examPaper->exam_date?->format('Y-m-d') ?? '',
                'academic_year' => $examPaper->academic_year ?? $this->currentAcademicYear(),
                'total_marks' => (float) $examPaper->total_marks,
                'show_student_info' => (bool) $examPaper->show_student_info,
                'note' => $examPaper->note ?? '',
                'questions' => is_array($examPaper->questions) ? $examPaper->questions : [],
                'good_luck_text' => $examPaper->good_luck_text ?? '::Good Luck::',
                'examiner_label' => $examPaper->examiner_label ?? 'Examiner',
                'examiner_name' => $examPaper->examiner_name ?? '',
                'member_label' => $examPaper->member_label ?? 'Member',
                'member_name' => $examPaper->member_name ?? '',
                'font_size' => (int) ($examPaper->font_size ?: 14),
                'status' => $examPaper->status ?? 'draft',
            ],
            'isEdit' => true,
            'logoUrl' => asset('images/logo/images.png'),
        ]);
    }

    public function update(Request $request, Subject $subject, ExamPaper $examPaper): RedirectResponse
    {
        $this->resolveTeacherAndVerifySubject($subject);
        $this->verifyPaperBelongsToSubject($subject, $examPaper);

        $validated = $this->validatePaper($request, $subject);
        $examPaper->update($validated);

        return redirect()
            ->route('teacher.subject.exam-papers.edit', ['subject' => $subject->id, 'examPaper' => $examPaper->id])
            ->with('success', 'گۆڕانکارییەکان بە سەرکەوتوویی پاشەکەوت کران.');
    }

    public function copyFromSubject(Request $request, Subject $subject): RedirectResponse
    {
        $teacher = $this->resolveTeacherAndVerifySubject($subject);
        $subject->load(['grades', 'department']);

        $validated = $request->validate([
            'source_exam_paper_id' => ['required', 'integer', 'exists:exam_papers,id'],
        ]);

        $sourcePaper = ExamPaper::where('id', $validated['source_exam_paper_id'])
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        if ($sourcePaper->exam_type === 'practical' && ! (bool) $subject->practically) {
            return back()->with('errors', 'ئەم وانەیە پڕاکتیکی نییە بۆیە ئەسیلەی پڕاکتیکی بۆ کۆپی ناکرێت.');
        }

        $firstGrade = $subject->grades->first();
        $stageLabel = $firstGrade ? $firstGrade->class_name : '';
        if ($subject->department?->name && $stageLabel !== '' && ! str_contains(mb_strtolower($stageLabel), mb_strtolower($subject->department->name))) {
            $stageLabel = $stageLabel . ' - ' . $subject->department->name;
        }

        $copy = $sourcePaper->replicate();
        $copy->subject_id = $subject->id;
        $copy->teacher_id = $teacher->id;
        $copy->department_id = $subject->department_id;
        $copy->grade_id = $firstGrade?->id;
        $copy->stage_label = $stageLabel ?: ($sourcePaper->stage_label ?? '');
        $copy->subject_label = $subject->name;
        $copy->examiner_name = $sourcePaper->examiner_name ?: ($teacher->user?->name ?? '');
        $copy->title = $sourcePaper->title . ' (' . $subject->name . ')';
        $copy->status = 'draft';
        $copy->save();

        return redirect()
            ->route('teacher.subject.exam-papers.edit', ['subject' => $subject->id, 'examPaper' => $copy->id])
            ->with('success', 'ئەسیلەکە بە سەرکەوتوویی بۆ ئەم وانەیە کۆپی کرا.');
    }

    public function duplicate(Subject $subject, ExamPaper $examPaper): RedirectResponse
    {
        $this->resolveTeacherAndVerifySubject($subject);
        $this->verifyPaperBelongsToSubject($subject, $examPaper);

        $copy = $examPaper->replicate();
        $copy->title = $examPaper->title . ' (Copy)';
        $copy->status = 'draft';
        $copy->save();

        return redirect()
            ->route('teacher.subject.exam-papers.edit', ['subject' => $subject->id, 'examPaper' => $copy->id])
            ->with('success', 'کۆپییەکی نوێ لە ئەسیلەکە دروست کرا.');
    }

    public function destroy(Subject $subject, ExamPaper $examPaper): RedirectResponse
    {
        $this->resolveTeacherAndVerifySubject($subject);
        $this->verifyPaperBelongsToSubject($subject, $examPaper);

        $examPaper->delete();

        return redirect()
            ->route('teacher.subject.exam-papers.index', ['subject' => $subject->id])
            ->with('success', 'ئەسیلەکە بە سەرکەوتوویی سڕایەوە.');
    }

    public function uploadImage(Request $request, Subject $subject): JsonResponse
    {
        $this->resolveTeacherAndVerifySubject($subject);

        $request->validate([
            'image' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:8192'],
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $storageDir = 'exam_papers/subject_' . $subject->id;
        $filename = uniqid('img_', true) . '.' . $ext;
        $storedPath = $file->storeAs($storageDir, $filename, 'local');

        return response()->json([
            'url' => route('exam-papers.media.show', [
                'subject' => $subject->id,
                'filename' => $filename,
            ]),
            'path' => $storedPath,
        ]);
    }

    public function showImage(int $subject, string $filename)
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        if (! $user->hasAnyRole(['SuperAdmin', 'Admin'])) {
            if (! $user->hasRole('Teacher')) {
                abort(403);
            }

            $teacher = $user->teacher;
            $subjectModel = Subject::withoutGlobalScopes()->find($subject);

            if (! $teacher || ! $subjectModel || (int) $subjectModel->teacher_id !== (int) $teacher->id) {
                abort(403);
            }
        }

        $safeFilename = basename($filename);
        $ext = strtolower(pathinfo($safeFilename, PATHINFO_EXTENSION));
        if (
            $safeFilename === ''
            || $safeFilename !== $filename
            || str_contains($safeFilename, '..')
            || ! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)
        ) {
            abort(404);
        }

        $relativePath = 'exam_papers/subject_' . $subject . '/' . $safeFilename;
        $headers = [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (Storage::disk('local')->exists($relativePath)) {
            return response()->file(Storage::disk('local')->path($relativePath), $headers);
        }

        if (Storage::disk('public')->exists($relativePath)) {
            return response()->file(Storage::disk('public')->path($relativePath), $headers);
        }

        $legacyPublicPath = public_path('uploads/' . $relativePath);
        if (is_file($legacyPublicPath)) {
            return response()->file($legacyPublicPath, $headers);
        }

        abort(404);
    }

    public function print(Subject $subject, ExamPaper $examPaper)
    {
        $this->resolveTeacherAndVerifySubject($subject);
        $this->verifyPaperBelongsToSubject($subject, $examPaper);

        return view('print.exam_paper_print', [
            'paper' => $examPaper,
            'subject' => $subject,
            'logoUrl' => asset('images/logo/images.png'),
        ]);
    }

    public function exportWord(Subject $subject, ExamPaper $examPaper)
    {
        $this->resolveTeacherAndVerifySubject($subject);
        $this->verifyPaperBelongsToSubject($subject, $examPaper);

        $binary = $this->wordExportService->exportDocx($examPaper);

        $safeSubject = Str::slug($examPaper->subject_label ?: $subject->name, '_');
        $safeType = $examPaper->exam_type === 'practical' ? 'practical' : 'theory';
        $fileName = ($safeSubject ?: 'exam_paper') . '_' . $safeType . '_' . $examPaper->id . '.docx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function validatePaper(Request $request, Subject $subject): array
    {
        $allowedTypes = (bool) $subject->practically ? ['theory', 'practical'] : ['theory'];

        return $request->validate([
            'grade_id' => ['nullable', 'integer'],
            'exam_type' => ['required', 'in:' . implode(',', $allowedTypes)],
            'language' => ['required', 'in:en,ku,ar'],
            'institute_name' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'stage_label' => ['nullable', 'string', 'max:255'],
            'subject_label' => ['nullable', 'string', 'max:255'],
            'exam_time' => ['nullable', 'string', 'max:100'],
            'exam_date' => ['nullable', 'date'],
            'academic_year' => ['nullable', 'string', 'max:50'],
            'total_marks' => ['required', 'numeric', 'min:0', 'max:500'],
            'show_student_info' => ['boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
            'questions' => ['nullable', 'array'],
            'good_luck_text' => ['nullable', 'string', 'max:150'],
            'examiner_label' => ['nullable', 'string', 'max:100'],
            'examiner_name' => ['nullable', 'string', 'max:255'],
            'member_label' => ['nullable', 'string', 'max:100'],
            'member_name' => ['nullable', 'string', 'max:255'],
            'font_size' => ['required', 'integer', 'min:9', 'max:20'],
            'status' => ['required', 'in:draft,final'],
        ]);
    }
}
