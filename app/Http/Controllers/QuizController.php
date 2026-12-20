<?php

namespace App\Http\Controllers;

use App\Exports\QuizStatisticsExport;
use App\Models\Department;
use Illuminate\Support\Facades\Session;
use App\Models\Grade;
use App\Models\Quiz;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentMark;
use App\Models\Subject;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class QuizController extends Controller
{
    /**
     * Display a listing of the resource.
     */
public function index(Subject $subject)
{
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }

    $quizzes = Quiz::with([
        'teacher',
        'subject',
        'grade',
        'studentMarks.student',
    ])
        ->where('subject_id', $subject->id)
        ->whereBetween('quiz_date', [$startDate, $endDate])
        ->orderBy('group')
        ->orderBy('quiz_date', 'asc')

        ->get()
        ->map(function ($quiz) {
            return [
                'id' => $quiz->id,
                'quiz_title'  => $quiz->quiz_title ?? '',
                'quiz_mark'   => $quiz->quiz_mark ?? '',
                'group'=>$quiz->group ?? '',
                'quiz_date'    => $quiz->quiz_date->format('Y-m-d'),
                'season' => $quiz->season,
                'student_marks' => $quiz->studentMarks
                    ->sortBy('student.name')  
                    ->values()  
                    ->map(function ($mark) {
                        return [
                            'id' => $mark->id,
                            'student_name' => $mark->student->name ?? '',
                            'student_group' => $mark->student->group ?? '',
                            'mark' => $mark->mark,
                        ];
                    }),
            ];
        });

    return Inertia::render('Quiz/Index', [
        'subject_id' => $subject->id,
        'quizzes' => $quizzes,
        'subject' => $subject->name,
        'class_name' => optional($subject->grades->first())->class_name,
    ]);
}


    public function create($id)
    {
        $teacherId = Auth::id();
        $teacher = Teacher::with('user')->where('user_id', $teacherId)->firstOrFail();
        $subject = Subject::where('id', $id)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $classId = $subject->grade_id ?? optional($subject->grades->first())->id;

        if (!$classId) {
            return back()->with('error', 'هیچ پۆلێک بەم بابەتە نەوەستراوە.');
        }
        $students = Student::forDepartment()->where('class_id', $classId)
            ->orderBy('group')
            ->orderBy('sort_name', 'asc')
            ->get();

        $groups = $students->pluck('group')->unique()->values();

        // Get grade info
        $grade = Grade::where('id', $classId)->first();
        $season = Setting::first()->season;

        return Inertia::render('Quiz/Create', [
            'teacher' => $teacher,
            'subject' => $subject,
            'students' => $students,
            'grade' => $grade,
            'groups' => $groups, 
            'season' => $season,
        ]);
    }


public function store(Request $request, $subjectId)
{
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }
    
    $validated = $request->validate([
        'quiz_date' => 'required|date',
        'quiz_title' => 'required|string|max:255',
        'quiz_mark' => 'required|integer|min:1|max:10',
        'student_marks' => 'required|array|min:1',
        'season' => 'required|string|in:s1,s2',
        'teacher_id' => 'required|exists:teachers,id',
        'grade_id' => 'required|exists:grades,id',
        'subject_id' => 'required|exists:subjects,id',
        'group' => 'required|string', 
        'student_marks.*.student_id' => 'required|exists:students,id',
        'student_marks.*.mark' => 'nullable|integer|min:0|max:' . $request->quiz_mark,
    ], [
        'quiz_date.required' => 'تکایە بەرواری کویز دیاری بکە',
        'quiz_title.required' => 'تکایە ناونیشانی کویز بنووسە',
        'quiz_mark.required' => 'تکایە نمرەی گشتی دیاری بکە',
        'season.required' => 'تکایە وەرزی خوێندن دیاری بکە',
        'group.required' => 'تکایە گرووپ هەڵبژێرە',
        'quiz_mark.min' => 'نمرەی گشتی نابێت کەمتر لە ١ بێت',
        'quiz_mark.max' => 'نمرەی گشتی نابێت زیاتر لە ١٠ بێت',
        'student_marks.required' => 'تکایە بەلایەنیکەمەوە نمرەیەکی خوێندکار داخڵ بکە',
        'student_marks.*.mark.max' => 'نمرە نابێت زیاتر لە نمرەی گشتی بێت',
    ]);

    if ($validated['quiz_date'] < $startDate || $validated['quiz_date'] > $endDate) {
        return back()->with('error', 'تکایە بەرواری کویز لە ماوەی ساڵی خوێندن بنووسە');
    }

    DB::transaction(function () use ($validated, $subjectId) {
        $subject = Subject::withoutGlobalScopes()->find($subjectId);
        $departmentId = $subject->department_id ?? null;

        // Create Quiz with group
        $quiz = Quiz::create([
            'quiz_date' => $validated['quiz_date'],
            'quiz_title' => $validated['quiz_title'],
            'quiz_mark' => $validated['quiz_mark'] ?? 10,
            'teacher_id' => $validated['teacher_id'],
            'season' => $validated['season'],
            'subject_id' => $validated['subject_id'],
            'grade_id' => $validated['grade_id'],
            'group' => $validated['group'],
            'department_id' => $departmentId,
        ]);

        // Create Student Marks
        foreach ($validated['student_marks'] as $sm) {
            if ($sm['mark'] !== '' && $sm['mark'] !== null) {
                StudentMark::create([
                    'quiz_id' => $quiz->id,
                    'student_id' => $sm['student_id'],
                    'mark' => $sm['mark'],
                    'department_id' => $departmentId,
                ]);
            }
        }
    });

    return redirect()->route('teacher.subject.quizzes', ['subject' => $subjectId])
        ->with('success', 'نمرەکان بە سەرکەوتوویی تۆمارکران!');
}

