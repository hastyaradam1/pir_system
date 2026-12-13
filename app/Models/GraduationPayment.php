<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GraduationPayment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_graduation_id',
        'amount',
        'payment_date',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function studentGraduation()
    {
        return $this->belongsTo(StudentGraduation::class);
    }
}
