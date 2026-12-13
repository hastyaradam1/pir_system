<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'subject_id',
        'department_id',
        'class_id',
        'groups',
        'title',
        'date',
        'lesson_numbers',
        'lesson_duration',
    ];

    protected $casts = [
        'groups' => 'array',
        'lesson_numbers' => 'array',
        'date' => 'date',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'class_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}