public function createJoint(Request $request)
{
    $teacherId = Auth::id();
    $teacher = Teacher::with('user')->where('user_id', $teacherId)->firstOrFail();

    $subjectIds = $request->input('subjects', []);
    if (empty($subjectIds)) {
        return back()->with('error', 'هیچ بابەتێک دیاری نەکراوە.');
    }

    $subjects = Subject::with('grades')
        ->whereIn('id', $subjectIds)
        ->where('teacher_id', $teacher->id)
        ->get();

    if ($subjects->isEmpty()) {
        return back()->with('error', 'هیچ بابەتێکی ڕێگەپێدراو نەدۆزرایەوە.');
    }

    $classIds = $subjects->map(function ($subject) {
        return $subject->grade_id ?? optional($subject->grades->first())->id;
    })->filter();

    $students = Student::forDepartment()->whereIn('class_id', $classIds)
        ->with('class')
        ->orderBy('class_id', 'asc')
        ->orderBy('group', 'asc')
        ->orderBy('sort_name', 'asc')
        ->get()
        ->map(function ($student) use ($subjects) {
            $subject = $subjects->firstWhere('grade_id', $student->class_id)
                ?: $subjects->first(function ($s) use ($student) {
                    return $s->grades->contains('id', $student->class_id);
                });
            $student->subject_id = $subject ? $subject->id : null;
            $student->department_name = $student->class->class_name ?? 'نەزانراو';
            return $student;
        });

    // Build structured group options per class: { key: "1_A", class_id: 1, class_name: "یەکەم", group: "A", label: "A یەکەم" }
    $classGroups = [];
    foreach ($subjects as $subject) {
        $classId = $subject->grade_id ?? optional($subject->grades->first())->id;
        $className = optional($subject->grades->first())->class_name ?? 'دیارینەکراو';

        if (!$classId) continue;

        $subjectStudents = $students->where('class_id', $classId);
        $groupsForClass = $subjectStudents->pluck('group')->filter()->unique()->sort()->values();

        foreach ($groupsForClass as $grp) {
            $key = $classId . '_' . $grp;
            if (!isset($classGroups[$key])) {
                $classGroups[$key] = [
                    'key' => $key,
                    'class_id' => $classId,
                    'class_name' => $className,
                    'group' => $grp,
                    'label' => $grp . ' ' . $className,
                ];
            }
        }
    }
    $classGroups = array_values($classGroups);

    $groups = $students->pluck('group')->filter()->unique()->values();
    $season = Setting::first()->season ?? 's1';

    return Inertia::render('Quiz/CreateJoint', [
        'teacher' => $teacher,
        'subjects' => $subjects,
        'students' => $students,
        'groups' => $groups,
        'classGroups' => $classGroups,
        'season' => $season,
    ]);
}

public function storeJoint(Request $request)
{
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }

    $validated = $request->validate([
        'quiz_date' => 'required|date',
        'quiz_title' => 'required|string|max:255',
        'quiz_mark' => 'required|integer|min:1|max:10',
        'student_marks' => 'required|array|min:1',
        'season' => 'required|string|in:s1,s2',
        'teacher_id' => 'required|exists:teachers,id',
        'subjects' => 'required|array|min:1',
        'group' => 'required|string',
        'selected_class_groups' => 'nullable|array',
        'student_marks.*.student_id' => 'required|exists:students,id',
        'student_marks.*.mark' => 'nullable|integer|min:0|max:' . $request->quiz_mark,
    ], [
        'quiz_date.required' => 'تکایە بەرواری کویز دیاری بکە',
        'quiz_title.required' => 'تکایە ناونیشانی کویز بنووسە',
        'quiz_mark.required' => 'تکایە نمرەی گشتی دیاری بکە',
        'season.required' => 'تکایە وەرزی خوێندن دیاری بکە',
        'group.required' => 'تکایە گرووپ هەڵبژێرە',
        'quiz_mark.min' => 'نمرەی گشتی نابێت کەمتر لە ١ بێت',
        'quiz_mark.max' => 'نمرەی گشتی نابێت زیاتر لە ١٠ بێت',
        'student_marks.required' => 'تکایە بەلایەنیکەمەوە نمرەیەکی خوێندکار داخڵ بکە',
        'student_marks.*.mark.max' => 'نمرە نابێت زیاتر لە نمرەی گشتی بێت',
    ]);

    if ($validated['quiz_date'] < $startDate || $validated['quiz_date'] > $endDate) {
        return back()->with('error', 'تکایە بەرواری کویز لە ماوەی ساڵی خوێندن بنووسە');
    }

    $teacherId = $validated['teacher_id'];
    $jointSubjects = Subject::with('grades')->whereIn('id', $validated['subjects'])->get();
    $selectedClassGroups = $validated['selected_class_groups'] ?? [];

    // Map each student to their mark entry
    $marksByStudentId = [];
    foreach ($validated['student_marks'] as $sm) {
        if ($sm['mark'] !== '' && $sm['mark'] !== null) {
            $marksByStudentId[$sm['student_id']] = $sm['mark'];
        }
    }

    DB::transaction(function () use ($validated, $jointSubjects, $marksByStudentId, $teacherId, $selectedClassGroups) {
        foreach ($jointSubjects as $subject) {
            $classId = $subject->grade_id ?? optional($subject->grades->first())->id;

            // Determine groups specifically chosen for this class
            $groupsForThisClass = [];
            foreach ($selectedClassGroups as $item) {
                if (isset($item['class_id']) && (int)$item['class_id'] === (int)$classId) {
                    $groupsForThisClass[] = $item['group'];
                }
            }

            // Fallback to validated['group'] if none specified per class
            $quizGroupString = !empty($groupsForThisClass)
                ? implode(',', array_unique($groupsForThisClass))
                : $validated['group'];

            // Create Quiz for this subject
            $quiz = Quiz::create([
                'quiz_date' => $validated['quiz_date'],
                'quiz_title' => $validated['quiz_title'],
                'quiz_mark' => $validated['quiz_mark'] ?? 10,
                'teacher_id' => $teacherId,
                'season' => $validated['season'],
                'subject_id' => $subject->id,
                'grade_id' => $classId,
                'group' => $quizGroupString,
                'department_id' => $subject->department_id,
            ]);

            // Query students for this subject's class
            if ($classId && !empty($marksByStudentId)) {
                $subjectStudentIds = Student::where('class_id', $classId)
                    ->whereIn('id', array_keys($marksByStudentId))
                    ->pluck('id');

                foreach ($subjectStudentIds as $studentId) {
                    StudentMark::create([
                        'quiz_id' => $quiz->id,
                        'student_id' => $studentId,
                        'mark' => $marksByStudentId[$studentId],
                        'department_id' => $subject->department_id,
                    ]);
                }
            }
        }
    });

    return redirect()->route('home')->with('success', 'کویزی هاوبەش و نمرەکان بە سەرکەوتوویی بۆ هەموو بابەتەکان تۆمارکران!');
}




