<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceReportExport;
use App\Exports\StudentReportsExport;
use App\Models\Grade;
use App\Models\Attendance;
use App\Models\Permission;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Setting;
use App\Models\Plan;
use App\Models\StudentReport;
use App\Models\Scopes\DepartmentScope;
use Carbon\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Sabberworm\CSS\Settings;

class AttendanceController extends Controller
{

    public function adminIndex(Request $request)
    {
        // Initialize the query for attendances
        $query = Attendance::with(['student', 'teacher.user', 'class', 'subject'])
            ->forDepartment()
            ->orderBy('date', 'desc')
            ->orderBy('class_id', 'asc')
            ->orderBy('subject_id', 'asc');


        // Filter by student name
        if ($request->filled('student')) {
            $query->whereHas('student', function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->student . '%');
            });
        }

        // Filter by teacher name
        if ($request->filled('teacher')) {
            $query->whereHas('teacher.user', function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->teacher . '%');
            });
        }
        if ($request->filled('class') && $request->class == 10) {
            return redirect()->route('admin.attendance.index');
        }
        // Apply filters for class, subject, date, month, and year
        if ($request->filled('class')) {
            $query->where('class_id', $request->class);
        }

        if ($request->filled('subject')) {
            $query->where('subject_id', $request->subject);
        }

        if ($request->filled('group')) {
            $query->where(function ($q) use ($request) {
                $q->whereJsonContains('group', $request->group)
                    ->orWhere('group', $request->group);
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        if ($request->filled('month')) {
            $query->whereMonth('date', $request->month);
        }
        if ($request->filled('season')) {
            $query->where('season', $request->season);
        }

        if ($request->filled('year')) {
            $query->whereYear('date', $request->year);
        }
        if ($request->filled('education_year')) {
            [$start, $end] = explode('-', $request->education_year);
            $query->whereBetween('date', [
                $start . '-08-01',
                $end . '-07-31',
            ]);
        }

        // Paginate results with filters
        $attendances = $query->paginate(80)->appends($request->query());

        // Retrieve the necessary data for the filters
        $students = $request->filled('student')
            ? Student::forDepartment()->where('name', 'like', '%' . $request->student . '%')->get()
            : Student::forDepartment()->get();

        $teachers = $request->filled('teacher')
            ? Teacher::with('user')->forDepartment()
                ->whereHas('user', function ($query) use ($request) {
                    $query->where('name', 'like', '%' . $request->teacher . '%');
                })
                ->get()
            : Teacher::with('user')->get();

        $classes = Grade::forDepartment()->get();
        $subjectsQuery = Subject::query()->forDepartment();
        if ($request->filled('class')) {
            $subjectsQuery->whereHas('grades', function ($q) use ($request) {
                $q->where('grades.id', $request->class);
            });
        } else {
            // If no class is selected, get all subjects that are assigned to at least one class
            $subjectsQuery->whereHas('grades');
        }

        $subjects = $subjectsQuery->with('grades')->orderBy('subject_code')->get();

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

        return Inertia::render('Attendance/Index', [
            'attendances' => $attendances,
            'students' => $students,
            'teachers' => $teachers,
            'education_years' => $educationYears,
            'classes' => $classes,
            'subjects' => $subjects,
            'groups' => ['A', 'B', 'C', 'D'],
            'filters' => $request->all(),
            'pagination' => $attendances->links()->toHtml(),
            'season' => Setting::first()->season,
        ]);
    }

    public function teacherReport(Request $request)
    {
        // Use Baghdad timezone for default date
        $baghdadToday = Carbon::now('Asia/Baghdad')->format('Y-m-d');
        $filterDate = $request->input('date', $baghdadToday);
        $date = Carbon::parse($filterDate);

        // Get all teachers with their subjects, excluding "Teacher" name
        $teachers = Teacher::with(['user', 'subjects' => function ($q) {
                $q->withoutGlobalScopes()->with(['grades' => function ($g) {
                    $g->withoutGlobalScopes();
                }]);
            }])
            ->whereHas('user', function ($query) {
                $query->where('name', '!=', 'Teacher');
            })
            ->whereHas('subjects', function ($query) {
                $query->withoutGlobalScopes();
            })
            ->get()
            ->map(function ($teacher) use ($date) {
                $subjects = $teacher->subjects->map(function ($subject) use ($teacher, $date) {
                    // Check if attendance record exists for this subject on the filtered date
                    $attendanceExists = Attendance::withoutGlobalScopes()
                        ->where('teacher_id', $teacher->id)
                        ->where('subject_id', $subject->id)
                        ->whereDate('date', $date)
                        ->exists();

                    $attendanceDetails = [];
                    if ($attendanceExists) {
                        // Get all attendance records for this subject on this date
                        $attendanceRecords = Attendance::withoutGlobalScopes()
                            ->where('teacher_id', $teacher->id)
                            ->where('subject_id', $subject->id)
                            ->whereDate('date', $date)
                            ->with(['class' => function ($c) {
                                $c->withoutGlobalScopes();
                            }])
                            ->get();

                        // Group by combination of group AND lesson_numbers
                        $grouped = $attendanceRecords->groupBy(function ($record) {
                            return $record->group . '|' . $record->lesson_numbers;
                        });

                        foreach ($grouped as $key => $groupRecords) {
                            $firstRecord = $groupRecords->first();

                            $attendanceDetails[] = [
                                'group' => $firstRecord->group,
                                'class_name' => $firstRecord->class->class_name ?? 'N/A',
                                'lesson_duration' => $firstRecord->lesson_duration ?? 0,
                                'lesson_numbers' => $firstRecord->lesson_numbers,
                                'student_count' => $groupRecords->count(),
                            ];
                        }
                    }

                    return [
                        'id' => $subject->id,
                        'name' => $subject->name,
                        'grades' => $subject->grades->pluck('class_name')->join(', '),
                        'has_attendance' => $attendanceExists,
                        'attendance_details' => $attendanceDetails,
                        'groups_count' => count($attendanceDetails),
                    ];
                });

                $totalSubjects = $subjects->count();
                $subjectsWithAttendance = $subjects->where('has_attendance', true)->count();
                $subjectsWithoutAttendance = $totalSubjects - $subjectsWithAttendance;

                return [
                    'id' => $teacher->id,
                    'name' => $teacher->user->name ?? 'N/A',
                    'subjects' => $subjects,
                    'total_subjects' => $totalSubjects,
                    'subjects_with_attendance' => $subjectsWithAttendance,
                    'subjects_without_attendance' => $subjectsWithoutAttendance,
                ];
            });

        $totalTeachers = $teachers->count();
        $teachersWithAllAttendance = $teachers->where('subjects_without_attendance', 0)->where('total_subjects', '>', 0)->count();
        $teachersWithPartialAttendance = $teachers->filter(function ($teacher) {
            return $teacher['subjects_with_attendance'] > 0 && $teacher['subjects_without_attendance'] > 0;
        })->count();
        $teachersWithNoAttendance = $teachers->where('subjects_with_attendance', 0)->count();

        $setting = Setting::first();
        $timetableImageUrl = null;
        if ($setting && $setting->timetable_image) {
            // Check direct public path first (e.g. on shared hosting or direct upload)
            if (file_exists(public_path('storage/' . $setting->timetable_image))) {
                $timetableImageUrl = asset('storage/' . $setting->timetable_image);
            } elseif (Storage::disk('public')->exists($setting->timetable_image)) {
                $timetableImageUrl = asset('storage/' . $setting->timetable_image);
            }
        }

        return Inertia::render('Attendance/TeacherReport', [
            'teachers' => $teachers,
            'filterDate' => $filterDate,
            'timetableImage' => $timetableImageUrl,
            'statistics' => [
                'total_teachers' => $totalTeachers,
                'teachers_with_all_attendance' => $teachersWithAllAttendance,
                'teachers_with_partial_attendance' => $teachersWithPartialAttendance,
                'teachers_with_no_attendance' => $teachersWithNoAttendance,
            ]
        ]);
    }

    public function updateTimetableImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:10240',
        ], [
            'image.required' => 'تکایە وێنەیەک هەڵبژێرە.',
            'image.image' => 'فایلی هەڵبژێردراو دەبێت وێنە بێت.',
            'image.mimes' => 'جۆری وێنەکە دەبێت لەم فۆرماتانە بێت: jpeg, png, jpg, webp, gif.',
            'image.max' => 'قەبارەی وێنەکە نابێت لە ١٠ مێگابایت زیاتر بێت.',
        ]);

        $setting = Setting::firstOrCreate([]);

        // Delete previous image if exists (from both public/storage and storage/app/public)
        if ($setting->timetable_image) {
            $directPublicFile = public_path('storage/' . $setting->timetable_image);
            if (file_exists($directPublicFile)) {
                @unlink($directPublicFile);
            }
            if (Storage::disk('public')->exists($setting->timetable_image)) {
                Storage::disk('public')->delete($setting->timetable_image);
            }
        }

        // Generate unique filename
        $file = $request->file('image');
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = uniqid('timetable_') . '.' . $extension;
        $relativePath = 'timetables/' . $filename;

        // Ensure target directory exists in public/storage/timetables
        $targetDirectory = public_path('storage/timetables');
        if (!file_exists($targetDirectory)) {
            mkdir($targetDirectory, 0755, true);
        }

        // Move directly to public/storage/timetables so it works on shared hostings without symlink
        $file->move($targetDirectory, $filename);

        // Also make sure a copy exists in storage/app/public/timetables if symlink exists
        $storageDirectory = storage_path('app/public/timetables');
        if (file_exists($storageDirectory) && !file_exists($storageDirectory . '/' . $filename)) {
            @copy($targetDirectory . '/' . $filename, $storageDirectory . '/' . $filename);
        }

        $setting->update(['timetable_image' => $relativePath]);

        return back()->with('success', 'وێنەی خشتەی وانەکان بە سەرکەوتوویی نوێکرایەوە.');
    }

    public function destroyTimetableImage()
    {
        $setting = Setting::first();

        if ($setting && $setting->timetable_image) {
            $directPublicFile = public_path('storage/' . $setting->timetable_image);
            if (file_exists($directPublicFile)) {
                @unlink($directPublicFile);
            }
            if (Storage::disk('public')->exists($setting->timetable_image)) {
                Storage::disk('public')->delete($setting->timetable_image);
            }
            $setting->update(['timetable_image' => null]);
        }

        return back()->with('success', 'وێنەی خشتەی وانەکان سڕایەوە.');
    }



    // Show the form to edit the attendance record
    public function adminEdit($id)
    {
        // Find the attendance record by ID
        $attendance = Attendance::with(['student', 'teacher.user', 'class', 'subject'])->findOrFail($id);

        // Return the edit Inertia::render and pass the attendance record
        return Inertia::render('Attendance/Edit', compact('attendance'));
    }

    // Update the attendance record
    public function adminUpdate(Request $request, $id)
    {
        // Find the attendance record by ID
        $attendance = Attendance::findOrFail($id);

        // Validate the request data
        $validated = $request->validate([
            'date' => 'required|date',
            'status' => 'required|in:present,absent',
        ]);

        // If the status is "present", delete the attendance record
        if ($request->status === 'present' || $this->studentHasPermission($request->student_id, $request->subject_id, $request->date)) {
            $attendance->delete();
            return redirect()->route('admin.attendance.index')->with('success', 'نەهاتووەکە سڕایەوە چونکە دۆخی ئامادەبووە.');
        }


        // Otherwise, update the record
        $attendance->date = $request->date;
        $attendance->status = $request->status;
        $attendance->save();

        return redirect()->route('admin.attendance.index')->with('success', 'ئامادەبوون بە سەرکەوتوویی نوێکرایەوە.');
    }


    public function adminDownloadPrint(Request $request)
    {

        $attendances = Attendance::with(['student', 'teacher.user', 'class', 'subject'])
            ->when($request->class, function ($query, $class) {
                return $query->where('class_id', $class);
            })
            ->when($request->subject, function ($query, $subject) {
                return $query->where('subject_id', $subject);
            })
            ->when($request->status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->when($request->date, function ($query, $date) {
                return $query->whereDate('date', $date);
            })
            ->when($request->student, function ($query, $student) {
                return $query->whereHas('student', function ($q) use ($student) {
                    $q->where('name', 'like', "%$student%");
                });
            })
            ->when($request->teacher, function ($query, $teacher) {
                return $query->whereHas('teacher.user', function ($q) use ($teacher) {
                    $q->where('name', 'like', "%$teacher%");
                });
            })
            ->when($request->group, function ($query, $group) {
                return $query->where(function ($q) use ($group) {
                    $q->whereJsonContains('group', $group)
                        ->orWhere('group', $group);
                });
            })
            ->when($request->month, function ($query, $month) {
                return $query->whereMonth('date', $month);
            })
            ->when($request->year, function ($query, $year) {
                return $query->whereYear('date', $year);
            })
            ->when($request->season, function ($query, $season) {
                return $query->where('season', $season);
            })
            ->when($request->education_year, function ($query, $educationYear) {
                [$start, $end] = explode('-', $educationYear);
                return $query->whereBetween('date', [
                    $start . '-08-01',
                    $end . '-07-31',
                ]);
            })
            ->get();

        return view('print.attendance_print', compact('attendances'))->render();
    }
    public function adminDestroy($id)
    {
        $deleted = Attendance::where('id', $id)->delete();

        return redirect()->route('admin.attendance.index')->with(
            $deleted ? 'success' : 'error',
            $deleted ? 'تۆمارەکە بە سەرکەوتوویی سڕایەوە.' : 'تۆمارەکە نەدۆزرایەوە.'
        );
    }


    public function downloadPrint(Request $request, $subjectId)
    {
        $teacher = Teacher::where('user_id', Auth::id())->first();

        if (!$teacher) {
            return back()->with('error', 'Unauthorized access.');
        }

        // Ensure the teacher is assigned to this subject
        $subject = Subject::findOrFail($subjectId);

        if ($subject->teacher_id !== $teacher->id) {
            return back()->with('error', 'You are not assigned to this subject.');
        }

        // Apply filters based on the request
        $attendances = Attendance::with(['subject', 'student', 'class'])
            ->where('subject_id', $subjectId);

        if ($request->has('date') && $request->input('date') != '') {
            $attendances->whereDate('date', $request->input('date'));
        }

        if ($request->has('group') && $request->input('group') != '') {
            $attendances->whereJsonContains('group', $request->input('group'));
        }

        if ($request->has('gender') && $request->input('gender') != '') {
            $attendances->whereHas('student', function ($query) use ($request) {
                $query->where('gender', $request->input('gender'));
            });
        }

        if ($request->has('season') && $request->input('season') != '') {
            $attendances->whereHas('student', function ($query) use ($request) {
                $query->where('season', $request->input('season'));
            });
        }

        if ($request->has('status') && $request->input('status') != '') {
            $attendances->where('status', $request->input('status'));
        }

        $attendances = $attendances->orderBy('date', 'Asc')->get();


        return view('print.teacher.subject_attendance_print', compact('attendances', 'subject'))->render();
    }


    public function index(Request $request, $subjectId)
    {
        $teacherId = Auth::id();


        $subject = Subject::where('id', $subjectId)
            ->whereHas('teacher', fn($q) => $q->where('user_id', $teacherId))
            ->firstOrFail();


        $today = Carbon::today();

        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();   // 1-Aug-this year
            $endDate = Carbon::create($today->year + 1, 7, 30)->endOfDay(); // 30-Jul-next year
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay(); // 1-Aug-last year
            $endDate = Carbon::create($today->year, 7, 30)->endOfDay();       // 30-Jul-this year
        }
        $attendancesQuery = Attendance::with([
            'student:id,name,gender',
            'class:id,class_name',
            'subject:id,name'
        ])
            ->where('subject_id', $subjectId)
            ->whereBetween('date', [$startDate, $endDate]);
        if ($request->filled('student')) {
            $attendancesQuery->whereHas('student', function ($query) use ($request) {
                $query->where('name', 'LIKE', '%' . $request->student . '%');
            });
        }

        if ($request->filled('date')) {
            $attendancesQuery->whereDate('date', $request->date);
        }

        if ($request->filled('group')) {
            $attendancesQuery->whereJsonContains('group', $request->group);
        }
        if ($request->filled('season')) {
            $attendancesQuery->where('season', $request->season);
        } else {
            $attendancesQuery->where('season', Setting::first()->season);
        }

        if ($request->filled('gender')) {
            $attendancesQuery->whereHas('student', fn($q) => $q->where('gender', $request->gender));
        }


        $attendances = $attendancesQuery
            ->orderBy('created_at', 'desc')
            ->orderBy('date', 'desc')
            ->paginate(15)
            ->withQueryString();

        $filters = $request->only(['date', 'group', 'gender', 'status', 'student', 'season']);

        return Inertia::render('Attendance/Teacher/Index', [
            'subject' => $subject,
            'attendances' => $attendances,
            'filters' => $filters,
            'pagination' => $attendances->links()->toHtml(),
            'season' => Setting::first()->season,
        ]);
    }



    public function create(Request $request, $subjectId)
    {
        Carbon::setLocale('ar');
        date_default_timezone_set('Asia/Baghdad');

        $date = Carbon::now()->format('Y-m-d');

        $teacherId = Auth::id();
        $teacher = Teacher::where('user_id', $teacherId)->firstOrFail();

        $subject = Subject::where('id', $subjectId)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $selectedGroups = $request->input('groups', []);

        $classId = $subject->grade_id ?? optional($subject->grades->first())->id;

        if (!$classId) {
            return back()->with('error', 'هیچ پۆلێک بەم بابەتە نەوەستراوە.');
        }

        $studentsQuery = Student::where('class_id', $classId);

        if (!empty($selectedGroups)) {
            $studentsQuery->where(function ($q) use ($selectedGroups) {
                foreach ($selectedGroups as $group) {
                    $q->orWhereJsonContains('group', $group);
                }
            });
        }

        $students = $studentsQuery
            ->orderBy('sort_name', 'asc')
            ->get();

        return Inertia::render('Attendance/Teacher/Create', compact('subject', 'students', 'classId', 'selectedGroups', 'date'));
    }



    public function store(Request $request, $subjectId)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:grades,id',
            'teacher_id' => 'required|exists:teachers,id',
            'subject_id' => 'required|exists:subjects,id',
            'date' => 'required|date',
            'groups' => 'required|array|min:1',
            'lesson_numbers' => 'required|array|max:2',
            'attendance' => 'required|array',
            'title' => 'nullable|string|max:255',
        ], [
            'class_id.required' => 'بەشەکە پێویستە.',
            'class_id.exists' => 'بەشەکە هەڵەیە.',
            'teacher_id.required' => 'ناسنامەی مامۆستا پێویستە.',
            'teacher_id.exists' => 'مامۆستا نەدۆزرایەوە.',
            'subject_id.required' => 'بابەتەکە پێویستە.',
            'subject_id.exists' => 'بابەتەکە هەڵەیە.',
            'date.required' => 'بەروار پێویستە.',
            'date.date' => 'بەروارەکە نادروستە.',
            'groups.required' => 'گرووپەکان پێویستە.',
            'groups.array' => 'گرووپەکان دەبێت لیستی بێت.',
            'groups.min' => 'پێویستە بەلایەنی کەم گرووپێک دیاری بکرێت.',
            'lesson_numbers.required' => 'ژمارەی وانەکان پێویستە.',
            'lesson_numbers.array' => 'ژمارەی وانەکان دەبێت لیستی بێت.',
            'lesson_numbers.max' => 'نابێت زیاتر لە دوو وانە بکرێتەوە.',
            'attendance.required' => 'تۆمارکردنی خوێندکار پێویستە.',
            'attendance.array' => 'تۆمارکردنی خوێندکار دەبێت لیستی بێت.',
        ]);

        $setting = Setting::first();

        if (!$setting) {
            return back()->with('warning', 'ڕێکخستنەکان دیاری نەکراوە.');
        }

        $error = $this->checkAttendanceAllowed($setting);
        if ($error)
            return $error;

        $teacherId = Auth::user()->teacher->id ?? null;
        if (!$teacherId) {
            return back()->with('error', 'مامۆستا نەدۆزرایەوە.');
        }

        $subject = Subject::where([
            ['id', $subjectId],
            ['teacher_id', $teacherId]
        ])->firstOrFail();
        $subjectId = $subject->id;

        $date = Carbon::parse($validated['date']);
        $today = Carbon::today();

        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 30)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 30)->endOfDay();
        }

        if (!$date->between($startDate, $endDate)) {
            return redirect()->back()->with(
                'warning',
                'بەروار دەبێت لە نێوان ' . $startDate->format('Y-m-d') . ' و ' . $endDate->format('Y-m-d') . ' بێت.'
            );
        }

        $groupJson = json_encode($validated['groups']);
        $lessonDuration = count($validated['lesson_numbers']) > 1
            ? (string) $setting->double_lesson_duration
            : (string) $setting->single_lesson_duration;
        $lessonNumbersJson = json_encode($validated['lesson_numbers']);

        if (!empty($validated['title'])) {
            Plan::create([
                'teacher_id' => $teacherId,
                'subject_id' => $subjectId,
                'department_id' => Session::get('selected_department_id'),
                'class_id' => $validated['class_id'] ?? null,
                'groups' => $validated['groups'] ?? [],
                'title' => $validated['title'],
                'date' => $date,
                'lesson_numbers' => $validated['lesson_numbers'] ?? [],
                'lesson_duration' => $lessonDuration,
            ]);
        }

        $absentStudentIds = array_keys(array_filter($request->attendance, fn($status) => $status === 'absent'));

        if (empty($absentStudentIds)) {
            return redirect()->back()->with('warning', 'هیچ خوێندکارێکی نەهاتوو ‌هەڵنەبژێردراوە.');
        }

        // Get all permissions for the absent students on this date
        $permissions = Permission::whereIn('student_id', $absentStudentIds)
            ->where(function ($query) use ($date, $subjectId) {
                $query->where(function ($q) use ($date, $subjectId) {
                    // Permission with matching subject_id
                    $q->where('subject_id', $subjectId)
                        ->where(function ($dateQuery) use ($date) {
                        $dateQuery->where(function ($single) use ($date) {
                            $single->whereDate('start_date', '=', $date)
                                ->whereNull('end_date');
                        })
                            ->orWhere(function ($range) use ($date) {
                                $range->whereDate('start_date', '<=', $date)
                                    ->whereDate('end_date', '>=', $date);
                            });
                    });
                })
                    ->orWhere(function ($q) use ($date) {
                        // Permission with null subject_id (applies to all subjects)
                        $q->whereNull('subject_id')
                            ->where(function ($dateQuery) use ($date) {
                            $dateQuery->where(function ($single) use ($date) {
                                $single->whereDate('start_date', '=', $date)
                                    ->whereNull('end_date');
                            })
                                ->orWhere(function ($range) use ($date) {
                                    $range->whereDate('start_date', '<=', $date)
                                        ->whereDate('end_date', '>=', $date);
                                });
                        });
                    });
            })
            ->get();

        // Check which students have permission for the CURRENT lessons
        $studentsWithPermissionForTheseLessons = [];

        foreach ($absentStudentIds as $studentId) {
            $studentPermissions = $permissions->where('student_id', $studentId);

            foreach ($studentPermissions as $permission) {
                $permissionLessons = $permission->lesson_numbers;

                // Decode if string
                if (is_string($permissionLessons)) {
                    $permissionLessons = json_decode($permissionLessons, true);
                }

                // Handle the case where lesson_numbers is stored as a single value instead of array
                // Convert single value to array for consistent comparison
                if (!is_array($permissionLessons) && !is_null($permissionLessons)) {
                    $permissionLessons = [$permissionLessons];
                }

                $currentLessons = $validated['lesson_numbers'];

                // Ensure current lessons are integers for comparison
                $currentLessons = array_map('intval', $currentLessons);

                // If permission has NULL or empty lesson_numbers = permission for ENTIRE DAY
                if (empty($permissionLessons) || is_null($permissionLessons)) {
                    $studentsWithPermissionForTheseLessons[] = $studentId;
                    break; // This student has permission for all lessons
                }

                // If permission has specific lesson numbers, check if they match current lessons
                if (is_array($permissionLessons)) {
                    // Ensure permission lessons are also integers
                    $permissionLessons = array_map('intval', $permissionLessons);

                    $overlap = array_intersect($permissionLessons, $currentLessons);

                    // If ALL current lessons are covered by permission
                    if (count($overlap) === count($currentLessons)) {
                        $studentsWithPermissionForTheseLessons[] = $studentId;
                        break;
                    }
                }
            }
        }

        $studentsWithPermissionForTheseLessons = array_unique($studentsWithPermissionForTheseLessons);

        // Check for already recorded absences
        $alreadyAbsent = Attendance::whereIn('student_id', $absentStudentIds)
            ->where([
                ['subject_id', $subjectId],
                ['date', $date],
                ['status', 'absent']
            ])
            ->get()
            ->filter(function ($attendance) use ($validated) {
                // Check if group matches
                $attendanceGroups = json_decode($attendance->group, true) ?? [];
                $currentGroups = $validated['groups'];

                $groupIntersection = array_intersect($attendanceGroups, $currentGroups);
                if (empty($groupIntersection)) {
                    return false;
                }

                // Check if the lesson numbers overlap
                $existingLessons = $attendance->lesson_numbers;

                if (is_string($existingLessons)) {
                    $existingLessons = json_decode($existingLessons, true) ?? [];
                }

                if (!is_array($existingLessons)) {
                    $existingLessons = [];
                }

                $currentLessons = $validated['lesson_numbers'];

                // Ensure both are integers
                $existingLessons = array_map('intval', $existingLessons);
                $currentLessons = array_map('intval', $currentLessons);

                $lessonIntersection = array_intersect($existingLessons, $currentLessons);
                return !empty($lessonIntersection);
            })
            ->pluck('student_id')
            ->unique()
            ->toArray();

        // Prepare absences to insert
        $absencesToInsert = collect($absentStudentIds)
            ->reject(fn($id) => in_array($id, $studentsWithPermissionForTheseLessons) || in_array($id, $alreadyAbsent))
            ->map(fn($studentId) => [
                'student_id' => $studentId,
                'teacher_id' => $teacherId,
                'class_id' => $validated['class_id'],
                'department_id' => \Illuminate\Support\Facades\Session::get('selected_department_id'),
                'subject_id' => $subjectId,
                'group' => $groupJson,
                'date' => $date,
                'status' => 'absent',
                'lesson_duration' => $lessonDuration,
                'lesson_numbers' => $lessonNumbersJson,
                'created_at' => now(),
                'updated_at' => now(),
                'season' => Setting::first()->season,
            ])->toArray();

        if (!empty($absencesToInsert)) {
            Attendance::insert($absencesToInsert);
        }

        $studentsWithPermission = Student::whereIn('id', $studentsWithPermissionForTheseLessons)->pluck('name')->implode(', ');
        $alreadyAbsentStudents = Student::whereIn('id', $alreadyAbsent)->pluck('name')->implode(', ');

        if (!empty($studentsWithPermission)) {
            return redirect()->route('teacher.subject.attendance', $subjectId)
                ->with('warning', "ئەم خوێندکارانە مۆڵەتیان هەیە بۆ ئەم وانانە و نابنە نەهاتوو ( $studentsWithPermission )");
        }

        if (!empty($alreadyAbsentStudents)) {
            return redirect()->route('teacher.subject.attendance', $subjectId)
                ->with('warning', "ئەم خوێندکارانە پێشتر بە نەهاتوو دانراون لەم وانەیەدا ( $alreadyAbsentStudents )");
        }

        return redirect()->route('teacher.subject.attendance', $subjectId)
            ->with('success', '.تەنها خوێندکارە نەهاتوەکان تۆمارکراون');
    }

    public function createJoint(Request $request)
    {
        Carbon::setLocale('ar');
        date_default_timezone_set('Asia/Baghdad');

        $date = Carbon::now()->format('Y-m-d');

        $teacherId = Auth::id();
        $teacher = Teacher::where('user_id', $teacherId)->firstOrFail();

        $subjectIds = $request->input('subjects', []);
        
        if (empty($subjectIds)) {
            return back()->with('error', 'هیچ بابەتێک دیاری نەکراوە.');
        }

        $subjects = Subject::whereIn('id', $subjectIds)
            ->where('teacher_id', $teacher->id)
            ->get();

        $selectedGroups = $request->input('groups', []);

        $classIds = $subjects->map(function($subject) {
            return $subject->grade_id ?? optional($subject->grades->first())->id;
        })->filter();

        $studentsQuery = Student::with('class')
            ->whereIn('class_id', $classIds)
            ->orderBy('class_id', 'asc')
            ->orderBy('group', 'asc')
            ->orderBy('sort_name', 'asc');

        if (!empty($selectedGroups)) {
            $studentsQuery->where(function ($q) use ($selectedGroups) {
                foreach ($selectedGroups as $group) {
                    $q->orWhereJsonContains('group', $group);
                }
            });
        }

        $students = $studentsQuery
            ->get()
            ->map(function($student) use ($subjects) {
                $subject = $subjects->firstWhere('grade_id', $student->class_id);
                $student->subject_id = $subject ? $subject->id : null;
                $student->department_name = $student->class->class_name ?? 'نەزانراو';
                return $student;
            });

        // Build structured group options per class: { key: "1_A", class_id: 1, class_name: "یەکەم", group: "A", label: "A یەکەم" }
        $classGroups = [];
        foreach ($subjects as $subject) {
            $classId = $subject->grade_id ?? optional($subject->grades->first())->id;
            $className = optional($subject->grades->first())->class_name ?? 'دیارینەکراو';

            if (!$classId) continue;

            $subjectStudents = $students->where('class_id', $classId);
            $groupsForClass = $subjectStudents->pluck('group')->filter()->unique()->sort()->values();

            foreach ($groupsForClass as $grp) {
                $key = $classId . '_' . $grp;
                if (!isset($classGroups[$key])) {
                    $classGroups[$key] = [
                        'key' => $key,
                        'class_id' => $classId,
                        'class_name' => $className,
                        'group' => $grp,
                        'label' => $grp . ' ' . $className,
                    ];
                }
            }
        }
        $classGroups = array_values($classGroups);

        return Inertia::render('Attendance/Teacher/CreateJoint', compact('subjects', 'students', 'selectedGroups', 'classGroups', 'date'));
    }

    public function storeJoint(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'groups' => 'required|array|min:1',
            'lesson_numbers' => 'required|array|max:2',
            'attendance' => 'required|array',
            'title' => 'nullable|string|max:255',
            'subjects' => 'required|array|min:1',
            'title' => 'nullable|string|max:255',
        ]);

        $setting = Setting::first();
        if (!$setting) return back()->with('warning', 'ڕێکخستنەکان دیاری نەکراوە.');

        $error = $this->checkAttendanceAllowed($setting);
        if ($error) return $error;

        $teacherId = Auth::user()->teacher->id ?? null;
        if (!$teacherId) return back()->with('error', 'مامۆستا نەدۆزرایەوە.');

        $date = Carbon::parse($validated['date']);
        $today = Carbon::today();

        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 30)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 30)->endOfDay();
        }

        if (!$date->between($startDate, $endDate)) {
            return redirect()->back()->with(
                'warning',
                'بەروار دەبێت لە نێوان ' . $startDate->format('Y-m-d') . ' و ' . $endDate->format('Y-m-d') . ' بێت.'
            );
        }
        
        $groupJson = json_encode($validated['groups']);
        $lessonDuration = count($validated['lesson_numbers']) > 1
            ? (string) $setting->double_lesson_duration
            : (string) $setting->single_lesson_duration;
        $lessonNumbersJson = json_encode($validated['lesson_numbers']);

        if (!empty($validated['title'])) {
            $jointSubjects = Subject::with('grades')->whereIn('id', $validated['subjects'])->get();
            foreach ($jointSubjects as $js) {
                Plan::create([
                    'teacher_id' => $teacherId,
                    'subject_id' => $js->id,
                    'department_id' => Session::get('selected_department_id'),
                    'class_id' => $js->grades->first()->id ?? null,
                    'groups' => $validated['groups'] ?? [],
                    'title' => $validated['title'],
                    'date' => $date,
                    'lesson_numbers' => $validated['lesson_numbers'] ?? [],
                    'lesson_duration' => $lessonDuration,
                ]);
            }
        }

        $absentStudentIds = array_keys(array_filter($request->attendance, fn($status) => $status === 'absent'));

        if (empty($absentStudentIds)) {
            return redirect()->route('home')->with('success', 'هیچ خوێندکارێکی نەهاتوو نەبوو، هەمووان ئامادەن.');
        }

        $absencesToInsert = [];
        $studentsWithPermissionForTheseLessons = [];
        $alreadyAbsent = [];
        
        foreach ($absentStudentIds as $studentId) {
            $student = Student::find($studentId);
            if (!$student) continue;

            $subject = Subject::whereIn('id', $validated['subjects'])
                ->whereHas('grades', function($q) use ($student) {
                    $q->where('grades.id', $student->class_id);
                })
                ->where('teacher_id', $teacherId)
                ->first();
                
            if (!$subject) continue;

            // Basic permissions check
            $permissions = Permission::where('student_id', $studentId)
                ->where(function ($q) use ($subject) {
                    $q->where('subject_id', $subject->id)
                      ->orWhereNull('subject_id');
                })
                ->whereDate('start_date', '<=', $date)
                ->where(function($q) use ($date) {
                    $q->whereDate('end_date', '>=', $date)
                      ->orWhereNull('end_date');
                })
                ->get();
            
            $hasPermission = false;
            foreach ($permissions as $permission) {
                $pLessons = is_string($permission->lesson_numbers) ? json_decode($permission->lesson_numbers, true) : $permission->lesson_numbers;
                if (!is_array($pLessons) && !is_null($pLessons)) $pLessons = [$pLessons];
                
                if (empty($pLessons)) {
                    $hasPermission = true; break;
                }
                
                if (is_array($pLessons)) {
                    $pLessons = array_map('intval', $pLessons);
                    $cLessons = array_map('intval', $validated['lesson_numbers']);
                    $overlap = array_intersect($pLessons, $cLessons);
                    if (count($overlap) === count($cLessons)) {
                        $hasPermission = true; break;
                    }
                }
            }

            if ($hasPermission) {
                $studentsWithPermissionForTheseLessons[] = $studentId;
                continue;
            }
            
            // Check if already absent
            $existingAttendance = Attendance::where('student_id', $studentId)
                ->where('subject_id', $subject->id)
                ->where('date', $date)
                ->where('status', 'absent')
                ->get()
                ->filter(function ($att) use ($validated) {
                    $attGroups = json_decode($att->group, true) ?? [];
                    if (empty(array_intersect($attGroups, $validated['groups']))) return false;

                    $extLessons = is_string($att->lesson_numbers) ? json_decode($att->lesson_numbers, true) : $att->lesson_numbers;
                    if (!is_array($extLessons)) $extLessons = [];

                    $extLessons = array_map('intval', $extLessons);
                    $cLessons = array_map('intval', $validated['lesson_numbers']);
                    return !empty(array_intersect($extLessons, $cLessons));
                });
                
            if ($existingAttendance->isNotEmpty()) {
                $alreadyAbsent[] = $studentId;
                continue;
            }

            $absencesToInsert[] = [
                'student_id' => $studentId,
                'teacher_id' => $teacherId,
                'class_id' => $student->class_id,
                'department_id' => Session::get('selected_department_id'),
                'subject_id' => $subject->id,
                'group' => $groupJson,
                'date' => $date,
                'status' => 'absent',
                'lesson_duration' => $lessonDuration,
                'lesson_numbers' => $lessonNumbersJson,
                'created_at' => now(),
                'updated_at' => now(),
                'season' => $setting->season,
            ];
        }

        if (!empty($absencesToInsert)) {
            Attendance::insert($absencesToInsert);
        }
        
        $studentsWithPermission = Student::whereIn('id', $studentsWithPermissionForTheseLessons)->pluck('name')->implode(', ');
        $alreadyAbsentStudents = Student::whereIn('id', $alreadyAbsent)->pluck('name')->implode(', ');

        if (!empty($studentsWithPermission) && !empty($alreadyAbsentStudents)) {
            return redirect()->route('home')
                ->with('warning', "مۆڵەتدارەکان ( $studentsWithPermission ) - پێشتر نەهاتوو ( $alreadyAbsentStudents )");
        }

        if (!empty($studentsWithPermission)) {
            return redirect()->route('home')
                ->with('warning', "ئەم خوێندکارانە مۆڵەتیان هەیە بۆ ئەم وانانە و نابنە نەهاتوو ( $studentsWithPermission )");
        }

        if (!empty($alreadyAbsentStudents)) {
            return redirect()->route('home')
                ->with('warning', "ئەم خوێندکارانە پێشتر بە نەهاتوو دانراون لەم وانەیەدا ( $alreadyAbsentStudents )");
        }

        return redirect()->route('home')->with('success', 'ئامادەبوونەکان بەسەرکەوتووی تۆمارکران.');
    }

    private function checkAttendanceAllowed($setting)
    {
        Carbon::setLocale('ar');
        date_default_timezone_set('Asia/Baghdad');
        $now = Carbon::now();
        $currentHour = $now->format('H:i'); // Time in HH:MM format
        $currentDay = $now->dayOfWeek; // 0 = Sunday, 6 = Saturday

        // Convert allowed days to readable format
        $dayNames = ['یەکشەممە', 'دووشەممە', 'سێشەممە', 'چوارشەممە', 'پێنجشەممە', 'هەینی', 'شەممە'];
        $allowedDayNames = array_map(fn($day) => $dayNames[$day], $setting->allowed_days ?? []);
        $allowedDaysText = implode('، ', $allowedDayNames);

        // Check if the current day is allowed
        if (!in_array($currentDay, $setting->allowed_days ?? [])) {
            return back()->with('warning', "⚠️ تۆمارکردن ڕێگەپێدراوە لە ڕۆژەکان: $allowedDaysText.");
        }

        $startHourFormatted = Carbon::createFromFormat('H:i:s', $setting->start_hour)->format('h');
        $endHourFormatted = Carbon::createFromFormat('H:i:s', $setting->end_hour)->format('h');

        if ($currentHour < $setting->start_hour || $currentHour > $setting->end_hour) {
            return back()->with('warning', " تۆمارکردن تەنها لە نێوان کاژمێر  $startHourFormatted بۆ $endHourFormatted دەکرێت.");
        }

        return null; // No errors
    }


    public function edit($id)
    {
        $teacherId = Auth::user()->teacher->id ?? null;
        if (!$teacherId) {
            return back()->with('error', 'تۆ ڕێگەت پێنادرێت ئەم تۆمارەی ئامادەبوونە دەستکاری بکەیت.');
        }

        $attendance = Attendance::with('teacher.user', 'student.user', 'subject', 'class')->where([
            ['id', $id],
            ['teacher_id', $teacherId]
        ])->firstOrFail();

        return Inertia::render('Attendance/Teacher/Edit', compact('attendance'));
    }


    public function update(Request $request, $id)
    {
        $request->validate([
            'date' => 'required|date',
            'status' => 'required|string|in:present,absent',
            'groups' => 'required|array|min:1',
            'lesson_numbers' => 'required|array|max:2',
        ], [
            'date.required' => 'تکایە بەروار دیاری بکە.',
            'date.date' => 'بەروارەکە نادروستە، تکایە بەروارێکی دروست بنووسە.',
            'status.required' => 'تکایە باری خوێندکار دیاری بکە (ئامادە/نەهاتوو).',
            'status.in' => 'تەنها "ئامادە" یان "نەهاتوو" ڕێگەپێدراوە.',
            'groups.required' => 'گرووپەکان پێویستە.',
            'groups.array' => 'گرووپەکان دەبێت لیستی بێت.',
            'groups.min' => 'پێویستە بەلایەنی کەم گرووپێک دیاری بکرێت.',
            'lesson_numbers.required' => 'ژمارەی وانەکان پێویستە.',
            'lesson_numbers.array' => 'ژمارەی وانەکان دەبێت لیستی بێت.',
            'lesson_numbers.max' => 'نابێت زیاتر لە دوو وانە بکرێتەوە.',
        ]);

        $teacherId = Auth::user()->teacher->id ?? null;
        if (!$teacherId) {
            return redirect()->back()->with('error', 'تۆ ڕێگەت پێنادرێت ئەم تۆمارەی ئامادەبوونە دەستکاری بکەیت.');
        }

        $date = Carbon::parse($request['date']);
        $today = Carbon::today();

        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 30)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 30)->endOfDay();
        }

        if (!$date->between($startDate, $endDate)) {
            return redirect()->back()->with(
                'warning',
                'بەروار دەبێت لە نێوان ' . $startDate->format('Y-m-d') . ' و ' . $endDate->format('Y-m-d') . ' بێت.'
            );
        }

        $attendance = Attendance::where('id', $id)
            ->where('teacher_id', $teacherId)
            ->firstOrFail();

        $now = Carbon::now();
        $createdAt = Carbon::parse($attendance->created_at);
        $oneDayLater = $createdAt->addDay();
        if ($now->greaterThanOrEqualTo($oneDayLater)) {
            return redirect()->back()->with('warning', 'ئەم تۆمارە دەستکاری ناکرێت زیاتر لە یەک ڕۆژە بەسەردا تێپەڕیوە.');
        }

        // Check if status is present OR student has permission for these specific lessons
        if ($request->status === 'present' || $this->studentHasPermissionForLessons($attendance->student_id, $attendance->subject_id, $request->date, $request->lesson_numbers)) {
            $attendance->delete();
            return redirect()->route('teacher.subject.attendance', $attendance->subject_id)
                ->with('success', 'خوێندکارەکە مۆڵەتی هەبوو، تۆمارەکە سڕایەوە.');
        }

        $setting = Setting::first();
        $lessonDuration = count($request->lesson_numbers) > 1
            ? (string) $setting->double_lesson_duration
            : (string) $setting->single_lesson_duration;

        $attendance->update([
            'date' => $date,
            'status' => 'absent',
            'group' => $request->groups ? json_encode($request->groups, JSON_UNESCAPED_UNICODE) : null,
            'lesson_numbers' => $request->lesson_numbers ? json_encode($request->lesson_numbers, JSON_UNESCAPED_UNICODE) : null,
            'lesson_duration' => $lessonDuration,
        ]);

        return redirect()->route('teacher.subject.attendance', $attendance->subject_id)
            ->with('success', 'ئامادەبوونەکە بە سەرکەوتووی نوێکرایەوە.');
    }

    private function studentHasPermissionForLessons($studentId, $subjectId, $date, $currentLessons)
    {
        // Get all permissions for this student on this date
        $permissions = Permission::where('student_id', $studentId)
            ->where(function ($query) use ($date, $subjectId) {
                $query->where(function ($q) use ($date, $subjectId) {
                    // Permission with matching subject_id
                    $q->where('subject_id', $subjectId)
                        ->where(function ($dateQuery) use ($date) {
                        $dateQuery->where(function ($single) use ($date) {
                            $single->whereDate('start_date', '=', $date)
                                ->whereNull('end_date');
                        })
                            ->orWhere(function ($range) use ($date) {
                                $range->whereDate('start_date', '<=', $date)
                                    ->whereDate('end_date', '>=', $date);
                            });
                    });
                })
                    ->orWhere(function ($q) use ($date) {
                        // Permission with null subject_id (applies to all subjects)
                        $q->whereNull('subject_id')
                            ->where(function ($dateQuery) use ($date) {
                            $dateQuery->where(function ($single) use ($date) {
                                $single->whereDate('start_date', '=', $date)
                                    ->whereNull('end_date');
                            })
                                ->orWhere(function ($range) use ($date) {
                                    $range->whereDate('start_date', '<=', $date)
                                        ->whereDate('end_date', '>=', $date);
                                });
                        });
                    });
            })
            ->get();

        // Check if any permission covers the current lessons
        foreach ($permissions as $permission) {
            $permissionLessons = $permission->lesson_numbers;

            // Decode if string
            if (is_string($permissionLessons)) {
                $permissionLessons = json_decode($permissionLessons, true);
            }

            // Handle single value (convert to array)
            if (!is_array($permissionLessons) && !is_null($permissionLessons)) {
                $permissionLessons = [$permissionLessons];
            }

            // Ensure current lessons are integers
            $currentLessons = array_map('intval', $currentLessons);

            // If permission has NULL or empty lesson_numbers = permission for ENTIRE DAY
            if (empty($permissionLessons) || is_null($permissionLessons)) {
                return true; // Permission covers all lessons
            }

            // If permission has specific lesson numbers
            if (is_array($permissionLessons)) {
                // Ensure permission lessons are also integers
                $permissionLessons = array_map('intval', $permissionLessons);

                $overlap = array_intersect($permissionLessons, $currentLessons);

                // If ALL current lessons are covered by this permission
                if (count($overlap) === count($currentLessons)) {
                    return true;
                }
            }
        }

        return false; // No permission covers these lessons
    }




    public function destroy($id)
    {

        $now = Carbon::now();
        $attendance = Attendance::where('id', $id)
            ->whereHas('teacher', fn($q) => $q->where('user_id', Auth::id()))
            ->firstOrFail();
        if ($now->diffInHours($attendance->created_at) >= 24) {
            return back()->with('warning', 'ناتوانیت ئەم تۆمارە بسڕیتەوە، زیاتر لە یەک ڕۆژ بەسەردا تێپەڕیووە.');
        }
        $attendance->delete();
        return back()->with('success', 'نەهاتووەکە بە سەرکەوتوویی سڕایەوە!');
    }



   public function studentReport(Request $request)
    {
        // Only query existing data from student_reports table (scoped via Student's DepartmentScope)
        $reportsQuery = StudentReport::withoutGlobalScope(DepartmentScope::class)
            ->with('student', 'class')
            ->whereHas('student');

        if (!$request->has('education_year')) {
            $currentYear = (int) date('Y');
            $currentMonth = (int) date('m');
            $startYear = $currentMonth >= 8 ? $currentYear : $currentYear - 1;
            $request->merge([
                'education_year' => $startYear . '-' . ($startYear + 1)
            ]);
        }

        // Apply filters
        if ($request->filled('student_name')) {
            $reportsQuery->whereHas('student', fn($q) => $q->where('name', 'like', '%' . $request->student_name . '%'));
        }
        
        if ($request->filled('class_id') && $request->class_id == 10) {
            return redirect()->route('admin.student.report');
        }
        
        if ($request->filled('class_id')) {
            $reportsQuery->where('class_id', $request->class_id);
        }

        if ($request->filled('subject_id')) {
            $subject = Subject::find($request->subject_id);
            if ($subject && $subject->grades->isNotEmpty()) {
                $reportsQuery->where('class_id', $subject->grades->first()->id)
                    ->where('subjects', 'like', '%' . $subject->name . '%');
            }
        }

        if ($request->filled('warning')) {
            $level = intval($request->warning);
            if ($level === 1)
                $reportsQuery->where('warning_level', 1);
            if ($level === 2)
                $reportsQuery->where('warning_level', 2);
            if ($level === 3)
                $reportsQuery->where('warning_level', '>=', 3);
        }

        if ($request->filled('min_absent_days')) {
            $reportsQuery->where('absent_days', '>=', $request->min_absent_days);
        }
        
        if ($request->filled('education_year')) {
            $year = $request->education_year;
            [$startYear, $endYear] = explode('-', $year);
            $startDate = Carbon::createFromDate($startYear, 8, 1)->startOfDay();
            $endDate = Carbon::createFromDate($endYear, 7, 31)->endOfDay();
            $reportsQuery->whereBetween('created_at', [$startDate, $endDate]);
        }

        $reports = $reportsQuery->orderBy('absent_days', 'desc')
        ->orderBy('absent_count', 'desc')
        ->orderBy('absent_hours', 'desc')
        ->paginate(50)->appends($request->query());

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

        return Inertia::render('Student/Student_report', [
            'students' => $reports,
            'filters' => $request->all(),
            'education_years' => $educationYears,
            'pagination' => $reports->links()->toHtml(),
            'classes' => Grade::forDepartment()->get(),
            'subjects' => Subject::with('grades')->forDepartment()->get()
        ]);
    }

    public function updateStudentReports(Request $request)
    {
        $students = Student::with(['attendances.subject', 'class'])->forDepartment()->get();
        $totalStudents = $students->count();
        
        if ($totalStudents === 0) {
            return back()->with('error', 'هیچ خوێندکارێک نەدۆزرایەوە');
        }

        $processed = 0;

        foreach ($students as $student) {
            $attendances = Attendance::withoutGlobalScope(DepartmentScope::class)
                ->with('subject')
                ->where('class_id', $student->class_id)
                ->where('student_id', $student->id)
                ->get();

            $subjects = $attendances->pluck('subject.name')->filter()->unique()->implode(', ');
            $totalAbsentHours = $attendances->where('status', 'absent')->sum('lesson_duration') / 60;
            $absentCount = $attendances->where('status', 'absent')->count();
            $absentHours = sprintf('%d:%02d', intval($totalAbsentHours), round(($totalAbsentHours - intval($totalAbsentHours)) * 60));
            $absentDays = $totalAbsentHours > 0 ? intval($totalAbsentHours / 3.5) : 0;

            $warningLevel = match (true) {
                $absentDays === 0 => 0,
                $absentDays <= 10 => 1,
                $absentDays <= 20 => 2,
                default => 3
            };

            StudentReport::withoutGlobalScope(DepartmentScope::class)->updateOrCreate(
                ['student_id' => $student->id, 'class_id' => $student->class_id],
                [
                    'department_id' => $student->department_id ?? 1,
                    'subjects' => $subjects,
                    'absent_count' => $absentCount,
                    'absent_hours' => $absentHours,
                    'absent_days' => $absentDays,
                    'warning_level' => $warningLevel,
                ]
            );

            $processed++;
        }

        return Inertia::location(route('admin.student.report'));
    }

    public function exportStudentReportExcel(Request $request)
    {
        $filters = $request->only([
            'student_name',
            'class_id',
            'subject_id',
            'warning',
            'min_absent_days',
            'date_from',
            'date_to',
            'education_year'
        ]);

        $fileName = 'student_warnings_' . now()->format('Y_m_d_H_i_s') . '.xlsx';

        return Excel::download(new StudentReportsExport($filters), $fileName);
    }
