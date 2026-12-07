<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the teachers for the department.
     */
    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    /**
     * Get the students for the department.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Get the subjects for the department.
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    /**
     * Get the grades for the department.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Get the attendances for the department.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get the permissions for the department.
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class);
    }

    /**
     * Get the student fees for the department.
     */
    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    /**
     * Get the student graduations for the department.
     */
    public function studentGraduations(): HasMany
    {
        return $this->hasMany(StudentGraduation::class);
    }

    /**
     * Get the quizzes for the department.
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /**
     * Get the student marks for the department.
     */
    public function studentMarks(): HasMany
    {
        return $this->hasMany(StudentMark::class);
    }

    /**
     * Get the marks for the department.
     */
    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    /**
     * Get the bords for the department.
     */
    public function bords(): HasMany
    {
        return $this->hasMany(Bord::class);
    }

    /**
     * Get the feedback for the department.
     */
    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    /**
     * Get the exam rooms for the department.
     */
    public function examRooms(): HasMany
    {
        return $this->hasMany(ExamRoom::class);
    }

    /**
     * Get the student room assignments for the department.
     */
    public function studentRoomAssignments(): HasMany
    {
        return $this->hasMany(StudentRoomAssignment::class);
    }

    /**
     * Get the student free fees for the department.
     */
    public function studentFreeFees(): HasMany
    {
        return $this->hasMany(StudentFreeFee::class);
    }

    /**
     * Get the expenses for the department.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Get the expenses types for the department.
     */
    public function expensesTypes(): HasMany
    {
        return $this->hasMany(ExpensesType::class);
    }

    /**
     * Get the student reports for the department.
     */
    public function studentReports(): HasMany
    {
        return $this->hasMany(StudentReport::class);
    }

    /**
     * Get the future stage choices for the department.
     */
    public function futureStageChoices(): HasMany
    {
        return $this->hasMany(FutureStageChoice::class);
    }

    /**
     * Get the fail subject marks for the department.
     */
    public function failSubjectMarks(): HasMany
    {
        return $this->hasMany(FailSubjectMark::class);
    }
    /**
     * Get the users for the department.
     */
    public function users()
    {
        return $this->belongsToMany(User::class);
    }
}