public function show(Subject $subject, Request $request)
{
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }
    
    $teacher = Teacher::with('user')->where('user_id', Auth::id())->firstOrFail();
    $grade = $subject->grades->first();
    
    // Get filters from request
    $groupFilter = $request->input('group', 'A');
    $seasonFilter = $request->input('season', 's1');
    
    // Query students with group filter
    $studentsQuery = Student::where('class_id', $grade->id);
    
    if ($groupFilter) {
        $studentsQuery->where('group', $groupFilter);
    }
    
    $students = $studentsQuery->orderBy('sort_name', 'asc')->get();
    
    // Get all groups for the filter dropdown
    $groups = Student::where('class_id', $grade->id)
        ->select('group')
        ->distinct()
        ->whereNotNull('group')
        ->orderBy('group')
        ->pluck('group');
    
    // Get all quizzes for this subject
    $allQuizzes = Quiz::where('subject_id', $subject->id)
        ->with('studentMarks.student')
        ->whereBetween('quiz_date', [$startDate, $endDate])
        ->orderBy('season')
        ->orderBy('quiz_date')
        ->get();
    
    // Filter quizzes based on group filter (for TOTAL calculation only)
    if ($groupFilter) {
        $filteredQuizzes = $allQuizzes->filter(function($quiz) use ($groupFilter) {
            if (!$quiz->group) {
                return false;
            }
            $quizGroups = explode(',', $quiz->group);
            return in_array($groupFilter, $quizGroups);
        });
    } else {
        $filteredQuizzes = $allQuizzes;
    }
    
    // Calculate TOTAL quiz marks based on filtered quizzes
    $season1TotalQuizMarks = $filteredQuizzes->where('season', 's1')->sum('quiz_mark') ?? 0;
    $season2TotalQuizMarks = $filteredQuizzes->where('season', 's2')->sum('quiz_mark') ?? 0;
    
    // Group students by group and calculate stats
    $groupedData = $students->groupBy('group')->map(function($groupStudents, $groupName) use ($allQuizzes, $season1TotalQuizMarks, $season2TotalQuizMarks) {
        
        // For student calculations, use ALL quizzes (not filtered)
        $season1AllQuizzes = $allQuizzes->where('season', 's1');
        $season2AllQuizzes = $allQuizzes->where('season', 's2');
        
        $studentIds = $groupStudents->pluck('id');
        
        // Calculate group totals for Season 1 (using ALL quizzes)
        $s1GroupTotalMarks = 0;
        foreach($season1AllQuizzes as $quiz) {
            foreach($studentIds as $studentId) {
                $mark = $quiz->studentMarks->where('student_id', $studentId)->first();
                if ($mark) {
                    $s1GroupTotalMarks += $mark->mark;
                }
            }
        }
        
        // Calculate group totals for Season 2 (using ALL quizzes)
        $s2GroupTotalMarks = 0;
        foreach($season2AllQuizzes as $quiz) {
            foreach($studentIds as $studentId) {
                $mark = $quiz->studentMarks->where('student_id', $studentId)->first();
                if ($mark) {
                    $s2GroupTotalMarks += $mark->mark;
                }
            }
        }
        
        // Calculate student stats - students see ALL their marks
        $studentStats = $groupStudents->map(function($student) use ($allQuizzes, $season1TotalQuizMarks, $season2TotalQuizMarks) {
            $season1AllQuizzes = $allQuizzes->where('season', 's1');
            $season2AllQuizzes = $allQuizzes->where('season', 's2');
            
            // Season 1 calculations - ALL quizzes this student took
            $s1Marks = [];
            $s1TotalMarks = 0;
            $s1TotalPossible = 0;
            
            foreach($season1AllQuizzes as $quiz) {
                $mark = $quiz->studentMarks->where('student_id', $student->id)->first();
                if ($mark) {
                    $s1Marks[] = [
                        'quiz_title' => $quiz->quiz_title,
                        'quiz_date' => $quiz->quiz_date,
                        'mark' => $mark->mark,
                        'total' => $quiz->quiz_mark,
                        'percentage' => ($mark->mark / $quiz->quiz_mark) * 100
                    ];
                    $s1TotalMarks += $mark->mark;
                    $s1TotalPossible += $quiz->quiz_mark;
                }
            }
            
            // Season 2 calculations - ALL quizzes this student took
            $s2Marks = [];
            $s2TotalMarks = 0;
            $s2TotalPossible = 0;
            
            foreach($season2AllQuizzes as $quiz) {
                $mark = $quiz->studentMarks->where('student_id', $student->id)->first();
                if ($mark) {
                    $s2Marks[] = [
                        'quiz_title' => $quiz->quiz_title,
                        'quiz_date' => $quiz->quiz_date,
                        'mark' => $mark->mark,
                        'total' => $quiz->quiz_mark,
                        'percentage' => ($mark->mark / $quiz->quiz_mark) * 100
                    ];
                    $s2TotalMarks += $mark->mark;
                    $s2TotalPossible += $quiz->quiz_mark;
                }
            }
            
            return [
                'student' => $student,
                'season1' => [
                    'quizzes' => $s1Marks,
                    'count' => count($s1Marks),
                    'total_marks' => $s1TotalMarks,
                    'total_possible' => $s1TotalPossible,
                    'percentage' => $s1TotalPossible > 0 ? ($s1TotalMarks / $s1TotalPossible) * 100 : 0,
                    'percentage_of_total_quiz_marks' => $season1TotalQuizMarks > 0 ? ($s1TotalMarks / $season1TotalQuizMarks) * 100 : 0,
                ],
                'season2' => [
                    'quizzes' => $s2Marks,
                    'count' => count($s2Marks),
                    'total_marks' => $s2TotalMarks,
                    'total_possible' => $s2TotalPossible,
                    'percentage' => $s2TotalPossible > 0 ? ($s2TotalMarks / $s2TotalPossible) * 100 : 0,
                    'percentage_of_total_quiz_marks' => $season2TotalQuizMarks > 0 ? ($s2TotalMarks / $season2TotalQuizMarks) * 100 : 0,
                ]
            ];
        });
        
        return [
            'group_name' => $groupName,
            'student_count' => $groupStudents->count(),
            'season1' => [
                'total_marks_obtained' => $s1GroupTotalMarks,
                'total_quiz_marks' => $season1TotalQuizMarks,
                'percentage_of_total' => $season1TotalQuizMarks > 0 ? ($s1GroupTotalMarks / $season1TotalQuizMarks) * 100 : 0,
            ],
            'season2' => [
                'total_marks_obtained' => $s2GroupTotalMarks,
                'total_quiz_marks' => $season2TotalQuizMarks,
                'percentage_of_total' => $season2TotalQuizMarks > 0 ? ($s2GroupTotalMarks / $season2TotalQuizMarks) * 100 : 0,
            ],
            'students' => $studentStats
        ];
    });
    
    return Inertia::render('Quiz/Show', [
        'subject' => $subject,
        'grade' => $grade,
        'teacher' => $teacher,
        'groups' => $groups,
        'selectedGroup' => $groupFilter,
        'selectedSeason' => $seasonFilter,
        'groupedData' => $groupedData,
        'totalQuizMarks' => [
            'season1' => $season1TotalQuizMarks,
            'season2' => $season2TotalQuizMarks,
        ],
    ]);
}




