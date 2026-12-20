<?php

namespace App\Http\Controllers;

use App\Exports\AdminMarksExport;
use App\Exports\MarksExport;
use App\Models\Mark;
use App\Models\Scopes\DepartmentScope;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Grade;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class MarkController extends Controller
{
    private function getCurrentEducationYear(): string
    {
        $today = Carbon::today();
        return $today->month >= 8
            ? $today->year . '-' . ($today->year + 1)
            : ($today->year - 1) . '-' . $today->year;
    }

public function index(Request $request)
{
    $user = Auth::user();
    $teacher = Teacher::where('user_id', $user->id)
        ->where('id', $request->teacher_id)
        ->first();

    if (!$teacher) {
        return redirect()->back()->with('error', 'ئەم مامۆستا نەدۆزرایەوە یان ناتوانرێت نمرەکان ببینێت');
    }

    $settings = Setting::first();
    
    if ($settings && $settings->period_start && $settings->period_end) {
        $now = Carbon::now();
        $periodStart = Carbon::parse($settings->period_start);
        $periodEnd = Carbon::parse($settings->period_end);
        
        if (!$now->between($periodStart, $periodEnd)) {
            return redirect()->back()->with('error', ' کاتی دەستکاریکردنی نمرەکان لە ماوەی ڕێگەپێدراو نیە ');
        }
    }

    if (!$request->filled('subject_id')) {
        return redirect()->back()->with('error', 'تکایە بابەتێک هەڵبژێرە');
    }

    $subject = Subject::where('id', $request->subject_id)
        ->where('teacher_id', $teacher->id)
        ->first();

    if (!$subject) {
        return redirect()->back()->with('error', 'ئەم بابەتە بۆ ئەم مامۆستا نیە یان نەدۆزرایەوە');
    }

    $query = Mark::with(['student.class', 'subject', 'teacher.user', 'grade'])
        ->where('subject_id', $subject->id)
        ->where('teacher_id', $teacher->id);

    if ($request->filled('group')) {
        $query->whereHas('student', fn($q) => $q->where('group', $request->group));
    }

    if ($request->filled('search')) {
        $query->whereHas('student', fn($q) => $q->where('name', 'like', $request->search . '%'));
    }

    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1);
        $endDate = Carbon::create($today->year + 1, 7, 30);
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1);
        $endDate = Carbon::create($today->year, 7, 30);
    }
    $educationYear = $startDate->format('Y') . '-' . $endDate->format('Y');
    
    $marks = $query->where('education_year', $educationYear)
        ->orderBy(
            Student::select('group')
                ->whereColumn('students.id', 'marks.student_id')
                ->limit(1)
        )
        ->orderBy(
            Student::select('sort_name')
                ->whereColumn('students.id', 'marks.student_id')
                ->limit(1)
        )
        ->paginate(40)
        ->withQueryString();

    return Inertia::render('Marks/Index', [
        'marks' => $marks,
        'periodStart' => $settings?->period_start,
        'periodEnd' => $settings?->period_end,
        'selectedSubject' => $subject->load('grades'),
        'selectedTeacher' => $teacher->load('user'),
        'filter' => [
            'search' => $request->input('search'),
            'group' => $request->input('group'),
            'subject_id' => $request->input('subject_id'),
            'teacher_id' => $request->input('teacher_id'),
        ],
        'pagination' => $marks->links()->toHtml(),
    ]);
}



