<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherUpload;
use App\Models\TeacherUploadWindow;
use App\Services\TeacherUploadWindowService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use ZipArchive;

class TeacherUploadController extends Controller
{
    public function __construct(private TeacherUploadWindowService $windows)
    {
    }

    public function index(Request $request)
    {
        $teacher = $this->currentTeacher();
        $educationYear = $this->currentEducationYear();
        $activeType = $request->input('type', TeacherUpload::TYPE_WEEKLY_PLAN);

        if (! in_array($activeType, TeacherUpload::TYPES, true)) {
            $activeType = TeacherUpload::TYPE_WEEKLY_PLAN;
        }

        $subjects = Subject::with('grades')
            ->where('teacher_id', $teacher->id)
            ->whereHas('grades')
            ->orderBy('subject_code')
            ->get()
            ->map(fn (Subject $subject) => [
                'id' => $subject->id,
                'name' => $subject->name,
                'subject_code' => $subject->subject_code,
                'grades' => $subject->grades->map(fn ($g) => [
                    'id' => $g->id,
                    'class_name' => $g->class_name,
                ]),
            ]);

        $query = TeacherUpload::with(['subject.grades', 'grade'])
            ->where('teacher_id', $teacher->id)
            ->where('education_year', $educationYear)
            ->where('type', $activeType)
            ->latest();

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('original_name', 'like', '%' . $search . '%');
            });
        }

        $uploads = $query->paginate(10)->withQueryString();

        $counts = TeacherUpload::where('teacher_id', $teacher->id)
            ->where('education_year', $educationYear)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $windowStatuses = [];
        foreach (TeacherUpload::TYPES as $type) {
            $windowStatuses[$type] = $this->windows->windowStatusPayload($type, $educationYear);
        }

        return Inertia::render('TeacherUploads/Index', [
            'teacher' => $teacher->load('user'),
            'educationYear' => $educationYear,
            'subjects' => $subjects,
            'uploads' => $uploads,
            'pagination' => $uploads->links()->toHtml(),
            'counts' => [
                TeacherUpload::TYPE_WEEKLY_PLAN => (int) ($counts[TeacherUpload::TYPE_WEEKLY_PLAN] ?? 0),
                TeacherUpload::TYPE_EXAM_PAPER => (int) ($counts[TeacherUpload::TYPE_EXAM_PAPER] ?? 0),
                TeacherUpload::TYPE_LECTURE_PROGRAM => (int) ($counts[TeacherUpload::TYPE_LECTURE_PROGRAM] ?? 0),
            ],
            'types' => $this->typeLabels(),
            'typeMeta' => $this->typeMeta(),
            'windowStatuses' => $windowStatuses,
            'filters' => [
                'type' => $activeType,
                'subject_id' => $request->input('subject_id', ''),
                'search' => $request->input('search', ''),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $teacher = $this->currentTeacher();
        $educationYear = $this->currentEducationYear();

        $validated = $request->validate([
            'subject_ids' => 'required|array|min:1',
            'subject_ids.*' => 'integer|exists:subjects,id',
            'type' => 'required|in:' . implode(',', TeacherUpload::TYPES),
            'title' => 'required|string|max:255',
            'file' => [
                'required',
                'file',
                'max:50480',
                function ($attribute, $value, $fail) {
                    $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'ppt', 'pptx', 'zip', 'rar', '7z'];
                    $extension = strtolower($value->getClientOriginalExtension());
                    if (!in_array($extension, $allowed)) {
                        $fail('تەنها PDF, DOC, DOCX, JPG, PNG, PPT, PPTX, ZIP, RAR, 7Z ڕێگەپێدراوە');
                    }
                },
            ],
        ], [
            'subject_ids.required' => 'بابەت داواکراوە',
            'subject_ids.array' => 'بابەتەکان نادروستن',
            'subject_ids.min' => 'لانی کەم بابەتێک هەڵبژێرە',
            'type.required' => 'جۆری بارکردن داواکراوە',
            'type.in' => 'جۆری بارکردن نادروستە',
            'title.required' => 'ناونیشان داواکراوە',
            'title.max' => 'ناونیشان نابێت لە ٢٥٥ پیت زیاتر بێت',
            'file.required' => 'فایل داواکراوە',
            'file.file' => 'فایلەکە بەکەڵک نایەت یان قەبارەی زۆر گەورەیە بۆ سێرڤەر',
            'file.extensions' => 'تەنها PDF, DOC, DOCX, JPG, PNG, PPT, PPTX, ZIP, RAR, 7Z ڕێگەپێدراوە',
            'file.max' => 'قەبارەی فایل نابێت لە ٥٠ مێگابایت زیاتر بێت',
        ]);

        $check = $this->windows->canUpload($validated['type'], $educationYear);
        if (! $check['allowed']) {
            return back()->with('errors', $check['message'] ?? 'کاتی بارکردن داخراوە');
        }

        $file = $request->file('file');
        $path = $file->store('teacher-uploads', 'local');

        $insertedCount = 0;

        foreach ($validated['subject_ids'] as $subjectId) {
            $subject = Subject::with('grades')->find($subjectId);
            
            if (!$subject || ((int) $subject->teacher_id !== (int) $teacher->id)) {
                continue;
            }

            if ($subject->grades->isEmpty()) {
                continue;
            }

            $classId = $subject->grades->first()->id;

            TeacherUpload::create([
                'education_year' => $educationYear,
                'class_id' => $classId,
                'teacher_id' => $teacher->id,
                'subject_id' => $subject->id,
                'department_id' => $subject->department_id,
                'type' => $validated['type'],
                'title' => $validated['title'],
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
            ]);

            $insertedCount++;
        }

        if ($insertedCount === 0) {
            return back()->with('errors', 'هیچ بابەتێکی گونجاو نەدۆزرایەوە');
        }

        return redirect()
            ->route('teacher.uploads.index', ['type' => $validated['type']])
            ->with('success', 'فایلەکە بە سەرکەوتوویی بارکرا');
    }

    public function download(TeacherUpload $upload)
    {
        $this->authorizeUploadAccess($upload);

        if (! Storage::disk('local')->exists($upload->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($upload->file_path, $upload->original_name);
    }

    public function destroy(TeacherUpload $upload)
    {
        $this->authorizeUploadAccess($upload);
        $type = $upload->type;

        $usageCount = TeacherUpload::withoutGlobalScopes()->where('file_path', $upload->file_path)->count();

        if ($usageCount <= 1 && $upload->file_path && Storage::disk('local')->exists($upload->file_path)) {
            Storage::disk('local')->delete($upload->file_path);
        }

        $upload->delete();

        return redirect()
            ->route('teacher.uploads.index', ['type' => $type])
            ->with('success', 'فایلەکە سڕایەوە');
    }

    public function adminIndex(Request $request)
    {
        $sessionKey = 'admin_teacher_uploads_filters';
        $saved = session($sessionKey, []);

        $filters = [
            'department_id' => $request->has('department_id')
                ? (string) $request->input('department_id', '')
                : (string) ($saved['department_id'] ?? ''),
            'education_year' => $request->has('education_year')
                ? (string) $request->input('education_year', '')
                : (string) ($saved['education_year'] ?? ''),
            'type' => $request->has('type')
                ? (string) $request->input('type', '')
                : (string) ($saved['type'] ?? ''),
            'teacher_id' => $request->has('teacher_id')
                ? (string) $request->input('teacher_id', '')
                : (string) ($saved['teacher_id'] ?? ''),
            'class_id' => $request->has('class_id')
                ? (string) $request->input('class_id', '')
                : (string) ($saved['class_id'] ?? ''),
            'subject_id' => $request->has('subject_id')
                ? (string) $request->input('subject_id', '')
                : (string) ($saved['subject_id'] ?? ''),
            'search' => $request->has('search')
                ? (string) $request->input('search', '')
                : (string) ($saved['search'] ?? ''),
            'start_date' => $request->has('start_date')
                ? (string) $request->input('start_date', '')
                : (string) ($saved['start_date'] ?? ''),
            'end_date' => $request->has('end_date')
                ? (string) $request->input('end_date', '')
                : (string) ($saved['end_date'] ?? ''),
        ];

        if (
            $filters['type'] !== ''
            && ! in_array($filters['type'], TeacherUpload::TYPES, true)
        ) {
            $filters['type'] = '';
        }

        session([$sessionKey => $filters]);

        $query = $this->buildAdminQuery($filters);

        $uploads = $query->paginate(20)->withQueryString();

        $educationYears = TeacherUpload::withoutGlobalScopes()
            ->select('education_year')
            ->distinct()
            ->orderBy('education_year', 'desc')
            ->pluck('education_year');

        if ($educationYears->isEmpty()) {
            $educationYears = collect([$this->currentEducationYear()]);
        }

        $countsQuery = TeacherUpload::withoutGlobalScopes();
        if (! empty($filters['department_id'])) {
            $countsQuery->where('department_id', $filters['department_id']);
        }

        $counts = (clone $countsQuery)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $allCounts = (clone $countsQuery)->count();

        $windowsQuery = TeacherUploadWindow::with('department')->latest('id');

        $windows = $windowsQuery->get()->map(function (TeacherUploadWindow $w) {
            $period = $w->currentPeriod() ?? $w->relevantPeriod();

            return [
                'id' => $w->id,
                'title' => $w->title,
                'type' => $w->type,
                'schedule_mode' => $w->schedule_mode,
                'education_year' => $w->education_year,
                'department_id' => $w->department_id,
                'department_name' => $w->department?->name,
                'start_weekday' => $w->start_weekday,
                'start_time' => $w->start_time ? substr((string) $w->start_time, 0, 5) : null,
                'end_weekday' => $w->end_weekday,
                'end_time' => $w->end_time ? substr((string) $w->end_time, 0, 5) : null,
                'starts_at' => optional($w->starts_at)->format('Y-m-d\TH:i'),
                'ends_at' => optional($w->ends_at)->format('Y-m-d\TH:i'),
                'is_active' => $w->is_active,
                'is_open_now' => $w->isOpenNow(),
                'status' => $w->statusKey(),
                'period' => $period ? [
                    'starts_at' => $period['starts_at']->format('Y-m-d H:i'),
                    'ends_at' => $period['ends_at']->format('Y-m-d H:i'),
                ] : null,
            ];
        });

        $tab = $request->has('tab')
            ? (string) $request->input('tab', 'files')
            : (string) session('admin_teacher_uploads_tab', 'files');

        if (! in_array($tab, ['files', 'windows'], true)) {
            $tab = 'files';
        }
        session(['admin_teacher_uploads_tab' => $tab]);

        $classes = Grade::withoutGlobalScopes()
            ->orderBy('class_numeric')
            ->get(['id', 'class_name', 'department_id']);

        $subjects = Subject::withoutGlobalScopes()
            ->with('grades')
            ->orderBy('subject_code')
            ->get(['id', 'name', 'subject_code', 'department_id'])
            ->map(fn (Subject $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'subject_code' => $s->subject_code,
                'department_id' => $s->department_id,
                'grade_ids' => $s->grades->pluck('id')->values(),
            ]);

        $departments = Department::where('is_active', true)->orderBy('id')->get(['id', 'name']);

        return Inertia::render('TeacherUploads/Admin/Index', [
            'uploads' => $uploads,
            'pagination' => $uploads->links()->toHtml(),
            'filters' => $filters,
            'departments' => $departments,
            'educationYears' => $educationYears,
            'types' => $this->typeLabels(),
            'typeMeta' => $this->typeMeta(),
            'counts' => [
                TeacherUpload::TYPE_WEEKLY_PLAN => (int) ($counts[TeacherUpload::TYPE_WEEKLY_PLAN] ?? 0),
                TeacherUpload::TYPE_EXAM_PAPER => (int) ($counts[TeacherUpload::TYPE_EXAM_PAPER] ?? 0),
                TeacherUpload::TYPE_LECTURE_PROGRAM => (int) ($counts[TeacherUpload::TYPE_LECTURE_PROGRAM] ?? 0),
                'all' => (int) $allCounts,
            ],
            'teachers' => Teacher::with('user')->orderBy('id')->get()->map(fn (Teacher $t) => [
                'id' => $t->id,
                'name' => $t->user?->name,
            ]),
            'classes' => $classes,
            'subjects' => $subjects,
            'currentEducationYear' => $this->currentEducationYear(),
            'windows' => $windows,
            'weekdays' => TeacherUploadWindow::weekdayLabels(),
            'tab' => $tab,
            'serverNow' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function adminDownloadZip(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if (empty($startDate) && empty($endDate)) {
            $saved = session('admin_teacher_uploads_filters', []);
            $startDate = $saved['start_date'] ?? null;
            $endDate = $saved['end_date'] ?? null;
        }

        if (empty($startDate) || empty($endDate)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'تکایە سەرەتا مەودای بەروار دیاری بکە'], 422);
            }
            return back()->with('errors', 'تکایە سەرەتا مەودای بەروار دیاری بکە');
        }

        $filters = [
            'department_id' => $request->has('department_id')
                ? (string) $request->input('department_id', '')
                : (string) ($saved['department_id'] ?? ''),
            'education_year' => (string) $request->input('education_year', $saved['education_year'] ?? ''),
            'type' => (string) $request->input('type', $saved['type'] ?? ''),
            'teacher_id' => (string) $request->input('teacher_id', $saved['teacher_id'] ?? ''),
            'class_id' => (string) $request->input('class_id', $saved['class_id'] ?? ''),
            'subject_id' => (string) $request->input('subject_id', $saved['subject_id'] ?? ''),
            'search' => (string) $request->input('search', $saved['search'] ?? ''),
            'start_date' => (string) $startDate,
            'end_date' => (string) $endDate,
        ];

        if ($filters['type'] !== '' && ! in_array($filters['type'], TeacherUpload::TYPES, true)) {
            $filters['type'] = '';
        }

        $uploads = $this->buildAdminQuery($filters)
            ->with([
                'teacher.user',
                'subject' => fn ($q) => $q->withoutGlobalScopes(),
                'grade' => fn ($q) => $q->withoutGlobalScopes(),
                'department',
            ])
            ->get();

        if ($uploads->isEmpty()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'هیچ فایلێک لەم مەودایەدا نەدۆزرایەوە'], 404);
            }
            return back()->with('errors', 'هیچ فایلێک لەم مەودایەدا نەدۆزرایەوە');
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'tu_zip_');
        $zip = new ZipArchive();
        $openResult = $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($openResult !== true) {
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'نەتوانرا فایلی ZIP دروست بکرێت'], 500);
            }
            return back()->with('errors', 'نەتوانرا فایلی ZIP دروست بکرێت');
        }

        $addedCount = 0;
        $usedEntryNames = [];
        $fileGroups = [];
        $fileHashCache = [];

        // Group shared/identical files per teacher so each physical file is added once to the ZIP
        foreach ($uploads as $upload) {
            if (! $upload->file_path || ! Storage::disk('local')->exists($upload->file_path)) {
                continue;
            }

            if (! array_key_exists($upload->file_path, $fileHashCache)) {
                $realPath = Storage::disk('local')->path($upload->file_path);
                $fileHashCache[$upload->file_path] = @sha1_file($realPath) ?: $upload->file_path;
            }

            $groupKey = ($upload->teacher_id ?? '0') . '|' . $fileHashCache[$upload->file_path];
            $fileGroups[$groupKey][] = $upload;
        }

        foreach ($fileGroups as $group) {
            $primaryUpload = $group[0];
            $groupCollection = collect($group);

            $teacherName = trim((string) ($primaryUpload->teacher?->user?->name ?? ''));
            if ($teacherName === '') {
                $teacherFolder = 'Teacher_' . ($primaryUpload->teacher_id ?? 'Unknown');
            } else {
                $cleanFolder = preg_replace('~[\\\\/:\*\?"<>|\r\n\t]+~u', '_', $teacherName);
                $cleanFolder = trim($cleanFolder, ". \t\n\r\0\x0B");
                $teacherFolder = $cleanFolder ?: ('Teacher_' . ($primaryUpload->teacher_id ?? 'Unknown'));
            }

            $originalName = trim((string) $primaryUpload->original_name);
            if ($originalName === '') {
                $originalName = basename($primaryUpload->file_path);
            }

            $info = pathinfo($originalName);
            $base = $info['filename'] ?? 'file';
            $ext = isset($info['extension']) && $info['extension'] !== '' ? '.' . $info['extension'] : '';

            $gradeNames = $groupCollection
                ->map(fn ($u) => trim((string) ($u->grade?->class_name ?? '')))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $subjectNames = $groupCollection
                ->map(fn ($u) => trim((string) ($u->subject?->name ?? '')))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $prefixParts = array_filter([
                implode('، ', $gradeNames),
                implode('، ', $subjectNames),
            ]);
            if (! empty($prefixParts)) {
                $prefix = implode(' - ', $prefixParts) . ' - ';
            } else {
                $prefix = '';
            }

            $cleanBase = preg_replace('~[\\\\/:\*\?"<>|\r\n\t]+~u', '_', $prefix . $base);
            $cleanBase = trim($cleanBase, ". \t\n\r\0\x0B");
            if (mb_strlen($cleanBase) > 180) {
                $cleanBase = rtrim(mb_substr($cleanBase, 0, 180), " .-_،");
            }

            $cleanFileName = $cleanBase . $ext;
            if ($cleanFileName === '' || $cleanFileName === $ext) {
                $cleanFileName = 'file_' . $primaryUpload->id . $ext;
            }

            // Avoid name collision inside the same teacher's folder
            if (isset($usedEntryNames[$teacherFolder][$cleanFileName])) {
                $cleanFileName = ($cleanBase !== '' ? $cleanBase : 'file') . '_' . $primaryUpload->id . $ext;
            }
            $usedEntryNames[$teacherFolder][$cleanFileName] = true;

            $zipEntryPath = $teacherFolder . '/' . $cleanFileName;
            $realPath = Storage::disk('local')->path($primaryUpload->file_path);

            $zip->addFile($realPath, $zipEntryPath);
            $addedCount++;
        }

        $zip->close();

        if ($addedCount === 0) {
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'فایلەکان لەسەر سێرڤەر بەردەست نین'], 404);
            }
            return back()->with('errors', 'فایلەکان لەسەر سێرڤەر بەردەست نین');
        }

        $start = min($startDate, $endDate);
        $end = max($startDate, $endDate);
        $zipFileName = 'teacher_uploads_' . $start . '_to_' . $end . '.zip';

        return response()->download($tempFile, $zipFileName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    private function buildAdminQuery(array $filters)
    {
        $activeType = $filters['type'] ?? '';

        $query = TeacherUpload::withoutGlobalScopes()
            ->with([
                'teacher.user',
                'subject' => fn ($q) => $q->withoutGlobalScopes(),
                'grade' => fn ($q) => $q->withoutGlobalScopes(),
                'department',
            ])
            ->latest();

        if (! empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['education_year'])) {
            $query->where('education_year', $filters['education_year']);
        }

        if ($activeType !== '') {
            $query->where('type', $activeType);
        }

        if (! empty($filters['teacher_id'])) {
            $query->where('teacher_id', $filters['teacher_id']);
        }

        if (! empty($filters['class_id'])) {
            $classId = $filters['class_id'];
            $query->where(function ($q) use ($classId) {
                $q->where('class_id', $classId)
                    ->orWhereHas('subject', fn ($sq) => $sq->withoutGlobalScopes()->whereHas('grades', fn ($gq) => $gq->withoutGlobalScopes()->where('grades.id', $classId)));
            });
        }

        if (! empty($filters['subject_id'])) {
            $query->where('subject_id', $filters['subject_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('original_name', 'like', '%' . $search . '%');
            });
        }

        $startDate = $filters['start_date'] ?? '';
        $endDate = $filters['end_date'] ?? '';

        if ($startDate !== '' && $endDate !== '') {
            $start = min($startDate, $endDate);
            $end = max($startDate, $endDate);
            $query->whereDate('created_at', '>=', $start)
                ->whereDate('created_at', '<=', $end);
        } elseif ($startDate !== '') {
            $query->whereDate('created_at', '>=', $startDate);
        } elseif ($endDate !== '') {
            $query->whereDate('created_at', '<=', $endDate);
        }

        return $query;
    }

    public function adminDownload($upload)
    {
        $upload = TeacherUpload::withoutGlobalScopes()->find($upload);

        if (! $upload || ! $upload->file_path || ! Storage::disk('local')->exists($upload->file_path)) {
            return back()->with('error', 'فایلەکە لەسەر سێرڤەر بەردەست نییە');
        }

        return Storage::disk('local')->download($upload->file_path, $upload->original_name);
    }

    public function adminDestroy($upload)
    {
        $upload = TeacherUpload::withoutGlobalScopes()->findOrFail($upload);
        $filePath = $upload->file_path;
        $upload->delete();

        if ($filePath) {
            $remaining = TeacherUpload::withoutGlobalScopes()->where('file_path', $filePath)->count();
            if ($remaining === 0 && Storage::disk('local')->exists($filePath)) {
                Storage::disk('local')->delete($filePath);
            }
        }

        return back()->with('success', 'فایلەکە سڕایەوە');
    }

    private function currentTeacher(): Teacher
    {
        $teacher = optional(Auth::user())->teacher;

        if (! $teacher) {
            abort(403);
        }

        return $teacher;
    }

    private function currentEducationYear(): string
    {
        $today = Carbon::today();

        if ($today->month >= 8) {
            $startYear = $today->year;
            $endYear = $today->year + 1;
        } else {
            $startYear = $today->year - 1;
            $endYear = $today->year;
        }

        return $startYear . '-' . $endYear;
    }

    private function typeLabels(): array
    {
        return [
            TeacherUpload::TYPE_WEEKLY_PLAN => 'پلانی هەفتانە',
            TeacherUpload::TYPE_EXAM_PAPER => 'پرسیاری تاقیکردنەوە',
            TeacherUpload::TYPE_LECTURE_PROGRAM => 'بەرنامەی وانە',
        ];
    }

    private function typeMeta(): array
    {
        return [
            TeacherUpload::TYPE_WEEKLY_PLAN => [
                'label' => 'پلانی هەفتانە',
                'icon' => '📅',
                'hint' => 'هەر هەفتەیەک پلانێکی نوێ باربکە — هەموو پلانەکان لێرە دەمێننەوە',
                'titlePlaceholder' => 'نموونە: پلانی هەفتەی ١ — یەکەمی وانە',
                'accent' => 'emerald',
            ],
            TeacherUpload::TYPE_EXAM_PAPER => [
                'label' => 'پرسیاری تاقیکردنەوە',
                'icon' => '📝',
                'hint' => 'پرسیاری تاقیکردنەوە بۆ هەر بابەت/قۆناغ باربکە',
                'titlePlaceholder' => 'نموونە: پرسیاری کۆتایی ساڵ / ناوەڕاست',
                'accent' => 'blue',
            ],
            TeacherUpload::TYPE_LECTURE_PROGRAM => [
                'label' => 'بەرنامەی وانە',
                'icon' => '📖',
                'hint' => 'بەرنامەی وانەکانت باربکە و هەموو فایلەکان ببینە',
                'titlePlaceholder' => 'نموونە: بەرنامەی وانەی وەرزی یەکەم',
                'accent' => 'violet',
            ],
        ];
    }

    private function authorizeUploadAccess(TeacherUpload $upload): void
    {
        $user = Auth::user();

        if ($user->hasRole('Teacher')) {
            $teacher = $user->teacher;
            if (! $teacher || (int) $upload->teacher_id !== (int) $teacher->id) {
                abort(403);
            }

            return;
        }

        if ($user->hasAnyRole(['Admin', 'SuperAdmin'])) {
            return;
        }

        abort(403);
    }
}
