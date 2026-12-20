<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentGraduation extends Model
{
    use HasFactory;
    use SoftDeletes, HasDepartmentFilter;
      protected $fillable = [
        'name',
        'serial_number',
        'department',
        'department_id',
        'zh_tomar',
        'graduation_year',
        'average_score',
        'study_loans',
        'pay_loans',
        'pay_loans_date',



    ];

    protected $casts = [
        'zh_tomar' => 'string',
        'graduation_year' => 'integer',
        'average_score' => 'float',
        'study_loans' => 'decimal:2',
        'serial_number' => 'integer',
        'pay_loans'=> 'decimal:2',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'serial_number', 'serial_number')->withTrashed();
    }

        public function payments()
    {
        return $this->hasMany(GraduationPayment::class);
    }

}