public function exportStudentReport(Request $request)
{
    // Query existing data from student_reports table (scoped via Student's DepartmentScope)
    $reportsQuery = StudentReport::withoutGlobalScope(DepartmentScope::class)
        ->with('student', 'class')
        ->whereHas('student');

    // Apply filters
    if ($request->filled('student_name')) {
        $reportsQuery->whereHas('student', fn($q) => $q->where('name', 'like', '%' . $request->student_name . '%'));
    }
    
    if ($request->filled('class_id') && $request->class_id == 10) {
        return redirect()->route('admin.student.report');
    }
    
    if ($request->filled('class_id')) {
        $reportsQuery->where('class_id', $request->class_id);
    }

    if ($request->filled('subject_id')) {
        $subject = Subject::find($request->subject_id);
        if ($subject && $subject->grades->isNotEmpty()) {
            $reportsQuery->where('class_id', $subject->grades->first()->id)
                ->where('subjects', 'like', '%' . $subject->name . '%');
        }
    }

    if ($request->filled('warning')) {
        $level = intval($request->warning);
        if ($level === 1)
            $reportsQuery->where('warning_level', 1);
        if ($level === 2)
            $reportsQuery->where('warning_level', 2);
        if ($level === 3)
            $reportsQuery->where('warning_level', '>=', 3);
    }

    if ($request->filled('min_absent_days')) {
        $reportsQuery->where('absent_days', '>=', $request->min_absent_days);
    }
    
    if ($request->filled('education_year')) {
        $year = $request->education_year;
        [$startYear, $endYear] = explode('-', $year);
        $startDate = Carbon::createFromDate($startYear, 8, 1)->startOfDay();
        $endDate = Carbon::createFromDate($endYear, 7, 31)->endOfDay();
        $reportsQuery->whereBetween('created_at', [$startDate, $endDate]);
    }

    $students = $reportsQuery->orderBy('absent_days', 'desc')
    ->orderBy('absent_count', 'desc')
     ->orderBy('absent_hours', 'desc')
    ->get();

    if ($request->export === 'pdf') {
        return view('print.student_report_print', compact('students'));
    }

    return back()->with('error', 'کێشەیەک هەیە.');
}



    public function show(Subject $subject)
    {
        // 1️⃣ Determine academic year (Aug 1 → Jul 31)
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 31)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 31)->endOfDay();
        }

        // 2️⃣ Get selected group from request (default 'A')
        $selectedGroup = request()->get('group', 'A');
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
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values();

        // 5️⃣ Filter students in this group (students.group may be "A,B")
        $students = $class->students->filter(function ($student) use ($selectedGroup) {
            $groups = explode(',', $student->group);

            return in_array($selectedGroup, $groups);
        })->map(function ($student) use ($subject, $startDate, $endDate, $selectedGroup, $selectedSeason, $totalAttendanceDates, $attendanceSessionKeys, $attendanceDatesOnly) {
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
                    if (!$pStart)
                        return false;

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
                    'id' => $permission->id,
                    'start_date' => $permission->start_date,
                    'end_date' => $permission->end_date,
                    'reason' => $permission->reason,
                    'subject_name' => $permission->subject ? $permission->subject->name : 'هەموو بابەتەکان',
                    'lesson_numbers' => $lessonDisplay,
                ];
            })->values();

            return [
                'id' => $student->id,
                'name' => $student->name,
                'group' => $student->group,
                'absent_count' => $absentCount,
                'present_count' => $totalAttendanceDates - $absentCount,
                'permission_count' => $permissions->count(),
                'permissions' => $permissions,
            ];
        });

        $students = $students->values();

        return Inertia::render('Report/Attendance_teacher_report', [
            'subject' => $subject,
            'classData' => $class,
            'students' => $students,
            'totalAttendanceDates' => $totalAttendanceDates,
            'selectedGroup' => $selectedGroup,
            'selectedSeason' => $selectedSeason,
        ]);
    }







    public function t_attendanceReport(Subject $subject)
    {
        // 1️⃣ Determine academic year (Aug 1 → Jul 31)
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 31)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 31)->endOfDay();
        }

        // 2️⃣ Get selected group from request (default 'A')
        $selectedGroup = request()->get('group', 'A');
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
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values();

        // 5️⃣ Filter students in this group (students.group may be "A,B")
        $students = $class->students->filter(function ($student) use ($selectedGroup) {
            $groups = explode(',', $student->group);
            return in_array($selectedGroup, $groups);
        })->map(function ($student) use ($subject, $startDate, $endDate, $selectedGroup, $selectedSeason, $totalAttendanceDates, $attendanceSessionKeys, $attendanceDatesOnly) {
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
                    if (!$pStart)
                        return false;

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
                    'id' => $permission->id,
                    'start_date' => $permission->start_date,
                    'end_date' => $permission->end_date,
                    'reason' => $permission->reason,
                    'subject_name' => $permission->subject ? $permission->subject->name : 'هەموو بابەتەکان',
                    'lesson_numbers' => $lessonDisplay,
                ];
            })->values();

            return [
                'id' => $student->id,
                'name' => $student->name,
                'group' => $student->group,
                'absent_count' => $absentCount,
                'present_count' => $totalAttendanceDates - $absentCount,
                'permission_count' => $permissions->count(),
                'permissions' => $permissions,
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
