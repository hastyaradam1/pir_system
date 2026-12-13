<?php

use App\Models\Department;
use App\Models\ExamRoom;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentRoomAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['logging.default' => 'errorlog']);
});

function authenticateRoomAllocationAdmin(): User
{
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate('Admin', 'web');

    $user = User::factory()->create();
    $user->assignRole('Admin');

    test()->actingAs($user);

    return $user;
}

function createRoomAllocationGrade(array $overrides = []): Grade
{
    return Grade::create(array_merge([
        'class_numeric' => fake()->unique()->numberBetween(1, 20),
        'class_name' => 'Class ' . fake()->unique()->numberBetween(1, 20),
        'class_description' => 'Test class',
    ], $overrides));
}

function createRoomAllocationStudent(Grade $grade, array $overrides = []): Student
{
    return Student::create(array_merge([
        'name' => fake()->name(),
        'class_id' => $grade->id,
        'gender' => 'male',
        'group' => 'A',
        'zh_tomar' => 'ZT-' . fake()->unique()->numerify('#####'),
        'serial_number' => 'SN-' . fake()->unique()->numerify('#####'),
        'phone_number' => null,
        'sort_name' => 0,
    ], $overrides));
}

function createRoomAllocationRoom(array $overrides = []): ExamRoom
{
    return ExamRoom::create(array_merge([
        'name' => 'Room ' . fake()->unique()->lexify('???'),
        'rows' => 3,
        'columns' => 3,
        'capacity' => 9,
        'location' => 'Floor 1',
        'is_active' => true,
    ], $overrides));
}

it('filters available students by exam time and query', function () {
    authenticateRoomAllocationAdmin();

    $grade = createRoomAllocationGrade();
    $room = createRoomAllocationRoom();

    $assignedStudent = createRoomAllocationStudent($grade, [
        'name' => 'Ali Assigned',
        'serial_number' => 'ALI-001',
    ]);
    $availableStudent = createRoomAllocationStudent($grade, [
        'name' => 'Ali Available',
        'serial_number' => 'ALI-002',
    ]);
    $differentTimeStudent = createRoomAllocationStudent($grade, [
        'name' => 'Ali Different Time',
        'serial_number' => 'ALI-003',
    ]);

    StudentRoomAssignment::create([
        'student_id' => $assignedStudent->id,
        'exam_room_id' => $room->id,
        'row_number' => 1,
        'column_number' => 1,
        'exam_time' => '09:00:00',
    ]);

    StudentRoomAssignment::create([
        'student_id' => $differentTimeStudent->id,
        'exam_room_id' => $room->id,
        'row_number' => 1,
        'column_number' => 2,
        'exam_time' => '12:00:00',
    ]);

    $response = $this->getJson(route('room-allocation.available-students', [
        'exam_time' => '09:00:00',
        'query' => 'Ali',
    ]));

    $response->assertOk();
    $response->assertJsonFragment(['id' => $availableStudent->id, 'name' => 'Ali Available']);
    $response->assertJsonFragment(['id' => $differentTimeStudent->id, 'name' => 'Ali Different Time']);
    $response->assertJsonMissing(['id' => $assignedStudent->id, 'name' => 'Ali Assigned']);
});

it('assigns a student to an empty seat', function () {
    authenticateRoomAllocationAdmin();

    $grade = createRoomAllocationGrade();
    $room = createRoomAllocationRoom();
    $student = createRoomAllocationStudent($grade);

    $response = $this->postJson(route('room-allocation.assign-card'), [
        'student_id' => $student->id,
        'room_id' => $room->id,
        'exam_time' => '09:00:00',
        'row' => 2,
        'column' => 2,
    ]);

    $response->assertOk()->assertJson([
        'message' => 'Student assigned successfully.',
    ]);

    $this->assertDatabaseHas('student_room_assignments', [
        'student_id' => $student->id,
        'exam_room_id' => $room->id,
        'exam_time' => '09:00:00',
        'row_number' => 2,
        'column_number' => 2,
    ]);
});

