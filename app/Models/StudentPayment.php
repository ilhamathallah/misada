<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\SubPayment;

class StudentPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'discount_id',
        'bill_ids',
        'method',
        'total_amount',
        'paid_amount',
        'payment_date',
        'reason',
        'note',
        'sum',
        'bill_names_index',
        'receipt_number'
    ];

    protected $casts = [
        'payment_date' => 'date',
        'paid_amount' => 'integer',
        'bill_ids' => 'array',
    ];

    protected $appends = ['bills', 'bill_names', 'terbilang'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function discount()
    {
        return $this->belongsTo(StudentDiscount::class, 'discount_id');
    }

    public function studentProfile()
    {
        return $this->belongsTo(StudentProfile::class, 'student_id', 'user_id');
    }

    public function bills()
    {
        return $this->belongsToMany(Bill::class, 'bill_student_payments');
    }

    public function subPayments()
    {
        return $this->hasMany(SubPayment::class);
    }

    public function allocatePayment(): void
    {
        // Clear old allocations for this payment
        SubPayment::where('student_payment_id', $this->id)->delete();
    
        $billIds = $this->bill_ids ?? [];
        if (!is_array($billIds)) {
            $billIds = json_decode($billIds, true) ?? [];
        }
    
        // Get bills, oldest due date first
        $bills = Bill::whereIn('id', $billIds)
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->get();
    
        $remaining = (int) $this->paid_amount;
    
        foreach ($bills as $bill) {
            if ($remaining <= 0) break;
    
            // How much others already paid for this bill
            $alreadyPaid = SubPayment::where('bill_id', $bill->id)
                ->where('student_payment_id', '!=', $this->id)
                ->sum('allocated_amount');
    
            // What this bill still needs
            $debt = max($bill->amount - $alreadyPaid, 0);
    
            // Don't allocate more than what's owed or what's left
            $allocate = min($remaining, $debt);
    
            if ($allocate > 0) {
                SubPayment::create([
                    'student_payment_id' => $this->id,
                    'bill_id'            => $bill->id,
                    'allocated_amount'   => $allocate,
                ]);
            }
    
            $remaining -= $allocate;
        }
    }

    public function getBillsAttribute()
    {
        $ids = $this->bill_ids;

        if (empty($ids)) {
            return collect();
        }

        if (!is_array($ids)) {
            $ids = json_decode($ids, true) ?? [];
        }

        return Bill::whereIn('id', $ids)->get();
    }

    public function getBillNamesAttribute()
    {
        return $this->bills->pluck('name')->join(', ');
    }


    /**
     * STATUS (KOSONG kalau tidak ada bill_ids)
     */
    public function getStatusAttribute()
    {
        // Jika tidak ada bill_ids → status kosong
        if (empty($this->bill_ids)) {
            return "";
        }

        $bills = $this->bills;

        if ($bills->isEmpty()) {
            return "";
        }

        $totalTagihan = $bills->sum('amount');
        $totalBayar   = (int) $this->paid_amount;

        if ($totalBayar === 0) return 'Belum Lunas';
        if ($totalBayar < $totalTagihan) return 'Kurang';
        if ($totalBayar == $totalTagihan) return 'Lunas';
        if ($totalBayar > $totalTagihan) return 'Lebih';

        return "";
    }

    public function getDueDateAttribute()
    {
        return $this->bills->min('tanggal_jatuh_tempo');
    }

    public function getSisaKekuranganAttribute()
    {
        return max(($this->total_amount ?? 0) - ($this->paid_amount ?? 0), 0);
    }

    public static function findByBill($billId)
    {
        return self::whereJsonContains('bill_ids', $billId)->first();
    }

    public static function allByBill($billId)
    {
        return self::whereJsonContains('bill_ids', $billId)->get();
    }

    public static function totalPaidForBill($billId)
    {
        return self::whereJsonContains('bill_ids', $billId)->sum('paid_amount');
    }

    protected static function booted()
    {
        static::creating(function ($payment) {
            if (empty($payment->receipt_number)) {
                $payment->receipt_number = 'KW-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
            }
        });

        static::saving(function ($model) {
            $model->refreshBillNamesIndex();
        });

        static::saved(function ($payment) {
            $payment->allocatePayment();
        
            // Refresh status for each bill
            $billIds = $payment->bill_ids ?? [];
            if (!is_array($billIds)) {
                $billIds = json_decode($billIds, true) ?? [];
            }
        
            foreach ($billIds as $billId) {
                $bill = Bill::find($billId);
                if ($bill) {
                    $bill->refreshStatus();
                }
            }
        });
    }

    public function refreshBillNamesIndex()
    {
        $ids = $this->bill_ids;

        if (!is_array($ids)) {
            $ids = json_decode($ids, true) ?? [];
        }

        if (empty($ids)) {
            $this->bill_names_index = null;
            return;
        }

        $names = \App\Models\Bill::whereIn('id', $ids)
            ->pluck('nama_tagihan')
            ->map(fn($n) => strtolower($n))
            ->implode(' | ');

        $this->bill_names_index = $names;
    }

    /**
     * TERBILANG
     */
    public function getTerbilangAttribute()
    {
        $angka = $this->paid_amount ?? 0;

        if ($angka == 0) {
            return null;
        }

        return $this->angkaKeTerbilang($angka);
    }

    private function angkaKeTerbilang($angka)
    {
        $huruf = [
            "",
            "Satu",
            "Dua",
            "Tiga",
            "Empat",
            "Lima",
            "Enam",
            "Tujuh",
            "Delapan",
            "Sembilan",
            "Sepuluh",
            "Sebelas"
        ];

        if ($angka < 12) {
            return $huruf[$angka];
        } elseif ($angka < 20) {
            return $huruf[$angka - 10] . " Belas";
        } elseif ($angka < 100) {
            return $huruf[intval($angka / 10)] . " Puluh " . $huruf[$angka % 10];
        } elseif ($angka < 200) {
            return "Seratus " . $this->angkaKeTerbilang($angka - 100);
        } elseif ($angka < 1000) {
            return $huruf[intval($angka / 100)] . " Ratus " . $this->angkaKeTerbilang($angka % 100);
        } elseif ($angka < 2000) {
            return "Seribu " . $this->angkaKeTerbilang($angka - 1000);
        } elseif ($angka < 1000000) {
            return $this->angkaKeTerbilang(intval($angka / 1000)) . " Ribu " . $this->angkaKeTerbilang($angka % 1000);
        } elseif ($angka < 1000000000) {
            return $this->angkaKeTerbilang(intval($angka / 1000000)) . " Juta " . $this->angkaKeTerbilang($angka % 1000000);
        }

        return "";
    }
}
