<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nis',
        'gender',
        'classroom_id',
        'generation',
        'is_active',
        'photo',
        'parent_phones',
    ];

    protected $casts = [
        'parent_phones' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    protected static function booted()
    {
        static::saved(function ($payment) {
            foreach ($payment->bills as $bill) {
                $bill->refreshStatus();
            }
        });
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'student_profile_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(
            StudentPayment::class,
            'student_id',
            'user_id'
        );
    }
}
