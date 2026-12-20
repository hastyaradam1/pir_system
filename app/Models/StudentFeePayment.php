<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentFeePayment extends Model
{
    use SoftDeletes;    
    protected $fillable = [
        'student_fee_id',
        'user_id',
        'user_payment_number',
        'amount',
        'payment_date',
        'notes',
    ];

    protected $casts = [
        'user_payment_number' => 'integer',
    ];

    public function fee()
    {
        return $this->belongsTo(StudentFee::class, 'student_fee_id');
    }

    /**
     * User (accountant) who collected this payment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
