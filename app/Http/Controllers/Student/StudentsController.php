<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Imports\StudentGraduationImport;
use App\Models\Attendance;
use App\Models\Bord;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\Quiz;
use App\Models\Scopes\DepartmentScope;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentMark;
use App\Models\Subject;  
use App\Models\FailSubjectMark;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\Rule;
class StudentsController extends Controller
{

public function adminResults(Request $request)
{
    /**
     * 1) Filters lists (keep as you had)
     */
    $settings = Setting::first();

    $availableYears = Bord::withoutGlobalScope(DepartmentScope::class)
        ->select('education_year')
        ->whereNotNull('education_year')
        ->distinct()
        ->orderBy('education_year', 'desc')
        ->pluck('education_year');

    $availableGroups = Student::query()
        ->select('group')
        ->whereNotNull('group')
        ->where('group', '!=', '')
        ->distinct()
        ->orderBy('group')
        ->pluck('group');

    /**
     * 2) Validate query params
     */
    $request->validate([
        'name' => ['nullable', 'string', 'max:100'],
        'class_id' => ['nullable', 'integer'],
        'education_year' => [
            'nullable',
            $availableYears->count()
                ? Rule::in($availableYears->toArray())
                : 'regex:/^\d{4}-\d{4}$/',
        ],
        'group' => [
            'nullable',
            $availableGroups->count()
                ? Rule::in($availableGroups->toArray())
                : 'string',
        ],
    ]);

    /**
     * 3) Default education year (auto)
     */
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1);
        $endDate   = Carbon::create($today->year + 1, 7, 30);
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1);
        $endDate   = Carbon::create($today->year, 7, 30);
    }
    $autoDefaultYear = $startDate->format('Y') . '-' . $endDate->format('Y');

    /**
     * 4) Read filters
     */
    $name    = $request->query('name');
    $classId = $request->query('class_id');
    $group   = $request->query('group');

    // selected year priority: request -> newest in Bord -> auto default
    $educationYear = $request->query('education_year')
        ?: ($availableYears->first() ?: $autoDefaultYear);

    /**
     * 5) Load students (NO marks/bord queries here)
     * Eager loading is the normal way to avoid N+1 queries in Laravel [web:8].
     */
    $students = Student::query()
        ->select(['id', 'name', 'class_id', 'group']) // add more columns only if you use them in UI
        ->with([
            'class:id,class_name',
            'class.subjects:id,name',
        ])
        ->when($name, fn ($q) => $q->where('name', 'like', '%' . $name . '%'))
        ->when($classId, fn ($q) => $q->where('class_id', $classId))
        ->when($group, fn ($q) => $q->where('group', $group))
        ->orderBy('class_id', 'asc')
        ->orderBy('group', 'asc')
        ->orderBy('name', 'asc')
        ->get();

    // If no students matched, return early (fast)
    if ($students->isEmpty()) {
        return Inertia::render('Marks/Admin/ResultsIndex', [
            'studentsResults' => [],
            'classes' => Grade::select('id', 'class_name')
                ->where('id', '!=', 10)
                ->orderBy('id')
                ->get(),
            'filters' => $request->only(['name', 'class_id', 'education_year', 'group']),
            'educationYear' => $educationYear,
            'availableYears' => $availableYears,
            'availableGroups' => $availableGroups,
            'autoDefaultYear' => $autoDefaultYear,
            'manager'         => $settings->manager ?? '',
            'signature_url'   => $settings->signature_image ? route('settings.signature') : null,
        ]);
    }

    $studentIds = $students->pluck('id')->all();
    $classIds   = $students->pluck('class_id')->unique()->values()->all();

    /**
     * 6) Load all marks in ONE query, then group in memory
     * Using whereIn is a standard Query Builder feature [web:7].
     */
    $marksByStudent = Mark::withoutGlobalScope(DepartmentScope::class)
        ->select([
            'student_id',
            'class_id',
            'education_year',
            'subject_id',
            'n_kotay_sal',
            'n_bryar_sarysal',
            'final_mark',
            'nmray_xwly_2',
            'n_bryar_xwly_2',
        ])
        ->whereIn('student_id', $studentIds)
        ->whereIn('class_id', $classIds)
        ->where('education_year', $educationYear)
        ->get()
        ->groupBy('student_id');

    /**
     * 7) Load all bord rows in ONE query, then key in memory
     */
    $bordsByStudentClass = Bord::withoutGlobalScope(DepartmentScope::class)
        ->select([
            'student_id',
            'class_id',
            'education_year',
            'result',
            'note_bord_xwly_1',
            'note_bord_xwly_2',
        ])
        ->whereIn('student_id', $studentIds)
        ->whereIn('class_id', $classIds)
        ->where('education_year', $educationYear)
        ->get()
        ->keyBy(fn ($b) => $b->student_id . '-' . $b->class_id);

    /**
     * 7b) Load all fail subject marks in ONE query, then group in memory
     */
    $failMarksByStudent = FailSubjectMark::query()
        ->with('subject')
        ->whereIn('student_id', $studentIds)
        ->where('education_year', $educationYear)
        ->get()
        ->groupBy('student_id');

    /**
     * 8) Build results (NO DB calls inside this loop)
     */
    $data = $students->map(function ($student) use ($marksByStudent, $bordsByStudentClass, $failMarksByStudent) {
        if (!$student->class) return null;

        $studentMarks = ($marksByStudent->get($student->id) ?? collect())
            ->where('class_id', $student->class_id)
            ->keyBy('subject_id');

        $bord = $bordsByStudentClass->get($student->id . '-' . $student->class_id);

        $showNoteXwly2 = false;

        $results = $student->class->subjects->map(function ($subject) use ($studentMarks, &$showNoteXwly2) {
            $mark = $studentMarks->get($subject->id);

            if ($mark && (($mark->nmray_xwly_2 ?? 0) + ($mark->n_bryar_xwly_2 ?? 0) > 0)) {
                $showNoteXwly2 = true;
            }

            $first  = ($mark->n_kotay_sal ?? 0) + ($mark->n_bryar_sarysal ?? 0);
            $second = $mark->final_mark ?? 0;

            $hasSecond = ($first > 0 && $first < 50 && $second > 0);
            $final = $hasSecond ? $second : $first;

            return [
                'subject_id' => $subject->id,
                'subject_name' => $subject->name,
                'first_trial_mark' => $first,
                'second_trial_mark' => $hasSecond ? $second : null,
                'has_second_trial' => $hasSecond,
                'board_final_mark' => $final,
                'is_fail_subject' => false,
            ];
        });

        // Merge fail subject marks (عوبوور)
        $studentFailMarks = $failMarksByStudent->get($student->id) ?? collect();
        $failResults = $studentFailMarks->map(function ($failMark) use (&$showNoteXwly2) {
            $hasSecond = ($failMark->nmray_xwly_2 ?? 0) > 0;
            if ($hasSecond) {
                $showNoteXwly2 = true;
            }

            $first = ($failMark->n_kotay_sal ?? 0);
            $second = $hasSecond ? ($failMark->nmray_xwly_2 ?? 0) : null;
            $final = $failMark->final_mark ?? ($hasSecond ? $second : $first);

            return [
                'subject_id' => $failMark->subject_id,
                'subject_name' => ($failMark->subject->name ?? 'بابەت') . ' - (عبور)',
                'first_trial_mark' => $first,
                'second_trial_mark' => $second,
                'has_second_trial' => $hasSecond,
                'board_final_mark' => $final,
                'is_fail_subject' => true,
            ];
        });

        $results = $results->concat($failResults);

        return [
            'student' => $student,
            'results' => $results,
            'bordResult' => $bord->result ?? 0,
            'note_bord_xwly_1' => $bord->note_bord_xwly_1 ?? null,
            'note_bord_xwly_2' => $bord->note_bord_xwly_2 ?? null,
            'show_note_xwly_2' => $showNoteXwly2,
        ];
    })->filter()->values();

    /**
     * 9) Return Inertia
     */
    return Inertia::render('Marks/Admin/ResultsIndex', [
        'studentsResults' => $data,
        'classes' => Grade::select('id', 'class_name')
            ->where('id', '!=', 10)
            ->orderBy('id')
            ->get(),
        'filters' => $request->only(['name', 'class_id', 'education_year', 'group']),
        'educationYear' => $educationYear,
        'availableYears' => $availableYears,
        'availableGroups' => $availableGroups,
        'autoDefaultYear' => $autoDefaultYear,
        'manager'         => $settings->manager ?? '',
        'signature_url'   => $settings->signature_image ? route('settings.signature') : null,
    ]);
}

