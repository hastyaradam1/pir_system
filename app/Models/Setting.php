<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

protected $fillable = [
    'allowed_days',
    'start_hour',
    'end_hour',
    'single_lesson_duration',
    'double_lesson_duration',
    'student_login',
    'badge_required_stages',
    'backup_enabled',
    'future_stage_closes_at',
    'period_start',
    'period_end',
    'allow_rozhana_s1',
    'allow_practically_s1',
    'allow_theory_s1',
    'allow_rozhana_s2',
    'allow_practically_s2',
    'allow_theory_s2',
    'allow_teacher_exam_papers',
    'allow_student_show_marks',
    'allow_student_show_results',
    'season',
    'feedbackSeason',
    'manager',
    'signature_image',
    'timetable_image',
];


    // Automatically cast 'allowed_days' JSON to an array
    protected $casts = [
        'allowed_days' => 'array',
        'badge_required_stages' => 'array',
        'backup_enabled' => 'boolean',
        'future_stage_closes_at' => 'datetime',
    ];
}
