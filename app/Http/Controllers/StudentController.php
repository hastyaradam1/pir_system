<?php

namespace App\Http\Controllers;

use App\Exports\StudentsExport;
use App\Models\User;
use App\Models\Department;
use App\Models\Grade;
use App\Imports\StudentsImport;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentGraduation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class StudentController extends Controller
{
    /**
     * Display a listing of the students.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['class', 'group', 'created_at', 'search']);

        $students = Student::with('class', 'user')
            ->forDepartment()
            ->filter($filters)
            ->orderBy('class_id')
            ->orderBy('group')
            ->orderBy('sort_name', 'asc')
            ->paginate(50)
            ->appends($request->query());

        return Inertia::render('Student/Index', [
            'students' => $students,
            'classData' => Grade::all(),
            'filters' => $filters,
            'pagination' => $students->links()->toHtml(),
        ]);
    }


        public function export(Request $request)
        {
            $filters = $request->only(['class', 'group', 'created_at', 'search', 'department', 'department_id']);
            
            $export = new StudentsExport($filters);

            return Excel::download($export, $export->fileName());
        }

  
    public function create()
    {
        $classes = Grade::withoutGlobalScopes()->orderBy('id', 'asc')->get();
        $departments = Department::where('is_active', true)->orderBy('id', 'asc')->get();
        return Inertia::render('Student/Create', compact('classes', 'departments'));
    }
    public function search(Request $request)
{
    $query = $request->input('query');

    $students = Student::with('class')->where('name', 'LIKE', "%{$query}%")
        ->select('id', 'name', 'serial_number', 'phone_number', 'group', 'class_id', 'department_id')
        ->limit(10)
        ->get();
    
    return response()->json($students);
}


    /**
     * Store a newly created student in storage.
     */
    public function store(Request $request)
{
    $request->validate([
        'name'          => 'required|string|max:255',
        'department_id' => 'nullable|exists:departments,id',
        'class_id'      => 'required|numeric',
        'gender'        => 'required|string|in:male,female',
        'group'         => 'required|string|in:A,B,C,D',
        'zh_tomar'      => 'required|string|unique:students,zh_tomar',
        'phone_number'  => 'nullable|string|unique:students,phone_number',
        'serial_number' => 'required|string|unique:students,serial_number',
        'password'      => 'required|string|min:6|confirmed',
    ], [
        'name.required'          => 'تکایە ناو بنوسە',
        'name.string'            => 'ناو پێویستە تەنها وشە بێت',
        'name.max'               => 'ناو ناتوانێت زۆرتر لە 255 پیت بێت',

        'department_id.exists'   => 'بەشی دیاریکراو بوونی نییە',

        'class_id.required'      => 'تکایە قۆناغ هەڵبژێرە',
        'class_id.numeric'       => 'قۆناغ پێویستە ژمارە بێت',

        'gender.required'        => 'تکایە ڕەگەز هەڵبژێرە',
        'gender.in'              => 'ڕەگەز نادروستە',

        'group.required'         => 'تکایە گرووپ هەڵبژێرە',
        'group.in'               => 'گرووپ نادروستە',

        'zh_tomar.required'      => 'تکایە ژمارەی تۆمار بنوسە',
        'zh_tomar.unique'        => 'ژمارەی تۆمار پێشتر هەبوو',

        'serial_number.required' => 'تکایە سڕیاڵ بنوسە',
        'serial_number.unique'   => 'سڕیاڵ پێشتر هەبوو',

        'password.required'      => 'تکایە وشەی نهێنی بنوسە',
        'password.min'           => 'وشەی نهێنی دەبێت کەمتر لە 6 پیت نەبێت',
        'password.confirmed'     => 'دووبارە وشەی نهێنی هاوبەش نییە',
    ]);

    // Create the user
    $user = User::create([
        'name'     => $request->name,
        'email'    => null,
        'password' => bcrypt($request->password),
    ]);

    $user->assignRole('Student');

    $departmentId = $request->department_id ?: session('selected_department_id', 1);

    Student::create([
        'department_id' => $departmentId,
        'name'          => $request->name,
        'class_id'      => $request->class_id,
        'gender'        => $request->gender,
        'phone_number'  => $request->filled('phone_number') ? $request->phone_number : null,
        'zh_tomar'      => $request->zh_tomar,
        'serial_number' => $request->serial_number,
        'group'         => $request->group,
        'user_id'       => $user->id,
    ]);

    return redirect()->route('student.index')->with('success', 'خوێندکار بە سەرکەوتوویی دروست کرا!');
}

    /**
     * Display the specified student.
     */
    public function show(Student $student)
    {
        $student->load('user', 'class.subjects.teacher.user');
        return Inertia::render('Student/Show', compact('student'));
    }


    /**
     * Show the form for editing the specified student.
     */
    public function edit(Student $student)
    {
        $classes = Grade::withoutGlobalScopes()->orderBy('id', 'asc')->get();
        $departments = Department::where('is_active', true)->orderBy('id', 'asc')->get();
        $student->load('user', 'department');
        return Inertia::render('Student/Edit', compact('classes', 'departments', 'student'));
    }


    /**
     * Update the specified student in storage.
     */
   public function update(Request $request, Student $student)
{
    $request->validate([
        'name'           => 'required|string|max:255',
        'department_id'  => 'nullable|exists:departments,id',
        'class_id'       => 'required|numeric',
        'gender'         => 'required|string|in:male,female',
        'group'          => 'required|string|in:A,B,C,D',
        'phone_number'   => 'nullable|string|unique:students,phone_number,' . $student->id,
        'zh_tomar'       => 'required|string|unique:students,zh_tomar,' . $student->id,
        'serial_number'  => 'required|string|unique:students,serial_number,' . $student->id,
        'password'       => 'nullable|string|min:6|confirmed',
    ], [
        'name.required'          => 'تکایە ناو بنوسە',
        'name.string'            => 'ناو پێویستە تەنها وشە بێت',
        'name.max'               => 'ناو ناتوانێت زۆرتر لە 255 پیت بێت',

        'department_id.exists'   => 'بەشی دیاریکراو بوونی نییە',

        'class_id.required'      => 'تکایە قۆناغ هەڵبژێرە',
        'class_id.numeric'       => 'قۆناغ پێویستە ژمارە بێت',

        'gender.required'        => 'تکایە ڕەگەز هەڵبژێرە',
        'gender.in'              => 'ڕەگەز نادروستە',

        'group.required'         => 'تکایە گرووپ هەڵبژێرە',
        'group.in'               => 'گرووپ نادروستە',

        'zh_tomar.required'      => 'تکایە ژمارەی تۆمار بنوسە',
        'zh_tomar.unique'        => 'ژمارەی تۆمار پێشتر هەبوو',

        'serial_number.required' => 'تکایە سڕیاڵ بنوسە',
        'serial_number.unique'   => 'سڕیاڵ پێشتر هەبوو',

        'password.min'           => 'وشەی نهێنی دەبێت کەمتر لە 6 پیت نەبێت',
        'password.confirmed'     => 'دووبارە وشەی نهێنی هاوبەش نییە',
    ]);

    // Update user
    $user = $student->user;
    if ($user) {
        $user->name = $request->name;

        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
        }

        $user->save();
    } elseif ($request->filled('password')) {
        $user = User::create([
            'name'     => $request->name,
            'email'    => null,
            'password' => bcrypt($request->password),
        ]);
        $user->assignRole('Student');
    }

    $departmentId = $request->department_id ?: ($student->department_id ?? session('selected_department_id', 1));

    // Update student without global scopes to ensure update applies reliably
    Student::withoutGlobalScopes()->where('id', $student->id)->update([
        'department_id'  => $departmentId,
        'name'           => $request->name,
        'class_id'       => $request->class_id,
        'gender'         => $request->gender,
        'serial_number'  => $request->serial_number,
        'phone_number'   => $request->filled('phone_number') ? $request->phone_number : null,
        'group'          => $request->group,
        'zh_tomar'       => $request->zh_tomar,
        'user_id'        => $user ? $user->id : $student->user_id,
    ]);

    return redirect()->route('student.index')->with('success', 'خوێندکار بە سەرکەوتوویی نوێکرایەوە!');
}

    public function updateGroup(Request $request, Student $student)
    {
        $request->validate([
            'group' => 'required|string|in:A,B,C,D',
        ], [
            'group.required' => 'تکایە گرووپ هەڵبژێرە',
            'group.in'       => 'گرووپ نادروستە',
        ]);

        $student->update([
            'group' => $request->group,
        ]);

        return back()->with('success', 'گرووپی خوێندکار بە سەرکەوتوویی نوێکرایەوە!');
    }

    public function updateSerial(Request $request, Student $student)
    {
        $validated = $request->validate([
            'serial_number' => 'required|string|max:255|unique:students,serial_number,' . $student->id,
        ], [
            'serial_number.required' => 'تکایە سڕیاڵ بنووسە',
            'serial_number.string'   => 'سڕیاڵ دەبێت بە شێوەی دەق بێت',
            'serial_number.max'      => 'سڕیاڵ نابێت لە 255 پیت زیاتر بێت',
            'serial_number.unique'   => 'سڕیاڵ پێشتر هەبوو',
        ]);

        $serialNumber = trim($validated['serial_number']);

        if ($serialNumber === '') {
            return back()->withErrors([
                'serial_number' => 'تکایە سڕیاڵ بنووسە',
            ]);
        }

        $duplicate = Student::withoutGlobalScopes()
            ->where('serial_number', $serialNumber)
            ->where('id', '!=', $student->id)
            ->exists();

        if ($duplicate) {
            return back()->withErrors([
                'serial_number' => 'سڕیاڵ پێشتر هەبوو',
            ]);
        }

        Student::withoutGlobalScopes()
            ->where('id', $student->id)
            ->update(['serial_number' => $serialNumber]);

        return back()->with('success', 'سڕیاڵی خوێندکار بە سەرکەوتوویی نوێکرایەوە!');
    }

    /**
     * Remove the specified student from storage.
     */