public function create(Request $request)
{
    $user = Auth::user();
    $teacher = Teacher::where('user_id', $user->id)
        ->where('id', $request->teacher_id)
        ->first();

    if (!$teacher) {
        return redirect()->back()->with('error', 'ئەم مامۆستا نەدۆزرایەوە');
    }
    
    // Check if current time is within allowed period
    $settings = Setting::first();
    
    if ($settings && $settings->period_start && $settings->period_end) {
        $now = Carbon::now();
        $periodStart = Carbon::parse($settings->period_start);
        $periodEnd = Carbon::parse($settings->period_end);
        
        // Check if current time is NOT between allowed period
        if (!$now->between($periodStart, $periodEnd)) {
            return redirect()->route('home')->with('error', 'کاتی دەستکاریکردنی نمرەکان لە ماوەی ڕێگەپێدراو: ' . 
                $periodStart->format('Y-m-d H:i') . ' بۆ ' . $periodEnd->format('Y-m-d H:i'));
        }
    }

    $subjectcheck = Subject::where('id', $request->subject_id)
        ->where('teacher_id', $teacher->id)
        ->first();

    if (!$subjectcheck) {
        return redirect()->back()->with('error', 'ئەم بابەتە بۆ ئەم مامۆستا نیە');
    }

    $subjectId = $request->input('subject_id');
    $teacherId = $request->input('teacher_id');
    $gradeId = $request->input('grade_id');

    if (!$subjectId || !$teacherId) {
        return redirect()->route('marks.index')->with('error', 'تکایە بابەت و مامۆستا هەڵبژێرە');
    }

    $subject = Subject::with('grades')->findOrFail($subjectId);
    $teacher = Teacher::with('user')->findOrFail($teacherId);

    // Calculate education year
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1);
        $endDate = Carbon::create($today->year + 1, 7, 30);
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1);
        $endDate = Carbon::create($today->year, 7, 30);
    }
    $educationYear = $startDate->format('Y') . '-' . $endDate->format('Y');

    // Filter students
    $studentsQuery = Student::with('class');
    if ($gradeId) {
        $studentsQuery->where('class_id', $gradeId);
        $grade = Grade::find($gradeId);
    } else {
        $studentsQuery->whereIn('class_id', $subject->grades->pluck('id'));
        $grade = $subject->grades->first();
    }

    $students = $studentsQuery->orderBy('class_id')->orderBy('sort_name', 'asc')->get();

    // Get existing marks
    $existingMarks = Mark::where('subject_id', $subjectId)
        ->where('teacher_id', $teacherId)
        ->where('education_year', $educationYear)
        ->whereIn('student_id', $students->pluck('id'))
        ->get()
        ->keyBy('student_id');

    // Merge with students - Include ALL fields
    $studentsWithMarks = $students->map(function ($student) use ($existingMarks) {
        $mark = $existingMarks->get($student->id);
        return [
            'id' => $student->id,
            'name' => $student->name,
            'group' => $student->group,
            'class_id' => $student->class_id,
            'class' => $student->class,
            'mark_id' => $mark->id ?? null,
            
            // Season 1
            'rozhana_s1' => $mark->rozhana_s1 ?? 0,
            'practically_s1' => $mark->practically_s1 ?? 0,
            'theory_s1' => $mark->theory_s1 ?? 0,
            'chalaky_s1' => $mark->chalaky_s1 ?? 0,
            'season1' => $mark->season1 ?? 0,
            
            // Season 2
            'rozhana_s2' => $mark->rozhana_s2 ?? 0,
            'practically_s2' => $mark->practically_s2 ?? 0,
            'theory_s2' => $mark->theory_s2 ?? 0,
            'chalaky_s2' => $mark->chalaky_s2 ?? 0,
            'season2' => $mark->season2 ?? 0,
            
            // Total
            'total_season' => $mark->total_season ?? 0,
            
            // Year marks
            'theory_sary_sal' => $mark->theory_sary_sal ?? 0,
            'practically_sary_sal' => $mark->practically_sary_sal ?? 0,
            'n_sary_sal' => $mark->n_sary_sal ?? null,
            'n_kotay_sal' => $mark->n_kotay_sal ?? null,
            'n_bryar_sarysal' => $mark->n_bryar_sarysal ?? null,
            'sub_unit' => $mark->sub_unit ?? null,
            'cal_units' => $mark->cal_units ?? null,
            
            // Retry marks
            'theory_xwly_2' => $mark->theory_xwly_2 ?? 0,
            'practically_xwly_2' => $mark->practically_xwly_2 ?? 0,
            'nmray_xwly_2' => $mark->nmray_xwly_2 ?? null,
            'n_bryar_xwly_2' => $mark->n_bryar_xwly_2 ?? null,
            'cal_units_xwly_2' => $mark->cal_units_xwly_2 ?? null,
            // Final
            'final_mark' => $mark->final_mark ?? null,
        ];
    });

    return Inertia::render('Marks/Create', [
        'subject' => $subject,
        'teacher' => $teacher,
        'students' => $studentsWithMarks,
        'grade' => $grade,
        'educationYear' => $educationYear,
        'settings' => $settings, 
    ]);
}



    public function storeBulk(Request $request)
    {
        $validated = $request->validate([
            'marks' => 'required|array',
            'marks.*.student_id' => 'required|exists:students,id',
            'marks.*.subject_id' => 'required|exists:subjects,id',
            'marks.*.teacher_id' => 'required|exists:teachers,id',
            'marks.*.class_id' => 'required|exists:grades,id',
            'marks.*.education_year' => 'required|string',
            'marks.*.rozhana_s1' => 'nullable|numeric|min:0|max:20',
            'marks.*.practically_s1' => 'nullable|numeric|min:0|max:20',
            'marks.*.theory_s1' => 'nullable|numeric|min:0|max:20',
            'marks.*.season1' => 'nullable|numeric|min:0|max:20',
            'marks.*.rozhana_s2' => 'nullable|numeric|min:0|max:20',
            'marks.*.practically_s2' => 'nullable|numeric|min:0|max:20',
            'marks.*.theory_s2' => 'nullable|numeric|min:0|max:20',
            'marks.*.season2' => 'nullable|numeric|min:0|max:20',
            'marks.*.total_season' => 'nullable|numeric|min:0',
            'marks.*.student_notes' => 'nullable|string',
        ]);

        $subjectIds = collect($validated['marks'])->pluck('subject_id')->unique();
        $studentIds = collect($validated['marks'])->pluck('student_id')->unique();
        $subjectDepartments = Subject::withoutGlobalScope(DepartmentScope::class)
            ->whereIn('id', $subjectIds)
            ->pluck('department_id', 'id');
        $studentDepartments = Student::withoutGlobalScope(DepartmentScope::class)
            ->whereIn('id', $studentIds)
            ->pluck('department_id', 'id');

        foreach ($validated['marks'] as $markData) {
            Mark::withoutGlobalScope(DepartmentScope::class)->updateOrCreate(
                [
                    'student_id' => $markData['student_id'],
                    'subject_id' => $markData['subject_id'],
                    'education_year' => $markData['education_year'],
                ],
                [
                    'teacher_id' => $markData['teacher_id'],
                    'class_id' => $markData['class_id'],
                    'department_id' => $studentDepartments[$markData['student_id']] ?? $subjectDepartments[$markData['subject_id']] ?? 1,
                    'rozhana_s1' => $markData['rozhana_s1'] ?? 0,
                    'practically_s1' => $markData['practically_s1'] ?? 0,
                    'theory_s1' => $markData['theory_s1'] ?? 0,
                    'season1' => $markData['season1'] ?? 0,
                    'rozhana_s2' => $markData['rozhana_s2'] ?? 0,
                    'practically_s2' => $markData['practically_s2'] ?? 0,
                    'theory_s2' => $markData['theory_s2'] ?? 0,
                    'season2' => $markData['season2'] ?? 0,
                    'total_season' => $markData['total_season'] ?? 0,
                    'student_notes' => $markData['student_notes'] ?? null,
                    
                ]
            );
        }
    
        Cache::forget('marks_distinct_education_years');
        foreach ($subjectIds as $sid) {
            Cache::forget("subject_{$sid}_education_years");
        }

        return redirect()->route('marks.index', [
            'subject_id' => $validated['marks'][0]['subject_id'],
            'teacher_id' => $validated['marks'][0]['teacher_id'],
        ])->with('success', 'نمرەکان بە سەرکەوتوویی تۆمارکران');
    }

    public function excel(Request $request)
    {
        $filters = $request->only(['subject_id', 'teacher_id', 'group', 'search']);
        $subject = Subject::where('id', $filters['subject_id'])->first();

        if (empty($filters['subject_id'])) {
            abort(400, 'تکایە بابەت هەڵبژێرە');
        }

$filename = 'mark_' . preg_replace('/[\/\\\:\*\?"<>\|]/', '_', $subject->name) . '_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

return Excel::download(
    new MarksExport($filters),
    $filename
);

    }

