<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory, HasDepartmentFilter;

    protected $fillable = [
        'student_id',
        'teacher_id',
        'class_id',
        'subject_id',
        'department_id',
        'group',
        'date',
        'status',
        'lesson_duration',
        'lesson_numbers',
        'season',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function class()
    {
        return $this->belongsTo(Grade::class, 'class_id');
    }
}
