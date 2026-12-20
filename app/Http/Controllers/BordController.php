<?php

namespace App\Http\Controllers;

use App\Models\Bord;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\Scopes\DepartmentScope;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BordController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1);
            $endDate = Carbon::create($today->year + 1, 7, 30);
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1);
            $endDate = Carbon::create($today->year, 7, 30);
        }
        $currentYear = $startDate->format('Y') . '-' . $endDate->format('Y');

        $educationYears = Mark::withoutGlobalScope(DepartmentScope::class)->select('education_year')
            ->distinct()
            ->orderBy('education_year', 'desc')
            ->pluck('education_year');

        $classes = Grade::where('id', '!=', 10)
            ->orderBy('id')
            ->get();

        return Inertia::render('Bord/Index', [
            'currentYear' => $currentYear,
            'educationYears' => $educationYears,
            'classes' => $classes,
        ]);
    }
    public function report(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');

        $class = Grade::findOrFail($classId);
        $students = Student::where('class_id', $classId)->get();
        $totalStudents = $students->count();

        $bords = Bord::withoutGlobalScope(DepartmentScope::class)->where('class_id', $classId)
            ->where('education_year', $educationYear)
            ->get();

        $passedCount = 0;
        $failedBords = collect();

        foreach ($bords as $bord) {
            if ($bord->result == 1) {
                $passedCount++;
                continue;
            }

            $hasMarks = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $bord->student_id)
                ->where('education_year', $educationYear)
                ->where('class_id', $classId)
                ->where('final_mark', '>=', 0)
                ->exists();

            if (!$hasMarks) {
                continue;
            }

            $hasFailing = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $bord->student_id)
                ->where('education_year', $educationYear)
                ->where('class_id', $classId)
                ->where('final_mark', '>=', 0)
                ->where('final_mark', '<', 50)
                ->exists();

            if ($hasFailing) {
                $failedBords->push($bord);
            } else {
                $passedCount++;
            }
        }

        $failedCount = $failedBords->count();

        $notEvaluatedCount = $totalStudents - ($passedCount + $failedCount);

        $evaluatedTotal = $passedCount + $failedCount;
        $passPercentage = $evaluatedTotal > 0 ? round(($passedCount / $evaluatedTotal) * 100, 2) : 0;
        $failPercentage = $evaluatedTotal > 0 ? round(($failedCount / $evaluatedTotal) * 100, 2) : 0;

        // Top 10 students
        $topStudents = Bord::withoutGlobalScope(DepartmentScope::class)->where('bord.class_id', $classId)
            ->where('bord.education_year', $educationYear)
            ->where('bord.result', 1)
            ->join('students', 'bord.student_id', '=', 'students.id')
            ->select('students.name', 'students.group', 'bord.unit_100', 'bord.sum_unit_final_mark')
            ->orderBy('bord.unit_100', 'desc')
            ->take(10)
            ->get();

        // Failed students with their failing subjects
        $failedStudents = [];
        foreach ($failedBords as $bord) {
            $student = Student::find($bord->student_id);
            if (!$student) continue;

            $failingSubjects = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $bord->student_id)
                ->where('education_year', $educationYear)
                ->where('class_id', $classId)
                ->where('final_mark', '>=', 0)
                ->where('final_mark', '<', 50)
                ->with('subject')
                ->get()
                ->map(function ($mark) {
                    return [
                        'subject_name' => $mark->subject->name ?? '-',
                        'mark' => $mark->final_mark,
                    ];
                });

            $failedStudents[] = [
                'name' => $student->name,
                'group' => $student->group,
                'unit_100' => $bord->unit_100,
                'failing_subjects' => $failingSubjects,
                'failing_count' => $failingSubjects->count(),
            ];
        }

        // Per-subject stats: for each subject in this class, count pass/fail
        $subjects = $class->subjects()->withoutGlobalScope(DepartmentScope::class)->orderBy('sort', 'asc')->get();
        $subjectStats = [];
        foreach ($subjects as $subject) {
            $marks = Mark::withoutGlobalScope(DepartmentScope::class)->where('class_id', $classId)
                ->where('education_year', $educationYear)
                ->where('subject_id', $subject->id)
                ->where('final_mark', '>=', 0)
                ->get();

            $subjectPass = $marks->where('final_mark', '>=', 50)->count();
            $subjectFail = $marks->where('final_mark', '<', 50)->count();
            $subjectTotal = $subjectPass + $subjectFail;

            $subjectStats[] = [
                'id' => $subject->id,
                'name' => $subject->name,
                'teacher_name' => $subject->teacher?->user?->name ?? '-',
                'teacher_id' => $subject->teacher_id,
                'passed' => $subjectPass,
                'failed' => $subjectFail,
                'total' => $subjectTotal,
                'pass_pct' => $subjectTotal > 0 ? round(($subjectPass / $subjectTotal) * 100, 1) : 0,
                'fail_pct' => $subjectTotal > 0 ? round(($subjectFail / $subjectTotal) * 100, 1) : 0,
            ];
        }

        // Get unique teachers from marks in this class/year
        $teacherIds = Mark::withoutGlobalScope(DepartmentScope::class)->where('class_id', $classId)
            ->where('education_year', $educationYear)
            ->distinct()
            ->pluck('teacher_id')
            ->filter();

        $teachers = Teacher::with('user')
            ->whereIn('id', $teacherIds)
            ->get()
            ->map(fn($t) => ['id' => $t->id, 'name' => $t->user?->name ?? '-']);

        return Inertia::render('Bord/Report', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $class->class_name,
            'classNumeric' => $class->class_numeric ?? 100,
            'stats' => [
                'totalStudents' => $totalStudents,
                'passedCount' => $passedCount,
                'failedCount' => $failedCount,
                'notEvaluatedCount' => $notEvaluatedCount,
                'passPercentage' => $passPercentage,
                'failPercentage' => $failPercentage,
            ],
            'topStudents' => $topStudents,
            'failedStudents' => $failedStudents,
            'subjectStats' => $subjectStats,
            'teachers' => $teachers,
            'classes' => Grade::where('id', '!=', 10)->orderBy('id')->get(),
            'educationYears' => Mark::withoutGlobalScope(DepartmentScope::class)->select('education_year')->distinct()->orderBy('education_year', 'desc')->pluck('education_year'),
        ]);
    }

    public function reportPrint(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');
        $section = $request->input('section', 'subjects');

        $class = Grade::findOrFail($classId);

        $subjectStats = [];
        $topStudents = [];
        $failedStudents = [];

        if ($section === 'subjects') {
            $subjects = $class->subjects()->withoutGlobalScope(DepartmentScope::class)->orderBy('sort', 'asc')->get();
            foreach ($subjects as $subject) {
                $marks = Mark::withoutGlobalScope(DepartmentScope::class)->where('class_id', $classId)
                    ->where('education_year', $educationYear)
                    ->where('subject_id', $subject->id)
                    ->where('final_mark', '>=', 0)
                    ->get();
                $sp = $marks->where('final_mark', '>=', 50)->count();
                $sf = $marks->where('final_mark', '<', 50)->count();
                $st = $sp + $sf;
                $subjectStats[] = [
                    'name' => $subject->name,
                    'teacher_name' => $subject->teacher?->user?->name ?? '-',
                    'passed' => $sp,
                    'failed' => $sf,
                    'total' => $st,
                    'pass_pct' => $st > 0 ? round(($sp / $st) * 100, 1) : 0,
                ];
            }
        } elseif ($section === 'overview') {
            $topStudents = Bord::withoutGlobalScope(DepartmentScope::class)->where('bord.class_id', $classId)
                ->where('bord.education_year', $educationYear)
                ->where('bord.result', 1)
                ->join('students', 'bord.student_id', '=', 'students.id')
                ->select('students.name', 'students.group', 'bord.unit_100', 'bord.sum_unit_final_mark')
                ->orderBy('bord.unit_100', 'desc')
                ->take(10)
                ->get();
        } elseif ($section === 'failed') {
            $bords = Bord::withoutGlobalScope(DepartmentScope::class)->where('class_id', $classId)
                ->where('education_year', $educationYear)
                ->get();

            $failedBords = $bords->filter(function ($bord) use ($educationYear, $classId) {
                if ($bord->result == 1) {
                    return false;
                }

                $hasMarks = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $bord->student_id)
                    ->where('education_year', $educationYear)
                    ->where('class_id', $classId)
                    ->where('final_mark', '>=', 0)
                    ->exists();

                if (!$hasMarks) {
                    return false;
                }

                $hasFailing = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $bord->student_id)
                    ->where('education_year', $educationYear)
                    ->where('class_id', $classId)
                    ->where('final_mark', '>=', 0)
                    ->where('final_mark', '<', 50)
                    ->exists();

                return $hasFailing;
            });

            foreach ($failedBords as $bord) {
                $student = Student::find($bord->student_id);
                if (!$student) continue;

                $failingSubjects = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $bord->student_id)
                    ->where('education_year', $educationYear)
                    ->where('class_id', $classId)
                    ->where('final_mark', '>=', 0)
                    ->where('final_mark', '<', 50)
                    ->with('subject')
                    ->get()
                    ->map(function ($mark) {
                        return [
                            'subject_id' => $mark->subject_id,
                            'subject_name' => $mark->subject->name ?? '-',
                            'mark' => $mark->final_mark,
                        ];
                    });

                $subjectIdFilter = $request->input('subject_id');
                if ($subjectIdFilter) {
                    $hasSubject = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $bord->student_id)
                        ->where('education_year', $educationYear)
                        ->where('class_id', $classId)
                        ->where('subject_id', $subjectIdFilter)
                        ->where('final_mark', '>=', 0)
                        ->where('final_mark', '<', 50)
                        ->exists();
                    if (!$hasSubject) {
                        continue;
                    }
                }

                $failedStudents[] = [
                    'name' => $student->name,
                    'group' => $student->group,
                    'unit_100' => $bord->unit_100,
                    'failing_subjects' => $failingSubjects,
                    'failing_count' => $failingSubjects->count(),
                ];
            }
        }

        return view('print.bord.print-report', [
            'educationYear' => $educationYear,
            'className' => $class->class_name,
            'classNumeric' => $class->class_numeric ?? 100,
            'subjectStats' => $subjectStats,
            'topStudents' => $topStudents,
            'failedStudents' => collect($failedStudents),
            'section' => $section,
        ]);
    }

    // FIRST TRIAL BOARD

    public function firstTrialBord(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');

        $students = Student::where('class_id', $classId)->get();
        foreach ($students as $student) {
            $this->recalculateBordForStudent($student->id, $educationYear, $classId);
        }

        $data = $this->getBordData($educationYear, $classId, 'first_trial');

        return Inertia::render('Bord/FirstTrialView', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'classes' => Grade::where('id', '!=', 10)->orderBy('id')->get(),
            'educationYears' => Mark::withoutGlobalScope(DepartmentScope::class)->select('education_year')->distinct()->orderBy('education_year', 'desc')->pluck('education_year'),
        ]);
    }

    public function firstTrialBordEdit(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');

        $students = Student::where('class_id', $classId)->get();
        foreach ($students as $student) {
            $this->recalculateBordForStudent($student->id, $educationYear, $classId);
        }

        $data = $this->getBordData($educationYear, $classId, 'first_trial');

        return Inertia::render('Bord/FirstTrialEdit', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'classes' => Grade::where('id', '!=', 10)->orderBy('id')->get(),
            'educationYears' => Mark::withoutGlobalScope(DepartmentScope::class)->select('education_year')->distinct()->orderBy('education_year', 'desc')->pluck('education_year'),
        ]);
    }

    public function markWork(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');
        $group = $request->input('group', 'all');
        $markFilter = $request->input('mark_filter', 'season1');

        $data = $this->getBordData($educationYear, $classId, 'mark_work');

        if ($markFilter === 'sum_xwly_2') {
            $data['students'] = collect($data['students'])->filter(function ($student) {
                $failedFirstTrial = false;
                foreach ($student['marks'] as $mark) {
                    $nKotaySal = floatval($mark['n_kotay_sal'] ?? 0);
                    $firstTrialFinal = $nKotaySal + floatval($mark['n_bryar_sarysal'] ?? 0);
                    
                    if (($nKotaySal > 0 && $firstTrialFinal < 50) || floatval($mark['nmray_xwly_2'] ?? 0) > 0) {
                        $failedFirstTrial = true;
                        break;
                    }
                }
                return $failedFirstTrial;
            })->values()->all();
        }

        return Inertia::render('Bord/MarkWork', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'group' => $group,
            'markFilter' => $markFilter,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'classes' => Grade::where('id', '!=', 10)->orderBy('id')->get(),
            'educationYears' => Mark::withoutGlobalScope(DepartmentScope::class)->select('education_year')->distinct()->orderBy('education_year', 'desc')->pluck('education_year'),
        ]);
    }

    // SECOND TRIAL BOARD

    public function secondTrialBord(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');

        // Get student IDs who have marks > 0 in second trial
        $studentIds = Mark::withoutGlobalScope(DepartmentScope::class)->where('education_year', $educationYear)
            ->where('class_id', $classId)
            ->where(function($q) {
                $q->where('n_kotay_sal', '<', 50)
                  ->Where('n_kotay_sal', '>', 0)
                  ->orWhere('nmray_xwly_2', '>', 0);

            })
            ->pluck('student_id')
            ->unique();

        // Get only those students
        $students = Student::whereIn('id', $studentIds)
            ->where('class_id', $classId)
            ->orderBy('sort_name')
            ->get();

        // Recalculate only these students before loading data
        foreach ($students as $student) {
            $this->recalculateBordForStudent($student->id, $educationYear, $classId, null, 'second');
        }

        // Load fresh data with filtered students
        $data = $this->getBordData($educationYear, $classId, 'second_trial');

        // Replace students with filtered collection to exclude others
        $data['students'] = collect($data['students'])->filter(fn($student) => $studentIds->contains($student['id']))->values();

        return Inertia::render('Bord/SecondTrialView', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'classes' => Grade::where('id', '!=', 10)->orderBy('id')->get(),
            'educationYears' => Mark::withoutGlobalScope(DepartmentScope::class)->select('education_year')->distinct()->orderBy('education_year', 'desc')->pluck('education_year'),
        ]);
    }

    public function secondTrialBordEdit(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');

        // Get student IDs who have marks > 0 in second trial
        $studentIds = Mark::withoutGlobalScope(DepartmentScope::class)->where('education_year', $educationYear)
            ->where('class_id', $classId)
            ->where(function($q) {
                $q->where('n_kotay_sal', '<', 50)
                  ->Where('n_kotay_sal', '>', 0)
                  ->orWhere('nmray_xwly_2', '>', 0);
            })
            ->pluck('student_id')
            ->unique();

        // Get only those students
        $students = Student::whereIn('id', $studentIds)
            ->where('class_id', $classId)
            ->orderBy('sort_name')
            ->get();

        // Recalculate only these students
        foreach ($students as $student) {
            $this->recalculateBordForStudent($student->id, $educationYear, $classId, null, 'second');
        }

        $data = $this->getBordData($educationYear, $classId, 'second_trial');

        // Filter students with second trial marks
        $data['students'] = collect($data['students'])->filter(fn($student) => $studentIds->contains($student['id']))->values();

        return Inertia::render('Bord/SecondTrialEdit', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'classes' => Grade::where('id', '!=', 10)->orderBy('id')->get(),
            'educationYears' => Mark::withoutGlobalScope(DepartmentScope::class)->select('education_year')->distinct()->orderBy('education_year', 'desc')->pluck('education_year'),
        ]);
    }

    // UPDATE MARK (for both trials)
        public function updateMark(Request $request)
        {
            $request->validate([
                'student_id' => 'required|integer',
                'subject_id' => 'required|integer',
                'education_year' => 'required|string',
                'class_id' => 'required|integer',
                'n_bryary_sal' => 'nullable|numeric|min:0|max:100',
                'n_bryar_xwly_2' => 'nullable|numeric|min:0|max:100',
                'trial' => 'required|string',
            ]);

            $mark = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $request->student_id)
                ->where('subject_id', $request->subject_id)
                ->where('education_year', $request->education_year)
                ->where('class_id', $request->class_id)
                ->first();

            if (!$mark) {
                return response()->json([
                    'success' => false,
                    'message' => 'نمرە نەدۆزرایەوە',
                ], 404);
            }

        if ($request->trial === 'first') {
            $mark->n_bryar_sarysal = $request->n_bryary_sal;

            // Recalculate sum_kotay_sal after updating first trial adjustment
            $sum_kotay_sal = min(100, ($mark->n_kotay_sal ?? 0) + ($mark->n_bryar_sarysal ?? 0));

            // Calculate sum_xwly_2 if available
            $sum_xwly_2 = min(100, ($mark->nmray_xwly_2 ?? 0) + ($mark->n_bryar_xwly_2 ?? 0));

            // Include total_season for second trial calculation
            $sum_xwly_2_with_season = $sum_xwly_2 + ($mark->total_season ?? 0);

            // Set final_mark to the greater of the two totals
            $mark->final_mark = max($sum_kotay_sal, $sum_xwly_2_with_season);

        } elseif ($request->trial === 'second') {
            $mark->n_bryar_xwly_2 = $request->n_bryar_xwly_2;
            $sum_xwly_2 = min(100, ($mark->nmray_xwly_2 ?? 0) +($mark->total_season ?? 0) + ($mark->n_bryar_xwly_2 ?? 0));
            $mark->final_mark = $sum_xwly_2;
        }

            
            $mark->save();

            return response()->json([
                'success' => true,
                'message' => 'نمرە بەسەرکەوتوویی نوێکرایەوە',
                'data' => [
                    'mark' => $mark->fresh(),
                ],
            ]);
        }
      private function getBordData($educationYear, $classId, $trial)
    {
        $class = Grade::findOrFail($classId);

        $subjects = $class->subjects()->withoutGlobalScope(DepartmentScope::class)
            ->orderBy('sort', 'asc')
            ->get()
            ->map(function ($subject) {
                return [
                    'id' => $subject->id,
                    'name' => $subject->name,
                    'subject_code' => $subject->subject_code,
                    'sub_unit' => $subject->sub_unit,
                    'practically' => $subject->practically,
                ];
            });

        $students = Student::where('class_id', $classId)
            ->orderBy('group', 'asc')
            ->orderBy('sort_name', 'asc')
            ->get();

        $marks = Mark::withoutGlobalScope(DepartmentScope::class)->where('class_id', $classId)
            ->where('education_year', $educationYear)
            ->get()
            ->groupBy('student_id');

        $bordRecords = Bord::withoutGlobalScope(DepartmentScope::class)->where('class_id', $classId)
            ->where('education_year', $educationYear)
            ->get()
            ->keyBy('student_id');

        $studentsData = $students->map(function ($student) use ($subjects, $marks, $bordRecords, $trial) {
            $studentMarks = [];
            $studentMarkRecords = $marks->get($student->id, collect());
            $bordRecord = $bordRecords->get($student->id);

foreach ($subjects as $subject) {
    $mark = $studentMarkRecords->firstWhere('subject_id', $subject['id']);

    $nKotaySalField = $mark ? $mark->n_kotay_sal : 0;
    $nBryarSarysalField = $mark ? $mark->n_bryar_sarysal : 0;
    $nmrayXwly2Field = $mark ? $mark->nmray_xwly_2 : 0;
    $nBryarXwly2Field = $mark ? $mark->n_bryar_xwly_2 : 0;
    $finalMark = $mark ? $mark->final_mark : 0;
    $season1 = $mark ? $mark->season1 : 0;
    $season2 = $mark ? $mark->season2 : 0;
    $totalSeason = $mark ? $mark->total_season : 0;
    $theorySarySal = $mark ? $mark->theory_sary_sal : 0;
    $practicallySarySal = $mark ? $mark->practically_sary_sal : 0;
    $nSarySal = $mark ? $mark->n_sary_sal : 0;
    $theoryXwly2 = $mark ? $mark->theory_xwly_2 : 0;
    $practicallyXwly2 = $mark ? $mark->practically_xwly_2 : 0;
    $subUnit = $mark ? ($mark->sub_unit ?? $subject['sub_unit'] ?? 0) : ($subject['sub_unit'] ?? 0);

    $studentMarks[$subject['id']] = [
        'mark_id' => $mark ? $mark->id : null,
        'season1' => $season1,
        'season2' => $season2,
        'total_season' => $totalSeason,
        'theory_sary_sal' => $theorySarySal,
        'practically_sary_sal' => $practicallySarySal,
        'n_sary_sal' => $nSarySal,
        'theory_xwly_2' => $theoryXwly2,
        'practically_xwly_2' => $practicallyXwly2,
        'n_kotay_sal' => $nKotaySalField,
        'n_bryar_sarysal' => $nBryarSarysalField,
        'nmray_xwly_2' => $nmrayXwly2Field,
        'n_bryar_xwly_2' => $nBryarXwly2Field,
        'sub_unit' => $subUnit,
        'final_mark' => $finalMark,
    ];
}


            return [
                'id' => $student->id,
                'serial_number' => $student->serial_number,
                'name' => $student->name,
                'group' => $student->group,
                'marks' => $studentMarks,
                'bord' => [
                    'note_bord_xwly_1' => $bordRecord->note_bord_xwly_1 ?? '',
                    'note_bord_xwly_2' => $bordRecord->note_bord_xwly_2 ?? '',
                    'result' => $bordRecord->result ?? 0,
                    'sum_unit_final_mark' => $bordRecord->sum_unit_final_mark ?? 0,
                    'unit_100' => $bordRecord->unit_100 ?? 0,
                ],
            ];
        });

        if ($trial === 'second_trial') {
            $studentsData = $studentsData->filter(function ($student) {
                $failedFirstTrial = false;
                foreach ($student['marks'] as $mark) {
                    $nKotaySal = floatval($mark['n_kotay_sal'] ?? 0);
                    $firstTrialFinal = $nKotaySal + floatval($mark['n_bryar_sarysal'] ?? 0);
                    
                    // If they failed this subject in the first trial, or have second trial marks
                    if (($nKotaySal > 0 && $firstTrialFinal < 50) || floatval($mark['nmray_xwly_2'] ?? 0) > 0) {
                        $failedFirstTrial = true;
                        break;
                    }
                }
                return $failedFirstTrial;
            })->values();
        }

        return [
            'className' => $class->class_name,
            'classNumeric' => $class->class_numeric ?? 100,
            'subjects' => $subjects,
            'students' => $studentsData,
        ];
    }

    public function recalculateAll(Request $request)
    {
        $validated = $request->validate([
            'education_year' => 'required|string',
            'class_id' => 'required|exists:grades,id',
        ]);

        $students = Student::where('class_id', $validated['class_id'])->get();

        $updated = 0;
        foreach ($students as $student) {
            $this->recalculateBordForStudent(
                $student->id,
                $validated['education_year'],
                $validated['class_id']
            );
            $updated++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$updated} خوێندکار نوێکرایەوە",
        ]);
    }

    public function recalculateAllSecondTrial(Request $request)
    {
        $validated = $request->validate([
            'education_year' => 'required|string',
            'class_id' => 'required|exists:grades,id',
        ]);

        $students = Student::where('class_id', $validated['class_id'])->get();

        $updated = 0;
        foreach ($students as $student) {
            $this->recalculateBordForStudent(
                $student->id,
                $validated['education_year'],
                $validated['class_id'],
                null,
                'second'
            );
            $updated++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$updated} خوێندکار نوێکرایەوە",
        ]);
    }

    // UPDATE NOTE (for both trials)
    public function updateBordNote(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'education_year' => 'required|string',
            'class_id' => 'required|exists:grades,id',
            'note' => 'nullable|string|max:255',
            'trial' => 'required|in:first,second',
        ]);

        $data = $this->recalculateBordForStudent(
            $validated['student_id'],
            $validated['education_year'],
            $validated['class_id'],
            $validated['note'],
            $validated['trial']
        );

        return response()->json([
            'success' => true,
            'message' => 'تێبینی نوێکرایەوە',
            'data' => $data,
        ]);
    }

    // RECALCULATE Bord for a single student
    private function recalculateBordForStudent($studentId, $educationYear, $classId, $note = null, $trial = null)
    {
        $student = Student::findOrFail($studentId);
        $class = Grade::findOrFail($classId);

        $marks = Mark::withoutGlobalScope(DepartmentScope::class)->where('student_id', $studentId)
            ->where('education_year', $educationYear)
            ->where('class_id', $classId)
            ->get();

        $sumUnitFinalMark = 0;
        $totalUnits = Subject::withoutGlobalScope(DepartmentScope::class)->where('subject_code', $classId)->sum('sub_unit');
        $allPassed = true;
        $hasMarks = false;

        foreach ($marks as $mark) {
            $markValue = 0;
            if ($trial === 'first' || $trial === null) {
                $markValue = floatval(($mark->final_mark??0));
            } elseif ($trial === 'second') {
                $markValue = floatval(($mark->final_mark??0));
            }
            $subUnit = floatval($mark->sub_unit ?? 0);
            $sumUnitFinalMark += ($markValue * $subUnit);

            if ($markValue > 0) {
                $hasMarks = true;
            }

            if ($markValue > 0 && $markValue < 50) {
                $allPassed = false;
            }
        }

        $classNumeric = floatval($class->class_numeric ?? 100);
        $weightedAvg = $totalUnits > 0 ? ($sumUnitFinalMark / $totalUnits) : 0;
        $unit100 = $weightedAvg * ($classNumeric / 100);

        $existingBord = Bord::withoutGlobalScope(DepartmentScope::class)->where('student_id', $studentId)
            ->where('education_year', $educationYear)
            ->first();

        $result = ($allPassed && $hasMarks) ? 1 : 0;

        $updateData = [
            'group' => $student->group,
            'class_id' => $classId,
            'department_id' => $student->department_id ?? $class->department_id,
            'result' => $result,
            'sum_unit_final_mark' => round($sumUnitFinalMark, 2),
            'unit_100' => round($unit100, 2),
        ];

        if ($note !== null && $trial !== null) {
            $noteField = $trial === 'first' ? 'note_bord_xwly_1' : 'note_bord_xwly_2';

            if (!$allPassed && $note === 'دەرچووە') {
                $updateData[$noteField] = null;
            } else {
                $updateData[$noteField] = $note;
            }
        } else {
            $trialsToProcess = $trial ? [$trial] : ['first', 'second'];
            
            foreach ($trialsToProcess as $currentTrial) {
                $failingSubjectNames = [];
                $bryarSubjectNames = [];
                
                $isPassedTrial = true;
                $hasMarksTrial = false;

                foreach ($marks as $mark) {
                    $subject = Subject::withoutGlobalScope(DepartmentScope::class)->find($mark->subject_id);
                    $subjectName = $subject ? $subject->name : '-';
                    
                    if ($currentTrial === 'first') {
                        $markValue = min(100, floatval($mark->n_kotay_sal ?? 0) + floatval($mark->n_bryar_sarysal ?? 0));
                        $bryarVal = floatval($mark->n_bryar_sarysal ?? 0);
                    } else {
                        $markValue = floatval($mark->final_mark ?? 0);
                        $bryarVal = floatval($mark->n_bryar_xwly_2 ?? 0);
                    }

                    if ($markValue > 0) {
                        $hasMarksTrial = true;
                    }

                    if ($markValue > 0 && $markValue < 50) {
                        $failingSubjectNames[] = $subjectName;
                        $isPassedTrial = false;
                    }

                    if ($bryarVal > 0) {
                        $bryarSubjectNames[] = $subjectName . '(' . $bryarVal . ')';
                    }
                }

                $resultTrial = ($isPassedTrial && $hasMarksTrial) ? 1 : 0;
                $noteParts = [];

                if ($currentTrial === 'second' && count($failingSubjectNames) === 1) {
                    $resultTrial = 1;
                    $updateData['result'] = 1;
                    $noteParts[] = 'دەرچووە بە پەڕینەوە لە بابەتی (' . $failingSubjectNames[0] . ')';
                    
                    if (count($bryarSubjectNames) > 0) {
                        $noteParts[] = 'دوای وەرگرتنی نمرەی بڕیار لە ' . implode('، ', $bryarSubjectNames);
                    }           
                } else {
                    if ($resultTrial === 1) {
                        if (count($bryarSubjectNames) > 0) {
                            $noteParts[] = 'دەرچووە بە وەرگرتنی نمرەی بڕیار لە ' . implode('، ', $bryarSubjectNames);
                        } else {
                            $noteParts[] = 'دەرچووە';
                        }
                    } else {
                        if (count($failingSubjectNames) > 0) {
                           $noteParts[] = 'کەووتوە لە: <br>' . implode('، ', $failingSubjectNames);


                        }
                        if (count($bryarSubjectNames) > 0) {
                                $noteParts[] = 'دوای وەرگرتنی نمرەی بڕیار لە ' . implode('، ', $bryarSubjectNames);
                        }
                    }
                }

                $noteField = $currentTrial === 'first' ? 'note_bord_xwly_1' : 'note_bord_xwly_2';
                
                if (count($noteParts) > 0) {
                    $updateData[$noteField] = implode(' | ', $noteParts);
                } else {
                    if ($existingBord) {
                        $existingNote = $currentTrial === 'first' ? $existingBord->note_bord_xwly_1 : $existingBord->note_bord_xwly_2;
                        $updateData[$noteField] = $existingNote === 'دەرچووە' ? null : $existingNote;
                    } else {
                        $updateData[$noteField] = null;
                    }
                }
            }
        }

        Bord::withoutGlobalScope(DepartmentScope::class)->updateOrCreate(
            [
                'student_id' => $studentId,
                'education_year' => $educationYear,
            ],
            $updateData
        );

        return [
            'sum_unit_final_mark' => round($sumUnitFinalMark, 2),
            'weighted_average' => round($weightedAvg, 2),
            'unit_100' => round($unit100, 2),
            'total_units' => $totalUnits,
            'result' => $result,
            'all_passed' => $allPassed,
            'note_bord_xwly_1' => $updateData['note_bord_xwly_1'] ?? null,
            'note_bord_xwly_2' => $updateData['note_bord_xwly_2'] ?? null,
        ];
    }

  



    // PRINT VIEWS

    public function firstTrialBordPrint(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');
        $group = $request->input('group', 'all');

        $data = $this->getBordData($educationYear, $classId, 'first_trial');

        if ($group !== 'all') {
            $data['students'] = collect($data['students'])->filter(function ($student) use ($group) {
                return $student['group'] === $group;
            })->values()->all();
        }

        return view('print.bord.print-first-trial', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'group' => $group,
        ]);
    }

    public function firstTrialEditBordPrint(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');
        $group = $request->input('group', 'all');

        $data = $this->getBordData($educationYear, $classId, 'first_trial');

        if ($group !== 'all') {
            $data['students'] = collect($data['students'])->filter(function ($student) use ($group) {
                return $student['group'] === $group;
            })->values()->all();
        }

        return view('print.bord.print-first-trial-edit', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'group' => $group,
        ]);
    }

    public function markWorkPrint(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');
        $group = $request->input('group', 'all');
        $markFilter = $request->input('mark_filter', 'season1');

        $allowedFilters = [
            'season1',
            'season2',
            'total_season',
            'theory_sary_sal',
            'practically_sary_sal',
            'n_sary_sal',
            'sum_kotay_sal',
            'sum_xwly_2',
            'pract_and_n_sary_sal',
            'empty',
        ];
        if (!in_array($markFilter, $allowedFilters, true)) {
            $markFilter = 'season1';
        }

        $data = $this->getBordData($educationYear, $classId, 'mark_work');

        if ($group !== 'all') {
            $data['students'] = collect($data['students'])->filter(function ($student) use ($group) {
                return $student['group'] === $group;
            })->values()->all();
        }

        if ($markFilter === 'sum_xwly_2') {
            $data['students'] = collect($data['students'])->filter(function ($student) {
                $failedFirstTrial = false;
                foreach ($student['marks'] as $mark) {
                    $nKotaySal = floatval($mark['n_kotay_sal'] ?? 0);
                    $firstTrialFinal = $nKotaySal + floatval($mark['n_bryar_sarysal'] ?? 0);
                    
                    if (($nKotaySal > 0 && $firstTrialFinal < 50) || floatval($mark['nmray_xwly_2'] ?? 0) > 0) {
                        $failedFirstTrial = true;
                        break;
                    }
                }
                return $failedFirstTrial;
            })->values()->all();
        }

        $markLabels = [
            'season1' => 'وەرزی یەکەم',
            'season2' => 'وەرزی دووەم',
            'total_season' => 'کۆی وەرزەکان',
            'theory_sary_sal' => 'تیۆری سەری ساڵ',
            'practically_sary_sal' => 'پڕاکتیکی سەری ساڵ',
            'n_sary_sal' => 'نمرەی سەری ساڵ',
            'sum_kotay_sal' => 'کۆی نمرەی کۆتایی ساڵ + بڕیار',
            'sum_xwly_2' => '٦٠ خوولی دوو',
            'pract_and_n_sary_sal' => 'پڕاکتیکی و نمرەی سەری ساڵ',
            'empty' => 'بۆردی بەتاڵ',
        ];

        return view('print.bord.print-mark-work', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'group' => $group,
            'markFilter' => $markFilter,
            'markLabel' => $markLabels[$markFilter],
        ]);
    }

    public function secondTrialBordPrint(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');
        $group = $request->input('group', 'all');

        // Get student IDs who have marks > 0 in second trial
        $studentIds = Mark::withoutGlobalScope(DepartmentScope::class)->where('education_year', $educationYear)
            ->where('class_id', $classId)
            ->where(function($q) {
                $q->where('n_kotay_sal', '<', 50)
                  ->Where('n_kotay_sal', '>', 0)
                  ->orWhere('nmray_xwly_2', '>', 0);
   
            })
            ->pluck('student_id')
            ->unique();

        $data = $this->getBordData($educationYear, $classId, 'second_trial');

        // Filter students with second trial marks
        $data['students'] = collect($data['students'])->filter(fn($student) => $studentIds->contains($student['id']))->values();

        if ($group !== 'all') {
            $data['students'] = $data['students']->filter(function ($student) use ($group) {
                return $student['group'] === $group;
            })->values();
        }

        return view('print.bord.print-second-trial', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'group' => $group,
        ]);
    }

    public function secondTrialEditBordPrint(Request $request)
    {
        $educationYear = $request->input('education_year');
        $classId = $request->input('class_id');
        $group = $request->input('group', 'all');

        // Get student IDs who have marks > 0 in second trial
        $studentIds = Mark::withoutGlobalScope(DepartmentScope::class)->where('education_year', $educationYear)
            ->where('class_id', $classId)
            ->where(function($q) {
                $q->where('n_kotay_sal', '<', 50)
                  ->Where('n_kotay_sal', '>', 0)
                  ->orWhere('nmray_xwly_2', '>', 0);
            })
            ->pluck('student_id')
            ->unique();

        $data = $this->getBordData($educationYear, $classId, 'second_trial');

        // Filter students with second trial marks
        $data['students'] = collect($data['students'])->filter(fn($student) => $studentIds->contains($student['id']))->values();

        if ($group !== 'all') {
            $data['students'] = $data['students']->filter(function ($student) use ($group) {
                return $student['group'] === $group;
            })->values();
        }

        return view('print.bord.print-second-trial-edit', [
            'educationYear' => $educationYear,
            'classId' => $classId,
            'className' => $data['className'],
            'classNumeric' => $data['classNumeric'],
            'subjects' => $data['subjects'],
            'students' => $data['students'],
            'group' => $group,
        ]);
    }




 public function manageResultPermissions(Request $request)
{
    $query = Student::with('class')
        ->orderBy('class_id')
        ->orderBy('group')
        ->orderBy('sort_name', 'asc');

    // search
    if ($request->filled('search')) {
        $search = $request->input('search');
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like',  $search . '%')
                ->orWhere('serial_number', 'like', '%' . $search . '%');
        });
    }

    if ($request->filled('class')) {
        $query->where('class_id', $request->class);
    }

    if ($request->filled('group')) {
        $query->where('group', $request->group);
    }

    if ($request->input('allow_show_result') !== null && $request->input('allow_show_result') !== '') {
        $query->where('allow_show_result', $request->allow_show_result);
    }

    if ($request->input('permition_result_view') !== null && $request->input('permition_result_view') !== '') {
        $query->where('permition_result_view', $request->permition_result_view);
    }

    // 🔹 filter show_result_at
    if ($request->input('show_result_at') === 'null') {
        $query->whereNull('show_result_at');
    } elseif ($request->input('show_result_at') === 'not_null') {
        $query->whereNotNull('show_result_at');
    } elseif ($request->input('show_result_at') === 'debtor_seen') {
        $query->whereNotNull('show_result_at')->where('accounting_status', 0);
    }

    $students = $query->paginate(60)->withQueryString();
    $classes = Grade::where('id', '!=', 10)->orderBy('id')->get();

    return Inertia::render('Bord/StudentManage', [
        'students'   => $students,
        'classes'    => $classes,
        'pagination' => $students->links()->toHtml(),
        'filters'    => $request->only([
            'search',
            'class',
            'group',
            'allow_show_result',
            'permition_result_view',
            'show_result_at',
        ]),
    ]);
}


