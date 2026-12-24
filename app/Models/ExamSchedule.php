<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamSchedule extends Model
{
    protected $fillable = [
        'institute_name',
        'title',
        'start_date',
        'end_date',
        'config',
        'schedule_data',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'config' => 'array',
        'schedule_data' => 'array',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function examType(): string
    {
        $type = $this->config['exam_type'] ?? $this->schedule_data['exam_type'] ?? 'theory';
        return $type === 'practical' ? 'practical' : 'theory';
    }

    public function isPractical(): bool
    {
        return $this->examType() === 'practical';
    }

    public function examTypeLabel(): string
    {
        return $this->isPractical() ? 'پراکتیکی' : 'تیۆری';
    }
}