public function export(Subject $subject, Request $request)
{
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }
    
    $teacher = Teacher::with('user')->where('user_id', Auth::id())->firstOrFail();
    $grade = $subject->grades->first();
    
    // Get filters
    $groupFilter = $request->input('group', 'A');
    $seasonFilter = $request->input('season', 's1');
    $totalScoreInput = $request->input('total_score', 5);
    
    // Query students with group filter
    $studentsQuery = Student::where('class_id', $grade->id);
    
    if ($groupFilter) {
        $studentsQuery->where('group', $groupFilter);
    }
    
    $students = $studentsQuery->orderBy('sort_name', 'asc')->get();
    
    // Get all quizzes for this subject
    $allQuizzes = Quiz::where('subject_id', $subject->id)
        ->with('studentMarks.student')
        ->whereBetween('quiz_date', [$startDate, $endDate])
        ->orderBy('season')
        ->orderBy('quiz_date')
        ->get();
    
    // Filter quizzes based on group filter (for TOTAL calculation only)
    if ($groupFilter) {
        $filteredQuizzes = $allQuizzes->filter(function($quiz) use ($groupFilter) {
            if (!$quiz->group) {
                return false;
            }
            $quizGroups = explode(',', $quiz->group);
            return in_array($groupFilter, $quizGroups);
        });
    } else {
        $filteredQuizzes = $allQuizzes;
    }
    
    // Calculate TOTAL quiz marks based on filtered quizzes
    $season1TotalQuizMarks = $filteredQuizzes->where('season', 's1')->sum('quiz_mark') ?? 0;
    $season2TotalQuizMarks = $filteredQuizzes->where('season', 's2')->sum('quiz_mark') ?? 0;
    
    // Group students by group and calculate stats
    $groupedData = $students->groupBy('group')->map(function($groupStudents, $groupName) use ($allQuizzes, $season1TotalQuizMarks, $season2TotalQuizMarks) {
        
        // For student calculations, use ALL quizzes (not filtered)
        $season1AllQuizzes = $allQuizzes->where('season', 's1');
        $season2AllQuizzes = $allQuizzes->where('season', 's2');
        
        $studentIds = $groupStudents->pluck('id');
        
        // Calculate group totals for Season 1 (using ALL quizzes)
        $s1GroupTotalMarks = 0;
        foreach($season1AllQuizzes as $quiz) {
            foreach($studentIds as $studentId) {
                $mark = $quiz->studentMarks->where('student_id', $studentId)->first();
                if ($mark) {
                    $s1GroupTotalMarks += $mark->mark;
                }
            }
        }
        
        // Calculate group totals for Season 2 (using ALL quizzes)
        $s2GroupTotalMarks = 0;
        foreach($season2AllQuizzes as $quiz) {
            foreach($studentIds as $studentId) {
                $mark = $quiz->studentMarks->where('student_id', $studentId)->first();
                if ($mark) {
                    $s2GroupTotalMarks += $mark->mark;
                }
            }
        }
        
        // Calculate student stats - students see ALL their marks
        $studentStats = $groupStudents->map(function($student) use ($allQuizzes, $season1TotalQuizMarks, $season2TotalQuizMarks) {
            $season1AllQuizzes = $allQuizzes->where('season', 's1');
            $season2AllQuizzes = $allQuizzes->where('season', 's2');
            
            // Season 1 calculations - ALL quizzes this student took
            $s1TotalMarks = 0;
            $s1TotalPossible = 0;
            $s1Count = 0;
            
            foreach($season1AllQuizzes as $quiz) {
                $mark = $quiz->studentMarks->where('student_id', $student->id)->first();
                if ($mark) {
                    $s1TotalMarks += $mark->mark;
                    $s1TotalPossible += $quiz->quiz_mark;
                    $s1Count++;
                }
            }
            
            // Season 2 calculations - ALL quizzes this student took
            $s2TotalMarks = 0;
            $s2TotalPossible = 0;
            $s2Count = 0;
            
            foreach($season2AllQuizzes as $quiz) {
                $mark = $quiz->studentMarks->where('student_id', $student->id)->first();
                if ($mark) {
                    $s2TotalMarks += $mark->mark;
                    $s2TotalPossible += $quiz->quiz_mark;
                    $s2Count++;
                }
            }
            
            return [
                'student' => $student,
                'season1' => [
                    'count' => $s1Count,
                    'total_marks' => $s1TotalMarks,
                    'total_possible' => $s1TotalPossible,
                    'percentage' => $s1TotalPossible > 0 ? ($s1TotalMarks / $s1TotalPossible) * 100 : 0,
                    'percentage_of_total_quiz_marks' => $season1TotalQuizMarks > 0 ? ($s1TotalMarks / $season1TotalQuizMarks) * 100 : 0,
                ],
                'season2' => [
                    'count' => $s2Count,
                    'total_marks' => $s2TotalMarks,
                    'total_possible' => $s2TotalPossible,
                    'percentage' => $s2TotalPossible > 0 ? ($s2TotalMarks / $s2TotalPossible) * 100 : 0,
                    'percentage_of_total_quiz_marks' => $season2TotalQuizMarks > 0 ? ($s2TotalMarks / $season2TotalQuizMarks) * 100 : 0,
                ]
            ];
        });
        
        return [
            'group_name' => $groupName,
            'student_count' => $groupStudents->count(),
            'season1' => [
                'total_marks_obtained' => $s1GroupTotalMarks,
                'total_quiz_marks' => $season1TotalQuizMarks,
            ],
            'season2' => [
                'total_marks_obtained' => $s2GroupTotalMarks,
                'total_quiz_marks' => $season2TotalQuizMarks,
            ],
            'students' => $studentStats
        ];
    });
    
    $totalQuizMarks = [
        'season1' => $season1TotalQuizMarks,
        'season2' => $season2TotalQuizMarks,
    ];
    
    $filename = 'quiz_statistics_' . str_replace(' ', '_', $subject->name) . '_group_' . $groupFilter . '_' . $seasonFilter . '_' . date('Y-m-d') . '.xlsx';
    
    return Excel::download(
        new QuizStatisticsExport($groupedData, $totalQuizMarks, $subject, $grade, $teacher, $totalScoreInput, $seasonFilter),
        $filename
    );
}



    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Subject $subject, Quiz $quiz)
    {
        $teacher = Teacher::where('user_id', Auth::id())->firstOrFail();
        $grade = $subject->grades->first();

        // Get all students for this grade
        $students = Student::where('class_id', $grade->id)
            ->orderBy('group')
            ->orderBy('sort_name', 'asc')
            ->get();

        // Get existing marks for this quiz
        $student_marks = StudentMark::where('quiz_id', $quiz->id)
            ->get();

        // Get unique groups
        $groups = $students->pluck('group')->unique()->values();

        return inertia('Quiz/Edit', [
            'quiz' => $quiz,
            'teacher' => $teacher->load('user'),
            'subject' => $subject,
            'grade' => $grade,
            'students' => $students,
            'student_marks' => $student_marks,
            'groups' => $groups,
        ]);
    }

 public function update(Request $request, Subject $subject, Quiz $quiz)
{
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }
    
    $validated = $request->validate([
        'quiz_date' => 'required|date',
        'quiz_title' => 'required|string|max:255',
        'quiz_mark' => 'required|integer|min:1|max:10',
        'student_marks' => 'required|array|min:1',
        'season' => 'required|string|in:s1,s2',
        'group' => 'required|string', // ADD THIS
        'student_marks.*.student_id' => 'required|exists:students,id',
        'student_marks.*.mark' => 'required|numeric|min:0',
        'student_marks.*.mark_id' => 'nullable|exists:student_marks,id',
    ], [
        'quiz_date.required' => 'تکایە بەرواری کویز دیاری بکە',
        'quiz_title.required' => 'تکایە ناونیشانی کویز بنووسە',
        'quiz_mark.required' => 'تکایە نمرەی گشتی دیاری بکە',
        'season.required' => 'تکایە وەرزی خوێندن دیاری بکە',
        'group.required' => 'تکایە گرووپ هەڵبژێرە',
        'quiz_mark.min' => 'نمرەی گشتی نابێت کەمتر لە ١ بێت',
        'quiz_mark.max' => 'نمرەی گشتی نابێت زیاتر لە ١٠ بێت',
        'student_marks.required' => 'تکایە بەلایەنیکەمەوە نمرەیەکی خوێندکار داخڵ بکە',
        'student_marks.*.mark.required' => 'نمرە پێویستە',
        'student_marks.*.mark.min' => 'نمرە نابێت کەمتر لە 0 بێت',
    ]);

    if ($validated['quiz_date'] < $startDate || $validated['quiz_date'] > $endDate) {
        return back()->with('error', 'تکایە بەرواری کویز لە ماوەی ساڵی خوێندن بنووسە');
    }

    DB::transaction(function () use ($validated, $quiz) {
        // Update quiz details
        $quiz->update([
            'quiz_date' => $validated['quiz_date'],
            'quiz_title' => $validated['quiz_title'],
            'season' => $validated['season'],
            'quiz_mark' => $validated['quiz_mark'],
            'group' => $validated['group'], // ADD THIS
        ]);

        // Delete marks for students NOT in the submitted list
        $submittedStudentIds = collect($validated['student_marks'])->pluck('student_id');
        StudentMark::where('quiz_id', $quiz->id)
            ->whereNotIn('student_id', $submittedStudentIds)
            ->delete();

        // Update or create student marks
        foreach ($validated['student_marks'] as $markData) {
            if (isset($markData['mark_id']) && $markData['mark_id']) {
                // Update existing mark
                StudentMark::where('id', $markData['mark_id'])->update([
                    'mark' => $markData['mark'],
                ]);
            } else {
                // Create new mark
                StudentMark::create([
                    'quiz_id' => $quiz->id,
                    'student_id' => $markData['student_id'],
                    'mark' => $markData['mark'],
                    'department_id' => $quiz->department_id ?? $subject->department_id,
                ]);
            }
        }
    });

    return redirect()
        ->route('teacher.subject.quizzes', ['subject' => $subject->id])
        ->with('success', 'کویزەکە بە سەرکەوتوویی نوێکرایەوە!');
}




    /**
     * Remove the specified resource from storage.
     */
