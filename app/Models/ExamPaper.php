<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamPaper extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'subject_id',
        'teacher_id',
        'grade_id',
        'department_id',
        'exam_type',
        'language',
        'institute_name',
        'title',
        'stage_label',
        'subject_label',
        'exam_time',
        'exam_date',
        'academic_year',
        'total_marks',
        'show_student_info',
        'note',
        'questions',
        'good_luck_text',
        'examiner_label',
        'examiner_name',
        'member_label',
        'member_name',
        'font_size',
        'status',
    ];

    protected $casts = [
        'exam_date' => 'date:Y-m-d',
        'total_marks' => 'float',
        'show_student_info' => 'boolean',
        'questions' => 'array',
        'font_size' => 'integer',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class)->withoutGlobalScopes();
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class)->withoutGlobalScopes();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function isRtl(): bool
    {
        return in_array($this->language, ['ku', 'ar'], true);
    }

    public function computedMarks(): float
    {
        $questions = is_array($this->questions) ? $this->questions : [];
        $sum = 0.0;
        foreach ($questions as $q) {
            $sum += (float) ($q['marks'] ?? 0);
        }
        return round($sum, 2);
    }
}