public function s_attendanceReport($subjectId)
{
    $subject = Subject::findOrFail($subjectId);
    $student = Student::where('user_id', Auth::id())
        ->with('class.subjects')
        ->firstOrFail();

    $allowedSubjectIds = $student->class ? $student->class->subjects->pluck('id')->toArray() : [];

    if (!in_array($subject->id, $allowedSubjectIds)) {
        abort(403, 'ببورە، ئەم بابەتە پەیوەندیت پێەوە نییە!');
    }

        $today = Carbon::today();

        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();   // 1-Aug-this year
            $endDate   = Carbon::create($today->year + 1, 7, 30)->endOfDay(); // 30-Jul-next year
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay(); // 1-Aug-last year
            $endDate   = Carbon::create($today->year, 7, 30)->endOfDay();       // 30-Jul-this year
        }

    $attendances = Attendance::with('teacher.user')
        ->where('student_id', $student->id)
        ->where('subject_id', $subject->id)
        ->where('class_id', $student->class_id)
        ->whereBetween('date', [$startDate, $endDate]) 
        ->orderBy('created_at', 'desc')
        ->get();

    $totalLessons  = $attendances->count();
    $totalDuration = $attendances->sum('lesson_duration');

    return Inertia::render('Student_Pages/Attendance_report', compact(
        'attendances',
        'subject',
        'totalLessons',
        'totalDuration'
    ));
}



