<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Scopes\DepartmentScope;
use App\Models\StudentFee;
use App\Models\Student;
use App\Models\StudentFeePayment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentFeesController extends Controller
{
    /**
     * Recalculate and save the status of a StudentFee based on paid_amount vs amount.
     * This is the single source of truth for status logic.
     */
    private function recalculateStatus(StudentFee $studentFee): void
    {
        $paidAmount = (float) $studentFee->paid_amount;
        $amount = (float) $studentFee->amount;

        if ($paidAmount <= 0) {
            $studentFee->status = 'unpaid';
        } elseif ($paidAmount >= $amount) {
            $studentFee->status = 'paid';
        } else {
            $studentFee->status = 'partial';
        }
        $studentFee->save();
    }

    /**
     * Display a listing of the resource.
     */
public function index(Request $request)
{
    $query = StudentFee::query()->forDepartment();

    // 🔴 Search by student name (FIXED)
    if ($search = $request->input('search')) {
        $query->whereHas('student', function ($q) use ($search) {
            $q->withTrashed()
              ->where('name', 'like', "{$search}%");
        });
    }

    // Payment filter
    if ($paymentId = $request->input('payment_id')) {
        $query->whereHas('payments', function ($q) use ($paymentId) {
            $q->where('id', $paymentId);
        });
    }

    // Class filter
    if ($classId = $request->input('class')) {
        $query->where('class_id', $classId);
    }

    // Status filter
    if ($status = $request->input('status')) {
        if ($status === 'paid_or_partial') {
            $query->whereIn('status', ['paid', 'partial']);
        } else {
            $query->where('status', $status);
        }
    }

    // School year filter
    if ($schoolYear = $request->input('school_year')) {
        $query->where('school_year', $schoolYear);
    }

    // Education year filter
    if ($educationYear = $request->input('education_year')) {
        $query->where('education_year', $educationYear);
    }

    // 🔴 FIXED EAGER LOADING (IMPORTANT)
    $studentFees = $query->with([
            'student' => function ($q) {
                $q->withTrashed()->with('user');
            },
            'class',
            'payments'
        ])
        ->orderBy('created_at', 'desc')
        ->paginate(20)
        ->appends($request->query());

    $classes = Grade::all();

    $educationYears = StudentFee::select('education_year')
        ->distinct()
        ->pluck('education_year');

    return Inertia::render('Student_fees/Index', [
        'studentFees' => $studentFees,
        'classes' => $classes,
        'educationYears' => $educationYears,
        'filter' => $request->all(),
        'pagination' => $studentFees->links()->toHtml(),
    ]);
}

    /**
     * Show the form for creating a new resource.
     */
public function create(Request $request)
{
    $filters = $request->only(['search', 'class_id']);


    if (isset($filters['class_id']) && $filters['class_id'] == 10) {
        return redirect()->route('student_fees.create');
    }

    $students = Student::with('class')
        ->when($filters['search'] ?? null, function ($query, $search) {
            $query->where('name', 'like', "{$search}%");
        })
        ->when($filters['class_id'] ?? null, function ($query, $classId) {
            $query->where('class_id', $classId);
        })
        ->orderBy('class_id', 'asc')
        ->whereNot('class_id', 10)
        ->orderBy('name', 'asc')
        ->get();

    $classes = Grade::all();

    $startYear = 2024;
    $currentYear = (int) date('Y');
    $currentMonth = (int) date('m');

    if ($currentMonth >= 8) {
        $currentYear++;
    }

    $educationYears = [];
    for ($year = $startYear; $year < $currentYear + 2; $year++) {
        $educationYears[] = $year . '-' . ($year + 1);
    }

    return Inertia::render('Student_fees/Create', [
        'students'       => $students,
        'classes'        => $classes,
        'filters'        => $filters,
        'educationYears' => $educationYears,
    ]);
}




    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id'   => 'required|exists:students,id',
            'class_id'     => 'required|exists:grades,id',
            'school_year'  => 'required|integer',
            'education_year'=> 'required|string',
            'amount'       => 'nullable|numeric|min:0|max:99999999.99',
        ], [
            'student_id.required'  => 'تکایە ناوی خوێندکار دیاری بکە.',
            'student_id.exists'    => 'خەرجی خوێندکارەکە نادیارکراوە.',
            'class_id.required'    => 'تکایە قۆناغ دیاری بکە.',
            'class_id.exists'      => 'قۆناغەکە نادیارکراوە.',
            'school_year.required' => 'تکایە ساڵی خوێندندا بنووسە.',
            'school_year.integer'  => 'ساڵی خوێندندا پێویستە ژمارە بێت.',
            'education_year.required' => 'تکایە ساڵی خوێندنی بنووسە.',
            'education_year.string'  => 'ساڵی خوێندنی پێویستە پیت بێت.',
            'amount.numeric'       => 'بڕی پارەکە پێویستە ژمارە بێت.',
            'amount.min'           => 'بڕی پارەکە دەبێت لە ٠ زیادتر بێت.',
            'amount.max'           => 'قەرزی خوێندکار ناتوانێت زۆرتر بێت لە ١ ملیار دنیار.',
        ]);

            // Check for existing record including education year
            $exists = StudentFee::where('student_id', $validated['student_id'])
                ->where('school_year', $validated['school_year'])
                ->where('education_year', $validated['education_year'])
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'خەرجی خوێندکار بۆ ئەم ساڵی خوێندندا پێشتر زیادکراوە.');
            }


        $validated['department_id'] = session('selected_department_id');
        StudentFee::create($validated);

        return redirect()->route('student_fees.index')->with('success', 'خەرجی خوێندکار بە سەرکەوتوویی زیادکرا.');
    }


    /**
     * Display the specified resource.
     */
