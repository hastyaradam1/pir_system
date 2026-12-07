<?php
namespace App\Imports;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class StudentsImport implements ToModel, WithHeadingRow, SkipsEmptyRows
{
    public $errors = [];  // to collect error messages
    protected $defaultDepartmentId;

    public function __construct($defaultDepartmentId = null)
    {
        $this->defaultDepartmentId = $defaultDepartmentId;
    }

   public function model(array $row)
{
    $serialNumber = $row['serial_number'] ?? null;
    $zhTomar = $row['zh_tomar'] ?? null;
    $name = trim($row['name'] ?? '');

    if ($name === '') {
        return null;
    }

    // Check if serial_number or zh_tomar already exists in students table
    $exists = Student::where('serial_number', $serialNumber)
              ->orWhere('zh_tomar', $zhTomar)
              ->exists();

    if ($exists) {
        $this->errors[] = "قوتابی بە ژمارەی تۆماری '{$zhTomar}' یان ژمارەی سیریالی '{$serialNumber}' پێشتر هەیە لە بنکەی داتاکان.";
        return null; // skip inserting duplicate
    }

    try {
        // Resolve department_id: row value (id or name/slug) or default or session fallback
        $departmentId = $row['department_id'] ?? $row['department'] ?? $this->defaultDepartmentId ?? session('selected_department_id');

        if ($departmentId && !is_numeric($departmentId)) {
            $deptRecord = \App\Models\Department::where('name', $departmentId)
                ->orWhere('slug', $departmentId)
                ->first();
            $departmentId = $deptRecord?->id ?? $this->defaultDepartmentId ?? session('selected_department_id');
        }

        // Create user
        $user = User::create([
            'name' => $name,
            'email' => null,
            'password' => Hash::make($row['password']),
            'profile_picture' => 'avatar.png',
        ]);

        // Create student
        $student = Student::create([
            'zh_tomar' => $zhTomar,
            'serial_number' => $serialNumber,
            'name' => $name,
            'phone_number' => $row['phone_number'] ?? null,
            'gender' => $row['gender'],
            'class_id' => $row['class_id'],
            'department_id' => $departmentId,
            'group' => $row['group'],
            'user_id' => $user->id,
        ]);

        $user->assignRole('Student');

        return $student;

    } catch (\Exception $e) {
        $this->errors[] = "هەڵەیەک ڕویدا لە تۆمارکردنی قوتابی: {$name} - هەڵە: " . $e->getMessage();
        return null;
    }
}
}