public function subjects()
{
    $student = Student::where('user_id', Auth::id())
                      ->with('class.subjects')
                      ->first();

    if (!$student) {
        return response()->json(['error' => 'خوێندکار نەدۆزرایەوە'], 404);
    }

    $subjects = $student->class ? $student->class->subjects : collect();

    $today = Carbon::today();


        $today = Carbon::today();

        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();   // 1-Aug-this year
            $endDate   = Carbon::create($today->year + 1, 7, 30)->endOfDay(); // 30-Jul-next year
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay(); // 1-Aug-last year
            $endDate   = Carbon::create($today->year, 7, 30)->endOfDay();       // 30-Jul-this year
        }
    // 🔹 Attendance calculations (only in the range)
    $attendanceQuery = Attendance::where('student_id', $student->id)
        ->where('class_id', $student->class_id)
        ->whereBetween('date', [$startDate, $endDate])->get();

    $totalRecords  = $attendanceQuery->count();
    $totalDuration = $attendanceQuery->sum('lesson_duration');

    $absentByDay = $totalDuration > 0 ? ($totalDuration / 60 / 3.5) : 0;

    // Messages
    $warning_message = '';
    $color_message   = 'green';

    if ($absentByDay == 0) {
        $warning_message = 'سووپاس بۆ ئامادەبوونت لە وانەکانت.';
        $color_message   = 'green';
    } elseif ($absentByDay > 0 && $absentByDay <= 10) {
        $warning_message = 'ئاگاداری یەکەم، تکایە باشتر ئامادەبە بۆ وانەکانت.';
        $color_message   = 'yellow';
    } elseif ($absentByDay > 10 && $absentByDay <= 20) {
        $warning_message = 'ئاگاداری دووەم، تکایە ئامادەبە بۆ وانەکانت لەکاتی خۆیدا.';
        $color_message   = 'yellow';
    } elseif ($absentByDay > 20) {
        $warning_message = 'ئاگاداری کۆتای، تکایە سەردانی بەشی ئیدارە بکە.';
        $color_message   = 'red';
    }

    return Inertia::render('Student_Pages/Subject', compact(
        'student',
        'subjects',
        'totalRecords',
        'totalDuration',
        'absentByDay',
        'warning_message',
        'color_message'
    ));
}



