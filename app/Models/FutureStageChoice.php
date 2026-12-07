<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FutureStageChoice extends Model
{
    use HasDepartmentFilter;
    public const OPTIONS = [
        'programming' => 'پڕۆگرامسازی',
        'web_design' => 'وێب دیزاین',
        'network' => 'نێتۆرک',
    ];

    protected $fillable = [
        'student_id',
        'department_id',
        'education_year',
        'choice_1',
        'choice_2',
        'choice_3',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Get the label for a specific ranked choice (1, 2, or 3).
     */
    public function choiceLabel(int $rank): string
    {
        $field = "choice_{$rank}";

        return self::OPTIONS[$this->$field] ?? '-';
    }

    /**
     * Legacy accessor – kept for backward compatibility.
     */
    public function getChoiceLabelAttribute(): string
    {
        return $this->choiceLabel(1);
    }

    /**
     * Check whether the student has submitted all three ranked choices.
     */
    public function isComplete(): bool
    {
        return $this->choice_1 && $this->choice_2 && $this->choice_3;
    }
}
