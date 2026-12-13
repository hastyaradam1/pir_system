<?php

namespace App\Http\Controllers;



use App\Models\Department;
use Illuminate\Http\Request;
use App\Models\Permission;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Grade;
use App\Models\Attendance;
use App\Models\Setting;
use Inertia\Inertia;

class PermissionController extends Controller
{
    /**
     * Display a listing of the permissions.
     */
   public function presentIndex(Request $request)
{
    $query = Permission::withoutGlobalScopes();

    // Filter by Department
    if ($request->filled('department_id')) {
        $query->where('department_id', $request->department_id);
    }

    // Search Student by Name
    if ($request->filled('student')) {
        $query->whereHas('student', function ($q) use ($request) {
            $q->withoutGlobalScopes()->where('name', 'LIKE', '%' . $request->student . '%');
        });
    }

    // Filter by Class
    if ($request->filled('class_id')) {
        $query->where('class_id', $request->class_id);
    }

    // Filter by Subject
    if ($request->filled('subject_id')) {
        $query->where('subject_id', $request->subject_id);
    }

    // Filter by Season
    if ($request->filled('season')) {
        $query->where('season', $request->season);
    }

    // Filter by Date Range
    if ($request->filled('start_date')) {
        $query->whereDate('start_date', '>=', $request->start_date);
    }
    if ($request->filled('end_date')) {
        $query->whereDate('end_date', '<=', $request->end_date);
    }

    // Filter by Education Year (1 Aug - 31 Jul)
    if ($request->filled('education_year')) {
        $years = explode('-', $request->education_year); // e.g., "2024-2025"
        $startYear = trim($years[0]);
        $endYear = trim($years[1]);

        $startDate = $startYear . '-08-01';
        $endDate = $endYear . '-07-31';

        $query->whereBetween('start_date', [$startDate, $endDate]);
    }

    $permissions = $query->with([
        'student' => fn($q) => $q->withoutGlobalScopes()->with('department'),
        'subject' => fn($q) => $q->withoutGlobalScopes(),
        'class' => fn($q) => $q->withoutGlobalScopes(),
        'department'
    ])
        ->orderBy('created_at', 'desc')
        ->paginate(50)
        ->withQueryString(); // This preserves filters in pagination links

    $studentsQuery = Student::withoutGlobalScopes();
    if ($request->filled('department_id')) {
        $studentsQuery->where('department_id', $request->department_id);
    }
    $students = $studentsQuery->get();

    $classes = Grade::withoutGlobalScopes()
        ->orderBy('id')
        ->get(['id', 'class_name', 'department_id']);
    
    // Get subjects with grades relationship for filtering
    $subjectsQuery = Subject::withoutGlobalScopes()
        ->with(['grades' => fn($q) => $q->withoutGlobalScopes()])
        ->whereHas('grades');
    if ($request->filled('department_id')) {
        $subjectsQuery->where('department_id', $request->department_id);
    }
    $subjects = $subjectsQuery->orderBy('subject_code')->get();

    $departments = Department::where('is_active', true)->orderBy('id')->get(['id', 'name']);

    // Generate education years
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

    return Inertia::render('Present/Index', [
        'permissions' => $permissions,
        'students' => $students,
        'classes' => $classes,
        'departments' => $departments,
        'education_years' => $educationYears,
        'subjects' => $subjects,
        'pagination' => $permissions->links()->toHtml(),
        'seasons' => Setting::first()?->season ?? 's1',
        'filters' => $request->only([
            'department_id',
            'education_year',
            'student',
            'class_id',
            'subject_id',
            'start_date',
            'end_date',
            'season',
        ])
    ]);
}



