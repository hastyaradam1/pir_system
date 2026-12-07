<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRoomAssignment extends Model
{
    use HasDepartmentFilter;
    protected $fillable = [
        'student_id',
        'exam_room_id',
        'department_id',
        'row_number',
        'column_number',
        'exam_time'
    ];

    protected $casts = [
        'row_number' => 'integer',
        'column_number' => 'integer',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function examRoom()
    {
        return $this->belongsTo(ExamRoom::class);
    }
}
