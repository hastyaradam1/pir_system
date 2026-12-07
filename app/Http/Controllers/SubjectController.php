<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceReportExport;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Permission;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\Request;

use Illuminate\Support\Str;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\Rule;
use Mpdf\Mpdf;

class SubjectController extends Controller
{











    
public function index()
{
$query = Subject::with('teacher.user')->forDepartment();

if ($teacherId = request()->get('teacher_id')) {
    $query->where('teacher_id', $teacherId);
}

if ($classId = request()->get('class_id')) {
    $query->whereHas('grades', fn($q) => $q->where('grades.id', $classId));
}

$subjects = $query->orderBy('subject_code')->orderBy('sort')->paginate(20)->withQueryString();


    // Get list of teachers and classes for the dropdown filters
    $teachers = Teacher::with('user')->get();
    $classes = Grade::all();

    return Inertia::render('Subject/Index', [
        'subjects' => $subjects,
        'pagination' => $subjects->links()->toHtml(),
        'teachers' => $teachers,
        'classes' => $classes,
        'selectedTeacher' => $teacherId,
        'selectedClass' => $classId,
    ]);
}



    public function create()
    {
        $teachers = Teacher::with('user')->get();
        $classes = Grade::all();

        return Inertia::render(
            'Subject/Create',
            [
                'teachers' => $teachers,
                'classes' => $classes,
            ]
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'subject_code' => 'required|numeric',
            'teacher_id' => 'required|numeric',
            'sort' => 'required|numeric',            
            'sub_unit'=> 'required|numeric',
            'practically'=> 'required|numeric',
        ], [
            'name.required' => 'تکایە ناوی بابەت بنووسە',
            'name.string' => 'ناوی بابەت دەبێت تێکست بێت',
            'name.max' => 'ناوی بابەت زۆر درێژە، کەمتر لە 255 تەنها',
            'subject_code.required' => 'تکایە کۆدی بابەت بنووسە',
            'subject_code.numeric' => 'کۆدی بابەت دەبێت ژمارە بێت',
            'sort.required' => 'تکایە ریزبەندی بنووسە',
            'sort.numeric' => 'ریزبەندی دەبێت ژمارە بێت',
            'teacher_id.required' => 'تکایە مامۆستا هەڵبژێرە',
            'teacher_id.numeric' => 'مامۆستا ناسراو نادرێت',

            'practically.required' => 'تکایە بەشی پراکتیکی بنووسە',
            'practically.numeric' => 'بەشی پراکتیکی دەبێت ژمارە بێت',
            'sub_unit.required' => 'تکایە بەشی وانە بنووسە',
            'sub_unit.numeric' => 'بەشی وانە دەبێت ژمارە بێت',
        ]);

        Subject::create([
            'department_id' => session('selected_department_id'),
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'subject_code' => $request->subject_code,
            'sort' => $request->sort,
            'teacher_id' => $request->teacher_id,
            'sub_unit' => $request->sub_unit,
            'practically' => $request->practically,
            'description' => $request->description ?? '',
        ]);