public function destroy(Student $student)
{
    // Check if student has any related records
    if (
        $student->attendances()->exists() || 
        $student->permissions()->exists() || 
        $student->marks()->exists() || 
        $student->mark()->exists() ||
        $student->reports()->exists() || 
        $student->fees()->exists()
    ) {
        return back()->with('error', 'ناتوانرێت قوتابی بسڕدرێتەوە چونکە تۆماری هەیە!');
    }

    // Delete related user if exists
    if ($student->user_id) {
        $student->user?->delete();
    }

    $student->delete();

    return back()->with('success', 'قوتابی بە سەرکەوتوویی سڕایەوە!');
}

public function bigDestroy(Request $request, Student $student)
    {
        // Validate password is provided
        $request->validate([
            'password' => 'required|string'
        ], [
            'password.required' => 'وشەی نهێنی پێویستە',
        ]);

        // Get the authenticated user's password hash
        $user = Auth::user();
        
        // Verify the provided password matches the authenticated user's password
        if (!Hash::check($request->password, $user->password)) {
            return back()->withErrors([
                'password' => 'وشەی نهێنی هەڵەیە'
            ]);
        }

        // Delete all attendances
        $student->attendances()->delete();

        // Delete all permissions
        $student->permissions()->delete();

        // Delete all student marks
        $student->marks()->delete();
        $student->mark()->delete();
        $student->roomAssignment()->delete();
        $student->reports()->delete();



        if ($student->user_id) {
            $student->user?->delete();
        }

        // Finally delete the student
        $student->delete();

        return back()->with('success', 'قوتابی بە سەرکەوتوویی سڕایەوە!');
    }

    public function downloadTemplate()
    {
        $path = storage_path('app/private/templete-import/student_import.xlsx');

        if (!file_exists($path)) {
            abort(404, 'فایلی نموونەیی ئێکزڵ نەدۆزرایەوە.');
        }

        return response()->download($path, 'student_import.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file'          => 'required|mimes:xlsx,xls',
            'department_id' => 'nullable|exists:departments,id'
        ]);

        $import = new StudentsImport($request->input('department_id'));

        Excel::import($import, $request->file('file'));

        if (count($import->errors) > 0) {
            return back()->withErrors($import->errors);
        }

        return redirect()->route('student.index')->with('success', 'خوێندکارەکان بە سەرکەوتوویی تۆمار کران.');
    }




