<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FailSubjectMark extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;
    use \Illuminate\Database\Eloquent\SoftDeletes, HasDepartmentFilter;

    protected $fillable = [
        'department_id',
        'student_id',
        'subject_id',
        'teacher_id',
        'class_id',
        'education_year',
        'n_kotay_sal',
        'nmray_xwly_2',
        'final_mark',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'class_id');
    }
}