        return redirect()->route('subject.index')
            ->with('success', 'بابەتەکە بە سەرکەوتووی زیادکرا!');
    }

    




    public function edit(Subject $subject)
    {
        $teachers = Teacher::with('user')->get();
        $classes = Grade::all();
        return Inertia::render('Subject/Edit', compact('subject', 'teachers', 'classes'));
    }




    public function update(Request $request, Subject $subject)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'subject_code' => 'required|numeric',
            'teacher_id' => 'required|numeric',
            'sort' => 'required|numeric',
            'sub_unit' => 'required|numeric',
            'practically' => 'required|numeric',
        ], [
            'name.required' => 'تکایە ناوی بابەت بنووسە',
            'name.string' => 'ناوی بابەت دەبێت تێکست بێت',
            'name.max' => 'ناوی بابەت زۆر درێژە، کەمتر لە 255 تەنها',
            'name.unique' => 'ئەم ناوە پێشتر بەکارهاتووە',
            'sort.required' => 'تکایە ریزبەندی بنووسە',
            'sort.numeric' => 'ریزبەندی دەبێت ژمارە بێت',
            'subject_code.required' => 'تکایە کۆدی بابەت بنووسە',
            'subject_code.numeric' => 'کۆدی بابەت دەبێت ژمارە بێت',
            'teacher_id.required' => 'تکایە مامۆستا هەڵبژێرە',
            'teacher_id.numeric' => 'مامۆستا ناسراو نادرێت',
            'practically.required' => 'تکایە بەشی پراکتیکی بنووسە',
            'practically.numeric' => 'بەشی پراکتیکی دەبێت ژمارە بێت',
            'sub_unit.required' => 'تکایە بەشی وانە بنووسە',
            'sub_unit.numeric' => 'بەشی وانە دەبێت ژمارە بێت',
            
        ]);

        $subject->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'subject_code' => $request->subject_code,
            'sort'=> $request->sort,
            'sub_unit' => $request->sub_unit,
            'practically' => $request->practically,
            'teacher_id' => $request->teacher_id,
            'description' => $request->description ?? '',
        ]);

        return redirect()->route('subject.index')
            ->with('success', 'بابەتەکە بە سەرکەوتووی نوێکرایەوە!');
    }


public function destroy(Subject $subject)
{
    if ($subject->teacher()->exists() || 
        $subject->grades()->exists() || 
        Attendance::where('subject_id', $subject->id)->exists()) {
        
        return back()->with('error', 'ناتوانرێت بابەت بسڕدرێتەوە چونکە تۆماری هەیە.');
    }

    $subject->delete();

    return back()->with('success', 'بابەتەکە بە سەرکەوتوویی سڕایەوە!');
}






