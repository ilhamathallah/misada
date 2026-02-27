<?php

namespace App\Exports;

use Carbon\Carbon;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\FinanceCategory;
use App\Models\StudentProfile;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class BillReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithEvents
{
    protected $startDate;
    protected $endDate;
    protected $classroomId;
    protected $categoryIds;

    protected $students;
    protected $rowNumber = 1;

    public function __construct($startDate = null, $endDate = null, $categoryIds = null, $classroomId = null)
    {
        $this->startDate    = $startDate;
        $this->endDate      = $endDate;
        $this->categoryIds  = $categoryIds;
        $this->classroomId  = $classroomId;
    }

    public function collection()
    {
        $this->students = StudentProfile::with(['user', 'classroom', 'bills'])
            ->when($this->classroomId, fn($q) => $q->where('classroom_id', $this->classroomId))
            ->get();

        return $this->students;
    }

    public function map($student): array
    {
        $months = [
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
        ];

        $row = [
            $this->rowNumber++,
            $student->user->name ?? '-',
            $student->gender ?? '-',
            $student->nis ?? '-',
        ];

        foreach ($months as $monthNum => $monthName) {
            $bills = $student->bills
                ->filter(fn($bill) => Carbon::parse($bill->tanggal_jatuh_tempo)->month === $monthNum)
                ->filter(function ($bill) {
                    if ($this->startDate && Carbon::parse($bill->tanggal_jatuh_tempo)->lt($this->startDate)) return false;
                    if ($this->endDate && Carbon::parse($bill->tanggal_jatuh_tempo)->gt($this->endDate)) return false;

                    if (!empty($this->categoryIds)) {
                        if (empty($bill->category_ids)) return false;
                        $match = false;
                        foreach ($this->categoryIds as $cid) {
                            if (in_array((int)$cid, $bill->category_ids)) {
                                $match = true;
                                break;
                            }
                        }
                        if (!$match) return false;
                    }

                    return true;
                });

            $total = $bills->sum('amount');
            $row[] = $this->formatRupiah($total);
        }

        return $row;
    }

    public function headings(): array
    {
        $months = [
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni'
        ];

        return array_merge(
            ['No', 'Nama Siswa', 'L/P', 'NIS'],
            $months
        );
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->insertNewRowBefore(1, 5);

                $highestColumn = $sheet->getHighestColumn();

                // Kolom A ("No") jangan terlalu lebar
                $sheet->getColumnDimension('A')->setAutoSize(false);
                $sheet->getColumnDimension('A')->setWidth(5);

                // Baris 1 - Judul
                $sheet->setCellValue('A1', 'LAPORAN TAGIHAN SISWA');
                $sheet->mergeCells("A1:{$highestColumn}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // Baris 2 - Kelas
                $kelasText = 'Kelas: ';
                if ($this->classroomId) {
                    $classroom = Classroom::find($this->classroomId);
                    $kelasText .= $classroom ? trim("{$classroom->kelas} {$classroom->name}") : '-';
                } else {
                    $kelasText .= 'Semua Kelas';
                }

                $sheet->setCellValue('A2', $kelasText);
                $sheet->mergeCells("A2:{$highestColumn}2");
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // Baris 3 - Periode
                $periodeText = ($this->startDate && $this->endDate)
                    ? Carbon::parse($this->startDate)->format('d-m-Y') . ' s/d ' . Carbon::parse($this->endDate)->format('d-m-Y')
                    : 'Semua Periode';

                $sheet->setCellValue('A3', "Periode: {$periodeText}");
                $sheet->mergeCells("A3:{$highestColumn}3");
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);
                
                // Kategori (Baris 4)
                $kategoriText = 'Kategori: ';

                if (!empty($this->categoryIds)) {
                    $kategoriList = \App\Models\FinanceCategory::whereIn('id', $this->categoryIds)->get();

                    $kategoriText .= $kategoriList->map(function ($cat) {
                        $classroomIds = is_array($cat->classroom_ids)
                            ? $cat->classroom_ids
                            : (json_decode($cat->classroom_ids, true) ?? []);

                        $classroomNames = \App\Models\Classroom::whereIn('id', $classroomIds)
                            ->get()
                            ->map(fn($c) => "{$c->kelas} {$c->name}")
                            ->implode(', ');

                        return "{$cat->name} ({$classroomNames})";
                    })->implode(', ');
                } else {
                    $kategoriText .= 'Semua Kategori';
                }

                $sheet->setCellValue('A4', $kategoriText);
                $sheet->mergeCells("A4:{$highestColumn}4");
                $sheet->getStyle('A4')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // Header
                $sheet->getStyle("A5:{$highestColumn}5")->applyFromArray([
                    'font' => ['bold' => true],
                ]);

                // Total per bulan (Baris setelah data)
                $lastRow = $sheet->getHighestRow();
                $rowTotal = $lastRow + 2;
                $sheet->setCellValue("A{$rowTotal}", "TOTAL TAGIHAN PER BULAN");
                $sheet->getStyle("A{$rowTotal}")->applyFromArray([
                    'font' => ['bold' => true],
                ]);

                $colStart = 5; // Kolom E
                $monthsIndex = [7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6];

                foreach ($monthsIndex as $i => $monthNum) {
                    $colLetter = Coordinate::stringFromColumnIndex($colStart + $i);
                    $totalBulan = 0;

                    foreach ($this->students as $student) {
                        $bills = $student->bills
                            ->filter(fn($bill) => Carbon::parse($bill->tanggal_jatuh_tempo)->month === $monthNum)
                            ->filter(function ($bill) {
                                if ($this->startDate && Carbon::parse($bill->tanggal_jatuh_tempo)->lt($this->startDate)) return false;
                                if ($this->endDate && Carbon::parse($bill->tanggal_jatuh_tempo)->gt($this->endDate)) return;
                                if ($this->endDate && Carbon::parse($bill->tanggal_jatuh_tempo)->gt($this->endDate)) return false;

                                if (!empty($this->categoryIds)) {
                                    if (empty($bill->category_ids)) return false;
                                    $match = false;
                                    foreach ($this->categoryIds as $cid) {
                                        if (in_array((int)$cid, $bill->category_ids)) {
                                            $match = true;
                                            break;
                                        }
                                    }
                                    if (!$match) return false;
                                }

                                return true;
                            });

                        $totalBulan += $bills->sum('amount');
                    }

                    $sheet->setCellValue("{$colLetter}{$rowTotal}", $this->formatRupiah($totalBulan));
                }
            }
        ];
    }

    protected function formatRupiah($number): string
    {
        if ($number <= 0) {
            return "Rp 0,00";
        }
        return "Rp " . number_format($number, 2, ',', '.');
    }
}
