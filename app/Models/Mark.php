<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mark extends Model
{
    use HasFactory;
    use SoftDeletes, HasDepartmentFilter;

    protected $table = 'marks';

    protected $fillable = [
        'student_id',
        'subject_id',
        'teacher_id',
        'class_id',
        'department_id',
        'education_year',
        'rozhana_s1',
        'practically_s1',
        'theory_s1',
        'chalaky_s1',
        'season1',
        'rozhana_s2',
        'practically_s2',
        'theory_s2',
        'chalaky_s2',
        'season2',
        'total_season',
        'theory_sary_sal',
        'practically_sary_sal',
        'n_sary_sal',
        'n_kotay_sal',
        'n_bryar_sarysal',
        'sub_unit',
        'cal_units',
        'theory_xwly_2',
        'practically_xwly_2',
        'nmray_xwly_2',
        'n_bryar_xwly_2',
        'cal_units_xwly_2',
        'student_notes',
        'final_mark',
    ];

    protected $casts = [
        'rozhana_s1' => 'decimal:1',
        'practically_s1' => 'decimal:1',
        'theory_s1' => 'decimal:1',
        'rozhana_s2' => 'decimal:1',
        'practically_s2' => 'decimal:1',
        'theory_s2' => 'decimal:1',
        'final_mark' => 'decimal:2',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the student that owns the mark.
     */
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Get the subject that owns the mark.
     */
    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * Get the teacher that owns the mark.
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

 
    public function grade()
    {
        return $this->belongsTo(Grade::class, 'class_id');
    }
}
