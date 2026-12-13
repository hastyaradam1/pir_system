<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherUpload;
use App\Models\TeacherUploadWindow;
use App\Services\TeacherUploadWindowService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TeacherUploadWindowController extends Controller
{
    public function __construct(private TeacherUploadWindowService $windows)
    {
    }

    public function index()
    {
        return redirect()->route('admin.teacher-uploads.index', ['tab' => 'windows']);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        TeacherUploadWindow::create($data);

        return redirect()
            ->route('admin.teacher-uploads.index', ['tab' => 'windows'])
            ->with('success', 'کاتی بارکردن زیادکرا');
    }

    public function update(Request $request, TeacherUploadWindow $window)
    {
        $data = $this->validated($request);
        $window->update($data);

        return redirect()
            ->route('admin.teacher-uploads.index', ['tab' => 'windows'])
            ->with('success', 'کاتی بارکردن نوێکرایەوە');
    }

    public function destroy(TeacherUploadWindow $window)
    {
        $window->delete();

        return redirect()
            ->route('admin.teacher-uploads.index', ['tab' => 'windows'])
            ->with('success', 'کاتی بارکردن سڕایەوە');
    }

    public function toggle(TeacherUploadWindow $window)
    {
        $window->update(['is_active' => ! $window->is_active]);

        return back()->with('success', $window->is_active ? 'چالاککرا' : 'ناچالاککرا');
    }

    public function missing(Request $request)
    {
        $type = $request->input('type', TeacherUpload::TYPE_WEEKLY_PLAN);
        if (! in_array($type, TeacherUpload::TYPES, true)) {
            $type = TeacherUpload::TYPE_WEEKLY_PLAN;
        }

        $week = $request->input('week', 'current');
        // Allow 'current', 'previous', or a date string 'Y-m-d'
        if (! in_array($week, ['current', 'previous'], true) && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) {
            $week = 'current';
        }

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }
        if ($year < 2000 || $year > 2100) {
            $year = (int) now()->year;
        }

        $departmentId = $request->filled('department_id') ? (int) $request->input('department_id') : null;
        $search = trim((string) $request->input('search', ''));
        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        $subjectId = $request->filled('subject_id') ? (int) $request->input('subject_id') : null;

        $windowId = $request->input('window_id');

        $activeWindows = TeacherUploadWindow::withoutGlobalScopes()
            ->with('department')
            ->where('type', $type)
            ->where('is_active', true)
            ->get();

        $isMixedMode = (! $departmentId && ! $windowId && $activeWindows->count() > 1);
        $window = null;
        $selectedWindowPayload = null;

        $missing = collect();
        $period = null;
        $stats = [
            'teachers_missing' => 0,
            'subjects_missing' => 0,
            'teachers_total' => 0,
            'teachers_done' => 0,
        ];

        $isCurrentMonth = ($year === (int) now()->year && $month === (int) now()->month);

        if ($isMixedMode) {
            $primaryWindow = $activeWindows->first(fn ($w) => $w->schedule_mode === 'weekly') ?? $activeWindows->first();
            $availablePeriods = $this->getAvailablePeriodsForMonth($primaryWindow, $year, $month);

            if (! $isCurrentMonth && $week === 'current' && ! empty($availablePeriods)) {
                $week = $availablePeriods[0]['starts_at'];
            }

            $teachersMap = [];
            $primaryPeriod = null;

            foreach ($activeWindows as $w) {
                $p = $this->windows->periodForReport($w, $week);
                if ($p && ! $primaryPeriod) {
                    $primaryPeriod = $p;
                }

                $wMissing = $this->windows->missingTeachers($w, null, $week, $classId, $subjectId, $w->department_id);

                foreach ($wMissing as $row) {
                    $tid = $row['id'];
                    if (! isset($teachersMap[$tid])) {
                        $teachersMap[$tid] = [
                            'id' => $row['id'],
                            'name' => $row['name'],
                            'email' => $row['email'],
                            'has_any_upload' => false,
                            'subjects_map' => [],
                            'type' => $type,
                            'window_title' => 'تێکەڵەی هەموو بەشەکان',
                        ];
                    }

                    if (! empty($row['has_any_upload'])) {
                        $teachersMap[$tid]['has_any_upload'] = true;
                    }

                    foreach ($row['subjects'] as $s) {
                        $teachersMap[$tid]['subjects_map'][$s['id']] = $s;
                    }
                }
            }

            $missing = collect($teachersMap)->map(function ($t) {
                $subjects = collect($t['subjects_map'])->values();
                $missingSubjects = $subjects->where('uploaded', false)->values();
                $doneSubjects = $subjects->where('uploaded', true)->values();

                return [
                    'id' => $t['id'],
                    'name' => $t['name'],
                    'email' => $t['email'],
                    'subjects_count' => $subjects->count(),
                    'missing_count' => $missingSubjects->count(),
                    'done_count' => $doneSubjects->count(),
                    'has_any_upload' => $t['has_any_upload'],
                    'subjects' => $subjects,
                    'missing_subjects' => $missingSubjects,
                    'done_subjects' => $doneSubjects,
                    'type' => $t['type'],
                    'window_title' => $t['window_title'],
                ];
            })->filter(fn ($t) => $t['missing_count'] > 0)->sortByDesc('missing_count')->values();

            if ($primaryPeriod) {
                $period = [
                    'starts_at' => $primaryPeriod['starts_at']->copy()->startOfDay(),
                    'ends_at' => $primaryPeriod['ends_at']->copy()->endOfDay(),
                ];
            }

            $selectedWindowPayload = [
                'id' => null,
                'title' => 'تێکەڵەی هەموو بەشەکان',
                'type' => $type,
                'department_id' => null,
                'schedule_mode' => 'weekly',
                'is_active' => true,
                'is_open_now' => $activeWindows->contains(fn ($w) => $w->isOpenNow()),
                'status' => $activeWindows->contains(fn ($w) => $w->isOpenNow()) ? 'open' : 'closed',
                'schedule_label' => 'هەموو بەشەکان (تێکەڵە)',
            ];

            $teachersTotalQuery = Teacher::whereHas('subjects', function ($q) use ($classId, $subjectId) {
                $q->withoutGlobalScopes();
                if ($classId) {
                    $q->whereHas('grades', fn ($gq) => $gq->withoutGlobalScopes()->where('grades.id', $classId));
                }
                if ($subjectId) {
                    $q->where('subjects.id', $subjectId);
                }
            })->whereHas('user', function ($q) {
                $q->withTrashed()
                    ->whereRaw('LOWER(TRIM(name)) NOT IN (?, ?)', ['teacher', 'pcir'])
                    ->whereRaw('LOWER(email) NOT IN (?, ?)', ['teacher@pcir.info', 'pcir@pcir.info']);
            });

            $teachersTotal = $teachersTotalQuery->count();
            $stats = [
                'teachers_total' => $teachersTotal,
                'teachers_missing' => $missing->count(),
                'teachers_done' => max(0, $teachersTotal - $missing->count()),
                'subjects_missing' => $missing->sum('missing_count'),
            ];
        } else {
            $windowQuery = TeacherUploadWindow::withoutGlobalScopes()->where('type', $type);
            if ($departmentId) {
                $windowQuery->where(function ($wq) use ($departmentId) {
                    $wq->where('department_id', $departmentId)->orWhereNull('department_id');
                });
            }
            $window = $windowId
                ? TeacherUploadWindow::withoutGlobalScopes()->find($windowId)
                : $windowQuery->where('is_active', true)->latest('id')->first();

            $availablePeriods = $this->getAvailablePeriodsForMonth($window, $year, $month);

            if (! $isCurrentMonth && $week === 'current' && ! empty($availablePeriods)) {
                $week = $availablePeriods[0]['starts_at'];
            }

            if ($window) {
                $missing = $this->windows->missingTeachers($window, null, $week, $classId, $subjectId, $departmentId);
                $p = $this->windows->periodForReport($window, $week);
                if ($p) {
                    // Show full days in UI (matches how uploads are counted)
                    $period = [
                        'starts_at' => $p['starts_at']->copy()->startOfDay(),
                        'ends_at' => $p['ends_at']->copy()->endOfDay(),
                    ];
                }

                $activeDeptId = $departmentId ?? ($window->department_id ?: null);

                $teachersTotalQuery = Teacher::whereHas('subjects', function ($q) use ($activeDeptId, $classId, $subjectId) {
                    $q->withoutGlobalScopes();
                    $q->whereHas('grades', function ($gq) use ($classId, $activeDeptId) {
                        $gq->withoutGlobalScopes();
                        if ($classId) {
                            $gq->where('grades.id', $classId);
                        }
                        if ($activeDeptId) {
                            $gq->where('grades.department_id', $activeDeptId);
                        }
                    });
                    if ($activeDeptId) {
                        $q->where('department_id', $activeDeptId);
                    }
                    if ($subjectId) {
                        $q->where('subjects.id', $subjectId);
                    }
                })->whereHas('user', function ($q) {
                    $q->withTrashed()
                        ->whereRaw('LOWER(TRIM(name)) NOT IN (?, ?)', ['teacher', 'pcir'])
                        ->whereRaw('LOWER(email) NOT IN (?, ?)', ['teacher@pcir.info', 'pcir@pcir.info']);
                });

                $teachersTotal = $teachersTotalQuery->count();
                $stats = [
                    'teachers_total' => $teachersTotal,
                    'teachers_missing' => $missing->count(),
                    'teachers_done' => max(0, $teachersTotal - $missing->count()),
                    'subjects_missing' => $missing->sum('missing_count'),
                ];

                $selectedWindowPayload = [
                    'id' => $window->id,
                    'title' => $window->department ? "{$window->title} ({$window->department->name})" : $window->title,
                    'type' => $window->type,
                    'department_id' => $window->department_id,
                    'schedule_mode' => $window->schedule_mode,
                    'is_active' => $window->is_active,
                    'is_open_now' => $window->isOpenNow(),
                    'status' => $window->statusKey(),
                    'schedule_label' => $window->schedule_mode === 'weekly'
                        ? 'هەفتانە — هەر هەفتەیەک دووبارە دەبێتەوە'
                        : 'مەودای دیاریکراو',
                ];
            }
        }

        if ($search !== '' && $missing->isNotEmpty()) {
            $missing = $missing->filter(function ($row) use ($search) {
                $hay = mb_strtolower(($row['name'] ?? '') . ' ' . ($row['email'] ?? ''));
                foreach ($row['missing_subjects'] as $s) {
                    $hay .= ' ' . mb_strtolower($s['name'] . ' ' . $s['subject_code']);
                }

                return str_contains($hay, mb_strtolower($search));
            })->values();
        }

        $windowsQuery = TeacherUploadWindow::withoutGlobalScopes()->where('type', $type);
        if ($departmentId) {
            $windowsQuery->where(function ($wq) use ($departmentId) {
                $wq->where('department_id', $departmentId)->orWhereNull('department_id');
            });
        }
        $windows = $windowsQuery
            ->with('department')
            ->orderByDesc('id')
            ->get()
            ->map(fn (TeacherUploadWindow $w) => [
                'id' => $w->id,
                'title' => $w->department ? "{$w->title} ({$w->department->name})" : $w->title,
                'type' => $w->type,
                'department_id' => $w->department_id,
                'schedule_mode' => $w->schedule_mode,
                'is_active' => $w->is_active,
                'is_open_now' => $w->isOpenNow(),
                'schedule_label' => $w->schedule_mode === 'weekly'
                    ? 'هەفتانە (دووبارە)'
                    : 'مەودای دیاریکراو',
            ]);

        $classesQuery = Grade::withoutGlobalScopes()->orderBy('class_numeric');
        if ($departmentId) {
            $classesQuery->where('department_id', $departmentId);
        }
        $classes = $classesQuery->get(['id', 'class_name', 'department_id']);

        $subjectsQuery = Subject::withoutGlobalScopes()
            ->with(['grades' => fn ($g) => $g->withoutGlobalScopes()])
            ->orderBy('subject_code');
        if ($departmentId) {
            $subjectsQuery->where('department_id', $departmentId);
        }
        $subjects = $subjectsQuery
            ->get(['id', 'name', 'subject_code', 'department_id'])
            ->map(fn (Subject $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'subject_code' => $s->subject_code,
                'department_id' => $s->department_id,
                'grade_ids' => $s->grades->pluck('id')->values(),
            ]);

        if ($classId && $subjectId) {
            $valid = $subjects->contains(function ($s) use ($classId, $subjectId) {
                return (int) $s['id'] === $subjectId
                    && collect($s['grade_ids'])->contains(fn ($gid) => (int) $gid === $classId);
            });
            if (! $valid) {
                $subjectId = null;
            }
        }

        $departments = \App\Models\Department::where('is_active', true)->orderBy('id')->get(['id', 'name']);

        return Inertia::render('TeacherUploads/Admin/Missing', [
            'missing' => $missing,
            'departments' => $departments,
            'types' => $this->typeLabels(),
            'typeMeta' => [
                TeacherUpload::TYPE_WEEKLY_PLAN => ['icon' => '📅', 'label' => 'پلانی هەفتانە'],
                TeacherUpload::TYPE_EXAM_PAPER => ['icon' => '📝', 'label' => 'پرسیاری تاقیکردنەوە'],
                TeacherUpload::TYPE_LECTURE_PROGRAM => ['icon' => '📖', 'label' => 'بەرنامەی وانە'],
            ],
            'filters' => [
                'type' => $type,
                'department_id' => $departmentId,
                'window_id' => $window?->id,
                'week' => $week,
                'search' => $search,
                'class_id' => $classId,
                'subject_id' => $subjectId,
            ],
            'classes' => $classes,
            'subjects' => $subjects,
            'windows' => $windows,
            'selectedWindow' => $selectedWindowPayload,
            'monthOptions' => $this->generateMonthOptions(),
            'available_periods' => $availablePeriods,
            'filters' => array_merge($filters ?? [], [ // Re-update filters to include year/month
                'type' => $type,
                'department_id' => $departmentId,
                'window_id' => $window?->id,
                'week' => $week,
                'search' => $search,
                'class_id' => $classId,
                'subject_id' => $subjectId,
                'year' => $year,
                'month' => $month,
            ]),
            'period' => $period ? [
                'starts_at' => $period['starts_at']->format('Y-m-d H:i'),
                'ends_at' => $period['ends_at']->format('Y-m-d H:i'),
            ] : null,
            'stats' => $stats,
            'serverNow' => now()->format('Y-m-d H:i'),
        ]);
    }

    public function report(Request $request)
    {
        $type = $request->input('type', TeacherUpload::TYPE_WEEKLY_PLAN);
        if (! in_array($type, TeacherUpload::TYPES, true)) {
            $type = TeacherUpload::TYPE_WEEKLY_PLAN;
        }

        $departmentId = $request->filled('department_id') ? (int) $request->input('department_id') : null;

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }
        if ($year < 2000 || $year > 2100) {
            $year = (int) now()->year;
        }

        $monthDate = Carbon::create($year, $month, 1)->startOfMonth();
        $report = $this->windows->monthlyReport($type, $monthDate, null, null, $departmentId);

        $kurdishMonths = [
            1 => 'کانوونی دووەم',
            2 => 'شوبات',
            3 => 'ئازار',
            4 => 'نیسان',
            5 => 'ئایار',
            6 => 'حوزەیران',
            7 => 'تەممووز',
            8 => 'ئاب',
            9 => 'ئەیلوول',
            10 => 'تشرینی یەکەم',
            11 => 'تشرینی دووەم',
            12 => 'کانوونی یەکەم',
        ];
        
        $monthOptions = $this->generateMonthOptions();

        $report['month']['label'] = ($kurdishMonths[$month] ?? (string) $month) . ' ' . $year;

        $rows = collect($report['rows'])
            ->filter(fn ($row) => ($row['missing_count'] ?? 0) > 0)
            ->map(fn ($row) => [
                'id' => $row['id'],
                'name' => $row['name'],
                'done_count' => $row['done_count'],
                'missing_count' => $row['missing_count'],
                'completion_percent' => $row['completion_percent'],
            ])
            ->values();

        $departments = \App\Models\Department::where('is_active', true)->orderBy('id')->get(['id', 'name']);

        return Inertia::render('TeacherUploads/Admin/Report', [
            'rows' => $rows,
            'departments' => $departments,
            'summary' => [
                'teachers_with_missing' => $report['summary']['teachers_with_missing'],
                'total_missing' => $report['summary']['total_missing'],
                'teachers_complete' => $report['summary']['teachers_complete'],
            ],
            'monthInfo' => $report['month'],
            'window' => $report['window'],
            'types' => $this->typeLabels(),
            'filters' => [
                'type' => $type,
                'department_id' => $departmentId,
                'year' => $year,
                'month' => $month,
                'month_value' => sprintf('%04d-%02d', $year, $month),
            ],
            'monthOptions' => $monthOptions,
            'generatedAt' => now()->format('Y-m-d H:i'),
        ]);
    }

    private function validated(Request $request): array
    {
        $mode = $request->input('schedule_mode');

        $rules = [
            'department_id' => 'nullable|exists:departments,id',
            'title' => 'required|string|max:255',
            'type' => 'required|in:' . implode(',', TeacherUpload::TYPES),
            'schedule_mode' => 'required|in:weekly,fixed',
            'education_year' => 'nullable|string|max:9',
            'is_active' => 'nullable|boolean',
        ];

        if ($mode === 'weekly') {
            $rules['start_weekday'] = 'required|integer|between:0,6';
            $rules['end_weekday'] = 'required|integer|between:0,6';
            $rules['start_time'] = 'required|date_format:H:i';
            $rules['end_time'] = 'required|date_format:H:i';
            $rules['starts_at'] = 'nullable';
            $rules['ends_at'] = 'nullable';
        } else {
            $rules['starts_at'] = 'required|date';
            $rules['ends_at'] = 'required|date|after:starts_at';
            $rules['start_weekday'] = 'nullable';
            $rules['end_weekday'] = 'nullable';
            $rules['start_time'] = 'nullable';
            $rules['end_time'] = 'nullable';
        }

        $data = $request->validate($rules, [
            'title.required' => 'ناونیشان داواکراوە',
            'type.required' => 'جۆر داواکراوە',
            'schedule_mode.required' => 'جۆری کات داواکراوە',
            'start_weekday.required' => 'ڕۆژی دەستپێک داواکراوە',
            'end_weekday.required' => 'ڕۆژی کۆتایی داواکراوە',
            'start_time.required' => 'کاتی دەستپێک داواکراوە',
            'end_time.required' => 'کاتی کۆتایی داواکراوە',
            'starts_at.required' => 'بەرواری دەستپێک داواکراوە',
            'ends_at.required' => 'بەرواری کۆتایی داواکراوە',
            'ends_at.after' => 'بەرواری کۆتایی دەبێت دوای دەستپێک بێت',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

          if ($data['schedule_mode'] === 'weekly') {
            $data['starts_at'] = null;
            $data['ends_at'] = null;
            $startTime = $data['start_time'];
            $endTime = $data['end_time'];
            $data['start_time'] = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
            $data['end_time'] = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;
        } else {
            $data['start_weekday'] = null;
            $data['end_weekday'] = null;
            $data['start_time'] = null;
            $data['end_time'] = null;
        }

        return $data;
    }

    private function typeLabels(): array
    {
        return [
            TeacherUpload::TYPE_WEEKLY_PLAN => 'پلانی هەفتانە',
            TeacherUpload::TYPE_EXAM_PAPER => 'پرسیاری تاقیکردنەوە',
            TeacherUpload::TYPE_LECTURE_PROGRAM => 'بەرنامەی وانە',
        ];
    }

    private function currentEducationYear(): string
    {
        $today = Carbon::today();
        if ($today->month >= 8) {
            return $today->year . '-' . ($today->year + 1);
        }

        return ($today->year - 1) . '-' . $today->year;
    }

    private function generateMonthOptions(): array
    {
        $englishMonths = [
            1 => 'January-1',
            2 => 'February-2',
            3 => 'March-3',
            4 => 'April-4',
            5 => 'May-5',
            6 => 'June-6',
            7 => 'July-7',
            8 => 'August-8',
            9 => 'September-9',
            10 => 'October-10',
            11 => 'November-11',
            12 => 'December-12',
        ];

        $monthOptions = [];
        $cursor = now()->copy()->startOfMonth()->subMonths(11);
        for ($i = 0; $i < 18; $i++) {
            $m = (int) $cursor->month;
            $y = (int) $cursor->year;
            $monthOptions[] = [
                'year' => $y,
                'month' => $m,
                'value' => $cursor->format('Y-m'),
                'label' => ($englishMonths[$m] ?? $cursor->format('F')) . ' ' . $y,
            ];
            $cursor->addMonth();
        }
        return $monthOptions;
    }

    private function getAvailablePeriodsForMonth(?TeacherUploadWindow $window, int $year, int $month): array
    {
        if (!$window || $window->schedule_mode !== 'weekly') {
            return [];
        }

        $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $periods = $this->windows->periodsInMonth($window, $monthStart, $monthEnd);
        $validPeriods = [];
        $now = now();
        $windowCreatedAt = $window->created_at;

        foreach ($periods as $p) {
            if ($p['starts_at']->lte($now)) {
                if ($windowCreatedAt && $p['ends_at']->lt($windowCreatedAt)) {
                    continue;
                }
                $validPeriods[] = [
                    'starts_at' => $p['starts_at']->format('Y-m-d'),
                    'ends_at' => $p['ends_at']->format('Y-m-d'),
                    'label' => $p['starts_at']->format('Y-m-d') . ' → ' . $p['ends_at']->format('Y-m-d'),
                ];
            }
        }
        
        // Reverse to show latest week first
        return array_reverse($validPeriods);
    }
}
