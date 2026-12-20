<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherUpload extends Model
{
    use HasDepartmentFilter;
    public const TYPE_WEEKLY_PLAN = 'weekly_plan';
    public const TYPE_EXAM_PAPER = 'exam_paper';
    public const TYPE_LECTURE_PROGRAM = 'lecture_program';

    public const TYPES = [
        self::TYPE_WEEKLY_PLAN,
        self::TYPE_EXAM_PAPER,
        self::TYPE_LECTURE_PROGRAM,
    ];

    protected $fillable = [
        'education_year',
        'class_id',
        'teacher_id',
        'subject_id',
        'type',
        'title',
        'file_path',
        'original_name',
        'department_id',
    ];

    protected $appends = [
        'uploaded_at',
    ];

    public function getUploadedAtAttribute(): ?string
    {
        return optional($this->created_at)->format('Y-m-d H:i');
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->withoutGlobalScopes()->where($field ?? $this->getRouteKeyName(), $value)->firstOrFail();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'class_id');
    }
}