public function admin_subjects_marks(Request $request)
{
    $currentEducationYear = $this->getCurrentEducationYear();
    $selectedYear = $request->filled('year') ? $request->input('year') : $currentEducationYear;

    $query = Subject::select('id', 'name', 'subject_code', 'practically', 'teacher_id', 'department_id')
        ->with([
            'teacher:id,user_id',
            'teacher.user:id,name',
            'grades:id,class_name',
        ])
        ->forDepartment()
        ->whereHas('teacher.user', function ($q) {
            $q->where('name', '!=', 'teacher');
        });

    // Year filter: filter through marks relationship for the selected year
    if ($request->filled('year')) {
        $query->whereHas('marks', function ($q) use ($selectedYear) {
            $q->withoutGlobalScope(DepartmentScope::class)
                ->where('education_year', $selectedYear);
        });
    }

    // Filter by search (subject name)
    if ($request->filled('search')) {
        $query->where('name', 'like', '%' . $request->search . '%');
    }

    // Filter by teacher
    if ($request->filled('teacher_id')) {
        $query->where('teacher_id', $request->teacher_id);
    }

    // Filter by grade
    if ($request->filled('grade_id')) {
        $query->whereHas('grades', function ($q) use ($request) {
            $q->where('grades.id', $request->grade_id);
        });
    }

    // Filter by practical/theoretical
    if ($request->filled('has_practical')) {
        if ($request->has_practical === 'yes') {
            $query->where('practically', 1);
        } elseif ($request->has_practical === 'no') {
            $query->where('practically', 0);
        }
    }

    $subjects = $query->orderBy('subject_code')->get();

    $teachers = Teacher::select('id', 'user_id')
        ->with('user:id,name')
        ->whereHas('subjects')
        ->whereHas('user', function ($q) {
            $q->where('name', '!=', 'teacher');
        })
        ->orderBy('id')
        ->get();

    $grades = Grade::select('id', 'class_name')
        ->forDepartment()
        ->where('id', '!=', 10)
        ->orderBy('id')
        ->get();

    $years = Cache::remember('marks_distinct_education_years', 600, function () {
        return Mark::withoutGlobalScope(DepartmentScope::class)
            ->select('education_year')
            ->distinct()
            ->orderBy('education_year', 'desc')
            ->get();
    });

    if (!$years->contains('education_year', $currentEducationYear)) {
        $years = $years->concat([(object) ['education_year' => $currentEducationYear]])
            ->sortByDesc('education_year')
            ->values();
    }

    return Inertia::render('Marks/Admin/SubjectMarks', [
        'subjects' => $subjects,
        'teachers' => $teachers,
        'grades' => $grades,
        'years' => $years->values(),
        'filter' => array_merge(
            $request->only(['search', 'teacher_id', 'grade_id', 'has_practical']),
            ['year' => $selectedYear]
        ),
    ]);
}



    /**
     * Admin: List marks for any subject
     */
  public function admin_index(Request $request, $subjectId)
{
    $subject = Subject::withoutGlobalScope(DepartmentScope::class)
        ->select('id', 'name', 'practically', 'teacher_id', 'department_id')
        ->with('grades:id,class_name')
        ->findOrFail($subjectId);

    $selectedDepartmentId = Subject::getSelectedDepartmentId();
    if ($selectedDepartmentId && (int) $subject->department_id !== $selectedDepartmentId) {
        return redirect()->route('admin.marks.subjects_marks');
    }

    $currentEducationYear = $this->getCurrentEducationYear();
    $selectedYear = $request->filled('education_year')
        ? $request->input('education_year')
        : $currentEducationYear;

    $query = Mark::withoutGlobalScope(DepartmentScope::class)
        ->select([
            'id',
            'student_id',
            'education_year',
            'rozhana_s1',
            'practically_s1',
            'theory_s1',
            'season1',
            'rozhana_s2',
            'practically_s2',
            'theory_s2',
            'season2',
            'total_season',
            'student_notes',
            'final_mark',
        ])
        ->with(['student:id,name,group'])
        ->where('subject_id', $subject->id)
        ->where('education_year', $selectedYear);

    if ($request->filled('teacher_id')) {
        $query->where('teacher_id', $request->teacher_id);
    }

    if ($request->filled('group')) {
        $query->whereHas('student', fn($q) => $q->where('group', $request->group));
    }

    if ($request->filled('search')) {
        $query->whereHas('student', fn($q) => $q->where('name', 'like', $request->search . '%'));
    }

    $marks = $query->orderBy('total_season', 'desc')
        ->paginate(40)
        ->withQueryString();

    $selectedTeacher = $request->filled('teacher_id')
        ? Teacher::select('id', 'user_id')->with('user:id,name')->find($request->teacher_id)
        : null;

    // Get distinct education years for this subject (cached)
    $educationYears = Cache::remember("subject_{$subject->id}_education_years", 600, function () use ($subject) {
        return Mark::withoutGlobalScope(DepartmentScope::class)
            ->where('subject_id', $subject->id)
            ->distinct()
            ->pluck('education_year');
    })
        ->push($currentEducationYear)
        ->unique()
        ->sortDesc()
        ->values();

    return Inertia::render('Marks/Admin/Index', [
        'marks' => $marks,
        'subject' => $subject,
        'selectedTeacher' => $selectedTeacher,
        'educationYears' => $educationYears,
        'filter' => array_merge(
            $request->only(['search', 'group', 'teacher_id']),
            ['education_year' => $selectedYear]
        ),
        'pagination' => $marks->links()->toHtml(),
    ]);
}

    /**
     * Admin: Create/edit marks form
     */
