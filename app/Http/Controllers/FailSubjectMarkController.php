<?php

namespace App\Http\Controllers;

use App\Models\FailSubjectMark;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Grade;
use App\Models\Mark;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class FailSubjectMarkController extends Controller
{
    public function index(Request $request)
    {
        $query = FailSubjectMark::with(['student.class', 'subject', 'teacher.user', 'grade'])->forDepartment();

      if ($request->filled('search')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('name', 'like', $request->search . '%');
            });
        }
        
        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        if ($request->filled('education_year')) {
            $query->where('education_year', $request->education_year);
        }

        $marks = $query->orderBy('id', 'desc')->paginate(40)->withQueryString();

        $grades = Grade::where('id', '!=', 10)->get();
        $years = FailSubjectMark::select('education_year')->distinct()->orderBy('education_year', 'desc')->get();

        return Inertia::render('Marks/FailSubjects/Index', [
            'marks' => $marks,
            'grades' => $grades,
            'years' => $years,
            'filter' => $request->only(['search', 'class_id', 'education_year']),
            'pagination' => $marks->links()->toHtml(),
        ]);
    }

    public function assign(Request $request)
    {
        $students = Student::with('class')->orderBy('class_id')->orderBy('group')->orderBy('name')->get();
        $subjects = Subject::with('grades')->get()->sortBy(function($subject) {
            $grade = $subject->grades->sortBy('id')->first();
            $gradeId = $grade ? str_pad($grade->id, 5, '0', STR_PAD_LEFT) : '99999';
            return $gradeId . '_' . $subject->name;
        })->values();
        $teachers = Teacher::with('user')->whereHas('user', function($q) {
            $q->where('name', '!=', 'teacher');
        })->get();
        $grades = Grade::where('id', '!=', 10)->get();

        $today = Carbon::today();
        if ($today->month >= 8) {
            $educationYear = $today->year . '-' . ($today->year + 1);
        } else {
            $educationYear = ($today->year - 1) . '-' . $today->year;
        }

        return Inertia::render('Marks/FailSubjects/Assign', [
            'students' => $students,
            'subjects' => $subjects,
            'teachers' => $teachers,
            'grades' => $grades,
            'defaultYear' => $educationYear,
        ]);
    }

    public function storeAssign(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'required|exists:teachers,id',
            'class_id' => 'required|exists:grades,id',
            'education_year' => 'required|string',
        ]);

        $student = Student::find($request->student_id);
        $grade = Grade::find($request->class_id);

        FailSubjectMark::updateOrCreate(
            [
                'student_id' => $request->student_id,
                'subject_id' => $request->subject_id,
                'education_year' => $request->education_year,
            ],
            [
                'teacher_id' => $request->teacher_id,
                'class_id' => $request->class_id,
                'department_id' => $student?->department_id ?? $grade?->department_id ?? session('selected_department_id'),
            ]
        );

        return redirect()->route('admin.fail_subjects.index')->with('success', 'بابەتی کەوتوو بە سەرکەوتوویی بۆ خوێندکار زیادکرا.');
    }

    public function addMarks(Request $request)
    {
        $subjectId = $request->input('subject_id');
        $teacherId = $request->input('teacher_id');
        $year = $request->input('education_year');

        $query = FailSubjectMark::with(['student.class', 'subject', 'teacher.user', 'grade'])->forDepartment();
        
        if ($subjectId) $query->where('subject_id', $subjectId);
        if ($teacherId) $query->where('teacher_id', $teacherId);
        if ($year) $query->where('education_year', $year);

        $failMarks = $query->orderBy('student_id')->get();

        $subjects = Subject::with('grades')->get()->sortBy(function($subject) {
            $grade = $subject->grades->sortBy('id')->first();
            $gradeId = $grade ? str_pad($grade->id, 5, '0', STR_PAD_LEFT) : '99999';
            return $gradeId . '_' . $subject->name;
        })->values();
        $teachers = Teacher::with('user')->whereHas('user', function($q) {
            $q->where('name', '!=', 'teacher');
        })->get();
        $years = FailSubjectMark::select('education_year')->distinct()->orderBy('education_year', 'desc')->get();

        return Inertia::render('Marks/FailSubjects/AddMarks', [
            'failMarks' => $failMarks,
            'subjects' => $subjects,
            'teachers' => $teachers,
            'years' => $years,
            'filter' => $request->only(['subject_id', 'teacher_id', 'education_year']),
        ]);
    }

    public function storeMarks(Request $request)
    {
        $validated = $request->validate([
            'marks' => 'required|array',
            'marks.*.id' => 'required|exists:fail_subject_marks,id',
            'marks.*.n_kotay_sal' => 'nullable|numeric|min:0|max:100',
            'marks.*.nmray_xwly_2' => 'nullable|numeric|min:0|max:100',
            'marks.*.final_mark' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            foreach ($validated['marks'] as $markData) {
                FailSubjectMark::where('id', $markData['id'])->update([
                    'n_kotay_sal' => $markData['n_kotay_sal'] ?? 0,
                    'nmray_xwly_2' => $markData['nmray_xwly_2'] ?? 0,
                    'final_mark' => $markData['final_mark'] ?? 0,
                ]);
            }
            DB::commit();
            
            return redirect()->route('admin.fail_subjects.index')->with('success', 'نمرەکان بە سەرکەوتوویی تۆمارکران ✅');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'هەڵەیەک ڕوویدا: ' . $e->getMessage());
        }
    }

    public function print(Request $request)
    {
        $query = FailSubjectMark::with(['student.class', 'subject', 'teacher.user', 'grade'])->forDepartment();

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->filled('education_year')) {
            $query->where('education_year', $request->education_year);
        }

        $marks = $query->orderBy('class_id')->orderBy('student_id')->get();
        $education_year = $request->input('education_year') ?? "هەموو ساڵەکان";

        return view('print.marks.print-fail-subjects', compact('marks', 'education_year'));
    }
}
