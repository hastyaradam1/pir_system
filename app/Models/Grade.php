<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Grade extends Model
{
    use SoftDeletes, HasDepartmentFilter;
     protected $fillable = [
        'class_name',
        'class_numeric',
        'class_description',
        'department_id',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class,'class_id')->orderBy('sort_name');
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class)->orderBy('sort', 'asc');
    }

    public function uploads()
    {
        return $this->hasMany(TeacherUpload::class, 'class_id');
    }
}
