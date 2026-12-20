<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpensesType;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ExpenseController extends Controller
{
    /**
     * Display a listing of the resource with filter support.
     */
public function index(Request $request)
{
    $query = Expense::with('type')->forDepartment();

    // Filter by type
    if ($request->filled('type_id')) {
        $query->where('expenses_type_id', $request->type_id);
    }

    // Search by description or receipt_number
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('description', 'like', "%$search%")
              ->orWhere('receipt_number', 'like', "%$search%");
        });
    }

    // Filter by education year (e.g., 2024-2025)
    if ($request->filled('education_year')) {
        [$startYear, $endYear] = explode('-', $request->education_year);
        $startDate = $startYear . '-08-01';
        $endDate = $endYear . '-07-31';

        $query->whereBetween('expense_date', [$startDate, $endDate]);
    }

    // Filter by date range
    if ($request->filled('start_date') && $request->filled('end_date')) {
        $start = min($request->start_date, $request->end_date);
        $end = max($request->start_date, $request->end_date);
        $query->whereBetween('expense_date', [$start, $end]);
    } elseif ($request->filled('start_date')) {
        $query->where('expense_date', '>=', $request->start_date);
    } elseif ($request->filled('end_date')) {
        $query->where('expense_date', '<=', $request->end_date);
    }

    $expenses = $query->orderBy('id', 'asc')->paginate(20)->withQueryString();
    $types = ExpensesType::orderBy('name', 'desc')->get();


    $startYear = 2024;
    $currentYear = (int) date('Y');
    $currentMonth = (int) date('m');

    if ($currentMonth >= 8) {
        $currentYear++;
    }

    $educationYears = [];
    for ($year = $startYear; $year < $currentYear; $year++) {
        $educationYears[] = $year . '-' . ($year + 1);
    }

    $filterData = $request->only(['type_id', 'search', 'education_year', 'start_date', 'end_date']);

    return Inertia::render('Expenses/Index', [
        'expenses' => $expenses,
        'types' => $types,
        'educationYears' => $educationYears,
        'filters' => $filterData,
        'filter' => $filterData,
        'pagination' => $expenses->links()->toHtml(),
    ]);
}

    /**
     * Show the form for creating a new resource.
     */
public function create(Request $request)
{
    $types = ExpensesType::orderBy('name', 'desc')->get();

    return Inertia::render('Expenses/Create', [
        'types' => $types
    ]);
}




    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'receipt_number' => 'nullable',
            'expenses_type_id' => 'required|exists:expenses_types,id',
            'description' => 'nullable|string',
            'customer' => 'nullable|string',
            'location' => 'nullable|string',
            'amount' => 'required|numeric',
            'expense_date' => 'required|date',
        ], [
            'expenses_type_id.required' => 'تایپی خەرج پێویستە',
            'expenses_type_id.exists' => 'تایپی خەرجەکە نادروستە',
            'amount.required' => 'بڕی خەرج پێویستە',
            'amount.numeric' => 'بڕی خەرج دەبێت ژمارە بێت',
            'expense_date.required' => 'ڕێکەوتی خەرج پێویستە',
            'expense_date.date' => 'ڕێکەوت نادروستە',
        ]);

        Expense::create(array_merge($request->all(), [
            'department_id' => $request->input('department_id') ?? session('selected_department_id'),
        ]));

        return redirect()->route('expenses.index')
                         ->with('success', 'خەرج بە سەرکەوتووی تۆمارکرا');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Expense $expense)
    {
        $types = ExpensesType::orderBy('name', 'desc')->get();
        return Inertia::render('Expenses/Edit', [
            'expense' => $expense,
            'types' => $types
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Expense $expense)
    {
        $request->validate([
            'receipt_number' => 'nullable',
            'expenses_type_id' => 'required|exists:expenses_types,id',
            'description' => 'nullable|string',
            'amount' => 'required|numeric',
            'customer' => 'nullable|string',
            'location' => 'nullable|string',
            'expense_date' => 'required|date',
        ], [
            'receipt_number.unique' => 'ژماره‌ی وەرگرتن بەردەستە',
            'expenses_type_id.required' => 'تایپی خەرج پێویستە',
            'expenses_type_id.exists' => 'تایپی خەرجەکە نادروستە',
            'amount.required' => 'بڕی خەرج پێویستە',
            'amount.numeric' => 'بڕی خەرج دەبێت ژمارە بێت',
            'expense_date.required' => 'ڕێکەوتی خەرج پێویستە',
            'expense_date.date' => 'ڕێکەوت نادروستە',
        ]);

        $expense->update($request->all());

        return redirect()->route('expenses.index')
                         ->with('success', 'خەرج بە سەرکەوتووی نوێکرایەوە');
    }

    //show
    public function show($id)
    {
        $expense = Expense::with('type') 
            ->findOrFail($id);

        return Inertia::render('Expenses/Show', [
            'expense' => $expense
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
public function destroy($id)
{
    $expense = Expense::findOrFail($id);
    $expense->delete();

    return redirect()->route('expenses.index')
        ->with('success', 'خەرجی بە سەرکەوتووی سڕایەوە');
}
}