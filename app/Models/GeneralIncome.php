<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GeneralIncome extends Model
{
    use HasFactory;

    protected $fillable = [
        'finance_category_id',
        'name',
        'income_date',
        'amount',
        'description',
    ];

    protected $casts = [
        'income_date' => 'date',
        'amount' => 'float',
    ];

    /** RELASI KE KATEGORI */
    public function financeCategory()
    {
        return $this->belongsTo(FinanceCategory::class, 'finance_category_id');
    }
}
