<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quiz extends Model
{
    use SoftDeletes, HasDepartmentFilter;
    protected $fillable = ['quiz_date','quiz_title','quiz_mark','subject_id','season', 'teacher_id', 'grade_id','group','department_id'];
    protected $casts = [
        'quiz_date' => 'datetime',
    ];


    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function teacher() { return $this->belongsTo(Teacher::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function grade()   { return $this->belongsTo(Grade::class); }
    public function studentMarks() { return $this->hasMany(StudentMark::class); }
}
