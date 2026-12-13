<?php

namespace App\Models;

use App\Models\Traits\HasDepartmentFilter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
     use HasFactory;
     use SoftDeletes, HasDepartmentFilter; 

    protected $fillable = [
        'receipt_number',
        'expenses_type_id',
        'department_id',
        'description',
        'customer',
        'location',
        'amount',
        'expense_date'
    ];

    // Each expense belongs to one type
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function type() {
        return $this->belongsTo(ExpensesType::class, 'expenses_type_id');
    }
}
