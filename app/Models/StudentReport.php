<?php


namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentReport extends Model
{
    use SoftDeletes, HasDepartmentFilter;
    protected $fillable = [
        'student_id','class_id', 'department_id', 'subjects', 'absent_count', 'absent_hours', 'absent_days', 'warning_level'
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function class()
    {
        return $this->belongsTo(Grade::class);
    }
}