public function destroy($id)
{
    $quiz = Quiz::findOrFail($id);
    $subjectId = $quiz->subject_id; // Get subject_id before deleting
    
    StudentMark::where('quiz_id', $quiz->id)->delete();
    $quiz->delete();
    
    // Redirect to the same page with fresh data
    return redirect()->route('teacher.subject.quizzes', ['subject' => $subjectId])
        ->with('success', 'کویزەکە بە سەرکەوتوویی سڕایەوە!');
}

public function updateMark(Request $request, $markId)
{
    $mark = StudentMark::findOrFail($markId);
    $subjectId = $mark->quiz->subject_id; // Get subject_id
    
    $mark->update($request->validate([
        'mark' => 'required|integer|min:0|max:100',
    ]));

    return redirect()->route('teacher.subject.quizzes', ['subject' => $subjectId])
        ->with('success', 'نمرەکە بە سەرکەوتوویی نوێکرایەوە!');
}

public function destroyMark($markId)
{
    $mark = StudentMark::findOrFail($markId);
    $subjectId = $mark->quiz->subject_id; // Get subject_id
    
    $mark->delete();

    return redirect()->route('teacher.subject.quizzes', ['subject' => $subjectId])
        ->with('success', 'نمرەکە بە سەرکەوتوویی سڕایەوە!');
}

    public function exportPdf(Subject $subject)
    {
                  $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
        }
            $quizzes = Quiz::with([
                'teacher',
                'subject',
                'grade',
                'studentMarks.student',
            ])
                ->where('subject_id', $subject->id)
                ->whereBetween('quiz_date', [$startDate, $endDate])
                ->get();

            if ($quizzes->isEmpty()) {
                return redirect()->back()->with('warning', 'هیچ زانیاریەک نیە بۆ دابەزاندنی PDF');
            }

            return view('print.teacher.quizzes_print', compact('quizzes', 'subject'));
        }



