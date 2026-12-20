<?php

use App\Models\Department;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeePayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate('Accountant', 'web');
    Role::findOrCreate('SuperAdmin', 'web');
});

function createPaymentTestFee(Department $department, Grade $grade, string $suffix): StudentFee
{
    $student = Student::create([
        'name' => 'Student ' . $suffix,
        'class_id' => $grade->id,
        'department_id' => $department->id,
        'gender' => 'male',
        'group' => 'A',
        'zh_tomar' => 'ZT-' . $suffix,
        'serial_number' => 'SN-' . $suffix,
        'sort_name' => 1,
    ]);

    return StudentFee::create([
        'student_id' => $student->id,
        'class_id' => $grade->id,
        'department_id' => $department->id,
        'school_year' => 1,
        'education_year' => '2026-2027',
        'amount' => 1000000,
        'paid_amount' => 0,
        'status' => 'unpaid',
    ]);
}

it('tracks independent per-user payment counts starting from 1 and displays count with collector name on print view', function () {
    $dept = Department::create([
        'name' => 'Cyber Evening',
        'slug' => 'cyber-evening',
        'is_active' => true,
    ]);

    $grade = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Year 1',
        'class_description' => 'Year 1',
        'department_id' => $dept->id,
    ]);

    $karmand = User::factory()->create(['name' => 'کارمەند']);
    $karmand->assignRole('Accountant');
    $karmand->departments()->attach($dept->id);

    $razhan = User::factory()->create(['name' => 'ڕاژان']);
    $razhan->assignRole('Accountant');
    $razhan->departments()->attach($dept->id);

    $fee1 = createPaymentTestFee($dept, $grade, '1');
    $fee2 = createPaymentTestFee($dept, $grade, '2');

    // Karmand takes payment #1 and #2 on fee1
    $this->actingAs($karmand)
        ->withSession(['selected_department_id' => $dept->id])
        ->post(route('student_fees_payment.store'), [
            'student_fee_id' => $fee1->id,
            'amount' => 100000,
            'payment_date' => '2026-11-24',
            'notes' => 'First',
        ])->assertRedirect();

    $this->actingAs($karmand)
        ->withSession(['selected_department_id' => $dept->id])
        ->post(route('student_fees_payment.store'), [
            'student_fee_id' => $fee1->id,
            'amount' => 150000,
            'payment_date' => '2026-11-24',
            'notes' => 'Second',
        ])->assertRedirect();

    // Razhan takes payment #1 on fee2 (independent counter starting at 1)
    $this->actingAs($razhan)
        ->withSession(['selected_department_id' => $dept->id])
        ->post(route('student_fees_payment.store'), [
            'student_fee_id' => $fee2->id,
            'amount' => 200000,
            'payment_date' => '2026-11-24',
            'notes' => 'Razhan first',
        ])->assertRedirect();

    $karmandPayments = StudentFeePayment::where('user_id', $karmand->id)->orderBy('id')->get();
    $razhanPayments = StudentFeePayment::where('user_id', $razhan->id)->orderBy('id')->get();

    expect($karmandPayments->pluck('user_payment_number')->all())->toBe([1, 2]);
    expect($razhanPayments->pluck('user_payment_number')->all())->toBe([1]);

    // Soft-deleting Karmand's #2 should NOT cause the next payment to reuse 2 (next must be 3)
    $this->actingAs($karmand)
        ->withSession(['selected_department_id' => $dept->id])
        ->delete(route('student_fees_payment.destroy', $karmandPayments[1]->id))
        ->assertRedirect();

    $this->actingAs($karmand)
        ->withSession(['selected_department_id' => $dept->id])
        ->post(route('student_fees_payment.store'), [
            'student_fee_id' => $fee1->id,
            'amount' => 120000,
            'payment_date' => '2026-11-24',
            'notes' => 'Third after delete',
        ])->assertRedirect();

    $karmandLatest = StudentFeePayment::where('user_id', $karmand->id)->orderBy('id', 'desc')->first();
    expect($karmandLatest->user_payment_number)->toBe(3);

    // Even if Razhan prints fee1, the receipt shows the collector (3 - کارمەند), not Razhan
    $this->actingAs($razhan)
        ->withSession(['selected_department_id' => $dept->id])
        ->get(route('student_fees.print', $fee1->id))
        ->assertOk()
        ->assertSee('3 -')
        ->assertSee('کارمەند');

    // Fee2 print shows 1 - ڕاژان
    $this->actingAs($karmand)
        ->withSession(['selected_department_id' => $dept->id])
        ->get(route('student_fees.print', $fee2->id))
        ->assertOk()
        ->assertSee('1 -')
        ->assertSee('ڕاژان');
});

it('falls back cleanly on print view for legacy payments without user_payment_number', function () {
    $dept = Department::create([
        'name' => 'CS Evening',
        'slug' => 'cs-evening',
        'is_active' => true,
    ]);

    $grade = Grade::create([
        'class_numeric' => 1,
        'class_name' => 'Year 1',
        'class_description' => 'Year 1',
        'department_id' => $dept->id,
    ]);

    $karmand = User::factory()->create(['name' => 'کارمەند']);
    $karmand->assignRole('Accountant');
    $karmand->departments()->attach($dept->id);

    $fee = createPaymentTestFee($dept, $grade, 'legacy');

    StudentFeePayment::create([
        'student_fee_id' => $fee->id,
        'amount' => 250000,
        'payment_date' => '2026-10-01',
        'notes' => 'Legacy payment',
    ]);

    $this->actingAs($karmand)
        ->withSession(['selected_department_id' => $dept->id])
        ->get(route('student_fees.print', $fee->id))
        ->assertOk()
        ->assertSee('کارمەند')
        ->assertDontSee(' - <bdi>کارمەند</bdi>', false);
});