public function fees()
{
    $student = Student::where('user_id', Auth::id())
                ->with(['fees.payments', 'class'])
                ->first();

    $fees = $student ? $student->fees : collect();

    // Calculate totals
    $totalLoan = $fees->sum(function ($fee) {
        return $fee->amount - $fee->paid_amount;
    });

    $totalPaid = $fees->sum(function ($fee) {
        return $fee->paid_amount;
    });

    $totalAmount = $fees->sum(function ($fee) {
        return $fee->amount;
    });

    $years_educations = $fees->count();

     return Inertia::render('Student_Pages/Fees', compact('student', 'fees', 'totalLoan', 'totalPaid', 'totalAmount', 'years_educations'));
}


public function downloadTemplate()
{
    $path = storage_path('app/private/templete-import/graduation_student.xlsx');

    if (!file_exists($path)) {
        abort(404, 'فایلی نموونەیی ئێکزڵ نەدۆزرایەوە.');
    }

    return response()->download($path, 'graduation_student.xlsx');
}

public function import(Request $request)
{
    $request->validate([
        'file'          => 'required|mimes:xlsx,xls',
        'department_id' => 'nullable|exists:departments,id',
    ]);

    $import = new StudentGraduationImport($request->input('department_id'));

    Excel::import($import, $request->file('file'));

    if (!empty($import->errors)) {
        return back()->withErrors($import->errors);
    }

    return back()->with('success', 'خوێندکارە دەرچووەکان بەسەرکەووتووی تۆمارکران ');
}