public function admin_create(Request $request, Subject $subject)
{
    $teacher = $request->filled('teacher_id')
        ? Teacher::with('user')->find($request->teacher_id)
        : $subject->teacher;

    $students = Student::whereIn('class_id', $subject->grades->pluck('id'))
        ->with('class')
        ->orderBy('group', 'asc')
        ->orderBy('sort_name', 'asc')
        ->get();

     
    if (!$request->filled('year')) {
        $today = Carbon::today(); 
        $educationYear = $today->month >= 8
        ? $today->year . '-' . ($today->year + 1)
        : ($today->year - 1) . '-' . $today->year;
    } else {
        $educationYear = $request->input('year');
    }

    

    $existingMarks = Mark::withoutGlobalScope(DepartmentScope::class)
        ->where('subject_id', $subject->id)
        ->whereIn('student_id', $students->pluck('id'))
        ->where('education_year', $educationYear)
        ->get()
        ->keyBy('student_id');

    $studentsWithMarks = $students->map(function ($student) use ($existingMarks) {
        $mark = $existingMarks->get($student->id);
        return [
            'id' => $student->id,
            'name' => $student->name,
            'group' => $student->group,
            'class_id' => $student->class_id,
            'class' => $student->class,
            'mark_id' => $mark->id ?? null,

            // Season 1 fields
            'rozhana_s1' => $mark->rozhana_s1 ?? 0,
            'practically_s1' => $mark->practically_s1 ?? 0,
            'theory_s1' => $mark->theory_s1 ?? 0,
            'chalaky_s1' => $mark->chalaky_s1 ?? 0,
            'season1' => $mark->season1 ?? 0,

            // Season 2 fields
            'rozhana_s2' => $mark->rozhana_s2 ?? 0,
            'practically_s2' => $mark->practically_s2 ?? 0,
            'theory_s2' => $mark->theory_s2 ?? 0,
            'chalaky_s2' => $mark->chalaky_s2 ?? 0,
            'season2' => $mark->season2 ?? 0,

            // Total season
            'total_season' => $mark->total_season ?? 0,

            // Year marks
            'theory_sary_sal' => $mark->theory_sary_sal ?? 0,
            'practically_sary_sal' => $mark->practically_sary_sal ?? 0,
            'n_sary_sal' => $mark->n_sary_sal ?? 0,
            'n_kotay_sal' => $mark->n_kotay_sal ?? 0,
            'n_bryar_sarysal' => $mark->n_bryar_sarysal ?? 0,
            'sum_kotay_sal' => ($mark ? $mark->n_kotay_sal + $mark->n_bryar_sarysal : 0),
            'sub_unit' => $mark->sub_unit ?? 0,
            'cal_units' => $mark->cal_units ?? 0,

            // Retry marks
            'theory_xwly_2' => $mark->theory_xwly_2 ?? 0,
            'practically_xwly_2' => $mark->practically_xwly_2 ?? 0,
            'nmray_xwly_2' => $mark->nmray_xwly_2 ?? 0,
            'n_bryar_xwly_2' => $mark->n_bryar_xwly_2 ?? 0,
            'sum_xwly_2' => ($mark ? $mark->sum_xwly_2 + $mark->nmray_xwly_2 : 0),
            'cal_units_xwly_2' => $mark->cal_units_xwly_2 ?? 0,

            // Notes and final
            'student_notes' => $mark->student_notes ?? 0,
            'final_mark' => $mark->final_mark ?? 0,
        ];
    });

    $highlightedStudentId = $request->input('student');

    if (str_contains(strtolower(trim($subject->name)), 'project')) {
        return Inertia::render('Marks/Admin/ProjectCreate', [
            'subject' => $subject->load('grades'),
            'teacher' => $teacher,
            'students' => $studentsWithMarks,
            'grade' => $subject->grades->first(),
            'educationYear' => $educationYear,
            'highlightedStudentId' => $highlightedStudentId,
        ]);
    }

    return Inertia::render('Marks/Admin/Create', [
        'subject' => $subject->load('grades'),
        'teacher' => $teacher,
        'students' => $studentsWithMarks,
        'grade' => $subject->grades->first(),
        'educationYear' => $educationYear,
        'highlightedStudentId' => $highlightedStudentId,
    ]);
}



    /**
     * Admin: Bulk store marks with ALL fields
     */