it('rejects assigning a student to an occupied seat', function () {
    authenticateRoomAllocationAdmin();

    $grade = createRoomAllocationGrade();
    $room = createRoomAllocationRoom();
    $existingStudent = createRoomAllocationStudent($grade);
    $newStudent = createRoomAllocationStudent($grade);

    StudentRoomAssignment::create([
        'student_id' => $existingStudent->id,
        'exam_room_id' => $room->id,
        'row_number' => 1,
        'column_number' => 1,
        'exam_time' => '09:00:00',
    ]);

    $response = $this->postJson(route('room-allocation.assign-card'), [
        'student_id' => $newStudent->id,
        'room_id' => $room->id,
        'exam_time' => '09:00:00',
        'row' => 1,
        'column' => 1,
    ]);

    $response->assertStatus(422)->assertJson([
        'message' => 'This seat is already occupied.',
    ]);

    $this->assertDatabaseMissing('student_room_assignments', [
        'student_id' => $newStudent->id,
        'exam_room_id' => $room->id,
        'exam_time' => '09:00:00',
    ]);
});

it('rejects assigning a student already assigned at the same exam time', function () {
    authenticateRoomAllocationAdmin();

    $grade = createRoomAllocationGrade();
    $roomOne = createRoomAllocationRoom(['name' => 'Room A']);
    $roomTwo = createRoomAllocationRoom(['name' => 'Room B']);
    $student = createRoomAllocationStudent($grade, ['name' => 'Ali Duplicate']);

    StudentRoomAssignment::create([
        'student_id' => $student->id,
        'exam_room_id' => $roomOne->id,
        'row_number' => 1,
        'column_number' => 1,
        'exam_time' => '09:00:00',
    ]);

    $response = $this->postJson(route('room-allocation.assign-card'), [
        'student_id' => $student->id,
        'room_id' => $roomTwo->id,
        'exam_time' => '09:00:00',
        'row' => 1,
        'column' => 2,
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'message' => 'Ali Duplicate is already assigned in another room at this time.',
    ]);
});

it('removes the exact seat assignment', function () {
    authenticateRoomAllocationAdmin();

    $grade = createRoomAllocationGrade();
    $room = createRoomAllocationRoom();
    $student = createRoomAllocationStudent($grade);

    $assignment = StudentRoomAssignment::create([
        'student_id' => $student->id,
        'exam_room_id' => $room->id,
        'row_number' => 2,
        'column_number' => 3,
        'exam_time' => '09:00:00',
    ]);

    $response = $this->postJson(route('room-allocation.remove-card'), [
        'student_id' => $student->id,
        'room_id' => $room->id,
        'exam_time' => '09:00:00',
        'row' => 2,
        'column' => 3,
    ]);

    $response->assertOk()->assertJson([
        'message' => 'Student removed from the seat.',
    ]);

    $this->assertDatabaseMissing('student_room_assignments', [
        'id' => $assignment->id,
    ]);
});

it('rejects removing a stale or missing seat assignment', function () {
    authenticateRoomAllocationAdmin();

    $grade = createRoomAllocationGrade();
    $room = createRoomAllocationRoom();
    $student = createRoomAllocationStudent($grade);

    $response = $this->postJson(route('room-allocation.remove-card'), [
        'student_id' => $student->id,
        'room_id' => $room->id,
        'exam_time' => '09:00:00',
        'row' => 1,
        'column' => 1,
    ]);

    $response->assertStatus(422)->assertJson([
        'message' => 'Seat assignment no longer exists.',
    ]);
});

it('moves a card into an empty target seat', function () {
    authenticateRoomAllocationAdmin();

    $grade = createRoomAllocationGrade();
    $room = createRoomAllocationRoom();
    $student = createRoomAllocationStudent($grade);

    StudentRoomAssignment::create([
        'student_id' => $student->id,
        'exam_room_id' => $room->id,
        'row_number' => 1,
        'column_number' => 1,
        'exam_time' => '09:00:00',
    ]);

    $response = $this->from(route('room-allocation.show'))->post(route('room-allocation.move-card'), [
        'from' => [
            'room_id' => $room->id,
            'exam_time' => '09:00:00',
            'row' => 1,
            'column' => 1,
            'student_id' => $student->id,
        ],
        'to' => [
            'room_id' => $room->id,
            'exam_time' => '09:00:00',
            'row' => 1,
            'column' => 2,
        ],
    ]);

    $response->assertRedirect(route('room-allocation.show'));

    $this->assertDatabaseMissing('student_room_assignments', [
        'student_id' => $student->id,
        'exam_room_id' => $room->id,
        'exam_time' => '09:00:00',
        'row_number' => 1,
        'column_number' => 1,
    ]);

    $this->assertDatabaseHas('student_room_assignments', [
        'student_id' => $student->id,
        'exam_room_id' => $room->id,
        'exam_time' => '09:00:00',
        'row_number' => 1,
        'column_number' => 2,
    ]);
});

