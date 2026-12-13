<?php

namespace App\Http\Controllers;

use App\Models\StudentFreeFee;
use App\Models\Student;
use App\Models\Grade;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentFreeFeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = StudentFreeFee::query()->forDepartment();

        if ($search = $request->input('search')) {
            $query->whereHas('student', function ($q) use ($search) {
                $q->withTrashed()
                    ->where('name', 'like', "%{$search}%");
            });
        }

        if ($schoolYear = $request->input('school_year')) {
            $query->where('school_year', $schoolYear);
        }

        if ($educationYear = $request->input('education_year')) {
            $query->where('education_year', $educationYear);
        }

        if ($reason = $request->input('reason')) {
            $query->where('reason', 'like', "%{$reason}%");
        }

        $studentFreeFees = $query->with([
                'student' => fn ($q) => $q->withTrashed(),
            ])
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $educationYears = StudentFreeFee::select('education_year')
            ->distinct()
            ->orderBy('education_year', 'desc')
            ->pluck('education_year');

        return Inertia::render('StudentFreeFees/Index', [
            'studentFreeFees' => $studentFreeFees,
            'educationYears' => $educationYears,
            'filters' => $request->all(),
        ]);
    }

    /**
     * Print student free fees with filters
     */
    public function print(Request $request)
    {
        $query = StudentFreeFee::query()->forDepartment();

        // Filter by student name
        if ($search = $request->input('search')) {
            $query->whereHas('student', function ($q) use ($search) {
                $q->withTrashed()
                    ->where('name', 'like', "%{$search}%");
            });
        }

        // Filter by school year
        if ($schoolYear = $request->input('school_year')) {
            $query->where('school_year', $schoolYear);
        }

        // Filter by education year
        if ($educationYear = $request->input('education_year')) {
            $query->where('education_year', $educationYear);
        }

        // Filter by reason
        if ($reason = $request->input('reason')) {
            $query->where('reason', 'like', "%{$reason}%");
        }

        $studentFreeFees = $query->with([
                'student' => fn ($q) => $q->withTrashed(),
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        if ($studentFreeFees->isEmpty()) {
            return redirect()->back()->with('error', 'هیچ تۆمارێک بە فلتەرەکانی دیاریکراو نەدۆزرایەوە!');
        }

        $totalAmount = $studentFreeFees->sum('amount');
        $filters = $request->only(['search', 'school_year', 'education_year', 'reason']);

        return view('print.accountant.student_free_fees', compact('studentFreeFees', 'totalAmount', 'filters'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $filters = $request->only(['search', 'class_id']);

        $query = Student::query();

        if ($filters['search'] ?? null) {
            $query->where('name', 'like', "{$filters['search']}%");
        }

        if ($filters['class_id'] ?? null) {
            $query->where('class_id', $filters['class_id']);
        }

        $students = $query->with('class')
            ->orderBy('class_id', 'asc')
            ->orderBy('name', 'asc')
            ->whereNot('class_id', 10)
            ->get();

        $startYear = 2024;
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('m');

        if ($currentMonth >= 8) {
            $currentYear++;
        }

        $classes = Grade::whereNot('id', 10)->get();
        
        $educationYears = [];
        for ($year = $startYear; $year < $currentYear + 2; $year++) {
            $educationYears[] = $year . '-' . ($year + 1);
        }

        return Inertia::render('StudentFreeFees/Create', [
            'students' => $students,
            'classes' => $classes,
            'educationYears' => $educationYears,
            'filters' => $filters,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate(
            [
                'student_id' => 'required|exists:students,id',
                'reason' => 'required|string|max:255',
                'school_year' => 'required|integer|min:1|max:5',
                'education_year' => 'required|string|regex:/^\d{4}-\d{4}$/',
                'amount' => 'required|numeric|min:0|max:99999999.99',
                'notes' => 'nullable|string|max:500',
            ],
            [
                'student_id.required' => 'ناوی خوێندکار داواکراوە.',
                'student_id.exists' => 'خوێندکاری دیاریکراو بوونی نییە.',
                'reason.required' => 'هۆکار داواکراوە.',
                'reason.string' => 'هۆکار دەبێت دەق بێت.',
                'reason.max' => 'هۆکار نابێت لە ٢٥٥ پیت زیاتر بێت.',
                'school_year.required' => 'قۆناغی خوێندن داواکراوە.',
                'school_year.integer' => 'قۆناغی خوێندن دەبێت ژمارە بێت.',
                'school_year.min' => 'قۆناغی خوێندن دەبێت لانیکەم ١ بێت.',
                'school_year.max' => 'قۆناغی خوێندن نابێت لە ٥ زیاتر بێت.',
                'education_year.required' => 'ساڵی خوێندن داواکراوە.',
                'education_year.string' => 'ساڵی خوێندن دەبێت دەق بێت.',
                'education_year.regex' => 'فۆرماتی ساڵی خوێندن دەبێت YYYY-YYYY بێت (بۆ نموونە، ٢٠٢٣-٢٠٢٤).',
                'amount.required' => 'بڕی پارە داواکراوە.',
                'amount.numeric' => 'بڕی پارە دەبێت ژمارە بێت.',
                'amount.min' => 'بڕی پارە دەبێت لانیکەم ٠ بێت.',
                'amount.max' => 'بڕی پارە نابێت لە ٩٩٩٩٩٩٩٩.٩٩ زیاتر بێت.',
                'notes.string' => 'تێبینی دەبێت دەق بێت.',
                'notes.max' => 'تێبینی نابێت لە ٥٠٠ پیت زیاتر بێت.',
            ]
        );

        $exists = StudentFreeFee::where('student_id', $validated['student_id'])
            ->where('school_year', $validated['school_year'])
            ->where('education_year', $validated['education_year'])
            ->exists();

        if ($exists) {
            return redirect()
                ->back()
                ->with('error', 'ئەم خوێندکارە پێشتر تۆماری خۆڕای کرێی هەیە بۆ ئەم قۆناغ و ساڵی خوێندنە.');
        }

        $validated['department_id'] = session('selected_department_id');
        StudentFreeFee::create($validated);

        return redirect()
            ->route('student_free_fees.index')
            ->with('success', 'تۆماری کرێی بەخشراوی خوێندکار بە سەرکەوتوویی دروستکرا.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $startYear = 2024;
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('m');

        if ($currentMonth >= 8) {
            $currentYear++;
        }

        $educationYears = [];
        for ($year = $startYear; $year < $currentYear + 3; $year++) {
            $educationYears[] = $year . '-' . ($year + 1);
        }

        $studentFreeFee = StudentFreeFee::with([
            'student' => fn ($q) => $q->withTrashed(),
        ])->findOrFail($id);

        $students = Student::select('id', 'name', 'class_id')
            ->with('class')
            ->orderBy('name', 'asc')
            ->get();

        return Inertia::render('StudentFreeFees/Edit', [
            'studentFreeFee' => $studentFreeFee,
            'students' => $students,
            'educationYears' => $educationYears,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $studentFreeFee = StudentFreeFee::findOrFail($id);

        $validated = $request->validate(
            [
                'student_id' => 'required|exists:students,id',
                'reason' => 'required|string|max:255',
                'school_year' => 'required|integer|min:1|max:5',
                'education_year' => 'required|string|regex:/^\d{4}-\d{4}$/',
                'amount' => 'required|numeric|min:0|max:99999999.99',
                'notes' => 'nullable|string|max:500',
            ],
            [
                'student_id.required' => 'ناوی خوێندکار داواکراوە.',
                'student_id.exists' => 'خوێندکاری دیاریکراو بوونی نییە.',
                'reason.required' => 'هۆکار داواکراوە.',
                'reason.string' => 'هۆکار دەبێت دەق بێت.',
                'reason.max' => 'هۆکار نابێت لە ٢٥٥ پیت زیاتر بێت.',
                'school_year.required' => 'قۆناغی خوێندن داواکراوە.',
                'school_year.integer' => 'قۆناغی خوێندن دەبێت ژمارە بێت.',
                'school_year.min' => 'قۆناغی خوێندن دەبێت لانیکەم ١ بێت.',
                'school_year.max' => 'قۆناغی خوێندن نابێت لە ٥ زیاتر بێت.',
                'education_year.required' => 'ساڵی خوێندن داواکراوە.',
                'education_year.string' => 'ساڵی خوێندن دەبێت دەق بێت.',
                'education_year.regex' => 'فۆرماتی ساڵی خوێندن دەبێت YYYY-YYYY بێت (بۆ نموونە، ٢٠٢٣-٢٠٢٤).',
                'amount.required' => 'بڕی پارە داواکراوە.',
                'amount.numeric' => 'بڕی پارە دەبێت ژمارە بێت.',
                'amount.min' => 'بڕی پارە دەبێت لانیکەم ٠ بێت.',
                'amount.max' => 'بڕی پارە نابێت لە ٩٩٩٩٩٩٩٩.٩٩ زیاتر بێت.',
                'notes.string' => 'تێبینی دەبێت دەق بێت.',
                'notes.max' => 'تێبینی نابێت لە ٥٠٠ پیت زیاتر بێت.',
            ]
        );

        $exists = StudentFreeFee::where('student_id', $validated['student_id'])
            ->where('school_year', $validated['school_year'])
            ->where('education_year', $validated['education_year'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return redirect()
                ->back()
                ->with('error', 'ئەم خوێندکارە پێشتر تۆماری خۆڕای کرێی هەیە بۆ ئەم قۆناغ و ساڵی خوێندنە.');
        }

        $validated['department_id'] = session('selected_department_id');
        $studentFreeFee->update($validated);

        return redirect()
            ->route('student_free_fees.index')
            ->with('success', 'تۆماری کرێی بەخشراوی خوێندکار بە سەرکەوتوویی نوێکرایەوە.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $studentFreeFee = StudentFreeFee::findOrFail($id);

        $studentFreeFee->delete();

        return redirect()
            ->route('student_free_fees.index')
            ->with('success', 'تۆماری کرێی بەخشراوی خوێندکار بە سەرکەوتوویی سڕایەوە.');
    }
}