public function admin_storeBulk(Request $request, Subject $subject)
{
    $validated = $request->validate([
        'marks' => 'required|array',
        'marks.*.student_id' => 'required|exists:students,id',
        'marks.*.teacher_id' => 'required|exists:teachers,id',
        'marks.*.class_id' => 'required|exists:grades,id',
        'marks.*.education_year' => 'required|string',
        
        // Season 1 - allow decimals
        'marks.*.rozhana_s1' => 'nullable|numeric|min:0|max:20',
        'marks.*.practically_s1' => 'nullable|numeric|min:0|max:20',
        'marks.*.theory_s1' => 'nullable|numeric|min:0|max:20',
        'marks.*.chalaky_s1' => 'nullable|numeric|min:0|max:20',
        'marks.*.season1' => 'nullable|numeric|min:0|max:20',
        
        // Season 2 - allow decimals
        'marks.*.rozhana_s2' => 'nullable|numeric|min:0|max:20',
        'marks.*.practically_s2' => 'nullable|numeric|min:0|max:20',
        'marks.*.theory_s2' => 'nullable|numeric|min:0|max:20',
        'marks.*.chalaky_s2' => 'nullable|numeric|min:0|max:20',
        'marks.*.season2' => 'nullable|numeric|min:0|max:20',
        'marks.*.total_season' => 'nullable|numeric|min:0|max:40',
        
        // Additional fields - split columns
        'marks.*.theory_sary_sal' => 'nullable|numeric|min:0|max:60',
        'marks.*.practically_sary_sal' => 'nullable|numeric|min:0|max:60',
        'marks.*.n_sary_sal' => 'nullable|numeric|min:0|max:100',
        'marks.*.n_kotay_sal' => 'nullable|numeric|min:0|max:100',
        'marks.*.n_bryar_sarysal' => 'nullable|numeric|min:0|max:100',
        'marks.*.sum_kotay_sal' => 'nullable|numeric|min:0|max:100',
        'marks.*.sub_unit' => 'nullable|numeric',
        'marks.*.cal_units' => 'nullable|numeric',
        
        // Retry fields - split columns
        'marks.*.theory_xwly_2' => 'nullable|numeric|min:0|max:60',
        'marks.*.practically_xwly_2' => 'nullable|numeric|min:0|max:60',
        'marks.*.nmray_xwly_2' => 'nullable|numeric|min:0|max:100',
        'marks.*.n_bryar_xwly_2' => 'nullable|numeric|min:0|max:100',
        'marks.*.sum_xwly_2' => 'nullable|numeric|min:0|max:100',
        'marks.*.cal_units_xwly_2' => 'nullable|numeric',
        
        'marks.*.final_mark' => 'nullable|numeric|min:0|max:100',
    ]);

    try {
        DB::beginTransaction();

        $studentIds = collect($validated['marks'])->pluck('student_id')->unique();
        $studentDepartments = Student::withoutGlobalScope(DepartmentScope::class)
            ->whereIn('id', $studentIds)
            ->pluck('department_id', 'id');

        foreach ($validated['marks'] as $markData) {
            Mark::withoutGlobalScope(DepartmentScope::class)->updateOrCreate(
                [
                    'student_id' => $markData['student_id'],
                    'subject_id' => $subject->id,
                    'education_year' => $markData['education_year'],
                ],
                [
                    'teacher_id' => $markData['teacher_id'],
                    'class_id' => $markData['class_id'],
                    'department_id' => $studentDepartments[$markData['student_id']] ?? $subject->department_id ?? 1,
                    
                    // Season 1
                    'rozhana_s1' => $markData['rozhana_s1'] ?? 0,
                    'practically_s1' => $markData['practically_s1'] ?? 0,
                    'theory_s1' => $markData['theory_s1'] ?? 0,
                    'chalaky_s1' => $markData['chalaky_s1'] ?? 0,
                    'season1' => $markData['season1'] ?? 0,
                    
                    // Season 2
                    'rozhana_s2' => $markData['rozhana_s2'] ?? 0,
                    'practically_s2' => $markData['practically_s2'] ?? 0,
                    'theory_s2' => $markData['theory_s2'] ?? 0,
                    'chalaky_s2' => $markData['chalaky_s2'] ?? 0,
                    'season2' => $markData['season2'] ?? 0,
                    'total_season' => $markData['total_season'] ?? 0,
                    
                    // Year marks - split columns
                    'theory_sary_sal' => $markData['theory_sary_sal'] ?? 0,
                    'practically_sary_sal' => $markData['practically_sary_sal'] ?? 0,
                    'n_sary_sal' => $markData['n_sary_sal'] ?? 0,
                    'n_kotay_sal' => $markData['n_kotay_sal'] ?? 0,
                    'n_bryar_sarysal' => $markData['n_bryar_sarysal'] ?? 0,
                    'sum_kotay_sal' => $markData['sum_kotay_sal'] ?? 0,
                    'sub_unit' => $markData['sub_unit'] ?? 0,
                    'cal_units' => $markData['cal_units'] ?? 0,
                    
                    // Retry marks - split columns
                    'theory_xwly_2' => $markData['theory_xwly_2'] ?? 0,
                    'practically_xwly_2' => $markData['practically_xwly_2'] ?? 0,
                    'nmray_xwly_2' => $markData['nmray_xwly_2'] ?? 0,
                    'n_bryar_xwly_2' => $markData['n_bryar_xwly_2'] ?? 0,
                    'sum_xwly_2' => $markData['sum_xwly_2'] ?? 0,
                    'cal_units_xwly_2' => $markData['cal_units_xwly_2'] ?? 0,
                    
                    // Final
                    'final_mark' => $markData['final_mark'] ?? 0,
                ]
            );
        }

        DB::commit();

        Cache::forget('marks_distinct_education_years');
        Cache::forget("subject_{$subject->id}_education_years");

        return redirect()->route('admin.marks.index', ['subject' => $subject->id])
            ->with('success', 'نمرەکان بە سەرکەوتوویی تۆمارکران ✅');
            
    } catch (\Exception $e) {
        DB::rollBack();  
        return redirect()->back()
            ->with('error', 'هەڵەیەک ڕوویدا: ' . $e->getMessage())
            ->withInput();
    }
}



