<?php

namespace App\Filament\Pages;

use App\Models\Bill;
use Filament\Pages\Page;
use App\Models\Classroom;
use Illuminate\Support\Str;
use Filament\Actions\Action;
use App\Exports\ExpenseExport;
use App\Models\FinanceCategory;

use App\Exports\BillReportExport;
use Filament\Forms\Components\Grid;

use App\Exports\FinanceReportExport;
use App\Exports\GeneralIncomeExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GeneralExpenseExport;
use Filament\Forms\Components\Select;
use App\Exports\TotalBillPerClassExport;
use Filament\Forms\Components\DatePicker;
use App\Exports\TotalPemasukanSiswaExport;
use Illuminate\Support\Facades\Notification;

class ReportCenter extends Page
{
    protected static string $view = 'filament.pages.report-center';
    protected static ?string $navigationGroup = 'Laporan Keuangan';
    protected static ?string $title = 'Pusat Laporan';
    protected static ?int $navigationSort = 2;

    public function exportTagihan(): Action
    {
        return Action::make('exportTagihan')
            ->label('Export Tagihan')
            ->icon('heroicon-s-document-arrow-down')
            ->form($this->exportForm())
            ->action(function (array $data) {

                $classroomId = ($data['classroom_id'] == 'all') ? null : $data['classroom_id'];

                return Excel::download(
                    new BillReportExport(
                        $data['start_date'] ?? null,
                        $data['end_date'] ?? null,
                        $data['category_ids'] ?? null,
                        $classroomId
                    ),
                    'tagihan-siswa.xlsx'
                );
            })
            ->modalSubmitActionLabel('Simpan')
            ->color('success');
    }

    public function exportTotalTagihanPerKelas(): Action
    {
        return Action::make('exportTotalTagihanPerKelas')
            ->label('Export Total Tagihan Per Kelas')
            ->icon('heroicon-s-document-arrow-down')
            ->form([
                Grid::make(2)->schema([
                    DatePicker::make('start_date')
                        ->label('Dari Tanggal'),

                    DatePicker::make('end_date')
                        ->label('Sampai Tanggal'),
                ]),
            ])
            ->action(function (array $data) {
                return Excel::download(
                    new TotalBillPerClassExport(
                        $data['start_date'] ?? null,
                        $data['end_date'] ?? null
                    ),
                    'total-tagihan-siswa.xlsx'
                );
            })
            ->modalSubmitActionLabel('Simpan')
            ->color('info');
    }

    public function exportPemasukanTagihan(): Action
    {
        return Action::make('exportPemasukanTagihan')
            ->label('Export Pemasukan Tagihan')
            ->icon('heroicon-s-document-arrow-down')
            ->form($this->exportForm())
            ->action(function (array $data) {
                $classroomId = ($data['classroom_id'] == 'all') ? null : $data['classroom_id'];
                return Excel::download(
                    new FinanceReportExport(
                        $data['start_date'] ?? null,
                        $data['end_date'] ?? null,
                        $data['categories'] ?? null,
                        $classroomId
                    ),
                    'pemasukan-tagihan.xlsx'
                );
            })
            ->modalSubmitActionLabel('Simpan')
            ->color('success');
    }

    public function exportTotalPemasukanSiswa(): Action
    {
        return Action::make('exportTotalPemasukanSiswa')
            ->label('Export Total Pemasukan Siswa')
            ->icon('heroicon-s-document-arrow-down')
            ->form([
                \Filament\Forms\Components\Grid::make(2)->schema([
                    \Filament\Forms\Components\DatePicker::make('start_date')
                        ->label('Dari Tanggal'),

                    \Filament\Forms\Components\DatePicker::make('end_date')
                        ->label('Sampai Tanggal'),
                ])
            ])
            ->action(function (array $data) {
                return \Maatwebsite\Excel\Facades\Excel::download(
                    new \App\Exports\TotalPemasukanSiswaExport(
                        $data['start_date'] ?? null,
                        $data['end_date'] ?? null
                    ),
                    'total-pemasukan-siswa.xlsx'
                );
            })
            ->modalSubmitActionLabel('Simpan')
            ->color('info');
    }

    public function exportKeuangan(): Action
    {
        return Action::make('exportKeuangan')
            ->label('Export Keuangan')
            ->icon('heroicon-s-document-arrow-down')
            ->form([
                Grid::make(2)->schema([
                    DatePicker::make('start_date')->label('Dari Tanggal'),
                    DatePicker::make('end_date')->label('Sampai Tanggal'),
                ])
            ])
            ->action(function (array $data) {
                return Excel::download(
                    new GeneralExpenseExport(
                        $data['start_date'] ?? null,
                        $data['end_date'] ?? null
                    ),
                    'laporan-keuangan.xlsx'
                );
            })
            ->modalSubmitActionLabel('Simpan')
            ->color('success');
    }

    public function exportPemasukanNonTagihan(): Action
    {
        return Action::make('exportPemasukanNonTagihan')
            ->label('Export Pemasukan Non Tagihan')
            ->icon('heroicon-s-currency-dollar')
            ->form([
                Grid::make(2)->schema([
                    DatePicker::make('start_date')->label('Dari Tanggal'),
                    DatePicker::make('end_date')->label('Sampai Tanggal'),
                ])
            ])
            ->action(function (array $data) {
                return Excel::download(
                    new GeneralIncomeExport(
                        $data['start_date'] ?? null,
                        $data['end_date'] ?? null
                    ),
                    'pemasukan-non-tagihan.xlsx'
                );
            })
            ->modalSubmitActionLabel('Simpan')
            ->color('success');
    }

    public function exportPengeluaran(): Action
    {
        return Action::make('exportPengeluaran')
            ->label('Export Pengeluaran')
            ->icon('heroicon-s-arrow-trending-down')
            ->form([
                Grid::make(2)->schema([
                    DatePicker::make('start_date')->label('Dari Tanggal'),
                    DatePicker::make('end_date')->label('Sampai Tanggal'),
                ])
            ])
            ->action(function (array $data) {
                return Excel::download(
                    new ExpenseExport(
                        $data['start_date'] ?? null,
                        $data['end_date'] ?? null
                    ),
                    'pengeluaran.xlsx'
                );
            })
            ->modalSubmitActionLabel('Simpan')
            ->color('danger');
    }

    protected function exportForm(): array
    {
        $opsiKelas = Classroom::all()
            ->mapWithKeys(fn($c) => [
                $c->id => "{$c->kelas} {$c->name}"
            ])
            ->toArray();

        return [
            Grid::make(2)->schema([
                Select::make('classroom_id')
                    ->label('Kelas')
                    ->options($opsiKelas)
                    ->required(),

                Select::make('category_ids')
                    ->label('Jenis Tagihan')
                    ->multiple()
                    ->searchable()
                    ->options(
                        FinanceCategory::where('type', 'income')
                            ->get()
                            ->mapWithKeys(function ($category) {
                                $ids = $category->classroom_ids ?? [];

                                $kelas = Classroom::whereIn('id', $ids)
                                    ->get()
                                    ->map(fn($c) => "{$c->kelas} {$c->name}")
                                    ->implode(', ');

                                return [
                                    $category->id => Str::title("{$category->name} - {$kelas}")
                                ];
                            })
                            ->toArray()
                    )
                    ->nullable(),

                DatePicker::make('start_date')->label('Dari Tanggal'),
                DatePicker::make('end_date')->label('Sampai Tanggal'),
            ]),
        ];
    }
}
