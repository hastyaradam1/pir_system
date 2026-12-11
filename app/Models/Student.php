<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Student extends Model
{
    use SoftDeletes, HasDepartmentFilter;
    
    protected $table = 'students';
    
    protected $fillable = [
        'name',
        'class_id',
        'department_id',
        'user_id',
        'zh_tomar',
        'serial_number',
        'phone_number',
        'gender',
        'blood_group',
        'badge_photo',
        'group',
        'show_result_at',
        'allow_show_result',
        'permition_result_view',
        'library_status',
        'accounting_status',
        'sort_name',
    ];

    protected $casts = [
        'allow_show_result' => 'boolean',
        'permition_result_view' => 'boolean',
        'library_status' => 'boolean',
        'accounting_status' => 'boolean',
        'show_result_at' => 'datetime'
    ];

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->withoutGlobalScopes()->where($field ?? $this->getRouteKeyName(), $value)->firstOrFail();
    }



    // Relationships
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function class()
    {
        return $this->belongsTo(Grade::class, 'class_id');
    }

    // Add these relationships to your existing Student model

    public function roomAssignment()
    {
        return $this->hasOne(StudentRoomAssignment::class);
    }

    public function examRoom()
    {
        return $this->belongsToMany(ExamRoom::class, 'student_room_assignments')
                    ->withPivot('seat_label', 'row_number', 'column_number', 'exam_time')
                    ->withTimestamps();
    }


    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function freeFees()
    {
        return $this->hasMany(StudentFreeFee::class);
    }

    public function fees()
    {
        return $this->hasMany(StudentFee::class);
    }

    public function permissions()
    {
        return $this->hasMany(Permission::class);
    }

    public function marks()
    {
        return $this->hasMany(StudentMark::class);
    }

    public function mark()
    {
        return $this->hasMany(Mark::class);
    }

    public function reports()
    {
        return $this->hasMany(StudentReport::class);
    }

    public function bords()
    {
        return $this->hasMany(Bord::class);
    }

    public function futureStageChoice()
    {
        return $this->hasOne(FutureStageChoice::class);
    }

    public function bordByYear($educationYear)
    {
        return $this->hasOne(Bord::class)
            ->where('education_year', $educationYear);
    }

    /**
     * Scope for filtering students
     */
    public function scopeFilter($query, array $filters)
    {
        if (!empty($filters['class'])) {
            $query->where('class_id', $filters['class']);
        }

        if (!empty($filters['group'])) {
            $query->where('group', $filters['group']);
        }

        if (!empty($filters['created_at'])) {
            $query->whereDate('created_at', $filters['created_at']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($q2) use ($search) {
                        $q2->where('email', 'like', "%{$search}%");
                    });
            });
        }

        if (isset($filters['allow_show_result']) && $filters['allow_show_result'] !== '') {
            $query->where('allow_show_result', $filters['allow_show_result']);
        }

        if (isset($filters['permition_result_view']) && $filters['permition_result_view'] !== '') {
            $query->where('permition_result_view', $filters['permition_result_view']);
        }

        if (isset($filters['library_status']) && $filters['library_status'] !== '') {
            $query->where('library_status', $filters['library_status']);
        }

        if (isset($filters['accounting_status']) && $filters['accounting_status'] !== '') {
            $query->where('accounting_status', $filters['accounting_status']);
        }

        return $query;
    }
}