public function adminIndex(Request $request, Subject $subject)
{
    // Get selected year or default to current academic year
    $today = Carbon::today();
    $currentAcademicYear = $today->month >= 8 ? $today->year : $today->year - 1;
    $selectedYear = $request->input('year', $currentAcademicYear);
    
    // Calculate date range based on selected academic year
    $startDate = Carbon::create($selectedYear, 8, 1)->startOfDay();
    $endDate = Carbon::create($selectedYear + 1, 7, 31)->endOfDay();
    
    // Get quizzes with all relationships
    $quizzes = Quiz::with([
        'teacher',
        'subject',
        'grade',
        'studentMarks.student',
    ])
        ->where('subject_id', $subject->id)
        ->whereBetween('quiz_date', [$startDate, $endDate])
        ->orderBy('group')
        ->orderBy('quiz_date', 'asc')
        ->get()
        ->map(function ($quiz) {
            return [
                'id' => $quiz->id,
                'quiz_title' => $quiz->quiz_title ?? '',
                'quiz_mark' => $quiz->quiz_mark ?? '',
                'group' => $quiz->group ?? '',
                'quiz_date' => $quiz->quiz_date->format('Y-m-d'),
                'season' => $quiz->season,
                'student_marks' => $quiz->studentMarks
                ->sortBy('student.name')  
                ->values() 
                ->map(function ($mark) {
                    return [
                        'id' => $mark->id,
                        'student_name' => $mark->student->name ?? '',
                        'student_group' => $mark->student->group ?? '',
                        'mark' => $mark->mark,
                    ];
                }),
            ];
        });

    // Generate academic years (2024 to current + 3)
    $currentYear = Carbon::now()->year;
    $academicYears = [];
    for ($year = 2024; $year <= $currentYear + 3; $year++) {
        $academicYears[] = [
            'value' => $year,
            'label' => $year . '-' . ($year + 1)
        ];
    }

    return Inertia::render('Subject/Quiz', [
        'subject_id' => $subject->id,
        'quizzes' => $quizzes,
        'subject' => $subject->name,
        'class_name' => optional($subject->grades->first())->class_name,
        'academic_years' => $academicYears,
        'selected_year' => $selectedYear,
    ]);
}

        
    public function adminExportPdf(Request $request, Subject $subject)
{
    // Get selected year or default to current academic year
    $today = Carbon::today();
    $currentAcademicYear = $today->month >= 8 ? $today->year : $today->year - 1;
    $selectedYear = $request->input('year', $currentAcademicYear);
    
    // Calculate date range based on selected academic year
    $startDate = Carbon::create($selectedYear, 8, 1)->startOfDay();
    $endDate = Carbon::create($selectedYear + 1, 7, 31)->endOfDay();
    
    // Get quizzes with all relationships
    $quizzes = Quiz::with([
        'teacher',
        'subject',
        'grade',
        'studentMarks.student',
    ])
        ->where('subject_id', $subject->id)
        ->whereBetween('quiz_date', [$startDate, $endDate])
        ->orderBy('quiz_date', 'asc')
        ->get();

    if ($quizzes->isEmpty()) {
        return redirect()->back()->with('error', 'هیچ زانیاریەک نیە بۆ دابەزاندنی PDF');
    }

    // Academic year label for display
    $academicYear = $selectedYear . '-' . ($selectedYear + 1);

    return view('print.teacher.quizzes_print', compact('quizzes', 'subject', 'academicYear'));
    }

    /**
     * Display the comprehensive quiz count report across subjects, classes, and groups.
     */
    public function report(Request $request)
    {
        $data = $this->buildQuizReportData($request);

        return Inertia::render('Subject/QuizReport', $data);
    }

    /**
     * Printable Blade view for the comprehensive quiz report.
     */
    public function printReport(Request $request)
    {
        $data = $this->buildQuizReportData($request);

        $setting = Setting::first();

        $selectedDepartmentName = 'هەموو بەشەکان';
        if ($data['filters']['department_id'] && $data['filters']['department_id'] !== 'all') {
            $dep = Department::find($data['filters']['department_id']);
            if ($dep) {
                $selectedDepartmentName = $dep->name;
            }
        }

        $selectedClassName = 'هەموو قۆناغەکان';
        if ($data['filters']['class_id'] && $data['filters']['class_id'] !== 'all') {
            $cls = Grade::withoutGlobalScopes()->find($data['filters']['class_id']);
            if ($cls) {
                $selectedClassName = $cls->class_name;
            }
        }

        $selectedYearLabel = 'هەموو ساڵەکان';
        if ($data['filters']['year'] && $data['filters']['year'] !== 'all') {
            $y = (int) $data['filters']['year'];
            $selectedYearLabel = $y . '-' . ($y + 1);
        }

        $selectedSeasonLabel = match ($data['filters']['season']) {
            's1' => 'وەرزی یەکەم',
            's2' => 'وەرزی دووەم',
            default => 'هەموو وەرزەکان',
        };

        return view('print.quiz_report', array_merge($data, [
            'setting' => $setting,
            'selectedDepartmentName' => $selectedDepartmentName,
            'selectedClassName' => $selectedClassName,
            'selectedYearLabel' => $selectedYearLabel,
            'selectedSeasonLabel' => $selectedSeasonLabel,
        ]));
    }

        /**
     * Build report dataset based on filters.
     * Each subject is represented in a single row with group counts (e.g. A=2, B=1).
     * Excludes placeholder teachers named 'Teacher' and 'pcir'.
     */
    protected function buildQuizReportData(Request $request): array
    {
        $today = Carbon::today();
        $currentAcademicYear = $today->month >= 8 ? $today->year : $today->year - 1;

        $selectedYear = $request->input('year', (string) $currentAcademicYear);
        $selectedSeason = $request->input('season', 'all');

        // Independent of session department - defaults to all departments
        $selectedDepartment = $request->input('department_id', 'all');
        if ($selectedDepartment === '' || $selectedDepartment === null) {
            $selectedDepartment = 'all';
        }

        $selectedClass = $request->input('class_id', 'all');
        if ($selectedClass === '' || $selectedClass === null) {
            $selectedClass = 'all';
        }

        $selectedStatus = $request->input('status', 'all');
        $maxGroupQuizzes = $request->input('max_group_quizzes');
        $search = trim((string) $request->input('search', ''));

        // Academic year date window
        $startDate = null;
        $endDate = null;
        if ($selectedYear && $selectedYear !== 'all') {
            $yearInt = (int) $selectedYear;
            $startDate = Carbon::create($yearInt, 8, 1)->startOfDay();
            $endDate = Carbon::create($yearInt + 1, 7, 31)->endOfDay();
        }

        // Active departments for filter dropdown
        $departments = Department::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        // Classes for filter dropdown
        $classesQuery = Grade::withoutGlobalScopes()->orderBy('class_numeric')->orderBy('class_name');
        if ($selectedDepartment && $selectedDepartment !== 'all') {
            $classesQuery->where('department_id', $selectedDepartment);
        }
        $classes = $classesQuery->get(['id', 'class_name', 'department_id']);

        // Subjects query - EXCLUDE teachers named 'Teacher' and 'pcir'
        $subjectsQuery = Subject::withoutGlobalScopes()
            ->with(['teacher.user', 'department', 'grades' => function ($gq) { $gq->withoutGlobalScopes(); }])
            ->whereHas('teacher.user', function ($uq) {
                $uq->whereNotIn('name', ['Teacher', 'pcir']);
            });

        if ($selectedDepartment && $selectedDepartment !== 'all') {
            $subjectsQuery->where('department_id', $selectedDepartment);
        }

        if ($selectedClass && $selectedClass !== 'all') {
            $subjectsQuery->whereHas('grades', function ($q) use ($selectedClass) {
                $q->withoutGlobalScopes()->where('grades.id', $selectedClass);
            });
        }

        if ($search !== '') {
            $subjectsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('subject_code', 'like', "%{$search}%")
                  ->orWhereHas('teacher.user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $subjects = $subjectsQuery->orderByRaw('CAST(subject_code AS UNSIGNED) ASC')->orderBy('sort')->orderBy('name')->get();

        // Quizzes query - restrict to the subjects belonging to the filtered criteria
        $subjectIds = $subjects->pluck('id');
        $quizzesQuery = Quiz::withoutGlobalScopes()->whereIn('subject_id', $subjectIds);
        if ($startDate && $endDate) {
            $quizzesQuery->whereBetween('quiz_date', [$startDate, $endDate]);
        }
        if ($selectedClass && $selectedClass !== 'all') {
            $quizzesQuery->where('grade_id', $selectedClass);
        }
        if ($selectedSeason && $selectedSeason !== 'all' && in_array($selectedSeason, ['s1', 's2'])) {
            $quizzesQuery->where('season', $selectedSeason);
        }
        $quizzes = $quizzesQuery->get(['id', 'subject_id', 'grade_id', 'group', 'season', 'quiz_date', 'quiz_title', 'quiz_mark']);

        // Student groups per grade
        $gradeGroups = Student::withoutGlobalScopes()
            ->whereNotNull('group')
            ->where('group', '!=', '')
            ->select('class_id', 'group')
            ->distinct()
            ->get()
            ->groupBy('class_id')
            ->map(fn($items) => $items->pluck('group')->unique()->values()->all());

        $rows = [];
        $globalDistinctGroups = [];

        foreach ($subjects as $subject) {
            $grades = $subject->grades;
            if ($selectedClass && $selectedClass !== 'all') {
                $grades = $grades->where('id', $selectedClass);
            }

            $primaryGrade = $grades->first();
            $subQuizzes = $quizzes->where('subject_id', $subject->id);

            // Determine groups that apply to this subject (from grade students and from quizzes taken)
            $groupsInStudents = $primaryGrade ? ($gradeGroups[$primaryGrade->id] ?? []) : [];
            $groupsInQuizzes = $subQuizzes->pluck('group')->filter()->unique()->values()->all();
            $subjectGroups = array_values(array_unique(array_merge($groupsInStudents, $groupsInQuizzes)));
            sort($subjectGroups);

            $groupCounts = [];
            $groupBreakdownParts = [];

            foreach ($subjectGroups as $grp) {
                if ($grp !== '' && $grp !== '—') {
                    $globalDistinctGroups[$grp] = true;
                }
                $grpCnt = $subQuizzes->where('group', $grp)->count();
                $groupCounts[$grp] = $grpCnt;
                $groupBreakdownParts[] = $grp . '=' . $grpCnt;
            }

            $s1Count = $subQuizzes->where('season', 's1')->count();
            $s2Count = $subQuizzes->where('season', 's2')->count();
            $totalCount = $subQuizzes->count();

            $displayedCount = match ($selectedSeason) {
                's1' => $s1Count,
                's2' => $s2Count,
                default => $totalCount,
            };

            $groupSummaryString = empty($groupBreakdownParts) ? '—' : implode(' , ', $groupBreakdownParts);

            $rows[] = [
                'subject_id' => $subject->id,
                'subject_name' => $subject->name,
                'subject_code' => $subject->subject_code,
                'department_id' => $subject->department_id,
                'department_name' => $subject->department?->name ?? 'دیاری نەکراوە',
                'teacher_name' => $subject->teacher?->user?->name ?? 'بەبێ مامۆستا',
                'grade_id' => $primaryGrade?->id,
                'class_name' => $primaryGrade?->class_name ?? 'دیاری نەکراوە',
                'group_counts' => $groupCounts,
                'group_summary' => $groupSummaryString,
                's1_count' => $s1Count,
                's2_count' => $s2Count,
                'total_count' => $totalCount,
                'displayed_count' => $displayedCount,
            ];
        }

        // Filter by status if requested
        if ($selectedStatus === 'has_quizzes') {
            $rows = array_values(array_filter($rows, fn($r) => $r['displayed_count'] > 0));
        } elseif ($selectedStatus === 'no_quizzes') {
            $rows = array_values(array_filter($rows, fn($r) => $r['displayed_count'] === 0));
        }

        // Filter where each group quiz count is <= max_group_quizzes
        if ($maxGroupQuizzes !== null && $maxGroupQuizzes !== '' && is_numeric($maxGroupQuizzes)) {
            $threshold = (int) $maxGroupQuizzes;
            $rows = array_values(array_filter($rows, function ($r) use ($threshold) {
                $groupCounts = array_values($r['group_counts'] ?? []);
                if (empty($groupCounts)) {
                    return $r['displayed_count'] <= $threshold;
                }
                foreach ($groupCounts as $count) {
                    if ($count > $threshold) {
                        return false;
                    }
                }
                return true;
            }));
        }

        // Academic years list
        $academicYears = [];
        $startYear = 2024;
        $maxYear = $today->year + 2;
        for ($y = $startYear; $y <= $maxYear; $y++) {
            $academicYears[] = [
                'value' => (string) $y,
                'label' => $y . '-' . ($y + 1),
            ];
        }

        ksort($globalDistinctGroups);
        $availableGroups = array_keys($globalDistinctGroups);

        // Summary stats
        $totalQuizzesCount = array_sum(array_column($rows, 'displayed_count'));
        $totalRows = count($rows);
        $zeroQuizRows = count(array_filter($rows, fn($r) => $r['displayed_count'] === 0));
        $hasQuizRows = $totalRows - $zeroQuizRows;

        return [
            'rows' => $rows,
            'departments' => $departments,
            'classes' => $classes,
            'groups' => $availableGroups,
            'academic_years' => $academicYears,
            'summary' => [
                'total_quizzes' => $totalQuizzesCount,
                'total_rows' => $totalRows,
                'unique_subjects' => $totalRows,
                'zero_quiz_count' => $zeroQuizRows,
                'has_quiz_count' => $hasQuizRows,
                'average_quizzes' => $totalRows > 0 ? round($totalQuizzesCount / $totalRows, 1) : 0,
            ],
            'filters' => [
                'year' => (string) $selectedYear,
                'season' => $selectedSeason,
                'department_id' => $selectedDepartment,
                'class_id' => $selectedClass,
                'status' => $selectedStatus,
                'max_group_quizzes' => $maxGroupQuizzes !== null && $maxGroupQuizzes !== '' ? (int)$maxGroupQuizzes : '',
                'search' => $search,
            ],
        ];
    }
}