    /**
     * Show the form for creating a new permission.
     */
    public function presentCreate(Request $request)
    {
        $query = Student::withoutGlobalScopes();

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('class_id') && $request->class_id == 10) {
            return redirect()->route('admin.present.create');
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        if ($request->filled('group')) {
            $query->where('group', $request->group);
        }

        $students = $query
            ->orderByRaw("CONVERT(name USING utf8mb4) COLLATE utf8mb4_unicode_ci")
            ->where('class_id', '!=', 10)
            ->paginate(50)
            ->appends($request->only('department_id', 'class_id', 'group')); // preserve filters in pagination links

        // Subjects query with grades relation
        $subjectsQuery = Subject::withoutGlobalScopes();
        if ($request->filled('department_id')) {
            $subjectsQuery->where('department_id', $request->department_id);
        }

        if ($request->filled('class_id')) {
            $subjects = $subjectsQuery->whereHas('grades', function ($q) use ($request) {
                $q->withoutGlobalScopes()->where('grades.id', $request->class_id);
            })->with(['grades' => fn($q) => $q->withoutGlobalScopes()])
            ->orderBy('subject_code')
            ->orderBy('sort')
            ->get();
        } else {
            $subjects = $subjectsQuery->with(['grades' => fn($q) => $q->withoutGlobalScopes()])
                ->orderBy('subject_code')
                ->orderBy('sort')
                ->get();
        }

        $classes = Grade::withoutGlobalScopes()
            ->orderBy('id')
            ->get(['id', 'class_name', 'department_id']);

        $departments = Department::where('is_active', true)->orderBy('id')->get(['id', 'name']);

        return Inertia::render('Present/Create', [
            'students' => $students,
            'classes' => $classes,
            'departments' => $departments,
            'subjects' => $subjects,
            'filters' => $request->only('department_id', 'class_id', 'group'),
        ]);
    }





public function presentStore(Request $request)
{
    // Validate input with Kurdish error messages
    $request->validate([
        'student_ids' => 'required|array|min:1',
        'student_ids.*' => 'required|exists:students,id',
        'subject_ids' => 'nullable|array',
        'subject_ids.*' => 'exists:subjects,id',
        'start_date' => 'required|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'lesson_numbers' => 'nullable|array',
        'reason' => 'nullable|string|max:255',
    ], [
        'student_ids.required' => 'هەڵبژاردنی خوێندکار بە لایەنی  کەمەوە یەک دانە پێویستە.',
        'student_ids.array' => 'خوێندکاران دەبێت لیستێک بن.',
        'student_ids.min' => 'لایەنی یەک خوێندکار هەڵبژێرە.',
        'student_ids.*.exists' => 'خوێندکارێک نەدۆزرایەوە.',
        'subject_ids.array' => 'بابەتەکان دەبێت لیستێک بن.',
        'subject_ids.*.exists' => 'بابەتێک نەدۆزرایەوە.',
        'start_date.required' => 'ڕۆژی دەستپێکردن پێویستە.',
        'start_date.date' => 'ڕۆژی دەستپێکردن دەبێت بە ڕێکەوتێکی دروست بێت.',
        'end_date.date' => 'ڕۆژی کۆتایی دەبێت بە ڕێکەوتێکی دروست بێت.',
        'end_date.after_or_equal' => 'ڕۆژی کۆتایی دەبێت یەکسان یان دوای ڕۆژی دەستپێکردن بێت.',
        'lesson_numbers.array' => 'ژمارەی وانەکان دەبێت لیستێک بێت.',
        'reason.string' => 'هۆکار دەبێت دەق بێت.',
        'reason.max' => 'هۆکار نابێت زیاتر لە 255 پیت بێت.',
    ]);

    // Store lesson_numbers as JSON array or null
    $lessonNumbersJson = $request->lesson_numbers ? json_encode($request->lesson_numbers) : null;

    // Loop through each student
    foreach ($request->student_ids as $studentId) {
        $student = Student::withoutGlobalScopes()->findOrFail($studentId);

        // Get absent attendance records to check and delete
        $query = Attendance::where('student_id', $studentId)
            ->where('status', 'absent');

        if ($request->end_date) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        } else {
            $query->where('date', $request->start_date);
        }

        // If specific subjects selected, only check those subjects
        if ($request->subject_ids && count($request->subject_ids) > 0) {
            $query->whereIn('subject_id', $request->subject_ids);
        }

        $attendanceRecords = $query->get();

        // Filter and delete attendance records based on lesson numbers
        foreach ($attendanceRecords as $attendance) {
            $attendanceLessons = $attendance->lesson_numbers;
            
            // Decode if string
            if (is_string($attendanceLessons)) {
                $attendanceLessons = json_decode($attendanceLessons, true);
            }
            
            // Handle single value
            if (!is_array($attendanceLessons) && !is_null($attendanceLessons)) {
                $attendanceLessons = [$attendanceLessons];
            }
            
            // Ensure integers
            if (is_array($attendanceLessons)) {
                $attendanceLessons = array_map('intval', $attendanceLessons);
            }
            
            $permissionLessons = $request->lesson_numbers;
            
            // If permission has NO specific lesson numbers = delete ALL attendance for this period
            if (empty($permissionLessons) || is_null($permissionLessons)) {
                $attendance->delete();
                continue;
            }
            
            // Ensure permission lessons are integers
            $permissionLessons = array_map('intval', $permissionLessons);
            
            // If attendance has NO lesson numbers, skip (shouldn't happen but safety check)
            if (empty($attendanceLessons) || is_null($attendanceLessons)) {
                continue;
            }
            
            // Check if permission covers ALL lessons in this attendance record
            $overlap = array_intersect($attendanceLessons, $permissionLessons);
            
            // Delete only if ALL attendance lessons are covered by permission
            if (count($overlap) === count($attendanceLessons)) {
                $attendance->delete();
            }
        }

        // Create permission records for each subject (or one general permission)
        if ($request->subject_ids && count($request->subject_ids) > 0) {
            // Create separate permission for each subject
            foreach ($request->subject_ids as $subjectId) {
                        $data = [
                            'student_id' => $studentId,
                            'subject_id' => $subjectId,
                            'department_id' => $student->department_id,
                            'start_date' => $request->start_date,
                            'end_date' => $request->end_date,
                            'lesson_numbers' => $lessonNumbersJson,
                            'reason' => $request->reason,
                            'class_id' => $student->class_id,
                            'season' => Setting::first()?->season ?? 's1',
                        ];

                        if ($this->permissionExists($data)) {
                            return redirect()->route('admin.present.create')->with('error', '❌ ئەم مۆڵەتە پێشتر تۆمار کراوە');
                        }

                        Permission::create($data);

            }
        } else {
                $data = [
                    'student_id' => $studentId,
                    'subject_id' => null,
                    'department_id' => $student->department_id,
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                    'lesson_numbers' => $lessonNumbersJson,
                    'reason' => $request->reason,
                    'class_id' => $student->class_id,
                    'season' => Setting::first()?->season ?? 's1',
                ];

                if ($this->permissionExists($data)) {
                    return redirect()->route('admin.present.create')->with('error', '❌ ئەم مۆڵەتە پێشتر تۆمار کراوە');
                }

                Permission::create($data);

        }
    }