public function admin_excel(Request $request, Subject $subject)
{
    // Get filters from request
    $filters = [
        'class_id' => $request->input('class_id'),
        'education_year' => $request->input('education_year') ?: $this->getCurrentEducationYear(),
        'group' => $request->input('group'),
    ];

    // Sanitize subject name for filename
    $safeName = preg_replace('/[\/\\\:\*\?"<>\|]/', '_', $subject->name);
    
    // Generate filename
    $filename = 'marks_' . $safeName . '_' . date('Y-m-d_H-i-s') . '.xlsx';

    return Excel::download(
        new AdminMarksExport($subject->id, $filters),
        $filename
    );
}


public function exportPdf(Request $request, $subjectId)
{
    $filters = $request->only(['class_id', 'education_year', 'group']);
    $filters['education_year'] = $filters['education_year'] ?: $this->getCurrentEducationYear();

    $query = Mark::withoutGlobalScope(DepartmentScope::class)
        ->select('marks.*')
        ->join('students', 'marks.student_id', '=', 'students.id')
        ->with(['student.class', 'subject', 'teacher.user'])
        ->where('marks.subject_id', $subjectId);

    if (!empty($filters['class_id'])) {
        $query->where('marks.class_id', $filters['class_id']);
    }

    if (!empty($filters['education_year'])) {
        $query->where('marks.education_year', $filters['education_year']);
    }

    if (!empty($filters['group'])) {
        $query->where('students.group', $filters['group']);
    }

    $marks = $query->orderBy('marks.class_id')
        ->orderBy('students.group')
        ->orderBy('students.name')
        ->get();
    $subject = Subject::find($subjectId);
    $education_year = $request->input('education_year')?? "هەموو سالەکان";    
    $group = $request->input('group')?? "هەموو گرووپەکان";    
    
    return view('print.mark.mark_print', compact('marks', 'subject','education_year' ,'group'));
}




