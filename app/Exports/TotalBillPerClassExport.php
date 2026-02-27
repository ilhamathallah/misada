<?php

namespace App\Exports;

use App\Models\Bill;
use App\Models\Classroom;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;

class TotalBillPerClassExport implements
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

    /**
     * =============================
     * DATA (4 KOLOM)
     * =============================
     */
    public function collection(): Collection
    {
        return Classroom::with('student')
            ->get()
            ->map(function ($classroom) {

                $query = Bill::whereIn(
                    'student_profile_id',
                    $classroom->student->pluck('id')
                );

                if ($this->startDate && $this->endDate) {
                    $query->whereBetween('tanggal_jatuh_tempo', [
                        $this->startDate,
                        $this->endDate,
                    ]);
                }

                return [
                    "{$classroom->kelas} {$classroom->name}", // A
                    '',                                        // B (merge)
                    $query->sum('amount'),                     // C (ISI UANG)
                    '',                                        // D (merge)
                ];
            });
    }

    /**
     * =============================
     * HEADER (4 KOLOM)
     * =============================
     */
    public function headings(): array
    {
        return [
            'Kelas',
            '',
            'Total Tagihan',
            '',
        ];
    }

    /**
     * =============================
     * STYLE EXCEL
     * =============================
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                /**
                 * =============================
                 * TAMBAH 3 BARIS (JUDUL + PERIODE)
                 * =============================
                 */
                $sheet->insertNewRowBefore(1, 3);

                // ===== JUDUL =====
                $sheet->mergeCells('A1:D1');
                $sheet->setCellValue('A1', 'TOTAL TAGIHAN SISWA ');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 14,
                    ],
                    'alignment' => [
                        'horizontal' => 'center',
                        'vertical'   => 'center',
                    ],
                ]);

                // ===== PERIODE =====
                $sheet->mergeCells('A2:D2');
                $periode = $this->startDate && $this->endDate
                    ? date('d M Y', strtotime($this->startDate)) .
                    ' s/d ' . date('d M Y', strtotime($this->endDate))
                    : 'Semua Periode';

                $sheet->setCellValue('A2', $periode);
                $sheet->getStyle('A2')->applyFromArray([
                    'alignment' => [
                        'horizontal' => 'center',
                    ],
                ]);

                /**
                 * =============================
                 * MERGE HEADER
                 * =============================
                 */
                $sheet->mergeCells('A4:B4');
                $sheet->mergeCells('C4:D4');

                $sheet->getStyle('A4:D4')->applyFromArray([
                    'font' => [
                        'bold' => true,
                    ],
                    'alignment' => [
                        'horizontal' => 'center',
                        'vertical'   => 'center',
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                        ],
                    ],
                ]);

                /**
                 * =============================
                 * DATA ROW
                 * =============================
                 */
                $dataStartRow = 5;
                $dataEndRow   = $sheet->getHighestRow();

                for ($row = $dataStartRow; $row <= $dataEndRow; $row++) {
                    $sheet->mergeCells("A{$row}:B{$row}");
                    $sheet->mergeCells("C{$row}:D{$row}");
                }

                $sheet->getStyle("A{$dataStartRow}:D{$dataEndRow}")->applyFromArray([
                    'alignment' => [
                        'vertical' => 'center',
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                        ],
                    ],
                ]);

                /**
                 * =============================
                 * FORMAT RUPIAH (FIX TOTAL)
                 * =============================
                 */
                $sheet->getStyle("C{$dataStartRow}:C{$dataEndRow}")
                    ->getNumberFormat()
                    ->setFormatCode('"Rp." #,##0.00');

                /**
                 * =============================
                 * ALIGNMENT
                 * =============================
                 */
                $sheet->getStyle("A{$dataStartRow}:B{$dataEndRow}")
                    ->getAlignment()
                    ->setHorizontal('center');

                $sheet->getStyle("C{$dataStartRow}:D{$dataEndRow}")
                    ->getAlignment()
                    ->setHorizontal('right');
            },
        ];
    }
}