public function quizzes($subjectId)
{
    $student = Student::where('user_id', Auth::id())
        ->with('class.subjects')
        ->firstOrFail();

    $subject = Subject::findOrFail($subjectId);

    $allowedSubjectIds = $student->class ? $student->class->subjects->pluck('id')->toArray() : [];

    if (!in_array($subject->id, $allowedSubjectIds)) {
        abort(403, 'ببورە، ئەم بابەتە پەیوەندیت پێەوە نییە!');
    }

    // Determine academic year date range
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }

    // Get student's group
    $studentGroup = $student->group;

    // Get all quizzes for this subject and grade within academic year
    $allQuizzes = Quiz::where('subject_id', $subject->id)
        ->where('grade_id', $student->class_id)
        ->whereBetween('quiz_date', [$startDate, $endDate])
        ->orderBy('quiz_date', 'desc')
        ->get();

    // Filter quizzes: only show quizzes where at least one student from the same group has a mark
    $filteredQuizzes = $allQuizzes->filter(function($quiz) use ($studentGroup) {
        if (!$studentGroup) {
            return true; // If student has no group, show all quizzes
        }
        
        // Check if any student with the same group has a mark for this quiz
        $hasStudentFromGroup = StudentMark::where('quiz_id', $quiz->id)
            ->whereHas('student', function($q) use ($studentGroup) {
                $q->where('group', $studentGroup);
            })
            ->exists();
        
        return $hasStudentFromGroup;
    });

    // Calculate TOTAL quiz marks for each season (only for filtered quizzes)
    $season1TotalQuizMarks = $filteredQuizzes->where('season', 's1')->sum('quiz_mark') ?? 0;
    $season2TotalQuizMarks = $filteredQuizzes->where('season', 's2')->sum('quiz_mark') ?? 0;

    // Map quizzes with calculations
    $mappedQuizzes = $filteredQuizzes->map(function($quiz) use ($student, $season1TotalQuizMarks, $season2TotalQuizMarks) {
        // Get the current student's mark
        $mark = StudentMark::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->first();
        
        // Calculate percentage of individual quiz
        $quizPercentage = $mark && $quiz->quiz_mark > 0 
            ? round(($mark->mark / $quiz->quiz_mark) * 100, 2) 
            : 0;

        // Calculate percentage of TOTAL QUIZ MARKS
        $totalQuizMarks = $quiz->season === 's1' ? $season1TotalQuizMarks : $season2TotalQuizMarks;
        $percentageOfTotal = $mark && $totalQuizMarks > 0
            ? round(($mark->mark / $totalQuizMarks) * 100, 2)
            : 0;
        
        $passMark = $quiz->quiz_mark / 2;
        
        return [
            'id' => $quiz->id,
            'title' => $quiz->quiz_title,
            'date' => $quiz->quiz_date->format('Y-m-d'),
            'formatted_date' => $quiz->quiz_date->format('d/m/Y'),
            'total_marks' => $quiz->quiz_mark,
            'pass_mark' => $passMark,
            'season' => $quiz->season,
            'completed' => $mark ? true : false,
            'marks_obtained' => $mark ? $mark->mark : 0,
            'percentage' => $mark ? $quizPercentage : 0,
            'percentage_of_total' => $percentageOfTotal,
            'status' => $mark ? ($mark->mark >= $passMark ? 'pass' : 'fail') : null,
        ];
    });

    // Separate quizzes by season
    $s1Quizzes = $mappedQuizzes->where('season', 's1')->values();
    $s2Quizzes = $mappedQuizzes->where('season', 's2')->values();

    // Calculate S1 totals
    $s1TotalMarksObtained = $s1Quizzes->where('completed', true)->sum('marks_obtained') ?? 0;
    $s1TotalPossibleMarks = $s1Quizzes->where('completed', true)->sum('total_marks') ?? 0;
    $s1TotalQuizMarks = $season1TotalQuizMarks;
    $s1PercentageOfTotal = $season1TotalQuizMarks > 0 
        ? round(($s1TotalMarksObtained / $season1TotalQuizMarks) * 100, 2)
        : 0;
    $s1CompletedCount = $s1Quizzes->where('completed', true)->count();
    $s1TotalCount = $s1Quizzes->count();

    // Calculate S2 totals
    $s2TotalMarksObtained = $s2Quizzes->where('completed', true)->sum('marks_obtained') ?? 0;
    $s2TotalPossibleMarks = $s2Quizzes->where('completed', true)->sum('total_marks') ?? 0;
    $s2TotalQuizMarks = $season2TotalQuizMarks;
    $s2PercentageOfTotal = $season2TotalQuizMarks > 0 
        ? round(($s2TotalMarksObtained / $season2TotalQuizMarks) * 100, 2)
        : 0;
    $s2CompletedCount = $s2Quizzes->where('completed', true)->count();
    $s2TotalCount = $s2Quizzes->count();

    return Inertia::render('Student_Pages/Quiz', [
        'subject' => $subject,
        'studentGroup' => $studentGroup,
        's1Quizzes' => $s1Quizzes,
        's2Quizzes' => $s2Quizzes,
        's1TotalMarksObtained' => $s1TotalMarksObtained,
        's1TotalPossibleMarks' => $s1TotalPossibleMarks,
        's1TotalQuizMarks' => $s1TotalQuizMarks,
        's1PercentageOfTotal' => $s1PercentageOfTotal,
        's1CompletedCount' => $s1CompletedCount,
        's1TotalCount' => $s1TotalCount,
        's2TotalMarksObtained' => $s2TotalMarksObtained,
        's2TotalPossibleMarks' => $s2TotalPossibleMarks,
        's2TotalQuizMarks' => $s2TotalQuizMarks,
        's2PercentageOfTotal' => $s2PercentageOfTotal,
        's2CompletedCount' => $s2CompletedCount,
        's2TotalCount' => $s2TotalCount,
    ]);
}


