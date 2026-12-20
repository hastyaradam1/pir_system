<?php

namespace App\Models;

use App\Models\Scopes\DepartmentScope;
use App\Models\Traits\HasDepartmentFilter;
use App\Models\Grade;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentFee extends Model
{
    use SoftDeletes, HasDepartmentFilter;
    protected $fillable = [
        'student_id',
        'class_id',
        'department_id',
        'school_year',
        'amount',
        'paid_amount',
        'education_year',
        'status',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Always resolve the fee's student even if they changed department or were soft-deleted.
     */
    public function student()
    {
        return $this->belongsTo(Student::class)
            ->withoutGlobalScope(DepartmentScope::class)
            ->withTrashed();
    }

    /**
     * Always resolve the fee's recorded grade regardless of active department filter.
     */
    public function class()
    {
        return $this->belongsTo(Grade::class, 'class_id')
            ->withoutGlobalScope(DepartmentScope::class)
            ->withTrashed();
    }

    public function payments()
    {
        return $this->hasMany(StudentFeePayment::class);
    }
}
