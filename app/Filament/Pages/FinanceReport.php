<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\GeneralIncome;
use App\Models\StudentPayment;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GeneralExpenseExport;

class FinanceReport extends Page
{
    protected static ?string $navigationGroup = 'Laporan Keuangan';
    protected static string $view = 'filament.pages.finance-report';
    protected static ?string $title = 'Dashboard Keuangan';
    protected static ?int $navigationSort = 1;

    /** ================= FILTER ================= */
    public $startDate;
    public $endDate;
    public $categories = [];

    /** ================= TOTAL ================= */
    public $billTotal = 0;
    public $incomeTotal = 0;
    public $expenseTotal = 0;
    public $generalIncomeTotal = 0; // 🔥 INI YANG KEMARIN HILANG
    public $balance = 0;

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate   = now()->endOfMonth()->toDateString();

        $this->generateReport();
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['startDate', 'endDate'])) {
            $this->generateReport();
        }
    }

    /**
     * =============================
     * HITUNG SEMUA DATA KEUANGAN
     * =============================
     */
    public function generateReport()
    {
        /** ================= QUERY DASAR ================= */
        $studentPaymentQuery = StudentPayment::query();
        $generalIncomeQuery  = GeneralIncome::query();
        $expenseQuery        = Expense::query();
        $billQuery           = Bill::query();

        /** ================= FILTER TANGGAL ================= */
        if ($this->startDate) {
            $studentPaymentQuery->whereDate('created_at', '>=', $this->startDate);
            $generalIncomeQuery->whereDate('created_at', '>=', $this->startDate);
            $expenseQuery->whereDate('created_at', '>=', $this->startDate);
            $billQuery->whereDate('created_at', '>=', $this->startDate);
        }

        if ($this->endDate) {
            $studentPaymentQuery->whereDate('created_at', '<=', $this->endDate);
            $generalIncomeQuery->whereDate('created_at', '<=', $this->endDate);
            $expenseQuery->whereDate('created_at', '<=', $this->endDate);
            $billQuery->whereDate('created_at', '<=', $this->endDate);
        }

        /** ================= FILTER KATEGORI (OPTIONAL) ================= */
        if (!empty($this->categories)) {
            $studentPaymentQuery->whereHas('bill', function ($q) {
                $q->whereIn('finance_category_id', $this->categories);
            });
        }

        /** ================= HITUNG ================= */
        $incomeFromPayments = $studentPaymentQuery->sum('paid_amount');

        // 🔥 PEMASUKAN DANA KAS
        $this->generalIncomeTotal = $generalIncomeQuery->sum('amount');

        $this->billTotal    = $billQuery->sum('amount');
        $this->expenseTotal = $expenseQuery->sum('amount');

        // 🔥 TOTAL PEMASUKAN = SISWA + KAS
        $this->incomeTotal = $incomeFromPayments + $this->generalIncomeTotal;

        // 🔥 SALDO
        $this->balance = $this->incomeTotal - $this->expenseTotal;
    }

    /**
     * =============================
     * EXPORT EXCEL
     * =============================
     */
    public function exportGeneralExpense()
    {
        return Excel::download(
            new GeneralExpenseExport($this->startDate, $this->endDate),
            'Laporan_Pemasukan_dan_Pengeluaran_' . now()->format('Ymd_His') . '.xlsx'
        );
    }
}
