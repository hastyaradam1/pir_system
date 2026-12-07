<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
class StudentMark extends Model
{
    use SoftDeletes, HasDepartmentFilter;
    protected $fillable = ['quiz_id', 'student_id', 'department_id', 'mark'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