public function transfer(Request $request)
{
    $classId = $request->input('class_id');
    $group = $request->input('group');

    $studentsQuery = Student::with('class');

    if ($classId) {
        $studentsQuery->where('class_id', $classId);
    }

    if ($group) {
        $studentsQuery->where('group', $group);
    }

    $students = $studentsQuery->orderBy('class_id')->orderBy('group')->paginate(40)->withQueryString();

    $classes = Grade::all();

    return Inertia::render('Student/Transfer', [
        'students' => $students,
        'classes' => $classes,
        'filters' => $request->only(['class_id', 'group']),
        'pagination' => $students->links()->toHtml(),
    ]);
}


    public function trashed(Request $request)
    {
        $filters = $request->only(['class', 'group', 'created_at', 'search']);

        $students = Student::onlyTrashed()->with('class', 'user')
            ->forDepartment()
            ->filter($filters)
            ->orderBy('class_id')
            ->orderBy('group')
            ->orderBy('sort_name', 'asc')
            ->paginate(50)
            ->appends($request->query());

        return Inertia::render('Student/Trashed', [
            'students' => $students,
            'classData' => Grade::all(),
            'filters' => $filters,
            'pagination' => $students->links()->toHtml(),
        ]);
    }

    public function checkRestore($id)
    {
        $student = Student::onlyTrashed()->findOrFail($id);
        
        $duplicate = Student::where('serial_number', $student->serial_number)->first();

        return response()->json([
            'has_duplicate' => (bool)$duplicate,
            'duplicate_name' => $duplicate ? $duplicate->name : null,
        ]);
    }

    public function restore($id)
    {
        $student = Student::onlyTrashed()->findOrFail($id);
        
        // Check if there is an active student with the same unique fields
        $duplicate = Student::where('serial_number', $student->serial_number)->first();

        if ($duplicate) {
            return back()->with('error', 'ناتوانرێت بگەڕێندرێتەوە چونکە قوتابییەکی تر بە ناوی ' . $duplicate->name . ' پێشتر هەمان سڕیاڵی هەیە!');
        }

        // Restore related user if exists
        if ($student->user_id) {
            User::onlyTrashed()->where('id', $student->user_id)->restore();
        }

        // Restore other related records if they use SoftDeletes
        try { $student->attendances()->withTrashed()->restore(); } catch (\Exception $e) {}
        try { $student->permissions()->withTrashed()->restore(); } catch (\Exception $e) {}
        try { $student->marks()->withTrashed()->restore(); } catch (\Exception $e) {}
        try { $student->mark()->withTrashed()->restore(); } catch (\Exception $e) {}
        try { $student->roomAssignment()->withTrashed()->restore(); } catch (\Exception $e) {}
        try { $student->reports()->withTrashed()->restore(); } catch (\Exception $e) {}
        
        $student->restore();

        return back()->with('success', 'خوێندکار و هەموو زانیارییەکانی بە سەرکەوتوویی گەڕێندرانەوە!');
    }

    public function transferUpdate(Request $request)
    {
        // ✅ Validation
        $request->validate([
            'students' => 'required|array',
            'students.*' => 'integer|exists:students,id',
            'new_class_id' => 'required|integer|exists:grades,id',
        ], [
            'students.required' => 'تکایە خوێندکارێک هەڵبژێرە بۆ گواستنەوە.',
            'students.*.integer' => 'ناسنامەی خوێندکار دەبێت ژمارە بێت.',
            'students.*.exists' => 'یەکێک لە خوێندکارە هەڵبژێردراوەکان بوونی نییە.',
            'new_class_id.required' => 'تکایە پۆلی نوێ هەڵبژێرە.',
            'new_class_id.integer' => 'ناسنامەی پۆلی نوێ دەبێت ژمارە بێت.',
            'new_class_id.exists' => 'پۆلی نوێ بوونی نییە.',
        ]);

        $studentIds = $request->students;
        $newClassId = $request->new_class_id;

        // ✅ Get all students at once
        $students = Student::whereIn('id', $studentIds)->get();

        // ✅ Get all student loans in one query (better performance)
        $studentFees = StudentFee::whereIn('student_id', $studentIds)
            ->select('student_id', DB::raw('SUM(amount - paid_amount) as loans'))
            ->groupBy('student_id')
            ->pluck('loans', 'student_id');

        // ✅ Transaction for safety
        DB::transaction(function () use ($students, $newClassId, $studentFees) {
            foreach ($students as $student) {
                $oldClassId = $student->class_id;
                $student->update(['class_id' => $newClassId]);
                if ($newClassId == 10) {
                    $department = match($oldClassId) {
                        7 => 'Web',
                        8 => 'Programming',
                        default => 'Network',
                    };

                    $studyLoans = $studentFees[$student->id] ?? 0;

                    $oldGraduation = StudentGraduation::where('serial_number', $student->serial_number)->first();

                    if ($oldGraduation) {
                        // Update existing graduation record
                        $oldGraduation->update([
                            'department'   => $department,
                            'study_loans'  => $studyLoans,
                        ]);
                    } else {
                        // Create new graduation record
                        StudentGraduation::create([
                            'name'            => $student->name,
                            'serial_number'   => $student->serial_number,
                            'department'      => $department,
                            'zh_tomar'        => $student->zh_tomar ?? 'N/A',
                            'graduation_year' => now()->year,
                            'average_score'   => 50, 
                            'study_loans'     => $studyLoans,
                            'pay_loans'       => 0,
                            'pay_loans_date'  => null,
                        ]);
                    }
                }
            }
        });

        return redirect()
            ->route('student.transfer')
            ->with('success', 'خوێندکارەکان بە سەرکەوتوویی گواسترانەوە');
    }
}




