<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bord extends Model
{
    use HasFactory, HasDepartmentFilter;

    protected $table = 'bord'; // Specify table name

    protected $fillable = [
        'student_id',
        'group',
        'class_id',
        'department_id',
        'education_year',
        'note_bord_xwly_1',
        'note_bord_xwly_2',
        'result',
        'sum_unit_final_mark',
        'unit_100',

    ];

    protected $casts = [
        'result' => 'boolean',
        'sum_unit_final_mark' => 'decimal:2',
        'unit_100' => 'decimal:2',
    ];

    // Relationships
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function class()
    {
        return $this->belongsTo(Grade::class, 'class_id');
    }

    public function marks()
    {
        return Mark::where('student_id', $this->student_id)
            ->where('education_year', $this->education_year)
            ->get();
    }
}
