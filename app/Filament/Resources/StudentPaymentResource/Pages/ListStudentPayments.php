<?php

namespace App\Filament\Resources\StudentPaymentResource\Pages;

use Filament\Forms;
use Filament\Actions;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Classroom;
use App\Models\FinanceCategory;
use Filament\Forms\Components\Grid;
use App\Exports\FinanceReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\StudentPaymentResource;

class ListStudentPayments extends ListRecords
{
    protected static string $resource = StudentPaymentResource::class;

    /**
     * ========================================
     * FIX: CUSTOM SEARCH BIAR BISA NYARI
     * - nama siswa
     * - total_amount
     * - method
     * - tanggal
     * - nama kategori pembayaran (relasi bills)
     * ========================================
     */
    protected function modifyTableQuery(Builder $query): Builder
    {
        $search = request()->query('tableSearch');

        if ($search) {
            $query->where(function ($q) use ($search) {
                // cari nama siswa
                $q->whereHas('student', function ($s) use ($search) {
                    $s->where('name', 'like', "%{$search}%");
                });

                // cari total, method, tanggal
                $q->orWhere('total_amount', 'like', "%{$search}%")
                    ->orWhere('method', 'like', "%{$search}%")
                    ->orWhere('created_at', 'like', "%{$search}%");

                // cari nama kategori pembayaran (nama bills)
                // $q->orWhereHas('bills', function ($b) use ($search) {
                //     $b->where('name', 'like', "%{$search}%");
                // });
            });
        }

        // include relasi biar tidak error N+1
        return $query->with(['student', 'bills']);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Pembayaran')
                ->icon('heroicon-s-wallet'),

            Actions\Action::make('export_excel')
                ->label('Export')
                ->color('success')
                ->icon('heroicon-s-document-arrow-down')
                ->form([
                    Grid::make(2)
                        ->schema([
                            DatePicker::make('startDate')
                                ->label('Tanggal Mulai')
                                ->required(),

                            DatePicker::make('endDate')
                                ->label('Tanggal Selesai')
                                ->required(),

                            Select::make('categories')
                                ->label('Kategori Pembayaran')
                                ->multiple()
                                ->searchable()
                                ->options(
                                    FinanceCategory::all()->mapWithKeys(function ($category) {
                                        $classNames = \App\Models\Classroom::whereIn('id', $category->classroom_ids ?? [])
                                            ->get()
                                            ->map(fn($c) => "{$c->kelas} {$c->name}")
                                            ->join(', ');

                                        return [
                                            $category->id => "{$category->name} - " . ($classNames ?: '-')
                                        ];
                                    })->toArray()
                                ),

                            Select::make('classroom_id')
                                ->label('Pilih Kelas')
                                ->searchable()
                                ->options(
                                    \App\Models\Classroom::all()->mapWithKeys(function ($classroom) {
                                        return [
                                            $classroom->id => "{$classroom->kelas} {$classroom->name}",
                                        ];
                                    })->toArray()
                                )
                                ->required(),
                        ])
                ])
                ->action(function (array $data) {
                    $startDate   = $data['startDate'];
                    $endDate     = $data['endDate'];
                    $categories  = $data['categories'] ?? [];
                    $classroomId = $data['classroom_id'];

                    $classroom = \App\Models\Classroom::find($classroomId);
                    $classroomName = $classroom
                        ? "{$classroom->kelas}_{$classroom->jenjang}_{$classroom->name}"
                        : 'semua_kelas';

                    $start = \Carbon\Carbon::parse($startDate)->format('d-m-Y');
                    $end   = \Carbon\Carbon::parse($endDate)->format('d-m-Y');

                    $classroomName = str_replace([' ', '/'], '_', strtolower($classroomName));
                    $fileName = "rekap_pembayaran_{$classroomName}_{$start}_sd_{$end}.xlsx";

                    return Excel::download(
                        new FinanceReportExport($startDate, $endDate, $categories, $classroomId),
                        $fileName
                    );
                })
        ];
    }
}