public function show(Subject $subject)
{
    
    // 1️⃣ Determine academic year (Aug 1 → Jul 31)
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }

    // 2️⃣ Get selected group from request (default 'A')
    $selectedGroup  = request()->get('group', 'A');
    $selectedSeason = request()->get('season', setting::first()->season);

    // 3️⃣ Load subject with grades and students
    $subject->load(['teacher.user', 'grades.students']);
    $class = $subject->grades->first();

    if (!$class) {
        return redirect()->route('subject.index')
            ->with('error', 'هیچ پۆلێک بۆ ئەم بابەتە نەدۆزراوەتەوە.');
    }

    // 4️⃣ Get all attendance records (subject/group/season) inside academic year
    $attendanceRecords = Attendance::where('subject_id', $subject->id)
        ->whereBetween('date', [$startDate, $endDate])
        ->whereJsonContains('group', $selectedGroup)
        ->where('season', $selectedSeason)
        ->select('date', 'lesson_numbers')
        ->get();

    // Build unique session keys: date + lesson_numbers (sorted)
    $attendanceSessionKeys = $attendanceRecords->map(function ($record) {
        $lessonNumbers = $record->lesson_numbers;

        if (is_string($lessonNumbers)) {
            $lessonNumbers = json_decode($lessonNumbers, true);
        }

        if (is_array($lessonNumbers)) {
            sort($lessonNumbers);
            $lessonKey = implode(',', $lessonNumbers);
        } else {
            $lessonKey = (string) $lessonNumbers;
        }

        return Carbon::parse($record->date)->toDateString() . '|' . $lessonKey;
    })->unique()->flip(); // flip => fast "has()" lookup [web:4]

    $totalAttendanceDates = $attendanceSessionKeys->count();

    // Also keep only unique attendance dates (WITHOUT lessons) for permission-range matching
    $attendanceDatesOnly = $attendanceRecords
        ->pluck('date')
        ->map(fn ($d) => Carbon::parse($d)->toDateString())
        ->unique()
        ->values();

    // 5️⃣ Filter students in this group (students.group may be "A,B")
    $students = $class->students->filter(function ($student) use ($selectedGroup) {
        $groups = explode(',', $student->group);
        return in_array($selectedGroup, $groups);
    })->map(function ($student) use (
        $subject,
        $startDate,
        $endDate,
        $selectedGroup,
        $selectedSeason,
        $totalAttendanceDates,
        $attendanceSessionKeys,
        $attendanceDatesOnly
    ) {
        // 6️⃣ Count absent records by distinct date + lesson_numbers combination
        $absentRecords = Attendance::where('subject_id', $subject->id)
            ->where('student_id', $student->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->whereJsonContains('group', $selectedGroup)
            ->where('season', $selectedSeason)
            ->where('status', 'absent')
            ->select('date', 'lesson_numbers')
            ->get();

        $uniqueAbsences = $absentRecords->map(function ($record) {
            $lessonNumbers = $record->lesson_numbers;

            if (is_string($lessonNumbers)) {
                $lessonNumbers = json_decode($lessonNumbers, true);
            }

            if (is_array($lessonNumbers)) {
                sort($lessonNumbers);
                $lessonKey = implode(',', $lessonNumbers);
            } else {
                $lessonKey = (string) $lessonNumbers;
            }

            return Carbon::parse($record->date)->toDateString() . '|' . $lessonKey;
        })->unique();

        $absentCount = $uniqueAbsences->count();

        // 7️⃣ Get permissions (student + subject or global) in this season
        // Then return ONLY permissions that match an attendance date for this subject.
        $permissionsModels = Permission::where('student_id', $student->id)
            ->where(function ($query) use ($subject) {
                $query->where('subject_id', $subject->id)
                      ->orWhereNull('subject_id');
            })
            ->where('season', $selectedSeason)
            ->with('subject')
            ->get()
            ->filter(function ($permission) use ($attendanceSessionKeys, $attendanceDatesOnly) {

                // Normalize permission date range
                $pStart = $permission->start_date
                    ? Carbon::parse($permission->start_date)->toDateString()
                    : null;

                $pEnd = $permission->end_date
                    ? Carbon::parse($permission->end_date)->toDateString()
                    : $pStart; // if no end_date => single day

                // If permission has no start_date, ignore
                if (!$pStart) return false;

                // OPTIONAL: if you want to match lesson_numbers too when permission.lesson_numbers is set,
                // then require at least one attendance session key (date|lessons) to exist.
                $permLessonNumbers = $permission->lesson_numbers;
                if (is_string($permLessonNumbers)) {
                    $permLessonNumbers = json_decode($permLessonNumbers, true);
                }

                // Case A) Permission has lesson_numbers -> match EXACT attendance session (date + lessons)
                if (is_array($permLessonNumbers) && !empty($permLessonNumbers)) {
                    sort($permLessonNumbers);
                    $lessonKey = implode(',', $permLessonNumbers);

                    // check any attendance day inside range with same lessonKey
                    foreach ($attendanceDatesOnly as $attDate) {
                        if ($attDate >= $pStart && $attDate <= $pEnd) {
                            $key = $attDate . '|' . $lessonKey;
                            if ($attendanceSessionKeys->has($key)) {
                                return true;
                            }
                        }
                    }
                    return false;
                }

                // Case B) Permission without lesson_numbers -> match by date only (any attendance on that date)
                foreach ($attendanceDatesOnly as $attDate) {
                    if ($attDate >= $pStart && $attDate <= $pEnd) {
                        return true;
                    }
                }

                return false;
            });

        // Format permissions for frontend
        $permissions = $permissionsModels->map(function ($permission) {
            $lessonNumbers = $permission->lesson_numbers;

            if (is_string($lessonNumbers)) {
                $lessonNumbers = json_decode($lessonNumbers, true);
            }

            if (is_array($lessonNumbers) && !empty($lessonNumbers)) {
                $lessonDisplay = implode(' , ', $lessonNumbers);
            } elseif (!empty($lessonNumbers)) {
                $lessonDisplay = (string) $lessonNumbers;
            } else {
                $lessonDisplay = 'دیاری نەکراوە';
            }

            return [
                'id'           => $permission->id,
                'start_date'   => $permission->start_date,
                'end_date'     => $permission->end_date,
                'reason'       => $permission->reason,
                'subject_name' => $permission->subject ? $permission->subject->name : 'هەموو بابەتەکان',
                'lesson_numbers' => $lessonDisplay,
            ];
        })->values();

        return [
            'id'               => $student->id,
            'name'             => $student->name,
            'group'            => $student->group,
            'absent_count'     => $absentCount,
            'present_count'    => $totalAttendanceDates - $absentCount,
            'permission_count' => $permissions->count(),
            'permissions'      => $permissions,
        ];
    });

    $students = $students->values();


    // 9️⃣ Return data to frontend
    return Inertia::render('Report/Attendance_report', [
        'subject' => $subject,
        'classData' => $class,
        'students' => $students,
        'totalAttendanceDates' => $totalAttendanceDates,
        'selectedGroup' => $selectedGroup,
        'selectedSeason' => $selectedSeason,
    ]);
}