public function updatePermission(Request $request)
{
    $updated = false;

    if ($request->has('permissions')) {
        foreach ($request->permissions as $id => $value) {
            Student::where('id', $id)->update([
                'allow_show_result' => $value ? 1 : 0
            ]);
        }
        $updated = true;
    }

    if ($request->has('permition_result_view')) {
        foreach ($request->permition_result_view as $id => $value) {
            Student::where('id', $id)->update([
                'permition_result_view' => $value ? 1 : 0
            ]);
        }
        $updated = true;
    }

    if ($updated) {
        return back()->with('success', 'ڕێگەپێدان بە سەرکەوتوویی نوێکرایەوە.');
    }

    $request->validate([
        'student_id' => 'required|integer|exists:students,id',
        'allow_show_result' => 'nullable|boolean',
        'permition_result_view' => 'nullable|boolean',
    ]);

    $student = Student::find($request->student_id);
    if ($request->has('allow_show_result')) {
        $student->allow_show_result = $request->allow_show_result;
    }
    if ($request->has('permition_result_view')) {
        $student->permition_result_view = $request->permition_result_view;
    }
    $student->save();

    return back()->with('success', 'ڕێگەپێدان بە سەرکەوتوویی نوێکرایەوە.');
}




public function studentMangePrint(Request $request)
{
    $query = Student::with('class')
        ->orderBy('class_id')
        ->orderBy('group')
        ->orderBy('sort_name', 'asc');

    // search
    if ($request->filled('search')) {
        $search = $request->input('search');
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', $search.'%')
              ->orWhere('serial_number', 'like', '%'.$search.'%');
        });
    }

    // class
    if ($request->filled('class')) {
        $query->where('class_id', $request->class);
    }

    // group
    if ($request->filled('group')) {
        $query->where('group', $request->group);
    }

    // allow_show_result
    if ($request->input('allow_show_result') !== null && $request->input('allow_show_result') !== '') {
        $query->where('allow_show_result', $request->allow_show_result);
    }

    // permition_result_view
    if ($request->input('permition_result_view') !== null && $request->input('permition_result_view') !== '') {
        $query->where('permition_result_view', $request->permition_result_view);
    }

    // show_result_at filter
    if ($request->input('show_result_at') === 'null') {
        $query->whereNull('show_result_at');
    } elseif ($request->input('show_result_at') === 'not_null') {
        $query->whereNotNull('show_result_at');
    } elseif ($request->input('show_result_at') === 'debtor_seen') {
        $query->whereNotNull('show_result_at')->where('accounting_status', 0);
    }

    // no pagination for print – get all
    $students = $query->get();

    $classes = Grade::where('id', '!=', 10)->orderBy('id')->get();

    return view('print.bord.print-student-mane', [
        'students' => $students,
        'classes'  => $classes,
    ]);
}

}
