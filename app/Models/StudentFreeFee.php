<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentFreeFee extends Model
{
    use SoftDeletes;
    use HasFactory, HasDepartmentFilter;

    protected $fillable = [
        'student_id',
        'department_id',
        'reason',
        'school_year',
        'education_year',
        'amount',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'school_year' => 'integer',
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
}