    $studentCount = count($request->student_ids);
    $subjectCount = $request->subject_ids ? count($request->subject_ids) : 0;
    
    $message = "مۆڵەت بە سەرکەوتوویی درا بۆ {$studentCount} خوێندکار";
    if ($subjectCount > 0) {
        $message .= " لە {$subjectCount} بابەتدا";
    }
    $message .= " و خوێندکارانی غایب لابرا!";

    return redirect()->route('admin.present.create')->with('success', $message);
}


private function permissionExists($data)
{
    return Permission::withoutGlobalScopes()
        ->where('student_id', $data['student_id'])
        ->where('subject_id', $data['subject_id'])
        ->where('start_date', $data['start_date'])
        ->where('end_date', $data['end_date'])
        ->where('season', $data['season'])
        ->where(function ($q) use ($data) {
            if ($data['lesson_numbers'] === null) {
                $q->whereNull('lesson_numbers');
            } else {
                $q->where('lesson_numbers', $data['lesson_numbers']);
            }
        })
        ->exists();
}



    public function presentEdit($id)
    {
        $permission = Permission::withoutGlobalScopes()->findOrFail($id);
        $lessonNumbers = $permission->lesson_numbers;
        if (is_array($lessonNumbers)) {
            $permission->lesson_numbers = array_map('intval', $lessonNumbers);
        } elseif (is_string($lessonNumbers)) {
            $decoded = json_decode($lessonNumbers, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $permission->lesson_numbers = array_map('intval', $decoded);
            } else {
                $permission->lesson_numbers = array_map('intval', explode(',', $lessonNumbers));
            }
        } elseif (is_int($lessonNumbers)) {
            $permission->lesson_numbers = [$lessonNumbers];
        } else {
            $permission->lesson_numbers = [];
        }


        $student = Student::withoutGlobalScopes()->with('department')->findOrFail($permission->student_id);
        $class = Grade::withoutGlobalScopes()->findOrFail($permission->class_id);
        $subjects = $class->subjects()->withoutGlobalScopes()->get();

        return inertia('Present/Edit', [
            'permission' => $permission,
            'student' => $student,
            'class' => $class,
            'subjects' => $subjects,
        ]);
    }