public function marks()
{
     $settings = Setting::first();
     if ($settings && $settings->allow_student_show_marks==0) {
         return redirect()->route('home')->with('error', 'ناتوانیت سەیری نمرەکان بکەیت لە ئێستادا');
     }

    $student = Student::where('user_id', Auth::id())
        ->with('class')
        ->firstOrFail();

    if ($student->allow_show_result != 1) {
        return redirect()->route('home')->with('error', 'ناتوانیت کارتی ئەنجام ببینیت لە ئێستادا');
    }    

    if (!$student->class) {
        return Inertia::render('Student_Pages/Marks', [
            'student' => $student,
            'subjects' => collect(),
            'message' => 'هیچ پۆلێک بۆ ئەم خوێندکارە تۆمار نەکراوە'
        ]);
    }

    // Determine education year
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1);
        $endDate = Carbon::create($today->year + 1, 7, 30);
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1);
        $endDate = Carbon::create($today->year, 7, 30);
    }
    $educationYear = $startDate->format('Y') . '-' . $endDate->format('Y');

    // Get all subjects for the student's class
    $classSubjects = $student->class->subjects()
        ->with('teacher.user')
        ->orderBy('sort')
        ->get();

    $marks = Mark::where('student_id', $student->id)
        ->where('class_id', $student->class_id)
        ->where('education_year', $educationYear)
        ->get()
        ->keyBy('subject_id');

    $subjectsWithMarks = $classSubjects->map(function($subject) use ($marks, $student, $educationYear) {
        $mark = $marks->get($subject->id);

        return [
            'subject_name' => $subject->name,
            'subject_code' => $subject->subject_code,
            'teacher_name' => $subject->teacher->user->name ?? 'بەبێ مامۆستا',
            'has_practical' => $subject->practically == 1, // ADD THIS
            // Only the fields you requested
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'teacher_id' => $mark->teacher_id ?? $subject->teacher_id,
            'class_id' => $student->class_id,
            'education_year' => $educationYear,
            'rozhana_s1' => $mark->rozhana_s1 ?? 0,
            'practically_s1' => $mark->practically_s1 ?? 0,
            'theory_s1' => $mark->theory_s1 ?? 0,
            'chalaky_s1' => $mark->chalaky_s1 ?? 0,
            'season1' => $mark->season1 ?? 0,
            'rozhana_s2' => $mark->rozhana_s2 ?? 0,
            'practically_s2' => $mark->practically_s2 ?? 0,
            'theory_s2' => $mark->theory_s2 ?? 0,
            'chalaky_s2' => $mark->chalaky_s2 ?? 0,
            'season2' => $mark->season2 ?? 0,
            'total_season' => $mark->total_season ?? 0,
        ];
    });

    return Inertia::render('Student_Pages/Marks', [
        'student' => $student,
        'subjects' => $subjectsWithMarks,
        'educationYear' => $educationYear,
    ]);
}




