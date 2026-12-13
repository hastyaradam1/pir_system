<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permission extends Model
{
    protected $table = 'student_permissions';
    use HasFactory;
    use SoftDeletes, HasDepartmentFilter;

    protected $fillable = [
        'student_id',
        'class_id',
        'subject_id',
        'department_id',
        'start_date',
        'end_date',
        'lesson_numbers',
        'reason',
        'season',

    ];

    protected $casts = [
        'lesson_numbers' => 'array',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function class()
    {
        return $this->belongsTo(Grade::class);
    }
}