public function subjects_marks_zero(Request $request)
{
    $zeroMarkFields = [
        'practically_s1' => 'پراکتیکی وەرزی یەکەم',
        'theory_s1' => 'تیۆری وەرزی یەکەم',
        'practically_s2' => 'پراکتیکی وەرزی دووەم',
        'theory_s2' => 'تیۆری وەرزی دووەم',
        'theory_sary_sal' => 'تیۆری سەری ساڵ',
        'practically_sary_sal' => 'پراکتیکی سەری ساڵ',
    ];

    $request->validate([
        'year'       => 'nullable|string',
        'grade_id'   => 'nullable|exists:grades,id',
        'group'      => 'nullable|string',
        'mark_field' => 'nullable|in:' . implode(',', array_keys($zeroMarkFields)),
    ]); // [web:112]

    $selectedYear = $request->filled('year') ? $request->input('year') : $this->getCurrentEducationYear();
    $selectedZeroField = $request->input('mark_field', 'theory_s1');

    // load all subjects (with teacher if you want)
    $subjects = Subject::query()
        ->forDepartment()
        ->with(['teacher.user', 'grades'])
        ->when($request->filled('grade_id'), function ($query) use ($request) {
            $query->whereHas('grades', function ($gradeQuery) use ($request) {
                $gradeQuery->where('grades.id', $request->grade_id);
            });
        })
        ->when(str_starts_with($selectedZeroField, 'practically_'), function ($query) {
            $query->where('practically', 1);
        })
        ->orderBy('subject_code')
        ->get();

    $grades = Grade::forDepartment()->where('id', '!=', 10)
        ->orderBy('id')
        ->get();

    $years = Mark::withoutGlobalScope(DepartmentScope::class)
        ->select('education_year')
        ->distinct()
        ->orderBy('education_year', 'desc')
        ->get();
    // load marks for that year + filters (scoped to department's subjects)
    $marksQuery = Mark::withoutGlobalScope(DepartmentScope::class)
        ->with(['student.class', 'subject'])
        ->whereIn('subject_id', $subjects->pluck('id'))
        ->where('education_year', $selectedYear)
        ->where(function ($query) use ($selectedZeroField) {
            $query->where($selectedZeroField, 0)
                ->orWhereNull($selectedZeroField);
        });

    if ($request->filled('grade_id')) {
        $marksQuery->where('class_id', $request->grade_id);
    }

    if ($request->filled('group')) {
        $marksQuery->whereHas('student', function ($q) use ($request) {
            $q->where('group', $request->group);
        });
    }

    $marks = $marksQuery
        ->orderBy('class_id')
        ->orderBy('student_id')
        ->get();

    // group marks by subject_id for easy printing in blade
    $marksBySubject = $marks->groupBy('subject_id');

    $education_year = $selectedYear;
    $group = $request->input('group') ?? 'هەموو گرووپەکان';
    $selectedGrade = $request->filled('grade_id')
        ? $grades->firstWhere('id', (int) $request->grade_id)
        : null;
    $stageLabel = $selectedGrade?->class_name ?? 'هەموو قۆناغەکان';

    return view('print.mark.zero_mark', compact(
        'subjects',
        'marksBySubject',
        'education_year',
        'zeroMarkFields',
        'selectedZeroField',
        'grades',
        'years',
        'stageLabel',
        'group',
    ));
}




}