public function result()
{
    $student = Student::where('user_id', Auth::id())
        ->with('class.subjects')
        ->firstOrFail();

    // Permission: only show if allowed
    if ($student->allow_show_result != 1 || $student->permition_result_view != 1 || $student->library_status != 1 || $student->accounting_status != 1) {
        return redirect()->route('home')->with('error', 'ناتوانیت کارتی ئەنجام ببینیت لە ئێستادا');
    }

    // Stage 3 students must first complete future-stage choices (if form is enabled)
    if ((int) $student->class_id === 3) {
        $closesAt = Setting::first()?->future_stage_closes_at;
        $futureStageEnabled = $closesAt && Carbon::now()->lt($closesAt);

        if ($futureStageEnabled) {
            $educationYear = $this->currentEducationYear();
            $hasChoice = \App\Models\FutureStageChoice::where('student_id', $student->id)
                ->where('education_year', $educationYear)
                ->whereNotNull('choice_1')
                ->whereNotNull('choice_2')
                ->whereNotNull('choice_3')
                ->exists();

            if (!$hasChoice) {
                return redirect()->route('student.future-stage.create')
                    ->with('error', 'تکایە سەرەتا هەڵبژاردنی قۆناغی داهاتوو تەواو بکە، پاشان دەتوانیت ئەنجامەکان ببینیت.');
            }
        }
    }

    if (!$student->class) {
        return back()->with('error', 'هیچ پۆلێک بۆ ئەم خوێندکارە تۆمار نەکراوە');
    }

    // Detect education year (same as marks())
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1);
        $endDate   = Carbon::create($today->year + 1, 7, 30);
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1);
        $endDate   = Carbon::create($today->year, 7, 30);
    }
    $educationYear = $startDate->format('Y') . '-' . $endDate->format('Y');

    $settings = Setting::first();



     $student->show_result_at = Carbon::now();
    $student->save();


    // All subjects of student's class
    $classSubjects = $student->class->subjects()
        ->orderBy('sort')
        ->get();

    // All marks for this student/class/year
    $marks = Mark::where('student_id', $student->id)
        ->where('class_id', $student->class_id)
        ->where('education_year', $educationYear)
        ->get()
        ->keyBy('subject_id');

    // Single Bord row (overall board result + notes)
    $bord = Bord::where('student_id', $student->id)
        ->where('class_id', $student->class_id)
        ->where('education_year', $educationYear)
        ->first();

    $showNoteXwly2 = false;

    // Build board rows (per subject)
    $results = $classSubjects->map(function ($subject) use ($marks, $student, $educationYear, &$showNoteXwly2) {
        $mark = $marks->get($subject->id);

        if ($mark && (($mark->nmray_xwly_2 ?? 0) + ($mark->n_bryar_xwly_2 ?? 0) > 0)) {
            $showNoteXwly2 = true;
        }

        // 1) first trial = n_kotay_sal + n_bryar_sarysal
        $n_kotay_sal     = $mark->n_kotay_sal     ?? 0;
        $n_bryar_sarysal = $mark->n_bryar_sarysal ?? 0;
        $firstTrialMark  = $n_kotay_sal + $n_bryar_sarysal;

        // 2) second trial = final_mark column
        $secondTrialMark = $mark->final_mark ?? 0;

        // 3) has second trial: first trial in (0,50) and final_mark > 0
        $hasSecondTrial  = ($firstTrialMark > 0 && $firstTrialMark < 50 && $secondTrialMark > 0);

        // 4) board mark used in final result column
        $boardMark       = $hasSecondTrial ? $secondTrialMark : $firstTrialMark;

        return [
            'student_id'        => $student->id,
            'group'             => $student->group,
            'class_id'          => $student->class_id,
            'education_year'    => $educationYear,

            'subject_id'        => $subject->id,
            'subject_name'      => $subject->name,
            'subject_code'      => $subject->subject_code,      
            'first_trial_mark'  => $firstTrialMark,
            'second_trial_mark' => $hasSecondTrial ? $secondTrialMark : null,
            'has_second_trial'  => $hasSecondTrial,
            'board_final_mark'  => $boardMark,
            'is_fail_subject'   => false,
        ];
    });

    // Merge fail subject marks (عوبوور) for this student
    $studentFailMarks = FailSubjectMark::with('subject')
        ->where('student_id', $student->id)
        ->where('education_year', $educationYear)
        ->get();

    $failResults = $studentFailMarks->map(function ($failMark) use (&$showNoteXwly2) {
        $hasSecond = ($failMark->nmray_xwly_2 ?? 0) > 0;
        if ($hasSecond) {
            $showNoteXwly2 = true;
        }

        $first = ($failMark->n_kotay_sal ?? 0);
        $second = $hasSecond ? ($failMark->nmray_xwly_2 ?? 0) : null;
        $final = $failMark->final_mark ?? ($hasSecond ? $second : $first);

        return [
            'student_id'        => $failMark->student_id,
            'group'             => $failMark->student->group ?? null,
            'class_id'          => $failMark->class_id ?? null,
            'education_year'    => $failMark->education_year,

            'subject_id'        => $failMark->subject_id,
            'subject_name'      => ($failMark->subject->name ?? 'بابەت') . ' - (عبور)',
            'subject_code'      => $failMark->subject->subject_code ?? null,
            'first_trial_mark'  => $first,
            'second_trial_mark' => $second,
            'has_second_trial'  => $hasSecond,
            'board_final_mark'  => $final,
            'is_fail_subject'   => true,
        ];
    });

    $results = $results->concat($failResults);

    return Inertia::render('Student_Pages/Result', [
        'student'           => $student,
        'results'           => $results,
        'bordResult'        => $bord->result ?? 0,
        'note_bord_xwly_1'  => $bord->note_bord_xwly_1 ?? null,
        'note_bord_xwly_2'  => $bord->note_bord_xwly_2 ?? null,
        'show_note_xwly_2'  => $showNoteXwly2,
        'educationYear'     => $educationYear,
        'manager'           => $settings->manager ?? '',
        'signature_url'     => $settings->signature_image ? route('settings.signature') : null,
    ]);
}


 private function currentEducationYear(): string
{
    $today = Carbon::now();
    $startYear = $today->month >= 8 ? $today->year : $today->year - 1;

    return $startYear . '-' . ($startYear + 1);
}

}