it('returns all active classes and rooms across departments on index regardless of navbar department session', function () {
    authenticateRoomAllocationAdmin();

    $deptOne = Department::find(1) ?? Department::create([
        'name' => 'Computer',
        'slug' => 'computer-test',
        'is_active' => true,
    ]);
    $deptTwo = Department::find(2) ?? Department::create([
        'name' => 'AI',
        'slug' => 'ai-test',
        'is_active' => true,
    ]);

    $gradeOne = createRoomAllocationGrade([
        'class_name' => 'Computer Stage 1',
        'department_id' => $deptOne->id,
    ]);
    $gradeTwo = createRoomAllocationGrade([
        'class_name' => 'AI Stage 1',
        'department_id' => $deptTwo->id,
    ]);
    $emptyGrade = createRoomAllocationGrade([
        'class_name' => 'Empty AI Stage',
        'department_id' => $deptTwo->id,
    ]);
    $graduatedGrade = Grade::forceCreate([
        'id' => 10,
        'class_numeric' => 100,
        'class_name' => 'Graduated',
        'class_description' => 'Graduated',
        'department_id' => $deptOne->id,
    ]);

    createRoomAllocationStudent($gradeOne, ['department_id' => $deptOne->id]);
    createRoomAllocationStudent($gradeTwo, ['department_id' => $deptTwo->id]);
    createRoomAllocationStudent($graduatedGrade, ['department_id' => $deptOne->id]);

    $roomOne = createRoomAllocationRoom(['name' => 'Hall 1', 'department_id' => $deptOne->id]);
    $roomTwo = createRoomAllocationRoom(['name' => 'Hall 2', 'department_id' => $deptTwo->id]);

    $this->withSession(['selected_department_id' => $deptOne->id])
        ->get(route('room-allocation.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('RoomAllocation/Index')
            ->has('rooms', 2)
            ->has('grades', 2)
            ->where('grades.0.id', $gradeOne->id)
            ->where('grades.0.department.name', $deptOne->name)
            ->where('grades.1.id', $gradeTwo->id)
            ->where('grades.1.department.name', $deptTwo->name)
        );

    $this->withSession(['selected_department_id' => $deptTwo->id])
        ->get(route('room-allocation.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('RoomAllocation/Index')
            ->has('rooms', 2)
            ->has('grades', 2)
        );

    expect($roomOne->id)->not->toBe($roomTwo->id);
    expect($emptyGrade->id)->toBeGreaterThan(0);
});

it('allocates, displays, prints, searches, and edits students across departments regardless of navbar session', function () {
    authenticateRoomAllocationAdmin();

    $deptOne = Department::find(1) ?? Department::create([
        'name' => 'Computer',
        'slug' => 'computer-test-2',
        'is_active' => true,
    ]);
    $deptTwo = Department::find(2) ?? Department::create([
        'name' => 'AI',
        'slug' => 'ai-test-2',
        'is_active' => true,
    ]);

    $gradeOne = createRoomAllocationGrade([
        'class_name' => 'Computer Class',
        'department_id' => $deptOne->id,
    ]);
    $gradeTwo = createRoomAllocationGrade([
        'class_name' => 'AI Class',
        'department_id' => $deptTwo->id,
    ]);

    $studentOne = createRoomAllocationStudent($gradeOne, [
        'name' => 'Sara Computer',
        'department_id' => $deptOne->id,
    ]);
    $studentTwo = createRoomAllocationStudent($gradeTwo, [
        'name' => 'Zana AI',
        'department_id' => $deptTwo->id,
    ]);

    $room = createRoomAllocationRoom([
        'name' => 'Shared Hall',
        'rows' => 2,
        'columns' => 2,
        'department_id' => $deptOne->id,
    ]);

    // Allocate both departments' classes while navbar session is pinned to deptTwo
    $this->withSession(['selected_department_id' => $deptTwo->id])
        ->post(route('room-allocation.allocate'), [
            'allocations' => [
                ['class_id' => $gradeOne->id, 'count' => 1, 'exam_time' => '09:00:00'],
                ['class_id' => $gradeTwo->id, 'count' => 1, 'exam_time' => '09:00:00'],
            ],
            'room_ids' => [$room->id],
        ])
        ->assertRedirect(route('room-allocation.show'));

    $this->assertDatabaseHas('student_room_assignments', [
        'student_id' => $studentOne->id,
        'exam_room_id' => $room->id,
        'exam_time' => '09:00:00',
    ]);
    $this->assertDatabaseHas('student_room_assignments', [
        'student_id' => $studentTwo->id,
        'exam_room_id' => $room->id,
        'exam_time' => '09:00:00',
    ]);

    $unassignedAiStudent = createRoomAllocationStudent($gradeTwo, [
        'name' => 'Zana Unassigned AI',
        'department_id' => $deptTwo->id,
    ]);

    // Show & Print work across both departments even when navbar session is deptOne
    $this->withSession(['selected_department_id' => $deptOne->id])
        ->get(route('room-allocation.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('RoomAllocation/Show')
            ->has('rooms', 1)
            ->where('rooms.0.total_assigned', 2)
            ->has('unassignedSummaries', 1)
            ->where('unassignedSummaries.0.stages.0.class_id', $gradeTwo->id)
            ->where('unassignedSummaries.0.stages.0.department_name', $deptTwo->name)
            ->where('unassignedSummaries.0.stages.0.unassigned_students', 1)
        );

    $this->withSession(['selected_department_id' => $deptOne->id])
        ->get(route('room-allocation.print'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('RoomAllocation/Print')
            ->has('rooms', 1)
            ->where('rooms.0.time_slots.0.student_count', 2)
        );

    // Available students search finds unassigned students across departments regardless of session
    $this->withSession(['selected_department_id' => $deptOne->id])
        ->getJson(route('room-allocation.available-students', [
            'exam_time' => '09:00:00',
            'query' => 'Zana',
        ]))
        ->assertOk()
        ->assertJsonFragment([
            'id' => $unassignedAiStudent->id,
            'name' => 'Zana Unassigned AI',
            'class_name' => 'AI Class',
            'department_name' => $deptTwo->name,
        ])
        ->assertJsonMissing([
            'id' => $studentTwo->id,
        ]);

    // Assign and remove a card from a different department than navbar session
    $this->withSession(['selected_department_id' => $deptOne->id])
        ->postJson(route('room-allocation.assign-card'), [
            'student_id' => $unassignedAiStudent->id,
            'room_id' => $room->id,
            'exam_time' => '09:00:00',
            'row' => 2,
            'column' => 2,
        ])
        ->assertOk();

    $this->withSession(['selected_department_id' => $deptOne->id])
        ->postJson(route('room-allocation.remove-card'), [
            'student_id' => $unassignedAiStudent->id,
            'room_id' => $room->id,
            'exam_time' => '09:00:00',
            'row' => 2,
            'column' => 2,
        ])
        ->assertOk();

    // Update room works even when navbar session is on another department
    $this->withSession(['selected_department_id' => $deptTwo->id])
        ->put(route('room-allocation.update-room', $room->id), [
            'name' => 'Shared Hall Updated',
            'location' => 'Floor 2',
            'rows' => 2,
            'columns' => 2,
        ])
        ->assertRedirect();

    expect($room->fresh()->name)->toBe('Shared Hall Updated');

    // Destroy room respects assignments from any department
    $this->withSession(['selected_department_id' => $deptTwo->id])
        ->delete(route('room-allocation.delete-room', $room->id))
        ->assertRedirect();

    expect(ExamRoom::withoutGlobalScope(\App\Models\Scopes\DepartmentScope::class)->find($room->id))->not->toBeNull();

    // Clearing selected room removes assignments from all departments regardless of navbar session
    $this->withSession(['selected_department_id' => $deptTwo->id])
        ->post(route('room-allocation.clear-rooms'), [
            'room_ids' => [$room->id],
        ])
        ->assertRedirect();

    expect(
        StudentRoomAssignment::withoutGlobalScope(\App\Models\Scopes\DepartmentScope::class)->count()
    )->toBe(0);
});
