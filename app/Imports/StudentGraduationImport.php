<?php
namespace App\Imports;

use App\Models\Department;
use App\Models\StudentGraduation;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class StudentGraduationImport implements ToModel, WithHeadingRow, SkipsEmptyRows
{
    public $errors = [];
    protected $defaultDepartmentId;

    public function __construct($defaultDepartmentId = null)
    {
        $this->defaultDepartmentId = $defaultDepartmentId;
    }

    public function model(array $row)
    {
        $name = trim($row['name'] ?? '');
        $serialNumber = trim($row['serial_number'] ?? '');
        $zhTomar = trim($row['zh_tomar'] ?? '');

        if ($name === '' || $serialNumber === '') {
            return null;
        }

        // Check if student graduation record exists already
        if (StudentGraduation::where('serial_number', $serialNumber)
            ->orWhere('zh_tomar', $zhTomar)
            ->exists()) {
            $this->errors[] = "قوتابی بە ژمارەی سیریالی '{$serialNumber}' یان ژمارەی تۆماری '{$zhTomar}' پێشتر هەیە.";
            return null;
        }

        // Resolve department_id: from Excel row, constructor, or active session
        $departmentId = $row['department_id']
            ?? $this->defaultDepartmentId
            ?? session('selected_department_id');

        $departmentName = $row['department'] ?? null;

        if ($departmentId && !is_numeric($departmentId)) {
            $deptRecord = Department::where('name', $departmentId)
                ->orWhere('slug', $departmentId)
                ->first();
            $departmentId = $deptRecord?->id ?? $this->defaultDepartmentId ?? session('selected_department_id');
            if ($deptRecord && !$departmentName) {
                $departmentName = strtolower($deptRecord->slug ?? $deptRecord->name);
            }
        } elseif ($departmentId && is_numeric($departmentId) && !$departmentName) {
            $deptRecord = Department::find($departmentId);
            if ($deptRecord) {
                $departmentName = strtolower($deptRecord->slug ?? $deptRecord->name);
            }
        } elseif (!$departmentId && $departmentName) {
            $deptRecord = Department::where('name', $departmentName)
                ->orWhere('slug', $departmentName)
                ->first();
            if ($deptRecord) {
                $departmentId = $deptRecord->id;
            }
        }

        try {
            return StudentGraduation::create([
                'name'            => $name,
                'serial_number'   => $serialNumber,
                'department_id'   => $departmentId,
                'department'      => $departmentName,
                'zh_tomar'        => $zhTomar,
                'graduation_year' => $row['graduation_year'] ?? null,
                'average_score'   => $row['average_score'] ?? null,
                'study_loans'     => $row['study_loans'] ?? 0,
                'created_at'      => $row['created_at'] ?? now(),
                'updated_at'      => $row['updated_at'] ?? now(),
            ]);
        } catch (\Exception $e) {
            $this->errors[] = "هەڵە لە تۆمارکردنی قوتابی {$name}: " . $e->getMessage();
            return null;
        }
    }
}