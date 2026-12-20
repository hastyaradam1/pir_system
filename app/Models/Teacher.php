<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'gender',
        'can_login',
    ];

    protected $casts = [
        'can_login' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }


    public function subjects()
    {
        return $this->hasMany(Subject::class)->withoutGlobalScopes();
    }
    public function attendance()
    {
        return $this->hasMany(Attendance::class);
    }
    public function marks()
    {
        return $this->hasMany(Mark::class);
    }

    public function uploads()
    {
        return $this->hasMany(TeacherUpload::class);
    }

    public function examPapers()
    {
        return $this->hasMany(ExamPaper::class);
    }



    public function students()
    {
        return Student::whereHas('subjects', function ($query) {
            $query->whereIn('subjects.id', $this->subjects()->pluck('id'));
        })->get();
    }


}
