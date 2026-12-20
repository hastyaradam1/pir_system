<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamStudentAbsence extends Model
{
    protected $fillable = [
        'exam_schedule_id',
        'exam_date',
        'slot_id',
        'exam_time',
        'exam_room_id',
        'sector_number',
        'sector_name',
        'student_id',
        'grade_id',
        'subject_name',
        'proctor_names',
        'row_number',
        'column_number',
        'status',
        'note',
        'recorded_by',
    ];

    protected $casts = [
        'exam_date' => 'date:Y-m-d',
        'sector_number' => 'integer',
        'grade_id' => 'integer',
        'row_number' => 'integer',
        'column_number' => 'integer',
    ];

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class);
    }

    public function examRoom(): BelongsTo
    {
        return $this->belongsTo(ExamRoom::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
