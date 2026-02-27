<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillStudentPayment extends Model
{
    protected $table = 'bill_student_payments';

    protected $fillable = [
        'bill_id',
        'student_payment_id',
        'amount',
    ];
}
