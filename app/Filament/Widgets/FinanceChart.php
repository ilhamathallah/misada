<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FinanceChart extends ChartWidget
{
    protected static ?string $heading = 'Statistik Keuangan (Tahun Ajaran)';

    /**
     * Filter Tahun Ajaran
     */
    protected function getFilters(): ?array
    {
        $currentYear = now()->month >= 7
            ? now()->year
            : now()->year - 1;

        return collect(range($currentYear - 4, $currentYear))
            ->mapWithKeys(fn ($year) => [
                $year => "{$year} / " . ($year + 1),
            ])
            ->toArray();
    }

    protected function getData(): array
    {
        $year = $this->filter ?? (
            now()->month >= 7 ? now()->year : now()->year - 1
        );

        $startDate = Carbon::create($year, 7, 1);
        $endDate   = Carbon::create($year + 1, 6, 30);

        // Label JULI → JUNI
        $labels = [
            'Jul','Agu','Sep','Okt','Nov','Des',
            'Jan','Feb','Mar','Apr','Mei','Jun'
        ];

        /** ================= QUERY ================= */
        $studentIncomes = DB::table('student_payments')
            ->selectRaw('MONTH(created_at) as month, SUM(total_amount) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupByRaw('MONTH(created_at)')
            ->pluck('total', 'month');

        $generalIncomes = DB::table('general_incomes')
            ->selectRaw('MONTH(created_at) as month, SUM(amount) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupByRaw('MONTH(created_at)')
            ->pluck('total', 'month');

        $expenses = DB::table('expenses')
            ->selectRaw('MONTH(created_at) as month, SUM(amount) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupByRaw('MONTH(created_at)')
            ->pluck('total', 'month');

        $bills = DB::table('bills')
            ->selectRaw('MONTH(created_at) as month, SUM(amount) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupByRaw('MONTH(created_at)')
            ->pluck('total', 'month');

        /** ================= SUSUN DATA JUL–JUN ================= */
        $monthOrder = [7,8,9,10,11,12,1,2,3,4,5,6];

        $incomeData  = [];
        $expenseData = [];
        $billData    = [];

        foreach ($monthOrder as $month) {
            $incomeData[]  =
                ($studentIncomes[$month] ?? 0) +
                ($generalIncomes[$month] ?? 0);

            $expenseData[] = $expenses[$month] ?? 0;
            $billData[]    = $bills[$month] ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan',
                    'data' => $incomeData,
                    'fill' => true,
                    'tension' => 0.4,
                    'pointRadius' => 0,
                    'backgroundColor' => 'rgba(22, 163, 74, 0.3)',
                    'borderColor' => 'rgba(22, 163, 74, 1)',
                ],
                [
                    'label' => 'Pengeluaran',
                    'data' => $expenseData,
                    'fill' => true,
                    'tension' => 0.4,
                    'pointRadius' => 0,
                    'backgroundColor' => 'rgba(220, 38, 38, 0.3)',
                    'borderColor' => 'rgba(220, 38, 38, 1)',
                ],
                [
                    'label' => 'Tagihan',
                    'data' => $billData,
                    'fill' => true,
                    'tension' => 0.4,
                    'pointRadius' => 0,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.3)',
                    'borderColor' => 'rgba(59, 130, 246, 1)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