public function show(string $id)
{
    $studentFee = StudentFee::with([
        'student' => fn ($q) => $q->withTrashed(),
        'class',
    ])->findOrFail($id);
    $student = $studentFee->student;
    abort_if(! $student, 404);

    // Load all fees and their payments for this student
    $student->load([
        'fees.payments',
        'class' => fn ($q) => $q->withoutGlobalScope(DepartmentScope::class)->withTrashed(),
    ]);

    $totalLoan = $student->fees->sum(function ($fee) {
        return $fee->amount - $fee->paid_amount;
    });
     $totalPaid = $student->fees->sum(function ($fee) {
        return $fee->paid_amount;
    });
     $totalAmount = $student->fees->sum(function ($fee) {
        return $fee->amount;
    });

    $years_educations = $student->fees->count();

    return Inertia::render('Student_fees/Show', compact('student', 'studentFee', 'totalLoan', 'totalPaid', 'totalAmount', 'years_educations'));
}


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        
        // Generate education years starting from 2024-2025
        $startYear = 2024;
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('m');

        
        if ($currentMonth >= 8) {
            $currentYear++;
        }

        $educationYears = [];
        for ($year = $startYear; $year < $currentYear+3; $year++) {
            $educationYears[] = $year . '-' . ($year + 1);
        }

         $studentFee = StudentFee::with([
            'student' => fn ($q) => $q->withTrashed(),
            'class',
        ])->findOrFail($id);

        return Inertia::render('Student_fees/Edit', [
        'studentFee' => $studentFee,
        'educationYears' => $educationYears,
    ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $studentFee = StudentFee::findOrFail($id);

        $validated = $request->validate([
            'student_id'  => 'required|exists:students,id',
            'class_id'    => 'required|exists:grades,id',
            'school_year' => 'required|integer',
            'education_year'=> 'required|string',
            'amount'       => 'nullable|numeric|min:0|max:99999999.99',
        ], [
            'student_id.required'  => 'تکایە ناوی خوێندکار دیاری بکە.',
            'student_id.exists'    => 'خوێندکارەکە نادیارکراوە.',
            'class_id.required'    => 'تکایە قۆناغ دیاری بکە.',
            'class_id.exists'      => 'قۆناغەکە نادیارکراوە.',
            'school_year.required' => 'تکایە ساڵی خوێندندا بنووسە.',
            'school_year.integer'  => 'ساڵی خوێندندا پێویستە ژمارە بێت.',
            'education_year.required' => 'تکایە ساڵی خوێندنی بنووسە.',
            'education_year.string'  => 'ساڵی خوێندنی پێویستە پیت بێت.',
            'amount.numeric'       => 'بڕی پارەکە پێویستە ژمارە بێت.',
            'amount.min'           => 'بڕی پارەکە دەبێت لە ٠ زیادتر بێت.',
            'amount.max'           => 'قەرزی خوێندکار ناتوانێت زۆرتر بێت لە ١ ملیار دنیار.',
        ]);

        // Check if same student already has this school_year and education_year except current record
        $exists = StudentFee::where('student_id', $validated['student_id'])
            ->where('school_year', $validated['school_year'])
            ->where('education_year', $validated['education_year'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'خەرجی خوێندکار بۆ ئەم ساڵی خوێندندا پێشتر زیادکراوە.');
        }

        if (isset($validated['amount'])) {
            $totalPaid = $studentFee->paid_amount; 

            if ($validated['amount'] < $totalPaid) {
                return redirect()->back()->with('error','ناتوانیت بڕی گشتی پارە کەمتر لە بڕی وەرگیراو (' . number_format($totalPaid) . ') بنووسی.');
            }
        }

        $validated['department_id'] = session('selected_department_id');
        $studentFee->update($validated);

        // 🔴 FIX: Recalculate status after amount change
        $studentFee->refresh();
        $this->recalculateStatus($studentFee);

        return redirect()->route('student_fees.index')->with('success', 'خەرجی خوێندکار بە سەرکەوتوویی نوێکرایەوە.');
    }


    /**
     * Remove the specified resource from storage.
     */
public function destroy(string $id)
{
    $studentFee = StudentFee::findOrFail($id);

    // Prevent delete if payments exist
    if ($studentFee->payments()->exists()) {
        return redirect()->route('student_fees.index')
            ->with('error', 'ناتوانرێت خەرجی خوێندکار بسڕدرێتەوە چونکە پارەدانەی هەیە.');
    }

    // Safe to delete
    $studentFee->delete();

    return redirect()->route('student_fees.index')
        ->with('success', 'خەرجی خوێندکار بە سەرکەوتوویی سڕایەوە.');
}





public function trashed(Request $request)
{
    $studentFees = StudentFee::onlyTrashed()
        ->with([
            'student' => fn ($q) => $q->withTrashed(),
            'class',
            'payments',
        ])
        ->when($request->search, fn($q) =>
            $q->whereHas('student', fn($q) =>
                $q->withTrashed()
                    ->where('name', 'like', '%' . $request->search . '%')
            )
        )
        ->when($request->class, fn($q) =>
            $q->where('class_id', $request->class)
        )
        ->when($request->education_year, fn($q) =>
            $q->where('education_year', $request->education_year)
        )
        ->when($request->status, fn($q) =>
            $q->where('status', $request->status)
        )
        ->paginate(20)
        ->withQueryString(); // ← keeps filters in pagination links

    return Inertia::render('Student_fees/Trashed', [
        'studentFees'    => $studentFees,
        'classes'        => Grade::all(),
        'educationYears' => StudentFee::onlyTrashed()->distinct()->pluck('education_year'),
        'filter'         => $request->only(['search', 'class', 'education_year', 'status']),
        'pagination' => $studentFees->links()->toHtml(),
    ]);
}

public function restore($id)
{
    // Restore the StudentFee itself
    $studentFee = StudentFee::withTrashed()->findOrFail($id);
    $studentFee->restore();

    // Also restore ALL soft-deleted payments for this fee
    StudentFeePayment::withTrashed()
        ->where('student_fee_id', $studentFee->id)
        ->restore();

    // Recalculate paid_amount from restored payments
    $studentFee->paid_amount = StudentFeePayment::where('student_fee_id', $studentFee->id)->sum('amount');
    $this->recalculateStatus($studentFee);

    return redirect()->route('student_fees.trashed')
        ->with('success', 'قیستەکە و پارەدانەکانی گەڕێنرایەوە!');
}

public function updatePhone(Request $request, $student)
{
    $validated = $request->validate([
        'phone_number' => 'nullable|string|max:25',
    ], [
        'phone_number.string' => 'ژمارەی مۆبایل نادروستە',
        'phone_number.max' => 'ژمارەی مۆبایل نابێت لە ٢٥ پیت زیاتر بێت',
    ]);

    $studentModel = Student::withoutGlobalScopes()->withTrashed()->findOrFail($student);
    $studentModel->update([
        'phone_number' => isset($validated['phone_number']) && trim($validated['phone_number']) !== ''
            ? trim($validated['phone_number'])
            : null,
    ]);

    return back()->with('success', 'ژمارەی مۆبایل بە سەرکەوتوویی نوێکرایەوە');
}

}
