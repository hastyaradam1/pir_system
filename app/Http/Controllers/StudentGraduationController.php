<?php

namespace App\Http\Controllers;

use App\Models\StudentGraduation;
use Barryvdh\DomPDF\Facade\PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class StudentGraduationController extends Controller
{
    // Show all graduations, paginated
    public function index(Request $request)
    {
        $query = StudentGraduation::query()->forDepartment();


        if ($request->filled('serial_number')) {
            $query->where('serial_number', 'like', '%' . $request->serial_number . '%');
        }
        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        if ($request->filled('graduation_year')) {
            $query->where('graduation_year', $request->graduation_year);
        }

        if ($request->filled('study_loans')) {
            if ($request->study_loans == '0') {
                $query->where('study_loans', 0);
            } elseif ($request->study_loans == '1') {
                $query->where('study_loans', '>', 0);
            }
        }


        $graduations = $query->with('student')->latest()->paginate(15);

        return Inertia::render('Graduation/Index', [
            'graduations' => $graduations,
            'filter' => $request->all(),
            'pagination' => $graduations->links()->toHtml(),

        ]);
    }



    // Show form to create new graduation record
    public function create()
    {
        return Inertia::render('Graduation/Create');
    }

    // Store new graduation record
    public function store(Request $request)
    {
        $validated = $request->validate([
            'serial_number'   => 'required|integer',
            'name'            => 'required|string|max:255',
            'department'      => 'required|string|in:network,programming,web',
            'zh_tomar'        => 'required|string|max:255',
            'graduation_year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'average_score'   => 'required|numeric|min:0|max:100',
            'study_loans'     => 'required|numeric|min:0|max:99999999.99',
        ], [
            'serial_number.required'    => 'تکایە ژمارەی سڕیاڵ بنووسە.',
            'serial_number.integer'     => 'ژمارەی سڕیاڵ دەبێت ژمارەیەک بێت.',
            'name.required'             => 'تکایە ناوی خوێندکار بنووسە.',
            'department.required'       => 'تکایە بەش دیاری بکە.',
            'department.in'             => 'بەش دەبێت لە یەک لە: network, programming, web بێت.',
            'zh_tomar.required'         => 'تکایە ژمارەی تۆمار بنووسە.',
            'graduation_year.required'  => 'تکایە ساڵی خوێندندا بنووسە.',
            'graduation_year.integer'   => 'ساڵی خوێندندا دەبێت ژمارە بێت.',
            'graduation_year.min'       => 'ساڵی خوێندندا ناتوانێت کەمتر بێت لە 1900.',
            'graduation_year.max'       => 'ساڵی خوێندندا ناتوانێت زۆرتر بێت لە ' . (date('Y') + 1) . '.',
            'average_score.required'    => 'تکایە تێکڕای نمرە بنووسە.',
            'average_score.numeric'     => 'تێکڕای نمرە دەبێت ژمارە بێت.',
            'average_score.min'         => 'تێکڕای نمرە ناتوانێت کەمتر بێت لە ٠.',
            'average_score.max'         => 'تێکڕای نمرە ناتوانێت زۆرتر بێت لە ١٠٠.',
            'study_loans.numeric'       => 'قەرزی خوێندندا دەبێت ژمارە بێت.',
            'study_loans.required'      => 'تکایە قەرزی خوێندندا بنووسە.',
            'study_loans.min'           => 'قەرزی خوێندندا ناتوانێت کەمتر بێت لە ٠.',
            'study_loans.max'           => 'قەرزی خوێندکار ناتوانێت زۆرتر بێت لە ١ ملیار دنیار.',
        ]);


        $validated['department_id'] = session('selected_department_id');
        StudentGraduation::create($validated);

        return redirect()->route('student_graduations.index')
            ->with('success', 'تۆمارکردنی خوێندکار بە سەرکەوتوویی کۆتایی هات.');
    }

    // Show one graduation record
     // Show one graduation record
    public function show($id)
    {
        $graduation = StudentGraduation::with(['student', 'payments'])->findOrFail($id);
        return Inertia::render('Graduation/Show', compact('graduation'));
    }

    // Show form to edit a graduation record
    public function edit($id)
    {
        $graduation = StudentGraduation::with('student')->findOrFail($id);
        return Inertia::render('Graduation/Edit', compact('graduation'));
    }

    // Update a graduation record
    public function update(Request $request, $id)
    {
        $graduation = StudentGraduation::findOrFail($id);

        $validated = $request->validate([
            'serial_number'   => 'required|integer',
            'name'            => 'required|string|max:255',
            'department'      => 'required|string|in:network,programming,web',
            'zh_tomar'        => 'required|string|max:255',
            'graduation_year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'average_score'   => 'required|numeric|min:0|max:100',
            'study_loans'     => 'required|numeric|min:0|max:99999999.99',
        ], [
            'serial_number.required'    => 'تکایە ژمارەی سڕیاڵ بنووسە.',
            'serial_number.integer'     => 'ژمارەی سڕیاڵ دەبێت ژمارەیەک بێت.',
            'name.required'             => 'تکایە ناوی خوێندکار بنووسە.',
            'department.required'       => 'تکایە بەش دیاری بکە.',
            'department.in'             => 'بەش دەبێت لە یەک لە: network, programming, web بێت.',
            'zh_tomar.required'         => 'تکایە ژمارەی تۆمار بنووسە.',
            'graduation_year.required'  => 'تکایە ساڵی خوێندندا بنووسە.',
            'graduation_year.integer'   => 'ساڵی خوێندندا دەبێت ژمارە بێت.',
            'graduation_year.min'       => 'ساڵی خوێندندا ناتوانێت کەمتر بێت لە 1900.',
            'graduation_year.max'       => 'ساڵی خوێندندا ناتوانێت زۆرتر بێت لە ' . (date('Y') + 1) . '.',
            'average_score.required'    => 'تکایە تێکڕای نمرە بنووسە.',
            'average_score.numeric'     => 'تێکڕای نمرە دەبێت ژمارە بێت.',
            'average_score.min'         => 'تێکڕای نمرە ناتوانێت کەمتر بێت لە ٠.',
            'average_score.max'         => 'تێکڕای نمرە ناتوانێت زۆرتر بێت لە ١٠٠.',
            'study_loans.numeric'       => 'قەرزی خوێندندا دەبێت ژمارە بێت.',
            'study_loans.required'      => 'تکایە قەرزی خوێندندا بنووسە.',
            'study_loans.min'           => 'قەرزی خوێندندا ناتوانێت کەمتر بێت لە ٠.',
            'study_loans.max'           => 'قەرزی خوێندکار ناتوانێت زۆرتر بێت لە ١ ملیار دنیار.',
        ]);

        $graduation->update($validated);

        return redirect()->route('student_graduations.index')
            ->with('success', 'زانیاری خوێندکار نوێکرایەوە بە سەرکەوتوویی.');
    }


    public function updatePayment(Request $request, $id)
    {
        $graduation = StudentGraduation::findOrFail($id);

        $validated = Validator::make($request->all(), [
            'pay_loans' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'pay_loans_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'pay_loans.required' => 'تکایە دانەوەی پارە بنووسە.',
            'pay_loans.numeric' => 'دانەوەی پارە دەبێت ژمارە بێت.',
            'pay_loans.min' => 'دانەوەی پارە ناتوانێت کەمتر بێت لە ٠.',
            'pay_loans.max' => 'قەرزی خوێندکار ناتوانێت زۆرتر بێت لە ١ ملیار دنیار.',
            'pay_loans_date.required' => 'تکایە بەروار دیاری بکە.',
            'pay_loans_date.date' => 'بەروارەکە ناتوانێت هەڵە بێت.',
        ])->after(function ($validator) use ($graduation, $request) {
            $pay = $request->input('pay_loans', 0);
            $totalPaidSoFar = $graduation->payments()->sum('amount');
            if (($totalPaidSoFar + $pay) > $graduation->study_loans) {
                $validator->errors()->add('pay_loans', 'کۆی گشتی دانەوەی پارە ناتوانێت زۆرتر بێت لە قەرزی خوێندکار.');
            }
        })->validate();

        if ($validated['pay_loans'] > 0) {
            $graduation->payments()->create([
                'amount' => $validated['pay_loans'],
                'payment_date' => $validated['pay_loans_date'],
                'note' => $request->input('note'),
            ]);

            $graduation->pay_loans = $graduation->payments()->sum('amount');
            $graduation->pay_loans_date = $validated['pay_loans_date'];
            $graduation->save();
        }

        return redirect()
            ->route('student_graduations.show', $graduation->id)
            ->with('success', 'دانەوەی پارەی قەرزی خوێندکار بە سەرکەوتوویی زیادکرا.');
    }


public function destroy($id)
{
    $graduation = StudentGraduation::findOrFail($id);

    // Prevent deletion if pay_loans > 0
    if ($graduation->pay_loans > 0) {
        return redirect()->route('student_graduations.index')
            ->with('error', 'ناتوانرێت تۆمار بسڕدرێتەوە چونکە پارەی قەرزی داوەتەوە.');
    }

    $graduation->delete();

    return redirect()->route('student_graduations.index')
        ->with('success', 'تۆمارەکە بە سەرکەوتوویی سڕایەوە.');
}
}
