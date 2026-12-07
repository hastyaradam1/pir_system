<?php

use App\Models\Department;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate('SuperAdmin', 'web');

    $user = User::factory()->create();
    $user->assignRole('SuperAdmin');

    $this->actingAs($user);
});

it('shows student name and group on student fees index and print view even when student moved department or was soft deleted', function () {
    $deptA = Department::create([
        'name' => 'Department A',
        'slug' => 'dept-a',
        'is_active' => true,
    ]);

    $deptB = Department::create([
        'name' => 'Department B',
        'slug' => 'dept-b',
        'is_active' => true,
    ]);

    $gradeA = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Cyber Year 1 Evening',
        'class_description' => 'Dept A Grade',
        'department_id' => $deptA->id,
    ]);

    $gradeB = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Cyber Year 1 Morning',
        'class_description' => 'Dept B Grade',
        'department_id' => $deptB->id,
    ]);

    $movedStudent = Student::create([
        'name' => 'Moved Student Name',
        'class_id' => $gradeB->id,
        'department_id' => $deptB->id,
        'gender' => 'male',
        'group' => 'B',
        'zh_tomar' => 'ZT-1001',
        'serial_number' => 'SN-1001',
        'sort_name' => 1,
    ]);

    $deletedStudent = Student::create([
        'name' => 'Deleted Student Name',
        'class_id' => $gradeA->id,
        'department_id' => $deptA->id,
        'gender' => 'female',
        'group' => 'A',
        'zh_tomar' => 'ZT-1002',
        'serial_number' => 'SN-1002',
        'sort_name' => 2,
    ]);

    $movedFee = StudentFee::create([
        'student_id' => $movedStudent->id,
        'class_id' => $gradeA->id,
        'department_id' => $deptA->id,
        'school_year' => 1,
        'education_year' => '2026-2027',
        'amount' => 1000000,
        'paid_amount' => 0,
        'status' => 'unpaid',
    ]);

    $deletedFee = StudentFee::create([
        'student_id' => $deletedStudent->id,
        'class_id' => $gradeA->id,
        'department_id' => $deptA->id,
        'school_year' => 1,
        'education_year' => '2026-2027',
        'amount' => 1000000,
        'paid_amount' => 0,
        'status' => 'unpaid',
    ]);

    $deletedStudent->delete();

    // Index page with department A selected
    $this->withSession(['selected_department_id' => $deptA->id])
        ->get(route('student_fees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student_fees/Index')
            ->has('studentFees.data', 2)
            ->where('studentFees.data.0.student.name', fn ($name) => in_array($name, ['Moved Student Name', 'Deleted Student Name'], true))
            ->where('studentFees.data.1.student.name', fn ($name) => in_array($name, ['Moved Student Name', 'Deleted Student Name'], true))
        );

    // Search filter on index page finds moved and deleted students
    $this->withSession(['selected_department_id' => $deptA->id])
        ->get(route('student_fees.index', ['search' => 'Moved Student']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student_fees/Index')
            ->has('studentFees.data', 1)
            ->where('studentFees.data.0.student.name', 'Moved Student Name')
        );

    // Print page with department A selected
    $this->withSession(['selected_department_id' => $deptA->id])
        ->get(route('student_fees.print_all'))
        ->assertOk()
        ->assertSee('Moved Student Name')
        ->assertSee('Deleted Student Name')
        ->assertSee('Cyber Year 1 Evening');

    // Search filter on print page finds moved student
    $this->withSession(['selected_department_id' => $deptA->id])
        ->get(route('student_fees.print_all', ['search' => 'Moved Student']))
        ->assertOk()
        ->assertSee('Moved Student Name');

    // Search filter on print page finds deleted student
    $this->withSession(['selected_department_id' => $deptA->id])
        ->get(route('student_fees.print_all', ['search' => 'Deleted Student']))
        ->assertOk()
        ->assertSee('Deleted Student Name');

    // Show page resolves moved student and their class
    $this->withSession(['selected_department_id' => $deptA->id])
        ->get(route('student_fees.show', $movedFee->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student_fees/Show')
            ->where('student.name', 'Moved Student Name')
            ->where('student.class.class_name', 'Cyber Year 1 Morning')
        );

    // Show page resolves soft-deleted student
    $this->withSession(['selected_department_id' => $deptA->id])
        ->get(route('student_fees.show', $deletedFee->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student_fees/Show')
            ->where('student.name', 'Deleted Student Name')
        );
});
