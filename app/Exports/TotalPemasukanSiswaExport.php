<?php

namespace App\Exports;

use App\Models\Bill;
use App\Models\Classroom;
use App\Models\StudentPayment;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class TotalPemasukanSiswaExport implements
    FromCollection,
    WithHeadings,
    WithEvents,
    ShouldAutoSize
{
    protected $startDate;
    protected $endDate;

    public function __construct($startDate = null, $endDate = null)
    {
        $this->startDate = $startDate;
        $this->endDate   = $endDate;
    }

    public function collection(): Collection
    {
        $payments = StudentPayment::with('studentProfile.classroom', 'bills')
            ->when($this->startDate && $this->endDate, function ($q) {
                $q->whereBetween('created_at', [$this->startDate, $this->endDate]);
            })
            ->get();

        $pemasukanGrouped = $payments->groupBy(function ($p) {
            $kelas = $p->studentProfile->classroom;
            $kelasName = $kelas ? "{$kelas->kelas} {$kelas->name}" : 'N/A';
            $jenis = $p->bills->pluck('nama_tagihan')->join(', ') ?: 'LAINNYA';
            return $kelasName . '|' . $jenis;
        });

        $finalData = collect();
        $classrooms = Classroom::with('student')->get();

        foreach ($classrooms as $classroom) {

            $kelasName = ucwords(strtolower("{$classroom->kelas} {$classroom->name}"));
            $studentIds = $classroom->student->pluck('id');

            $billTypes = Bill::whereIn('student_profile_id', $studentIds)
                ->select('nama_tagihan')
                ->distinct()
                ->pluck('nama_tagihan');

            foreach ($billTypes as $jenis) {

            $jenis = ucwords(strtolower($jenis));

                $key = $kelasName . '|' . $jenis;

                // TOTAL TAGIHAN
                $totalTagihan = Bill::whereIn('student_profile_id', $studentIds)
                    ->where('nama_tagihan', $jenis)
                    ->when($this->startDate && $this->endDate, function ($q) {
                        $q->whereBetween('tanggal_jatuh_tempo', [
                            $this->startDate,
                            $this->endDate
                        ]);
                    })
                    ->sum('amount') ?? 0;

                // TOTAL PEMASUKAN
                $totalPemasukan = isset($pemasukanGrouped[$key])
                    ? $pemasukanGrouped[$key]->sum('total_amount')
                    : 0;

                $totalTagihan   = (float) ($totalTagihan ?? 0);
                $totalPemasukan = (float) ($totalPemasukan ?? 0);

                $sisaTagihan = (float) ($totalTagihan - $totalPemasukan);

                $finalData->push([
                    'kelas_tagihan'   => $kelasName,
                    'jenis_tagihan'   => $jenis,
                    'nominal_tagihan' => $totalTagihan,
                    'spasi1'          => '',
                    'kelas_masuk'     => $kelasName,
                    'jenis_masuk'     => $jenis,
                    'nominal_masuk'   => $totalPemasukan,
                    'spasi2'          => '',
                    'sisa'            => $sisaTagihan
                ]);
            }
        }

        return $finalData;
    }

    public function headings(): array
    {
        return [
            'Kelas',
            'Jenis Tagihan',
            'Total',
            '',
            'Kelas',
            'Jenis Pemasukan',
            'Total',
            '',
            'Sisa Tagihan'
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();
                $sheet->insertNewRowBefore(1, 3);
                $highestRow = $sheet->getHighestRow();

                $periodeText = $this->startDate && $this->endDate
                    ? date('d M Y', strtotime($this->startDate)) .
                    ' s/d ' .
                    date('d M Y', strtotime($this->endDate))
                    : 'Semua Periode';

                // ================= JUDUL =================
                $sheet->mergeCells('A1:C1');
                $sheet->setCellValue('A1', 'TOTAL TAGIHAN SISWA');

                $sheet->mergeCells('A2:C2');
                $sheet->setCellValue('A2', $periodeText);

                $sheet->mergeCells('E1:I1');
                $sheet->setCellValue('E1', 'TOTAL PEMASUKAN TAGIHAN SISWA');

                $sheet->mergeCells('E2:I2');
                $sheet->setCellValue('E2', $periodeText);

                $sheet->getStyle('A1:I2')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER
                    ]
                ]);

                // ================= HEADER STYLE =================
                $headerStyle = [
                    'font' => ['bold' => true],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN
                        ]
                    ]
                ];

                $sheet->getStyle('A4:C4')->applyFromArray($headerStyle);
                $sheet->getStyle('E4:G4')->applyFromArray($headerStyle);
                $sheet->getStyle('I4:I4')->applyFromArray($headerStyle);

                // ================= DATA BORDER =================

                // KIRI (A-C)
                $sheet->getStyle("A5:C{$highestRow}")
                    ->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // KANAN BAGIAN TOTAL (E-G)
                $sheet->getStyle("E5:G{$highestRow}")
                    ->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // SISA TAGIHAN SAJA (I)
                $sheet->getStyle("I5:I{$highestRow}")
                    ->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // ================= FORMAT RUPIAH =================
                $sheet->getStyle("C5:C{$highestRow}")
                    ->getNumberFormat()
                    ->setFormatCode('"Rp." #,##0');

                $sheet->getStyle("G5:G{$highestRow}")
                    ->getNumberFormat()
                    ->setFormatCode('"Rp." #,##0');

                $sheet->getStyle("I5:I{$highestRow}")
                    ->getNumberFormat()
                    ->setFormatCode('"Rp." #,##0');

                // ================= ALIGNMENT =================
                $sheet->getStyle("C5:C{$highestRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle("G5:G{$highestRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle("I5:I{$highestRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                for ($row = 5; $row <= $highestRow; $row++) {

                    if ($sheet->getCell("G{$row}")->getValue() === null) {
                        $sheet->setCellValue("G{$row}", 0);
                    }

                    if ($sheet->getCell("I{$row}")->getValue() === null) {
                        $sheet->setCellValue("I{$row}", 0);
                    }
                }

                // Spasi kolom
                $sheet->getColumnDimension('D')->setWidth(3);
                $sheet->getColumnDimension('H')->setWidth(3);
            },
        ];
    }
}
