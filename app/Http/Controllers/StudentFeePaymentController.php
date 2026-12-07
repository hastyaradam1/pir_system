<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\StudentFee;
use App\Models\StudentFeePayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentFeePaymentController extends Controller
{
    /**
     * Display a listing of the payments for a given student fee.
     */
public function index(Request $request)
{

    $studentFeeId = $request->get('student_fee_id');
    $studentFee = StudentFee::forDepartment()->with([
        'student' => fn ($q) => $q->withTrashed(),
        'class',
    ])->findOrFail($studentFeeId);
    $totalFees = StudentFeePayment::where('student_fee_id', $studentFeeId)->count();
    $payments = StudentFeePayment::where('student_fee_id', $studentFeeId)
        ->orderBy('payment_date', 'desc')
        ->paginate(10);
    return Inertia::render('Student_fees/Payment/Index', [
        'studentFee' => $studentFee,
        'totalFees' => $totalFees,
        'payments' => $payments->items(),  
        'pagination' => $payments->links()->toHtml(),
    ]);
}



    public function create(Request $request)
    {
        $studentFee = StudentFee::forDepartment()->with([
            'student' => fn ($q) => $q->withTrashed(),
            'class',
        ])->findOrFail($request->student_fee_id);
        return Inertia::render('Student_fees/Payment/Create', compact('studentFee'));
    }

    /**
     * Store a newly created payment.
     */
public function store(Request $request)
{
    $validated = $request->validate([
        'student_fee_id' => 'required|exists:student_fees,id',
        'amount' => 'required|numeric|min:1|max:99999999.99',
        'payment_date' => 'required|date',
        'notes' => 'nullable|string|max:1000',
    ], [
        'student_fee_id.required' => 'ئەم خانەیە پێویستە.',
        'student_fee_id.exists' => 'خەرجی خوێندکارەکە نادیارکراوە.',
        'amount.required' => 'تکایە بڕی پارەکە بنووسە.',
        'amount.numeric' => 'بڕی پارەکە دەبێت ژمارەیەک بێت.',
        'amount.min' => 'بڕی پارەکە دەبێت کەمتر لە 1 نەبێت.',
        'payment_date.required' => 'تکایە بەرواری پارەدان بنووسە.',
        'payment_date.date' => 'بەروار نادیارە.',
        'notes.max' => 'تێبینی ناتوانێت زیاتر لە 1000 پیت بێت.',
        'amount.max'=> 'قەرزی خوێندکار ناتوانێت زۆرتر بێت لە ١ ملیار دنیار.',
    ]);

    $userId = Auth::id();

    $errorRedirect = DB::transaction(function () use ($validated, $userId) {
        $studentFee = StudentFee::forDepartment()
            ->lockForUpdate()
            ->findOrFail($validated['student_fee_id']);

        // Calculate remaining amount (total fee - already paid)
        $remaining = (float) $studentFee->amount - (float) $studentFee->paid_amount;
        if ((float) $studentFee->paid_amount >= (float) $studentFee->amount) {
            return redirect()->back()->with('error', 'هەموو پارەکە دراوە، پارەدانی زیاتر پێویست نییە');
        }

        if ($validated['amount'] > $remaining) {
            return redirect()->back()->with('error', 'بڕی پارەکە زۆرە، تکایە بڕێکی کەمتر یان یەکسان بە ' . number_format($remaining) . ' دابنێ.');
        }

        $nextNumber = null;
        if ($userId) {
            // Lock the user row so concurrent payments by the same user never reuse a sequence number.
            User::whereKey($userId)->lockForUpdate()->first();

            $nextNumber = ((int) StudentFeePayment::withTrashed()
                ->where('user_id', $userId)
                ->max('user_payment_number')) + 1;
        }

        // Create payment
        $payment = new StudentFeePayment();
        $payment->student_fee_id = $validated['student_fee_id'];
        $payment->user_id = $userId;
        $payment->user_payment_number = $nextNumber;
        $payment->amount = $validated['amount'];
        $payment->payment_date = $validated['payment_date'];
        $payment->notes = $validated['notes'] ?? null;
        $payment->save();

        // Update paid amount and status
        $totalPaid = (float) StudentFeePayment::where('student_fee_id', $studentFee->id)->sum('amount');
        $studentFee->paid_amount = $totalPaid;
        $amount = (float) $studentFee->amount;

        if ($totalPaid <= 0) {
            $studentFee->status = 'unpaid';
        } elseif ($totalPaid >= $amount) {
            $studentFee->status = 'paid';
        } else {
            $studentFee->status = 'partial';
        }
        $studentFee->save();

        return null;
    });

    if ($errorRedirect) {
        return $errorRedirect;
    }

    return redirect()->route('student_fees_payment.index', ['student_fee_id' => $validated['student_fee_id']])
        ->with('success', 'پارەدان بە سەرکەوتوویی زیادکرا.');
}


    /**
     * Show the form for editing a payment.
     */
    public function edit($id)
    {
        $payment = StudentFeePayment::findOrFail($id);
        $studentFee = StudentFee::forDepartment()->with([
            'student' => fn ($q) => $q->withTrashed(),
            'class',
        ])->findOrFail($payment->student_fee_id);

        return Inertia::render('Student_fees/Payment/Edit', compact('payment', 'studentFee'));
    }

    /**
     * Update a payment.
     */
   public function update(Request $request, $id)
{
    $payment = StudentFeePayment::findOrFail($id);

    $validated = $request->validate([
        'amount' => 'required|numeric|min:1|max:99999999.99',
        'payment_date' => 'required|date',
        'notes' => 'nullable|string|max:1000',
    ], [
        'amount.required' => 'تکایە بڕی پارەکە بنووسە.',
        'amount.numeric' => 'بڕی پارەکە دەبێت ژمارەیەک بێت.',
        'amount.min' => 'بڕی پارەکە دەبێت کەمتر لە 1 نەبێت.',
        'payment_date.required' => 'تکایە بەرواری پارەدان بنووسە.',
        'payment_date.date' => 'بەروار نادیارە.',
        'notes.max' => 'تێبینی ناتوانێت زیاتر لە 1000 پیت بێت.',
        'amount.max' => 'قەرزی خوێندکار ناتوانێت زۆرتر بێت لە ١ ملیار دنیار.',
    ]);

    $studentFee = StudentFee::forDepartment()->findOrFail($payment->student_fee_id);

    // Calculate remaining amount excluding this payment
    $totalOtherPayments = StudentFeePayment::where('student_fee_id', $studentFee->id)
        ->where('id', '!=', $payment->id)
        ->sum('amount');

    $remaining = $studentFee->amount - $totalOtherPayments;

    if ($validated['amount'] > $remaining) {
         return redirect()->back()->with('error', 'بڕی پارەکە زۆرە، تکایە بڕێکی کەمتر یان یەکسان بە ' . number_format($remaining) . ' دابنێ.');
    }

    // Update payment
    $payment->amount = $validated['amount'];
    $payment->payment_date = $validated['payment_date'];
    $payment->notes = $validated['notes'] ?? null;
    $payment->save();

    // Update paid amount and status
    $totalPaid = (float) StudentFeePayment::where('student_fee_id', $studentFee->id)->sum('amount');
    $studentFee->paid_amount = $totalPaid;
    $amount = (float) $studentFee->amount;

    if ($totalPaid <= 0) {
        $studentFee->status = 'unpaid';
    } elseif ($totalPaid >= $amount) {
        $studentFee->status = 'paid';
    } else {
        $studentFee->status = 'partial';
    }
    $studentFee->save();

    return redirect()->route('student_fees_payment.index', ['student_fee_id' => $studentFee->id])
        ->with('success', 'پارەدان بە سەرکەوتوویی نوێکرایەوە.');
}


    /**
     * Delete a payment.
     */
    public function destroy($id)
    {
        $payment = StudentFeePayment::findOrFail($id);
        $studentFeeId = $payment->student_fee_id;
        $payment->delete();
        $studentFee = StudentFee::forDepartment()->find($studentFeeId);
        $totalPaid = (float) StudentFeePayment::where('student_fee_id', $studentFee->id)->sum('amount');
        $studentFee->paid_amount = $totalPaid;
        $amount = (float) $studentFee->amount;

        if ($totalPaid <= 0) {
            $studentFee->status = 'unpaid';
        } elseif ($totalPaid >= $amount) {
            $studentFee->status = 'paid';
        } else {
            $studentFee->status = 'partial';
        }
        $studentFee->save();

        return redirect()->route('student_fees_payment.index', ['student_fee_id' => $studentFeeId])
            ->with('success', 'پارەدانەکە بە سەرکەوتوویی سڕایەوە.');
    }

public function trashed(Request $request)
{
    $payments = StudentFeePayment::onlyTrashed()
        ->with([
            'fee' => fn ($q) => $q->withTrashed()->with([
                'student' => fn ($q) => $q->withTrashed(),
                'class',
            ]),
        ])
        ->when($request->search, fn($q) =>
            $q->whereHas('fee', fn($q) =>
                $q->withTrashed()
                    ->whereHas('student', fn($q) =>
                        $q->withTrashed()
                            ->where('name', 'like', '%' . $request->search . '%')
                    )
            )
        )
        ->when($request->class, fn($q) =>
            $q->whereHas('fee', fn($q) =>
                $q->where('class_id', $request->class)
            )
        )
        ->when($request->education_year, fn($q) =>
            $q->whereHas('fee', fn($q) =>
                $q->where('education_year', $request->education_year)
            )
        )
        ->paginate(20)
        ->withQueryString();

    return Inertia::render('Student_fees/Payment/Trashed', [
        'payments'       => $payments,
        'classes'        => Grade::forDepartment()->get(),
        'educationYears' => StudentFeePayment::onlyTrashed()
                                ->join('student_fees', 'student_fee_payments.student_fee_id', '=', 'student_fees.id')
                                ->distinct()
                                ->pluck('student_fees.education_year'),
        'filter'         => $request->only(['search', 'class', 'education_year']),
        'pagination'     => $payments->links()->toHtml(),
    ]);
}

public function restore($id)
{
    $payment = StudentFeePayment::withTrashed()->findOrFail($id);
    $payment->restore();

    // ✅ Use ->fee() not ->studentFee()
    $fee = $payment->fee;

    $fee->paid_amount = StudentFeePayment::where('student_fee_id', $fee->id)->sum('amount');
    $fee->status = match(true) {
        $fee->paid_amount <= 0            => 'unpaid',
        $fee->paid_amount >= $fee->amount => 'paid',
        default                           => 'partial',
    };
    $fee->save();

    return redirect()->route('student_fees_payment.trashed')
        ->with('success', 'پارەدانەکە بەسەرکەوتوویی گەڕێنرایەوە!');
}




}
