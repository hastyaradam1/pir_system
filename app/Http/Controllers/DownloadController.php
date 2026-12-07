<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\StudentFee;
use App\Models\StudentFeePayment;
use App\Models\StudentGraduation;
use Illuminate\Http\Request;
use Mpdf\Mpdf;

class DownloadController extends Controller
{


public function graduationPrint(Request $request)
{
    $query = StudentGraduation::query();

    if ($request->filled('serial_number')) {
        $query->where('serial_number', 'like', '%' . $request->serial_number . '%');
    }
    if ($request->filled('name')) {
        $query->where('name', 'like', '%' . $request->name . '%');
    }
    if ($request->filled('department')) {
        $query->where('department', 'like', '%' . $request->department . '%');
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

    $graduations = $query->get();

    if ($graduations->isEmpty()) {
        return redirect()->back()->with('warning', 'هیچ زانیاریەک نیە بۆ دابەزاندنی PDF');
    }

    // Just return the blade view, no PDF generation here
    return view('print.accountant.graduation_print', compact('graduations'));
}



public function feesPrint(Request $request)
{
    $educationYears = StudentFee::select('education_year')
        ->distinct()
        ->orderBy('education_year')
        ->pluck('education_year');

    $query = StudentFee::with('student', 'class', 'payments'); // ADD 'payments' here

    // Filter by class
    if ($request->filled('class')) {
        $query->where('class_id', $request->class);
    }

    // Filter by group
    if ($request->filled('group')) {
        $query->where('group', $request->group);
    }

    // Filter by student name (changed from 'name' to 'search' to match your index method)
    if ($request->filled('search')) {
        $query->whereHas('student', function ($q) use ($request) {
            $q->where('name', 'like', $request->search . '%');
        });
    }

    // Filter by school year
    if ($request->filled('school_year')) {
        $query->where('school_year', $request->school_year);
    }

    // Filter by education year
    if ($request->filled('education_year')) {
        $query->where('education_year', $request->education_year);
    }

    // Filter by payment ID - ADD THIS
    if ($request->filled('payment_id')) {
        $query->whereHas('payments', function ($q) use ($request) {
            $q->where('id', $request->payment_id);
        });
    }

    // Filter by status
    if ($request->filled('status')) {
        if ($request->status === 'paid_or_partial') {
            $query->whereIn('status', ['paid', 'partial']);
        } else {
            $query->where('status', $request->status);
        }
    }

    $studentFees = $query->get();

    if ($studentFees->isEmpty()) {
        return redirect()->back()->with('warning', 'هیچ زانیارییەک بۆ PDF نەدۆزرایەوە.');
    }

    // Calculate totals
    $totalAmount = $studentFees->sum('amount');
    $totalPaid   = $studentFees->sum('paid_amount');
    $totalRemain = $totalAmount - $totalPaid;

    return view('print.accountant.student_fees_print', compact('studentFees', 'totalAmount', 'totalPaid', 'totalRemain'));
}





    public function studentFeePrint($id)
    {
        $studentFee = StudentFee::with(['student', 'class'])->findOrFail($id);
        $payments = StudentFeePayment::with('user')
            ->where('student_fee_id', $id)
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        if ($payments->isEmpty()) {
            return redirect()->back()->with('error', 'هیچ پارەدانێک بۆ ئەم خوێندکارە نەدۆزرایەوە!');
        }

       $totalAmount = $payments->sum('amount');
       $latestPayment = $payments->last();
       $latestPaymentId = $latestPayment ? $latestPayment->id : null;

        return view('print.accountant.student_fees_payment_print', compact('studentFee', 'payments', 'latestPayment', 'latestPaymentId'));

}


    public function graduationPaymentPrint(StudentGraduation $graduation)
    {
        $graduation->load('payments');
        // Pass graduation to the print view
        return view('print.accountant.graduation_payment_print', [
            'graduation' => $graduation
        ]);
    }
    



public function printExpenses(Request $request)
{
    $query = Expense::with('type');

    if ($request->filled('type_id')) {
        $query->where('expenses_type_id', $request->type_id);
    }

    if ($request->filled('education_year')) {
        $years = explode('-', $request->education_year);
        if (count($years) === 2) {
            $start = $years[0] . '-08-01';
            $end   = $years[1] . '-07-31'; // end on July 31
            $query->whereBetween('expense_date', [$start, $end]);
        }
    }

    if ($request->filled('start_date') && $request->filled('end_date')) {
        $start = min($request->start_date, $request->end_date);
        $end = max($request->start_date, $request->end_date);
        $query->whereBetween('expense_date', [$start, $end]);
    } elseif ($request->filled('start_date')) {
        $query->where('expense_date', '>=', $request->start_date);
    } elseif ($request->filled('end_date')) {
        $query->where('expense_date', '<=', $request->end_date);
    }

    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('description', 'like', "%$search%")
              ->orWhere('receipt_number', 'like', "%$search%");
        });
    }

    $expenses = $query->orderBy('id', 'asc')->get();

    if ($expenses->isEmpty()) {
        return redirect()->back()->with('warning', 'هیچ زانیارییەک بۆ PDF نەدۆزرایەوە.');
    }

    // 🔹 Group sums by expense type
    $groupedSums = $expenses->groupBy('expenses_type_id')->map(function($group) {
        return [
            'type'   => $group->first()->type->name ?? 'نەناسراو',
            'total'  => $group->sum('amount'),
            'count'  => $group->count()
        ];
    });

    // 🔹 Overall total
    $grandTotal = $expenses->sum('amount');
    $grandCount  = $expenses->count();

    $educationYear = $request->education_year ?? 'هەموو ساڵەکان';

    return view('print.accountant.expenses_print', compact('expenses', 'educationYear', 'groupedSums', 'grandTotal', 'grandCount'));
}


}
