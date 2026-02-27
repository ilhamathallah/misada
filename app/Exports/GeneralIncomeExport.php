<?php

namespace App\Exports;

use App\Models\GeneralIncome;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;

class GeneralIncomeExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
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
     * DATA
     * =============================
     */
    public function collection()
    {
        return GeneralIncome::when(
            $this->startDate && $this->endDate,
            fn($q) => $q->whereBetween('income_date', [
                $this->startDate,
                $this->endDate,
            ])
        )
            ->orderBy('income_date')
            ->get();
    }

    /**
     * =============================
     * MAP (JANGAN FORMAT RUPIAH)
     * =============================
     */
    public function map($row): array
    {
        return [
            $row->income_date
                ? $row->income_date->format('d-m-Y')
                : '-',

            $row->name ?? '-',          // Nama pemasukan
            (float) $row->amount,          // ANGKA MURNI
            $row->description ?? '-',   // Catatan
        ];
    }

    /**
     * =============================
     * HEADER
     * =============================
     */
    public function headings(): array
    {
        return [
            'Tanggal',
            'Nama Pemasukan',
            'Jumlah',
            'Catatan',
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
                $lastColumn = $sheet->getHighestColumn();
                $lastRow    = $sheet->getHighestRow();

                /**
                 * =============================
                 * TAMBAH 3 BARIS (JUDUL + PERIODE)
                 * =============================
                 */
                $sheet->insertNewRowBefore(1, 3);

                // ===== JUDUL =====
                $sheet->mergeCells("A1:{$lastColumn}1");
                $sheet->setCellValue('A1', 'LAPORAN PEMASUKAN NON TAGIHAN');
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
                $sheet->mergeCells("A2:{$lastColumn}2");
                $periode = $this->startDate && $this->endDate
                    ? date('d M Y', strtotime($this->startDate)) .
                    ' s/d ' .
                    date('d M Y', strtotime($this->endDate))
                    : 'Semua Periode';

                $sheet->setCellValue('A2', $periode);
                $sheet->getStyle('A2')->applyFromArray([
                    'alignment' => [
                        'horizontal' => 'center',
                    ],
                ]);

                /**
                 * =============================
                 * HEADER STYLE
                 * =============================
                 */
                $sheet->getStyle("A4:{$lastColumn}4")->applyFromArray([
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
                 * DATA STYLE
                 * =============================
                 */
                $dataStartRow = 5;
                $dataEndRow   = $lastRow;

                $sheet->getStyle("A{$dataStartRow}:{$lastColumn}{$dataEndRow}")
                    ->applyFromArray([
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
                 * FORMAT RUPIAH
                 * =============================
                 */
                $sheet->getStyle("C{$dataStartRow}:C{$dataEndRow}")
                    ->getNumberFormat()
                    ->setFormatCode('"Rp." #,##0');

                /**
                 * =============================
                 * ALIGNMENT
                 * =============================
                 */
                $sheet->getStyle("A{$dataStartRow}:A{$dataEndRow}")
                    ->getAlignment()
                    ->setHorizontal('center');

                $sheet->getStyle("C{$dataStartRow}:C{$dataEndRow}")
                    ->getAlignment()
                    ->setHorizontal('right');
            },
        ];
    }
}