public function print(Subject $subject)
{      // 1️⃣ Determine academic year (Aug 1 → Jul 31)
    $today = Carbon::today();
    if ($today->month >= 8) {
        $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year + 1, 7, 31)->endOfDay();
    } else {
        $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
        $endDate   = Carbon::create($today->year, 7, 31)->endOfDay();
    }

    // 2️⃣ Get selected group from request (default 'A')
    $selectedGroup  = request()->get('group', 'A');
    $selectedSeason = request()->get('season', setting::first()->season);

    // 3️⃣ Load subject with grades and students
    $subject->load(['teacher.user', 'grades.students']);
    $class = $subject->grades->first();

    if (!$class) {
        return redirect()->route('subject.index')
            ->with('error', 'هیچ پۆلێک بۆ ئەم بابەتە نەدۆزراوەتەوە.');
    }

    // 4️⃣ Get all attendance records (subject/group/season) inside academic year
    $attendanceRecords = Attendance::where('subject_id', $subject->id)
        ->whereBetween('date', [$startDate, $endDate])
        ->whereJsonContains('group', $selectedGroup)
        ->where('season', $selectedSeason)
        ->select('date', 'lesson_numbers')
        ->get();

    // Build unique session keys: date + lesson_numbers (sorted)
    $attendanceSessionKeys = $attendanceRecords->map(function ($record) {
        $lessonNumbers = $record->lesson_numbers;

        if (is_string($lessonNumbers)) {
            $lessonNumbers = json_decode($lessonNumbers, true);
        }

        if (is_array($lessonNumbers)) {
            sort($lessonNumbers);
            $lessonKey = implode(',', $lessonNumbers);
        } else {
            $lessonKey = (string) $lessonNumbers;
        }

        return Carbon::parse($record->date)->toDateString() . '|' . $lessonKey;
    })->unique()->flip(); // flip => fast "has()" lookup [web:4]

    $totalAttendanceDates = $attendanceSessionKeys->count();

    // Also keep only unique attendance dates (WITHOUT lessons) for permission-range matching
    $attendanceDatesOnly = $attendanceRecords
        ->pluck('date')
        ->map(fn ($d) => Carbon::parse($d)->toDateString())
        ->unique()
        ->values();

    // 5️⃣ Filter students in this group (students.group may be "A,B")
    $students = $class->students->filter(function ($student) use ($selectedGroup) {
        $groups = explode(',', $student->group);
        return in_array($selectedGroup, $groups);
    })->map(function ($student) use (
        $subject,
        $startDate,
        $endDate,
        $selectedGroup,
        $selectedSeason,
        $totalAttendanceDates,
        $attendanceSessionKeys,
        $attendanceDatesOnly
    ) {
        // 6️⃣ Count absent records by distinct date + lesson_numbers combination
        $absentRecords = Attendance::where('subject_id', $subject->id)
            ->where('student_id', $student->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->whereJsonContains('group', $selectedGroup)
            ->where('season', $selectedSeason)
            ->where('status', 'absent')
            ->select('date', 'lesson_numbers')
            ->get();

        $uniqueAbsences = $absentRecords->map(function ($record) {
            $lessonNumbers = $record->lesson_numbers;

            if (is_string($lessonNumbers)) {
                $lessonNumbers = json_decode($lessonNumbers, true);
            }

            if (is_array($lessonNumbers)) {
                sort($lessonNumbers);
                $lessonKey = implode(',', $lessonNumbers);
            } else {
                $lessonKey = (string) $lessonNumbers;
            }

            return Carbon::parse($record->date)->toDateString() . '|' . $lessonKey;
        })->unique();

        $absentCount = $uniqueAbsences->count();

        // 7️⃣ Get permissions (student + subject or global) in this season
        // Then return ONLY permissions that match an attendance date for this subject.
        $permissionsModels = Permission::where('student_id', $student->id)
            ->where(function ($query) use ($subject) {
                $query->where('subject_id', $subject->id)
                      ->orWhereNull('subject_id');
            })
            ->where('season', $selectedSeason)
            ->with('subject')
            ->get()
            ->filter(function ($permission) use ($attendanceSessionKeys, $attendanceDatesOnly) {

                // Normalize permission date range
                $pStart = $permission->start_date
                    ? Carbon::parse($permission->start_date)->toDateString()
                    : null;

                $pEnd = $permission->end_date
                    ? Carbon::parse($permission->end_date)->toDateString()
                    : $pStart; // if no end_date => single day

                // If permission has no start_date, ignore
                if (!$pStart) return false;

                // OPTIONAL: if you want to match lesson_numbers too when permission.lesson_numbers is set,
                // then require at least one attendance session key (date|lessons) to exist.
                $permLessonNumbers = $permission->lesson_numbers;
                if (is_string($permLessonNumbers)) {
                    $permLessonNumbers = json_decode($permLessonNumbers, true);
                }

                // Case A) Permission has lesson_numbers -> match EXACT attendance session (date + lessons)
                if (is_array($permLessonNumbers) && !empty($permLessonNumbers)) {
                    sort($permLessonNumbers);
                    $lessonKey = implode(',', $permLessonNumbers);

                    // check any attendance day inside range with same lessonKey
                    foreach ($attendanceDatesOnly as $attDate) {
                        if ($attDate >= $pStart && $attDate <= $pEnd) {
                            $key = $attDate . '|' . $lessonKey;
                            if ($attendanceSessionKeys->has($key)) {
                                return true;
                            }
                        }
                    }
                    return false;
                }

                // Case B) Permission without lesson_numbers -> match by date only (any attendance on that date)
                foreach ($attendanceDatesOnly as $attDate) {
                    if ($attDate >= $pStart && $attDate <= $pEnd) {
                        return true;
                    }
                }

                return false;
            });

        // Format permissions for frontend
        $permissions = $permissionsModels->map(function ($permission) {
            $lessonNumbers = $permission->lesson_numbers;

            if (is_string($lessonNumbers)) {
                $lessonNumbers = json_decode($lessonNumbers, true);
            }

            if (is_array($lessonNumbers) && !empty($lessonNumbers)) {
                $lessonDisplay = implode(' , ', $lessonNumbers);
            } elseif (!empty($lessonNumbers)) {
                $lessonDisplay = (string) $lessonNumbers;
            } else {
                $lessonDisplay = 'دیاری نەکراوە';
            }

            return [
                'id'           => $permission->id,
                'start_date'   => $permission->start_date,
                'end_date'     => $permission->end_date,
                'reason'       => $permission->reason,
                'subject_name' => $permission->subject ? $permission->subject->name : 'هەموو بابەتەکان',
                'lesson_numbers' => $lessonDisplay,
            ];
        })->values();

        return [
            'id'               => $student->id,
            'name'             => $student->name,
            'group'            => $student->group,
            'absent_count'     => $absentCount,
            'present_count'    => $totalAttendanceDates - $absentCount,
            'permission_count' => $permissions->count(),
            'permissions'      => $permissions,
        ];
    });

    $students = $students->values();

   $fileName = 'attendance_' . $subject->subject_code . '_' . $selectedGroup . '_' . now()->format('Ymd_His') . '.xlsx';

    $scoreInput = request()->get('score', 10);

    return Excel::download(
        new AttendanceReportExport(
            $students,
            $subject,
            $class,
            $totalAttendanceDates,
            $selectedGroup,
            $selectedSeason,
            $scoreInput
        ),
        $fileName,
    );
 
}

}