public function presentUpdate(Request $request, $id)
{
    // Validate input with Kurdish error messages
    $request->validate([
        'student_id' => 'required|exists:students,id',
        'subject_id' => 'nullable|exists:subjects,id',
        'start_date' => 'required|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'lesson_numbers' => 'nullable|array',
        'reason' => 'nullable|string|max:255',
    ], [
        'student_id.required' => 'ناسنامەی قوتابی پێویستە.',
        'student_id.exists' => 'قوتابی بەو ناسنامەیە نەدۆزرایەوە.',
        'subject_id.exists' => 'بابەت نەدۆزرایەوە.',
        'start_date.required' => 'ڕۆژی دەستپێکردن پێویستە.',
        'start_date.date' => 'ڕۆژی دەستپێکردن دەبێت بە ڕێکەوتێکی دروست بێت.',
        'end_date.date' => 'ڕۆژی کۆتایی دەبێت بە ڕێکەوتێکی دروست بێت.',
        'end_date.after_or_equal' => 'ڕۆژی کۆتایی دەبێت یەکسان یان دوای ڕۆژی دەستپێکردن بێت.',
        'lesson_numbers.array' => 'ژمارەی وانەکان دەبێت لیستێک بێت.',
        'reason.string' => 'هۆکار دەبێت دەق بێت.',
        'reason.max' => 'هۆکار نابێت زیاتر لە 255 پیت بێت.',
    ]);

    // Find the existing permission record
    $permission = Permission::withoutGlobalScopes()->findOrFail($id);

    // Get student details
    $student = Student::withoutGlobalScopes()->findOrFail($request->student_id);

    // Store lesson_numbers as JSON array or null
    $lessonNumbersJson = $request->lesson_numbers ? json_encode($request->lesson_numbers) : null;

    // Get absent attendance records within the updated permission date range
    $query = Attendance::where('student_id', $request->student_id)
        ->where('status', 'absent');

    if ($request->end_date) {
        // If multiple days permission, get attendances between start and end date
        $query->whereBetween('date', [$request->start_date, $request->end_date]);
    } else {
        // If one-day permission, get attendance for only that day
        $query->where('date', $request->start_date);
    }

    if ($request->subject_id) {
        // If permission is for a specific subject, only get that subject's attendance
        $query->where('subject_id', $request->subject_id);
    }

    $attendanceRecords = $query->get();

    // Filter and delete attendance records based on lesson numbers
    foreach ($attendanceRecords as $attendance) {
        $attendanceLessons = $attendance->lesson_numbers;
        
        // Decode if string
        if (is_string($attendanceLessons)) {
            $attendanceLessons = json_decode($attendanceLessons, true);
        }
        
        // Handle single value
        if (!is_array($attendanceLessons) && !is_null($attendanceLessons)) {
            $attendanceLessons = [$attendanceLessons];
        }
        
        // Ensure integers
        if (is_array($attendanceLessons)) {
            $attendanceLessons = array_map('intval', $attendanceLessons);
        }
        
        $permissionLessons = $request->lesson_numbers;
        
        // If permission has NO specific lesson numbers = delete ALL attendance for this period
        if (empty($permissionLessons) || is_null($permissionLessons)) {
            $attendance->delete();
            continue;
        }
        
        // Ensure permission lessons are integers
        $permissionLessons = array_map('intval', $permissionLessons);
        
        // If attendance has NO lesson numbers, skip
        if (empty($attendanceLessons) || is_null($attendanceLessons)) {
            continue;
        }
        
        // Check if permission covers ALL lessons in this attendance record
        $overlap = array_intersect($attendanceLessons, $permissionLessons);
        
        // Delete only if ALL attendance lessons are covered by permission
        if (count($overlap) === count($attendanceLessons)) {
            $attendance->delete();
        }
    }

    // Update the permission record
    $permission->update([
        'student_id' => $request->student_id,
        'subject_id' => $request->subject_id,
        'department_id' => $student->department_id,
        'start_date' => $request->start_date,
        'end_date' => $request->end_date,
        'lesson_numbers' => $lessonNumbersJson,
        'reason' => $request->reason,
        'class_id' => $student->class_id,
    ]);

    return redirect()->route('admin.present.index')->with('success', 'مۆڵەت بە سەرکەوتوویی نوێکرایەوە و خوێندکاری غایب لابرا!');
}




    public function presentDestroy($id)
    {
        $deleted = Permission::where('id', $id)->delete();

        return redirect()->route('admin.present.index')->with(
            $deleted ? 'success' : 'error',
            $deleted ? 'مۆڵەتەکە بە سەرکەوتووی سڕایەوە' : 'مۆڵەتەکە نەدۆزرایەوە'
        );
    }
}
