<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subject extends Model
{
    use SoftDeletes, HasDepartmentFilter;
    protected $fillable = [
        'name',
        'slug',
        'teacher_id',
        'department_id',
        'subject_code',
        'sort',
        'sub_unit',
        'practically',
        'description'
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
    public function grades()
    {
        return $this->belongsToMany(Grade::class, 'grade_subject');
    }
    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }
    public function marks()
    {
        return $this->hasMany(Mark::class);
    }
    public function attendance()
    {
        return $this->hasMany(Attendance::class);
    }
    public function feedbacks()
    {
        return $this->hasMany(Feedback::class);
    }

    public function uploads()
    {
        return $this->hasMany(TeacherUpload::class);
    }

    public function examPapers()
    {
        return $this->hasMany(ExamPaper::class);
    }
}
