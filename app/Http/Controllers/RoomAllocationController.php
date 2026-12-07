<?php

namespace App\Http\Controllers;

use App\Exports\RoomAllocationExport;
use App\Models\ExamRoom;
use App\Models\Grade;
use App\Models\Scopes\DepartmentScope;
use App\Models\Student;
use App\Models\StudentRoomAssignment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class RoomAllocationController extends Controller
{
    private function roomsQuery()
    {
        return ExamRoom::withoutGlobalScope(DepartmentScope::class);
    }

    private function normalizeDigitsForSorting(?string $value): string
    {
        return strtr((string) $value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    private function sortRoomsNaturally($rooms)
    {
        return $rooms->sort(function ($a, $b) {
            $comparison = strnatcasecmp(
                $this->normalizeDigitsForSorting($a->name),
                $this->normalizeDigitsForSorting($b->name)
            );

            return $comparison !== 0 ? $comparison : ($a->id <=> $b->id);
        })->values();
    }

    private function assignmentsQuery()
    {
        return StudentRoomAssignment::withoutGlobalScope(DepartmentScope::class);
    }

    private function studentsQuery()
    {
        return Student::withoutGlobalScope(DepartmentScope::class);
    }

    private function gradesWithStudentsQuery()
    {
        return Grade::withoutGlobalScope(DepartmentScope::class)
            ->with('department:id,name')
            ->orderBy('department_id')
            ->orderBy('id')
            ->where('id', '!=', 10)
            ->whereHas('students', function ($query) {
                $query->withoutGlobalScope(DepartmentScope::class);
            });
    }

    private function loadAssignmentsWithStudents()
    {
        return $this->assignmentsQuery()
            ->with([
                'student' => fn ($query) => $query
                    ->withoutGlobalScope(DepartmentScope::class)
                    ->with([
                        'class' => fn ($classQuery) => $classQuery->withoutGlobalScope(DepartmentScope::class),
                    ]),
            ])
            ->orderBy('exam_time')
            ->get()
            ->filter(fn ($assignment) => $assignment->student !== null)
            ->values();
    }

    private function buildRoomsData($rooms, $assignmentsByRoom, bool $detailed = true)
    {
        return $rooms->map(function ($room) use ($assignmentsByRoom, $detailed) {
            $assignments = $assignmentsByRoom->get($room->id, collect());

            if ($assignments->isEmpty()) {
                return null;
            }

            $timeSlots = $assignments->groupBy('exam_time')->map(function ($timeAssignments, $time) use ($room, $detailed) {
                $seatMap = [];

                for ($row = 1; $row <= $room->rows; $row++) {
                    for ($col = 1; $col <= $room->columns; $col++) {
                        $assignment = $timeAssignments->first(
                            fn ($a) => $a->row_number == $row && $a->column_number == $col
                        );

                        $studentData = null;
                        if ($assignment && $assignment->student) {
                            $studentData = [
                                'name' => $assignment->student->name,
                                'class_name' => $assignment->student->class->class_name ?? 'N/A',
                                'class_id' => $assignment->student->class_id,
                                'group' => $assignment->student->group,
                            ];

                            if ($detailed) {
                                $studentData['id'] = $assignment->student->id;
                                $studentData['serial_number'] = $assignment->student->serial_number;
                            }
                        }

                        $seatMap[] = [
                            'row' => $row,
                            'column' => $col,
                            'student' => $studentData,
                        ];
                    }
                }

                return [
                    'time' => $time,
                    'seat_map' => $seatMap,
                    'student_count' => $timeAssignments->count(),
                ];
            })->values();

            $roomData = [
                'id' => $room->id,
                'name' => $room->name,
                'location' => $room->location,
                'rows' => $room->rows,
                'columns' => $room->columns,
                'capacity' => $room->capacity,
                'time_slots' => $timeSlots,
            ];

            if ($detailed) {
                $roomData['total_assigned'] = $assignments->count();
            }

            return $roomData;
        })->filter()->values();
    }

    public function index()
    {
        $rooms = $this->sortRoomsNaturally(
            $this->roomsQuery()
                ->where('is_active', true)
                ->get()
        );

        $grades = $this->gradesWithStudentsQuery()->get();

        return Inertia::render('RoomAllocation/Index', [
            'rooms' => $rooms,
            'grades' => $grades
        ]);
    }


    public function show()
    {
        $rooms = $this->sortRoomsNaturally(
            $this->roomsQuery()->where('is_active', true)->get()
        );
        $allAssignments = $this->loadAssignmentsWithStudents();
        $roomsData = $this->buildRoomsData($rooms, $allAssignments->groupBy('exam_room_id'), true);

        $grades = $this->gradesWithStudentsQuery()
            ->select(['id', 'class_name', 'department_id'])
            ->withCount([
                'students' => fn ($query) => $query->withoutGlobalScope(DepartmentScope::class),
            ])
            ->get();

        $unassignedSummaries = $allAssignments
            ->groupBy('exam_time')
            ->map(function ($timeAssignments, $time) use ($grades) {
                $stages = $grades->map(function ($grade) use ($timeAssignments) {
                    $assignedCount = $timeAssignments
                        ->filter(fn ($assignment) => (int) ($assignment->student?->class_id ?? 0) === (int) $grade->id)
                        ->pluck('student_id')
                        ->unique()
                        ->count();

                    $unassignedCount = max(((int) $grade->students_count) - $assignedCount, 0);

                    return [
                        'class_id' => $grade->id,
                        'class_name' => $grade->class_name,
                        'department_name' => $grade->department?->name,
                        'total_students' => (int) $grade->students_count,
                        'assigned_students' => $assignedCount,
                        'unassigned_students' => $unassignedCount,
                    ];
                })->filter(fn ($stage) => $stage['unassigned_students'] > 0)->values();

                return [
                    'time' => $time,
                    'stages' => $stages,
                ];
            })
            ->filter(fn ($summary) => $summary['stages']->isNotEmpty())
            ->values();
        
        return Inertia::render('RoomAllocation/Show', [
            'rooms' => $roomsData,
            'unassignedSummaries' => $unassignedSummaries,
        ]);
    }

    public function allocate(Request $request)
    {
        Log::info('Allocation Request:', $request->all());

        $validated = $request->validate([
            'allocations' => 'required|array|min:1',
            'allocations.*.class_id' => 'required|integer|exists:grades,id',
            'allocations.*.count' => 'required|integer|min:1',
            'allocations.*.exam_time' => 'required',
            'room_ids' => 'nullable|array',
        ]);

        try {
            $rooms = $this->sortRoomsNaturally(
                $request->room_ids
                    ? $this->roomsQuery()->whereIn('id', $request->room_ids)->where('is_active', true)->get()
                    : $this->roomsQuery()->where('is_active', true)->get()
            );
            
            if ($rooms->isEmpty()) {
                throw new \Exception('No rooms available');
            }

            Log::info('Rooms count:', ['count' => $rooms->count()]);
            
            $examTimes = collect($validated['allocations'])->pluck('exam_time')->unique();
            
            Log::info('Exam times:', $examTimes->toArray());

            DB::transaction(function () use ($examTimes, $validated, $rooms) {
                foreach ($examTimes as $examTime) {
                    $deleted = $this->clearAssignmentsForExamTime(
                        $examTime,
                        $validated['room_ids'] ?? null
                    );
                    
                    Log::info('Deleted assignments:', ['count' => $deleted, 'time' => $examTime]);
                    
                    $timeAllocations = collect($validated['allocations'])
                        ->where('exam_time', $examTime)
                        ->values()
                        ->toArray();
                    
                    Log::info('Time allocations:', $timeAllocations);
                    
                    $this->allocateTimeSlot($rooms, $timeAllocations, $examTime);
                }
            });

            return redirect()->route('room-allocation.show')
                ->with('success', 'خوێندکاران بە سەرکەوتوویی دابەشکران');
                
        } catch (\Exception $e) {
            Log::error('Allocation error:', ['message' => $e->getMessage()]);
            return back()->with('error', $e->getMessage());
        }
    }

    private function allocateTimeSlot($rooms, $allocations, $examTime)
    {
        $classQueues = [];
        
        foreach ($allocations as $allocation) {
            // Exclude students already assigned at this exam time (in other rooms)
            $alreadyAssignedIds = $this->assignmentsQuery()
                ->where('exam_time', $examTime)
                ->pluck('student_id')
                ->toArray();

            $students = $this->studentsQuery()
                ->where('class_id', $allocation['class_id'])
                ->when(!empty($alreadyAssignedIds), function ($query) use ($alreadyAssignedIds) {
                    $query->whereNotIn('id', $alreadyAssignedIds);
                })
                ->inRandomOrder()
                ->limit($allocation['count'])
                ->get();
            
            Log::info('Students fetched:', [
                'class_id' => $allocation['class_id'],
                'requested' => $allocation['count'],
                'found' => $students->count()
            ]);
            
            if ($students->count() === 0) {
                Log::info('No available students for class:', ['class_id' => $allocation['class_id']]);
                continue;
            }
            
            $classQueues[$allocation['class_id']] = [
                'students' => $students,
                'index' => 0,
                'total' => $students->count()
            ];
        }
        
        $totalStudents = array_sum(array_column($classQueues, 'total'));
        $studentsPerRoom = ceil($totalStudents / $rooms->count());
        
        Log::info('Distribution:', [
            'total_students' => $totalStudents,
            'total_rooms' => $rooms->count(),
            'students_per_room' => $studentsPerRoom
        ]);
        
        $roomIndex = 0;
        $currentRoom = $rooms[$roomIndex];
        $col = 1;
        $row = 1;
        $roomCount = 0;
        $lastClass = null;
        $placed = 0;
        
        while ($placed < $totalStudents) {
            $nextClass = $this->getNextClass($classQueues, $lastClass);
            if (!$nextClass) break;
            
            while ($row <= $currentRoom->rows && 
                   $classQueues[$nextClass]['index'] < $classQueues[$nextClass]['total'] &&
                   $roomCount < $studentsPerRoom) {
                
                $student = $classQueues[$nextClass]['students'][$classQueues[$nextClass]['index']];
                
                $this->ensureStudentNotAlreadyAssignedAtExamTime(
                    $student->id,
                    $examTime
                );

                StudentRoomAssignment::create([
                    'student_id' => $student->id,
                    'exam_room_id' => $currentRoom->id,
                    'department_id' => $student->department_id,
                    'row_number' => $row,
                    'column_number' => $col,
                    'seat_label' => chr(64 + $row) . $col,
                    'exam_time' => $examTime
                ]);
                
                $classQueues[$nextClass]['index']++;
                $placed++;
                $roomCount++;
                $row++;
            }
            
            $lastClass = $nextClass;
            $col++;
            $row = 1;
            
            if ($col > $currentRoom->columns || $roomCount >= $studentsPerRoom) {
                Log::info('Moving to next room:', [
                    'placed_in_room' => $roomCount,
                    'room' => $currentRoom->name
                ]);
                
                $roomIndex++;
                if ($roomIndex >= $rooms->count()) {
                    if ($placed < $totalStudents) {
                        throw new \Exception("ژوورەکان بەس نین. {$placed}/{$totalStudents} دانرا");
                    }
                    break;
                }
                
                $currentRoom = $rooms[$roomIndex];
                $col = 1;
                $row = 1;
                $roomCount = 0;
                $lastClass = null;
            }
        }
        
        Log::info('Allocation complete:', ['total_placed' => $placed]);
    }

    private function getNextClass($classQueues, $lastClass)
    {
        foreach ($classQueues as $classId => $queue) {
            if ($classId != $lastClass && $queue['index'] < $queue['total']) {
                return $classId;
            }
        }
        
        foreach ($classQueues as $classId => $queue) {
            if ($queue['index'] < $queue['total']) {
                return $classId;
            }
        }
        
        return null;
    }

    private function clearAssignmentsForExamTime($examTime, $roomIds = null)
    {
        $query = $this->assignmentsQuery()->where('exam_time', $examTime);

        if (!empty($roomIds)) {
            $query->whereIn('exam_room_id', $roomIds);
        }

        return $query->delete();
    }

    private function ensureStudentNotAlreadyAssignedAtExamTime($studentId, $examTime, $ignoreAssignmentId = null)
    {
        $query = $this->assignmentsQuery()
            ->where('student_id', $studentId)
            ->where('exam_time', $examTime);

        if ($ignoreAssignmentId !== null) {
            $query->where('id', '!=', $ignoreAssignmentId);
        }

        $conflict = $query->with([
            'student' => fn ($q) => $q->withoutGlobalScope(DepartmentScope::class),
        ])->first();

        if ($conflict) {
            $studentName = $conflict->student->name ?? 'Student';
            throw new \Exception("{$studentName} is already assigned in another room at this time.");
        }
    }

    private function ensureAssignmentsCanMoveToTime($assignments, $examTime)
    {
        foreach ($assignments as $assignment) {
            $this->ensureStudentNotAlreadyAssignedAtExamTime(
                $assignment->student_id,
                $examTime,
                $assignment->id
            );
        }
    }

    private function ensureSeatIsInsideRoom(ExamRoom $room, int $row, int $column): void
    {
        if ($row < 1 || $row > $room->rows || $column < 1 || $column > $room->columns) {
            throw new \Exception('Selected seat is outside the room layout.');
        }
    }

    public function createRoom(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'rows' => 'required|integer|min:1|max:20',
            'columns' => 'required|integer|min:1|max:20',
            'location' => 'nullable|string|max:255',
        ]);

        ExamRoom::create([
            'name' => $request->name,
            'location' => $request->location,
            'rows' => $request->rows,
            'columns' => $request->columns,
            'capacity' => $request->rows * $request->columns,
            'is_active' => true
        ]);

        return back()->with('success', 'ژوور دروستکرا');
    }

    public function print()
    {
        $rooms = $this->sortRoomsNaturally(
            $this->roomsQuery()->where('is_active', true)->get()
        );
        $assignmentsByRoom = $this->loadAssignmentsWithStudents()->groupBy('exam_room_id');
        $roomsData = $this->buildRoomsData($rooms, $assignmentsByRoom, false);

        return Inertia::render('RoomAllocation/Print', ['rooms' => $roomsData]);
    }

    public function clear()
    {
        StudentRoomAssignment::truncate();
        return back()->with('success', 'هەموویان سڕایەوە');
    }

    public function clearRooms(Request $request)
    {
        $request->validate([
            'room_ids' => 'required|array|min:1',
            'room_ids.*' => 'integer|exists:exam_rooms,id'
        ]);

        try {
            $deleted = $this->assignmentsQuery()->whereIn('exam_room_id', $request->room_ids)->delete();
            
            Log::info('Rooms cleared:', [
                'room_ids' => $request->room_ids,
                'deleted_count' => $deleted
            ]);
            
            return back()->with('success', "{$deleted} خوێندکار سڕایەوە");
        } catch (\Exception $e) {
            Log::error('Clear rooms error:', ['message' => $e->getMessage()]);
            return back()->with('error', $e->getMessage());
        }
    }

    public function availableStudents(Request $request)
    {
        $validated = $request->validate([
            'exam_time' => 'required',
            'query' => 'nullable|string|max:255',
        ]);

        $search = trim((string) ($validated['query'] ?? ''));

        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        $assignedStudentIds = $this->assignmentsQuery()
            ->where('exam_time', $validated['exam_time'])
            ->pluck('student_id');

        $students = $this->studentsQuery()
            ->with([
                'class' => fn ($query) => $query->withoutGlobalScope(DepartmentScope::class)->select('id', 'class_name'),
                'department:id,name',
            ])
            ->whereNotIn('id', $assignedStudentIds)
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'serial_number', 'class_id', 'department_id', 'group']);

        return response()->json(
            $students->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'serial_number' => $student->serial_number,
                'class_id' => $student->class_id,
                'class_name' => $student->class->class_name ?? 'N/A',
                'department_name' => $student->department?->name,
                'group' => $student->group,
            ])->values()
        );
    }

    public function assignCard(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'room_id' => 'required|integer|exists:exam_rooms,id',
            'exam_time' => 'required',
            'row' => 'required|integer|min:1',
            'column' => 'required|integer|min:1',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $room = $this->roomsQuery()->lockForUpdate()->findOrFail($validated['room_id']);
                $this->ensureSeatIsInsideRoom($room, (int) $validated['row'], (int) $validated['column']);

                $occupiedSeat = $this->assignmentsQuery()
                    ->where('exam_room_id', $validated['room_id'])
                    ->where('exam_time', $validated['exam_time'])
                    ->where('row_number', $validated['row'])
                    ->where('column_number', $validated['column'])
                    ->lockForUpdate()
                    ->first();

                if ($occupiedSeat) {
                    throw new \Exception('This seat is already occupied.');
                }

                $this->ensureStudentNotAlreadyAssignedAtExamTime(
                    $validated['student_id'],
                    $validated['exam_time']
                );

                $student = $this->studentsQuery()->findOrFail($validated['student_id']);

                StudentRoomAssignment::create([
                    'student_id' => $validated['student_id'],
                    'exam_room_id' => $validated['room_id'],
                    'department_id' => $student->department_id,
                    'row_number' => $validated['row'],
                    'column_number' => $validated['column'],
                    'exam_time' => $validated['exam_time'],
                ]);
            });

            return response()->json([
                'message' => 'Student assigned successfully.',
            ]);
        } catch (\Exception $e) {
            Log::error('Assign card error:', ['message' => $e->getMessage()]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function removeCard(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'room_id' => 'required|integer|exists:exam_rooms,id',
            'exam_time' => 'required',
            'row' => 'required|integer|min:1',
            'column' => 'required|integer|min:1',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $room = $this->roomsQuery()->lockForUpdate()->findOrFail($validated['room_id']);
                $this->ensureSeatIsInsideRoom($room, (int) $validated['row'], (int) $validated['column']);

                $assignment = $this->assignmentsQuery()
                    ->where('exam_room_id', $validated['room_id'])
                    ->where('exam_time', $validated['exam_time'])
                    ->where('row_number', $validated['row'])
                    ->where('column_number', $validated['column'])
                    ->lockForUpdate()
                    ->first();

                if (!$assignment) {
                    throw new \Exception('Seat assignment no longer exists.');
                }

                if ((int) $assignment->student_id !== (int) $validated['student_id']) {
                    throw new \Exception('Seat assignment does not match the selected student.');
                }

                $assignment->delete();
            });

            return response()->json([
                'message' => 'Student removed from the seat.',
            ]);
        } catch (\Exception $e) {
            Log::error('Remove card error:', ['message' => $e->getMessage()]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

// ==================== MOVE CARD (FIXED) ====================
public function moveCard(Request $request)
{
    $request->validate([
        'from.room_id' => 'required|integer',
        'from.exam_time' => 'required',
        'from.row' => 'required|integer',
        'from.column' => 'required|integer',
        'from.student_id' => 'required|integer',
        'to.room_id' => 'required|integer',
        'to.exam_time' => 'required',
        'to.row' => 'required|integer',
        'to.column' => 'required|integer',
    ]);

    try {
        DB::beginTransaction(); // ← ADDED TRANSACTION

        $source = $this->assignmentsQuery()
            ->where('exam_room_id', $request->from['room_id'])
            ->where('exam_time', $request->from['exam_time'])
            ->where('row_number', $request->from['row'])
            ->where('column_number', $request->from['column'])
            ->lockForUpdate()
            ->first();
        
        if (!$source) {
            throw new \Exception('Source assignment not found');
        }

        if ((int) $source->student_id !== (int) $request->from['student_id']) {
            throw new \Exception('Source student does not match the selected seat');
        }

        $target = $this->assignmentsQuery()
            ->where('exam_room_id', $request->to['room_id'])
            ->where('exam_time', $request->to['exam_time'])
            ->where('row_number', $request->to['row'])
            ->where('column_number', $request->to['column'])
            ->lockForUpdate()
            ->first();

        $this->ensureStudentNotAlreadyAssignedAtExamTime(
            $source->student_id,
            $request->to['exam_time'],
            $source->id
        );
        
        if ($target) {
            $this->ensureStudentNotAlreadyAssignedAtExamTime(
                $target->student_id,
                $request->from['exam_time'],
                $target->id
            );

            // SWAP: Use 3-step process to avoid unique constraint violation
            
            // Step 1: Move source to temporary position
            $source->update([
                'exam_room_id' => 999999,
                'row_number' => -999,
                'column_number' => -999,
                'exam_time' => '23:59:59',
                'seat_label' => 'TEMP'
            ]);
            
            // Step 2: Move target to source's original position
            $target->update([
                'exam_room_id' => $request->from['room_id'],
                'exam_time' => $request->from['exam_time'],
                'row_number' => $request->from['row'],
                'column_number' => $request->from['column'],
                'seat_label' => chr(64 + $request->from['row']) . $request->from['column']
            ]);
            
            // Step 3: Move source from temp to target's original position
            $source->refresh();
            $source->update([
                'exam_room_id' => $request->to['room_id'],
                'exam_time' => $request->to['exam_time'],
                'row_number' => $request->to['row'],
                'column_number' => $request->to['column'],
                'seat_label' => chr(64 + $request->to['row']) . $request->to['column']
            ]);
        } else {
            // MOVE: Target is empty, just move directly
            $source->update([
                'exam_room_id' => $request->to['room_id'],
                'exam_time' => $request->to['exam_time'],
                'row_number' => $request->to['row'],
                'column_number' => $request->to['column'],
                'seat_label' => chr(64 + $request->to['row']) . $request->to['column']
            ]);
        }

        DB::commit(); // ← COMMIT TRANSACTION
        
        Log::info('Card moved successfully', [
            'from' => $request->from,
            'to' => $request->to
        ]);
        
        return back();
        
    } catch (\Exception $e) {
        DB::rollBack(); // ← ROLLBACK ON ERROR
        Log::error('Move card error:', ['message' => $e->getMessage()]);
        return back()->with('error', $e->getMessage());
    }
}

// ==================== MOVE ROW (FIXED) ====================
public function moveRow(Request $request)
{
    $request->validate([
        'from.room_id' => 'required|integer',
        'from.exam_time' => 'required',
        'from.row' => 'required|integer',
        'to.room_id' => 'required|integer',
        'to.exam_time' => 'required',
        'to.row' => 'required|integer',
    ]);

    try {
        DB::beginTransaction();

        $sourceStudents = $this->assignmentsQuery()
            ->where('exam_room_id', $request->from['room_id'])
            ->where('exam_time', $request->from['exam_time'])
            ->where('row_number', $request->from['row'])
            ->lockForUpdate()
            ->get();
        
        $targetStudents = $this->assignmentsQuery()
            ->where('exam_room_id', $request->to['room_id'])
            ->where('exam_time', $request->to['exam_time'])
            ->where('row_number', $request->to['row'])
            ->lockForUpdate()
            ->get();

        $this->ensureAssignmentsCanMoveToTime(
            $sourceStudents,
            $request->to['exam_time']
        );

        $this->ensureAssignmentsCanMoveToTime(
            $targetStudents,
            $request->from['exam_time']
        );
        
        // Step 1: Move source to temporary position (use negative AND different room/time)
        foreach ($sourceStudents as $student) {
            $student->update([
                'exam_room_id' => 999999,
                'row_number' => -999,
                'exam_time' => '23:59:59',
                'seat_label' => 'TEMP' . $student->column_number
            ]);
        }
        
        // Step 2: Move target to source position
        foreach ($targetStudents as $student) {
            $student->update([
                'exam_room_id' => $request->from['room_id'],
                'exam_time' => $request->from['exam_time'],
                'row_number' => $request->from['row'],
                'seat_label' => chr(64 + $request->from['row']) . $student->column_number
            ]);
        }
        
        // Step 3: Move source from temp to target position
        foreach ($sourceStudents as $student) {
            $student->refresh();
            $student->update([
                'exam_room_id' => $request->to['room_id'],
                'exam_time' => $request->to['exam_time'],
                'row_number' => $request->to['row'],
                'seat_label' => chr(64 + $request->to['row']) . $student->column_number
            ]);
        }

        DB::commit();
        
        Log::info('Row moved successfully', [
            'from' => $request->from,
            'to' => $request->to,
            'students_moved' => $sourceStudents->count()
        ]);
        
        return back();
        
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Move row error:', ['message' => $e->getMessage()]);
        return back()->with('error', $e->getMessage());
    }
}

// ==================== MOVE COLUMN (FIXED) ====================
public function moveColumn(Request $request)
{
    $request->validate([
        'from.room_id' => 'required|integer',
        'from.exam_time' => 'required',
        'from.column' => 'required|integer',
        'to.room_id' => 'required|integer',
        'to.exam_time' => 'required',
        'to.column' => 'required|integer',
    ]);

    try {
        DB::beginTransaction();

        $sourceStudents = $this->assignmentsQuery()
            ->where('exam_room_id', $request->from['room_id'])
            ->where('exam_time', $request->from['exam_time'])
            ->where('column_number', $request->from['column'])
            ->lockForUpdate()
            ->get();
        
        $targetStudents = $this->assignmentsQuery()
            ->where('exam_room_id', $request->to['room_id'])
            ->where('exam_time', $request->to['exam_time'])
            ->where('column_number', $request->to['column'])
            ->lockForUpdate()
            ->get();

        $this->ensureAssignmentsCanMoveToTime(
            $sourceStudents,
            $request->to['exam_time']
        );

        $this->ensureAssignmentsCanMoveToTime(
            $targetStudents,
            $request->from['exam_time']
        );
        
        // Step 1: Move source to temporary position (use negative AND different room/time)
        foreach ($sourceStudents as $student) {
            $student->update([
                'exam_room_id' => 999999,
                'column_number' => -999,
                'exam_time' => '23:59:59',
                'seat_label' => 'TEMP' . $student->row_number
            ]);
        }
        
        // Step 2: Move target to source position
        foreach ($targetStudents as $student) {
            $student->update([
                'exam_room_id' => $request->from['room_id'],
                'exam_time' => $request->from['exam_time'],
                'column_number' => $request->from['column'],
                'seat_label' => chr(64 + $student->row_number) . $request->from['column']
            ]);
        }
        
        // Step 3: Move source from temp to target position
        foreach ($sourceStudents as $student) {
            $student->refresh();
            $student->update([
                'exam_room_id' => $request->to['room_id'],
                'exam_time' => $request->to['exam_time'],
                'column_number' => $request->to['column'],
                'seat_label' => chr(64 + $student->row_number) . $request->to['column']
            ]);
        }

        DB::commit();
        
        Log::info('Column moved successfully', [
            'from' => $request->from,
            'to' => $request->to,
            'students_moved' => $sourceStudents->count()
        ]);
        
        return back();
        
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Move column error:', ['message' => $e->getMessage()]);
        return back()->with('error', $e->getMessage());
    }
}






    public function updateRoom(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'rows' => 'required|integer|min:1|max:20',
            'columns' => 'required|integer|min:1|max:20',
            'location' => 'nullable|string|max:255',
        ]);

        $room = $this->roomsQuery()->findOrFail($id);
        $room->update([
            'name' => $request->name,
            'location' => $request->location,
            'rows' => $request->rows,
            'columns' => $request->columns,
            'capacity' => $request->rows * $request->columns,
        ]);

        return back()->with('success', 'ژوور بە سەرکەوتوویی نوێکرایەوە');
    }

    public function destroyRoom($id)
    {
        try {
            $room = $this->roomsQuery()->findOrFail($id);
            
            // Optional: Check if the room has assignments
            if ($room->assignments()->withoutGlobalScope(DepartmentScope::class)->exists()) {
                return back()->with('error', 'ناتوانرێت ئەم ژوورە بسڕدرێتەوە چونکە دابەشکردنی تێدایە. تکایە سەرەتا ژوورەکە بەتاڵ بکەرەوە.');
            }

            $room->delete();
            return back()->with('success', 'ژوور بە سەرکەوتوویی سڕایەوە');
        } catch (\Exception $e) {
            return back()->with('error', 'هەڵەیەک ڕوویدا لە کاتی سڕینەوەی ژوورەکە');
        }
    }


}
