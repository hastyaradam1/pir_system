<?php

namespace App\Services;

use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherUpload;
use App\Models\TeacherUploadWindow;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TeacherUploadWindowService
{
    public function activeWindowForType(string $type, ?string $educationYear = null): ?TeacherUploadWindow
    {
        $query = TeacherUploadWindow::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->latest('id');

        if ($educationYear) {
            $query->where(function ($q) use ($educationYear) {
                $q->whereNull('education_year')
                    ->orWhere('education_year', $educationYear);
            });
        }

        return $query->get()->first(fn (TeacherUploadWindow $w) => $w->isOpenNow())
            ?? $query->first();
    }

    /**
     * Prefer a currently open active window for the type.
     */
    public function openWindowForType(string $type, ?string $educationYear = null): ?TeacherUploadWindow
    {
        $windows = TeacherUploadWindow::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->latest('id')
            ->get()
            ->filter(function (TeacherUploadWindow $w) use ($educationYear) {
                if ($educationYear && $w->education_year && $w->education_year !== $educationYear) {
                    return false;
                }

                return $w->isOpenNow();
            });

        return $windows->first();
    }

    public function canUpload(string $type, ?string $educationYear = null): array
    {
        $window = $this->openWindowForType($type, $educationYear);

        if (! $window) {
            // If no active window configured at all, allow upload (don't block by default)
            $hasAny = TeacherUploadWindow::where('type', $type)->where('is_active', true)->exists();

            if (! $hasAny) {
                return [
                    'allowed' => true,
                    'window' => null,
                    'period' => null,
                    'message' => null,
                ];
            }

            return [
                'allowed' => false,
                'window' => null,
                'period' => null,
                'message' => 'کاتی بارکردن بۆ ئەم جۆرە داخراوە / دیاری نەکراوە',
            ];
        }

        $period = $window->currentPeriod();

        return [
            'allowed' => true,
            'window' => $window,
            'period' => $period,
            'message' => null,
        ];
    }

    public function windowStatusPayload(string $type, ?string $educationYear = null): array
    {
        $check = $this->canUpload($type, $educationYear);
        $window = $check['window']
            ?? TeacherUploadWindow::where('type', $type)->where('is_active', true)->latest('id')->first();

        $period = $check['period'] ?? ($window?->relevantPeriod());

        return [
            'allowed' => $check['allowed'],
            'message' => $check['message'],
            'window' => $window ? [
                'id' => $window->id,
                'title' => $window->title,
                'type' => $window->type,
                'schedule_mode' => $window->schedule_mode,
                'is_active' => $window->is_active,
            ] : null,
            'period' => $period ? [
                'starts_at' => $period['starts_at']->format('Y-m-d H:i'),
                'ends_at' => $period['ends_at']->format('Y-m-d H:i'),
            ] : null,
        ];
    }

    /**
     * Teachers/subjects with no upload of this type in the period.
     * For weekly plans, use week=current|previous.
     */
    public function missingTeachers(
        TeacherUploadWindow $window,
        ?Carbon $now = null,
        string $week = 'current',
        ?int $classId = null,
        ?int $subjectId = null,
        ?int $departmentId = null
    ): Collection {
        $period = $this->periodForReport($window, $week, $now);
        if (! $period) {
            return collect();
        }

        return $this->missingTeachersForRange(
            $window,
            $period['starts_at']->copy()->startOfDay(),
            $period['ends_at']->copy()->endOfDay(),
            $classId,
            $subjectId,
            true,
            $departmentId
        );
    }

    /**
     * Missing teachers/subjects inside an explicit date range (full days).
     */
    public function missingTeachersForRange(
        TeacherUploadWindow $window,
        Carbon $rangeStart,
        Carbon $rangeEnd,
        ?int $classId = null,
        ?int $subjectId = null,
        bool $onlyMissing = true,
        ?int $departmentId = null
    ): Collection {
        $rangeStart = $rangeStart->copy();
        $rangeEnd = $rangeEnd->copy();

        $uploadsQuery = TeacherUpload::withoutGlobalScopes()
            ->where('type', $window->type)
            ->whereBetween('created_at', [$rangeStart, $rangeEnd]);

        if ($departmentId) {
            $uploadsQuery->where('department_id', $departmentId);
        }

        $uploads = $uploadsQuery->get(['teacher_id', 'subject_id']);

        $uploadedPairs = $uploads
            ->map(fn ($u) => $u->teacher_id . ':' . $u->subject_id)
            ->unique()
            ->flip();

        $submittedTeacherIds = $uploads->pluck('teacher_id')->unique();
        $activeDepartmentId = $departmentId ?? ($window->department_id ?: null);

        $subjectScope = function ($q) use ($activeDepartmentId, $classId, $subjectId) {
            $q->withoutGlobalScopes();
            $q->whereHas('grades', function ($gq) use ($classId, $activeDepartmentId) {
                $gq->withoutGlobalScopes();
                if ($classId) {
                    $gq->where('grades.id', $classId);
                }
                if ($activeDepartmentId) {
                    $gq->where('grades.department_id', $activeDepartmentId);
                }
            })->orderBy('subject_code');

            if ($activeDepartmentId) {
                $q->where('department_id', $activeDepartmentId);
            }

            if ($subjectId) {
                $q->where('subjects.id', $subjectId);
            }
        };

        $teachers = Teacher::with([
            'user' => fn ($q) => $q->withTrashed(),
            'subjects' => $subjectScope,
            'subjects.department',
            'subjects.grades' => function ($q) use ($classId) {
                $q->withoutGlobalScopes();
                $q->orderBy('class_numeric');
                if ($classId) {
                    $q->where('grades.id', $classId);
                }
            },
        ])
            ->whereHas('subjects', $subjectScope)
            ->whereHas('user', $this->realTeacherUserConstraint())
            ->orderBy('id')
            ->get();

        return $teachers
            ->map(function (Teacher $teacher) use ($rangeStart, $rangeEnd, $window, $uploadedPairs, $submittedTeacherIds, $onlyMissing) {
                if ($teacher->subjects->isEmpty()) {
                    return null;
                }

                $allSubjects = $teacher->subjects->map(function (Subject $s) use ($teacher, $uploadedPairs) {
                    $gradeNames = $s->grades->pluck('class_name')->filter()->values();

                    return [
                        'id' => $s->id,
                        'name' => $s->name,
                        'subject_code' => $s->subject_code,
                        'department_id' => $s->department_id,
                        'department_name' => $s->department?->name,
                        'grade_name' => $gradeNames->implode('، '),
                        'grade_names' => $gradeNames,
                        'uploaded' => $uploadedPairs->has($teacher->id . ':' . $s->id),
                    ];
                })->values();

                $missingSubjects = $allSubjects->where('uploaded', false)->values();
                $doneSubjects = $allSubjects->where('uploaded', true)->values();

                if ($onlyMissing && $missingSubjects->isEmpty()) {
                    return null;
                }

                $userName = trim((string) ($teacher->user?->name ?? ''));
                if ($userName === '') {
                    $userName = $teacher->user?->email
                        ?: ('مامۆستا #' . $teacher->id);
                }

                return [
                    'id' => $teacher->id,
                    'name' => $userName,
                    'email' => $teacher->user?->email,
                    'subjects_count' => $allSubjects->count(),
                    'missing_count' => $missingSubjects->count(),
                    'done_count' => $doneSubjects->count(),
                    'has_any_upload' => $submittedTeacherIds->contains($teacher->id),
                    'subjects' => $allSubjects,
                    'missing_subjects' => $missingSubjects,
                    'done_subjects' => $doneSubjects,
                    'type' => $window->type,
                    'window_title' => $window->title,
                    'period_starts_at' => $rangeStart->format('Y-m-d H:i'),
                    'period_ends_at' => $rangeEnd->format('Y-m-d H:i'),
                ];
            })
            ->filter()
            ->sortByDesc('missing_count')
            ->values();
    }

    /**
     * Monthly report: aggregate missing/submits per teacher across weeks in the month.
     *
     * @return array{rows: Collection, summary: array, periods: array, month: array}
     */
    public function monthlyReport(
        string $type,
        Carbon $month,
        ?int $classId = null,
        ?int $subjectId = null,
        ?int $departmentId = null
    ): array {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $windowQuery = TeacherUploadWindow::withoutGlobalScopes()
            ->where('type', $type)
            ->where('is_active', true);

        if ($departmentId) {
            $windowQuery->where(function ($wq) use ($departmentId) {
                $wq->where('department_id', $departmentId)->orWhereNull('department_id');
            });
        }

        $window = $windowQuery->latest('id')->first();

        $periods = $window
            ? $this->periodsInMonth($window, $monthStart, $monthEnd)
            : [];

        $now = now();
        $validPeriods = [];
        $windowCreatedAt = $window ? $window->created_at : null;
        
        foreach ($periods as $p) {
            if ($p['starts_at']->lte($now)) {
                // Don't count periods that ended before the rule was even created
                if ($windowCreatedAt && $p['ends_at']->lt($windowCreatedAt)) {
                    continue;
                }
                $validPeriods[] = $p;
            }
        }
        $periods = $validPeriods;

        $agg = [];

        foreach ($periods as $period) {
            $rows = $this->missingTeachersForRange(
                $window,
                $period['starts_at'],
                $period['ends_at'],
                $classId,
                $subjectId,
                false,
                $departmentId
            );

            foreach ($rows as $row) {
                $id = $row['id'];
                if (! isset($agg[$id])) {
                    $agg[$id] = [
                        'id' => $id,
                        'name' => $row['name'],
                        'email' => $row['email'],
                        'subjects_count' => $row['subjects_count'],
                        'periods_count' => 0,
                        'expected_count' => 0,
                        'done_count' => 0,
                        'missing_count' => 0,
                        'uploads_in_month' => 0,
                        'fully_missing_periods' => 0,
                        'partial_periods' => 0,
                        'complete_periods' => 0,
                        'missing_subject_hits' => [],
                    ];
                }

                $agg[$id]['periods_count']++;
                $agg[$id]['expected_count'] += $row['subjects_count'];
                $agg[$id]['done_count'] += $row['done_count'];
                $agg[$id]['missing_count'] += $row['missing_count'];

                if ($row['missing_count'] === 0) {
                    $agg[$id]['complete_periods']++;
                } elseif ($row['done_count'] === 0) {
                    $agg[$id]['fully_missing_periods']++;
                } else {
                    $agg[$id]['partial_periods']++;
                }

                foreach ($row['missing_subjects'] as $s) {
                    $sid = $s['id'];
                    if (! isset($agg[$id]['missing_subject_hits'][$sid])) {
                        $agg[$id]['missing_subject_hits'][$sid] = [
                            'id' => $sid,
                            'name' => $s['name'],
                            'grade_name' => $s['grade_name'] ?? '',
                            'times' => 0,
                        ];
                    }
                    $agg[$id]['missing_subject_hits'][$sid]['times']++;
                }
            }
        }

        // Actual file uploads in the calendar month (extra signal)
        $monthUploads = TeacherUpload::query()
            ->where('type', $type)
            ->whereBetween('created_at', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->selectRaw('teacher_id, COUNT(*) as total')
            ->groupBy('teacher_id')
            ->pluck('total', 'teacher_id');

        $rows = collect($agg)
            ->map(function (array $row) use ($monthUploads) {
                $row['uploads_in_month'] = (int) ($monthUploads[$row['id']] ?? 0);
                $row['completion_percent'] = $row['expected_count'] > 0
                    ? round(($row['done_count'] / $row['expected_count']) * 100, 1)
                    : 100.0;
                $row['top_missing_subjects'] = collect($row['missing_subject_hits'])
                    ->sortByDesc('times')
                    ->take(5)
                    ->values()
                    ->all();
                unset($row['missing_subject_hits']);

                return $row;
            })
            ->filter(fn ($row) => $row['missing_count'] > 0 || $row['uploads_in_month'] > 0 || $row['expected_count'] > 0)
            ->sortBy([
                ['missing_count', 'desc'],
                ['completion_percent', 'asc'],
                ['name', 'asc'],
            ])
            ->values();

        $teachersTotal = Teacher::whereHas('subjects', function ($q) use ($classId, $subjectId) {
            $departmentId = Subject::getSelectedDepartmentId();
            $q->whereHas('grades', function ($gq) use ($classId) {
                if ($classId) {
                    $gq->where('grades.id', $classId);
                }
            });
            if ($departmentId) {
                $q->where('department_id', $departmentId);
            }
            if ($subjectId) {
                $q->where('subjects.id', $subjectId);
            }
        })
            ->whereHas('user', $this->realTeacherUserConstraint())
            ->count();

        $withMissing = $rows->where('missing_count', '>', 0)->count();
        $complete = $rows->where('missing_count', 0)->count();

        return [
            'rows' => $rows,
            'summary' => [
                'teachers_total' => $teachersTotal,
                'teachers_in_report' => $rows->count(),
                'teachers_with_missing' => $withMissing,
                'teachers_complete' => max(0, $teachersTotal - $withMissing),
                'total_missing' => (int) $rows->sum('missing_count'),
                'total_done' => (int) $rows->sum('done_count'),
                'total_expected' => (int) $rows->sum('expected_count'),
                'total_uploads' => (int) $monthUploads->sum(),
                'periods_count' => count($periods),
                'avg_completion' => $rows->count()
                    ? round($rows->avg('completion_percent'), 1)
                    : 0,
            ],
            'periods' => collect($periods)->map(fn ($p) => [
                'starts_at' => $p['starts_at']->format('Y-m-d'),
                'ends_at' => $p['ends_at']->format('Y-m-d'),
                'label' => $p['starts_at']->format('Y-m-d') . ' → ' . $p['ends_at']->format('Y-m-d'),
            ])->values()->all(),
            'month' => [
                'year' => (int) $monthStart->year,
                'month' => (int) $monthStart->month,
                'label' => $monthStart->translatedFormat('F Y'),
                'starts_at' => $monthStart->format('Y-m-d'),
                'ends_at' => $monthEnd->format('Y-m-d'),
            ],
            'window' => $window ? [
                'id' => $window->id,
                'title' => $window->title,
                'type' => $window->type,
                'schedule_mode' => $window->schedule_mode,
            ] : null,
        ];
    }

    /**
     * @return list<array{starts_at: Carbon, ends_at: Carbon}>
     */
    public function periodsInMonth(TeacherUploadWindow $window, Carbon $monthStart, Carbon $monthEnd): array
    {
        if ($window->schedule_mode === TeacherUploadWindow::MODE_FIXED) {
            $period = $window->relevantPeriod($monthEnd)
                ?? ($window->starts_at && $window->ends_at ? [
                    'starts_at' => $window->starts_at->copy(),
                    'ends_at' => $window->ends_at->copy(),
                ] : null);

            if (! $period) {
                return [];
            }

            // Include fixed window only if it overlaps the selected month
            if ($period['ends_at']->lt($monthStart) || $period['starts_at']->gt($monthEnd)) {
                return [];
            }

            return [[
                'starts_at' => $period['starts_at']->copy(),
                'ends_at' => $period['ends_at']->copy(),
            ]];
        }

        $periods = [];
        $seen = [];
        $cursor = $monthStart->copy()->startOfDay();

        // Walk day-by-day enough to catch each weekly cycle in the month
        for ($i = 0; $i < 40; $i++) {
            if ($cursor->gt($monthEnd->copy()->addWeek())) {
                break;
            }

            $period = $window->periodContaining($cursor);
            if ($period) {
                $key = $period['starts_at']->format('Y-m-d H:i') . '|' . $period['ends_at']->format('Y-m-d H:i');
                $overlaps = $period['ends_at']->gte($monthStart) && $period['starts_at']->lte($monthEnd);

                if ($overlaps && ! isset($seen[$key])) {
                    $seen[$key] = true;
                    $periods[] = [
                        'starts_at' => $period['starts_at']->copy(),
                        'ends_at' => $period['ends_at']->copy(),
                    ];
                }
            }

            $cursor->addDay();
        }

        usort($periods, fn ($a, $b) => $a['starts_at'] <=> $b['starts_at']);

        return $periods;
    }

    private function realTeacherUserConstraint(): \Closure
    {
        return function ($q) {
            $q->withTrashed()
                ->whereRaw('LOWER(TRIM(name)) NOT IN (?, ?)', ['teacher', 'pcir'])
                ->whereRaw('LOWER(email) NOT IN (?, ?)', ['teacher@pcir.info', 'pcir@pcir.info']);
        };
    }

    /**
     * @return array{starts_at: Carbon, ends_at: Carbon}|null
     */
    public function periodForReport(
        TeacherUploadWindow $window,
        string $week = 'current',
        ?Carbon $now = null
    ): ?array {
        $now = $now ? $now->copy() : now();

        if ($window->schedule_mode === TeacherUploadWindow::MODE_FIXED) {
            return $window->relevantPeriod($now);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) {
            $cursor = Carbon::parse($week);

            // 1) Match against exact weekly periods in that month to avoid drift
            $monthStart = $cursor->copy()->startOfMonth();
            $monthEnd = $cursor->copy()->endOfMonth();
            $periods = $this->periodsInMonth($window, $monthStart, $monthEnd);
            foreach ($periods as $p) {
                if ($p['starts_at']->format('Y-m-d') === $week) {
                    return $p;
                }
            }

            // 2) Fallback: place cursor inside the period after start_time so
            // periodContaining does not treat 00:00:00 as before start and subtract a week
            if (! empty($window->start_time)) {
                $cursor->setTimeFromTimeString((string) $window->start_time)->addMinute();
            } else {
                $cursor->midDay();
            }

            return $window->periodContaining($cursor);
        }

        // Weekly: prefer the open period this week; if closed, the week that just ended
        $period = $window->currentPeriod($now) ?? $window->relevantPeriod($now);

        if ($week === 'previous' && $period) {
            $now = $period['starts_at']->copy()->subDays(1);
            $period = $window->currentPeriod($now) ?? $window->relevantPeriod($now);
        }

        return $period;
    }
}
