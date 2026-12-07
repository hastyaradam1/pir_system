<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamRoom extends Model
{
    use SoftDeletes, HasDepartmentFilter;
    
    protected $fillable = [
        'name',
        'rows',
        'columns',
        'capacity',
        'location',
        'department_id',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'rows' => 'integer',
        'columns' => 'integer',
        'capacity' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::saving(function ($room) {
            $room->capacity = $room->rows * $room->columns;
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assignments()
    {
        return $this->hasMany(StudentRoomAssignment::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'student_room_assignments')
                    ->withPivot('row_number', 'column_number', 'exam_time')
                    ->withTimestamps();
    }

    // ==================== ADD THESE RELATIONSHIPS ====================
    
    /**
     * Get time slots grouped by exam_time with seat map
     */
    public function timeSlots()
    {
        // This creates a virtual relationship that groups assignments by time
        return $this->hasMany(StudentRoomAssignment::class, 'exam_room_id')
                    ->selectRaw('exam_room_id, exam_time, COUNT(*) as student_count')
                    ->groupBy('exam_room_id', 'exam_time');
    }

    /**
     * Get all assignments with students for building seat maps
     */
    public function assignmentsWithStudents()
    {
        return $this->hasMany(StudentRoomAssignment::class, 'exam_room_id')
                    ->with('student');
    }

    public function getAvailableCapacity()
    {
        return $this->capacity - $this->assignments()->count();
    }
}
