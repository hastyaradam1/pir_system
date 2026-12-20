<?php

namespace App\Http\Controllers;

use App\Models\FutureStageChoice;
use App\Models\Grade;
use App\Models\Attendance;
use App\Models\Expense;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentGraduation;
use App\Models\Teacher;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\RedirectResponse;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(): Response|RedirectResponse
    {
        $user = Auth::user();

         if ($user->hasRole('Admin') || $user->hasRole('Accountant')|| $user->hasRole('Administration') || $user->hasRole('SuperAdmin')) {
            $teachersCount = Teacher::count();
            $studentsCount = Student::forDepartment()->count();
            $subjectsCount = Subject::forDepartment()->count();
            $classesCount  = Grade::forDepartment()->count();
            $graduatedStudentsCount = StudentGraduation::forDepartment()->count();
            $totalStudyLoansGraduatedStudents = StudentGraduation::sum('study_loans');
            $totalPayLoansGraduatedStudents = StudentGraduation::sum('pay_loans');

            $totalExpenses = Expense::forDepartment()->sum('amount');
            $monthlyExpenses = Expense::forDepartment()->whereMonth('expense_date', now()->month)->sum('amount');
            $year = now()->year;
            $yearlyExpenses = Expense::forDepartment()->whereYear('expense_date', now()->year)->sum('amount');
            $expensesByType = Expense::select('expenses_type_id', DB::raw('SUM(amount) as total_amount'))
                ->forDepartment()
                ->groupBy('expenses_type_id')
                ->with('type')
                ->get();
            $expensesByMonth = Expense::select(DB::raw("SUM(amount) as total_amount"), DB::raw("MONTHNAME(expense_date) as month_name"))
                ->forDepartment()
                ->whereYear('expense_date', now()->year)
                ->groupBy('month_name')
                ->orderBy(DB::raw("MIN(expense_date)"))
                ->get();
            $expensesByYear = Expense::select(
                DB::raw('YEAR(expense_date) as year'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->forDepartment()
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->get();
            $recentExpenses = Expense::forDepartment()->with('type')->latest()->take(3)->get();

            // Financial Data
            $totalFees = StudentFee::forDepartment()->sum('amount');
            $totalPaid = StudentFee::forDepartment()->sum('paid_amount');
            $totalOutstanding = $totalFees - $totalPaid;

            // Chart Data: Students by Gender
            $studentsByGender = Student::forDepartment()
                ->select('gender', DB::raw('count(*) as total'))
                ->groupBy('gender')
                ->get();
            
            // List Data: Recent Students
            $recentStudents = Student::forDepartment()->with('class')->latest()->take(5)->get();

            // List Data: Classes with Student Count
            $classesWithStudentCount = Grade::forDepartment()->withCount('students')->get();

          return Inertia::render('Home/AdminDashboard', [
            'teachersCount' => (int) $teachersCount,
            'studentsCount' => (int) $studentsCount,
            'subjectsCount' => (int) $subjectsCount,
            'graduatedStudentsCount' => (int) $graduatedStudentsCount,
            'classesCount' => (int) $classesCount,
            'studentsByGender' => $studentsByGender->map(fn($s) => [
                'gender' => $s->gender,
                'total' => (int) $s->total,
            ]),
            'totalExpenses' => (float) $totalExpenses,
            'monthlyExpenses' => (float) $monthlyExpenses,
            'yearlyExpenses' => (float) $yearlyExpenses,
            'expensesByYear' => $expensesByYear->map(fn($item) => [
                'year' => (int) $item->year,
                'total_amount' => (float) $item->total_amount,
            ]),
            'year' => $year,
            'expensesByType' => $expensesByType->map(fn($e) => [
                'id' => (int) $e->expenses_type_id,
                'name' => $e->type->name,
                'total_amount' => (float) $e->total_amount,
            ]),
            'expensesByMonth' => $expensesByMonth->map(fn($e) => [
                'month_name' => $e->month_name,
                'total_amount' => (float) $e->total_amount,
            ]),
            'recentExpenses' => $recentExpenses,
            'recentStudents' => $recentStudents,
            'classesWithStudentCount' => $classesWithStudentCount,
            'totalFees' => (float) $totalFees,
            'totalPaid' => (float) $totalPaid,
            'totalPayLoansGraduatedStudents' => (int) $totalPayLoansGraduatedStudents,
            'totalStudyLoansGraduatedStudents' => (int) $totalStudyLoansGraduatedStudents,
            'totalOutstanding' => (float) $totalOutstanding,
            'userRole' => $user->getRoleNames()->first(),
        ]);

        } elseif ($user->hasRole('Teacher') && $teacherId = optional($user->teacher)->id) {
            $teacher = Teacher::with('user')->withCount('subjects')->findOrFail($teacherId);
            $subjects = Subject::with('grades')->where('teacher_id', $teacherId)
                ->whereHas('grades')
                ->orderBy('subject_code')
                ->paginate(20);
                $settings = Setting::first();
                $disable = true; // assume disabled by default

                if ($settings?->period_start && $settings?->period_end) {
                    $disable = ! now()->between(
                        Carbon::parse($settings->period_start),
                        Carbon::parse($settings->period_end)
                    );
                }


            return Inertia::render('Home/TeacherDashboard', [
                'teacher' => $teacher,
                'disable' => $disable,
                'allowExamPapers' => (bool) ($settings?->allow_teacher_exam_papers ?? true),
                'subjects' => $subjects,
            ]);
        } elseif ($user->hasRole('Student')) {
            $student = Student::where('user_id', Auth::id())->with('class.subjects')->first();
            $subjects = $student->class ? $student->class->subjects : collect();
            $today = Carbon::today();

            if ($today->month >= 8) {
                $startDate = Carbon::create($today->year, 8, 1)->startOfDay();   // 1-Aug-this year
                $endDate   = Carbon::create($today->year + 1, 7, 30)->endOfDay(); // 30-Jul-next year
            } else {
                $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay(); // 1-Aug-last year
                $endDate   = Carbon::create($today->year, 7, 30)->endOfDay();       // 30-Jul-this year
            }
            $totalRecords = Attendance::where('student_id', $student->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->where('class_id', $student->class_id)->count();
            $totalDuration = Attendance::where('student_id', $student->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->where('class_id', $student->class_id)->get()->sum('lesson_duration');
            $absentByDay = $totalDuration > 0 ? ($totalDuration / 60 / 3.5) : 0;
            $warning_message = '';
            $color_message = 'green';

            if ($absentByDay == 0) {
                $warning_message = 'سووپاس بۆ ئامادەبوونت لە وانەکانت.';
            } elseif ($absentByDay <= 10) {
                $warning_message = 'ئاگاداری یەکەم، تکایە باشتر ئامادەبە بۆ وانەکانت.';
                $color_message = 'yellow';
            } elseif ($absentByDay <= 20) {
                $warning_message = 'ئاگاداری دووەم، تکایە ئامادەبە بۆ وانەکانت لەکاتی خۆیدا.';
                $color_message = 'yellow';
            } else {
                $warning_message = 'ئاگاداری کۆتای، تکایە سەردانی بەشی ئیدارە بکە.';
                $color_message = 'red';
            }
            $settings = Setting::first();
            $allow_student_show_marks = $settings->allow_student_show_marks;
            $allow_student_show_results = $settings->allow_student_show_results;

            // Check if Stage 3 student has completed future-stage choices
            $hasCompletedFutureStage = true; // default for non-stage-3
            if ((int) $student->class_id === 3) {
                $closesAt = $settings?->future_stage_closes_at;
                $futureStageEnabled = $closesAt && Carbon::now()->lt($closesAt);

                if ($futureStageEnabled) {
                    $educationYear = (Carbon::now()->month >= 8 ? Carbon::now()->year : Carbon::now()->year - 1)
                        . '-' . (Carbon::now()->month >= 8 ? Carbon::now()->year + 1 : Carbon::now()->year);

                    $hasCompletedFutureStage = FutureStageChoice::where('student_id', $student->id)
                        ->where('education_year', $educationYear)
                        ->whereNotNull('choice_1')
                        ->whereNotNull('choice_2')
                        ->whereNotNull('choice_3')
                        ->exists();
                }
            }

            // Fees
            $fees = $student->fees ?? collect();
            $totalLoan = $fees->sum(fn($fee) => $fee->amount - $fee->paid_amount);
            $totalPaid = $fees->sum(fn($fee) => $fee->paid_amount);
            $totalAmount = $fees->sum(fn($fee) => $fee->amount);
            $years_educations = $fees->count();

            return Inertia::render('Home/StudentDashboard', [
                'student' => $student,
                'subjects' => $subjects,
                'totalRecords' => $totalRecords,
                'totalDuration' => $totalDuration,
                'absentByDay' => $absentByDay,
                'warningMessage' => $warning_message,
                'colorMessage' => $color_message,
                'fees' => $fees,
                'totalLoan' => $totalLoan,
                'totalPaid' => $totalPaid,
                'totalAmount' => $totalAmount,
                'yearsEducations' => $years_educations,
                'allow_student_show_marks' => $allow_student_show_marks,
                'allow_student_show_results' => $allow_student_show_results,
                'hasCompletedFutureStage' => $hasCompletedFutureStage,
            ]);
        } 
        elseif ($user->hasRole('Library')) {
           return redirect()->route('student.status');
        } else {
            abort(403, 'هێشتا هیچ ڕۆڵێک دیاری نەکراوە!');
        }
    }


    /**
     * PROFILE
     */
    public function profile()
    {
        $user = Auth::user();
        $student = $user->student;
        return Inertia::render('Profile/Index', compact('user', 'student'));
    }

    public function profileEdit()
    {
        $user = Auth::user();
        $student = $user->student;
        return Inertia::render('Profile/Edit', compact('user', 'student'));
    }


    public function profileUpdate(Request $request)
    {
        $user = Auth::user();

        $messages = [
            'name.required' => 'تکایە ناوەکەت بنووسە.',
            'name.max' => 'ناو نابێت زیاتر لە ٢٥٥ پیت بێت.',
            'email.required' => 'تکایە ناونیشانی ئیمەیڵ بنووسە.',
            'email.email' => 'ناونیشانی ئیمەیڵ نادروستە.',
            'email.unique' => 'ئەم ئیمەیڵە پێشتر تۆمارکراوە.',
            'profile_picture.image' => 'پەڕگەی وێنە دەبێت وێنەی دروست بێت.',
            'profile_picture.max' => 'وێنە نابێت زیاتر لە ٢ مێگابایت بێت.',
            'currentpassword.required_with' => 'تێپەڕەوشەی ئێستا پێویستە.',
            'currentpassword.min' => 'تێپەڕەوشە نابێت کەمتر لە ٦ پیت بێت.',
            'newpassword.min' => 'تێپەڕەوشەی نوێ نابێت کەمتر لە ٦ پیت بێت.',
            'newpassword.confirmed' => 'تێپەڕەوشەکەت دڵنیاکردنەوەکەی هەڵەیە.',
        ];

        $rules = [
            'name' => 'required|string|max:255',
            'profile_picture' => 'nullable|image|max:2048',
            'currentpassword' => 'nullable|string|min:6',
            'newpassword' => 'nullable|string|min:6|confirmed',
        ];

        if (!$user->hasRole('Student')) {
            $rules['email'] = 'required|email|unique:users,email,' . $user->id;
        }

        // Validate first
        $validator = Validator::make($request->all(), $rules, $messages);

        // Extra check: if new password is filled, current password must be correct
        $validator->after(function ($validator) use ($request, $user) {
            if ($request->filled('newpassword')) {
                if (!$request->filled('currentpassword')) {
                    $validator->errors()->add('currentpassword', 'تێپەڕەوشەی ئێستا پێویستە بۆ گۆڕینی تێپەڕەوشەی نوێ.');
                } elseif (!Hash::check($request->currentpassword, $user->password)) {
                    $validator->errors()->add('currentpassword', 'تێپەڕەوشەی ئێستا هەڵەیە.');
                }
            }
        });

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'هەڵە لە داتاکان هەیە، تکایە هەموو خانەکان پڕ بکەرەوە.');
        }

        // Update user fields
        $user->name = $request->name;

        if (!$user->hasRole('Student') && $request->filled('email')) {
            $user->email = $request->email;
        }

        if ($request->hasFile('profile_picture')) {
            $filename = time() . '.' . $request->profile_picture->extension();
            $request->profile_picture->move(public_path('images/profile'), $filename);
            $user->profile_picture = $filename;
        }

        // Update password only if new password is provided
        if ($request->filled('newpassword')) {
            $user->password = Hash::make($request->newpassword);
        }

        $user->save();

        return redirect()->back()->with('success', 'زانیاریەکان بە سەرکەوتوویی نوێکرایەوە.');
    }
}
