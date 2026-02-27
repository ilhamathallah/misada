<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class SubPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_payment_id',
        'bill_id',
        'allocated_amount',
    ];

    public function studentPayment()
    {
        return $this->belongsTo(StudentPayment::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }
}