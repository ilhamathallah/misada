<?php

namespace App\Exports;

use Carbon\Carbon;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\StudentProfile;
use App\Models\FinanceCategory;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinanceReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithEvents
{
    protected $startDate;
    protected $endDate;
    protected $categoryIds;
    protected $classroomId;
    protected $rows;
    protected $rowNumber = 1;

    public function __construct($startDate = null, $endDate = null, $categoryIds = null, $classroomId = null)
    {
        $this->startDate   = $startDate;
        $this->endDate     = $endDate;
        $this->categoryIds = $categoryIds;
        $this->classroomId = $classroomId;
    }

    public function collection()
    {
        $this->rows = StudentProfile::with([
            'user',
            'classroom',
            'payments.bills' => function ($q) {
                if ($this->startDate) $q->whereDate('tanggal_jatuh_tempo', '>=', $this->startDate);
                if ($this->endDate)   $q->whereDate('tanggal_jatuh_tempo', '<=', $this->endDate);
                if (!empty($this->categoryIds)) {
                    $q->where(function ($query) {
                        foreach ($this->categoryIds as $id) {
                            $query->orWhereJsonContains('category_ids', (int) $id);
                        }
                    });
                }
            }
        ])
            ->when($this->classroomId, fn($q) => $q->where('classroom_id', $this->classroomId))
            ->get();

        return $this->rows;
    }

    public function map($student): array
    {
        $months = [7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember', 1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni'];
        $paymentsPerMonth = [];

        foreach ($months as $num => $month) {
            // Ambil SEMUA payment siswa yang berkaitan dengan bill di bulan ini
            $relevantPayments = collect($student->payments ?? [])->filter(function ($p) use ($num) {
                return collect($p->bills)->contains(fn($b) => Carbon::parse($b->tanggal_jatuh_tempo)->month === $num);
            });

            $totalDibayarFiltered = 0;
            $paymentDates = [];

            foreach ($relevantPayments as $payment) {
                // Filter pembayaran berdasarkan tanggal input user (startDate & endDate)
                // Kita cek tanggal bayarnya, bukan tanggal jatuh temponya
                $tglBayar = Carbon::parse($payment->payment_date ?? $payment->created_at);

                $isValidDate = true;
                if ($this->startDate && $tglBayar->lt(Carbon::parse($this->startDate)->startOfDay())) $isValidDate = false;
                if ($this->endDate && $tglBayar->gt(Carbon::parse($this->endDate)->endOfDay())) $isValidDate = false;

                if ($isValidDate) {
                    // Hitung porsi bayar untuk bill di bulan ini saja
                    $totalSemuaBillInPayment = collect($payment->bills)->sum('amount');
                    $billBulanIni = collect($payment->bills)->filter(fn($b) => Carbon::parse($b->tanggal_jatuh_tempo)->month === $num)->sum('amount');

                    if ($totalSemuaBillInPayment > 0) {
                        $portion = $payment->paid_amount * ($billBulanIni / $totalSemuaBillInPayment);
                        $totalDibayarFiltered += $portion;
                        $paymentDates[] = $tglBayar->format('j/n/y');
                    }
                }
            }

            $display = $totalDibayarFiltered > 0 ? 'Rp' . number_format($totalDibayarFiltered, 0, ',', '.') : 'Rp0';
            $dates = count($paymentDates) > 0 ? implode(', ', array_unique($paymentDates)) : '-';

            $paymentsPerMonth[] = $display;
            $paymentsPerMonth[] = $dates;
        }

        return array_merge([
            $this->rowNumber++,
            ucwords(strtolower((string) ($student->user->name ?? '-'))),
            (string) ($student->nis ?? '-'),
            (string) ($student->gender ?? '-'),
        ], $paymentsPerMonth);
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

        $headings = ['No', 'Nama Siswa', 'NIS', 'L/P'];

        foreach ($months as $m) {
            $headings[] = $m;
            $headings[] = "Tgl";
        }

        return $headings;
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true, 'size' => 12]]];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestColumn = $sheet->getHighestColumn();

                $sheet->insertNewRowBefore(1, 6);

                // ðŸŸ¢ Judul
                $sheet->setCellValue('A1', 'LAPORAN KEUANGAN SISWA');
                $sheet->mergeCells("A1:{$highestColumn}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // ðŸŸ¢ Kelas
                if ($this->classroomId) {
                    $classroom = Classroom::find($this->classroomId);
                    $kelas = $classroom ? "Kelas: {$classroom->kelas} {$classroom->name}" : 'Kelas: -';
                } else {
                    $kelas = 'Kelas: Semua Kelas';
                }
                $sheet->setCellValue('A2', $kelas);
                $sheet->mergeCells("A2:{$highestColumn}2");
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // ðŸŸ¢ Periode
                $periode = ($this->startDate && $this->endDate)
                    ? Carbon::parse($this->startDate)->format('d-m-Y') . ' s/d ' . Carbon::parse($this->endDate)->format('d-m-Y')
                    : 'Semua Periode';
                $sheet->setCellValue('A3', "Periode: {$periode}");
                $sheet->mergeCells("A3:{$highestColumn}3");
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // ðŸŸ¢ Kategori
                if (!empty($this->categoryIds)) {
                    $kategoriNames = FinanceCategory::whereIn('id', $this->categoryIds)->pluck('name')->implode(', ');
                } else {
                    $kategoriNames = 'Semua Kategori';
                }
                $sheet->setCellValue('A4', "Kategori: {$kategoriNames}");
                $sheet->mergeCells("A4:{$highestColumn}4");
                $sheet->getStyle('A4')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                ]);

                // ðŸŸ¢ Border & style tabel
                $lastRow = $sheet->getHighestRow();
                $sheet->getStyle("A6:{$highestColumn}{$lastRow}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
                ]);

                // ðŸŸ¢ Tambah baris total di bawah tabel
                $rowTotal = $lastRow + 2;
                $sheet->setCellValue("B{$rowTotal}", "Total Dibayar");
                $sheet->getStyle("B{$rowTotal}")->applyFromArray(['font' => ['bold' => true]]);

                $rowTotalTagihan = $rowTotal + 1;
                $sheet->setCellValue("B{$rowTotalTagihan}", "Total Tagihan");
                $sheet->getStyle("B{$rowTotalTagihan}")->applyFromArray(['font' => ['bold' => true]]);

                $rowTotalBelumDibayar = $rowTotalTagihan + 1;
                $sheet->setCellValue("B{$rowTotalBelumDibayar}", "Total Belum Dibayar");
                $sheet->getStyle("B{$rowTotalBelumDibayar}")->applyFromArray(['font' => ['bold' => true]]);

                // ðŸŸ¢ Hitung total per bulan
                $colIndex = 5; // kolom pertama bulan
                $academicMonths = [7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6];

                // 🟢 Hitung total per bulan
                $colIndex = 5; // kolom pertama bulan (Juli)
                $academicMonths = [7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6];

                foreach ($academicMonths as $num) {

                    $colLetter = Coordinate::stringFromColumnIndex($colIndex);

                    $totalDibayar = 0;
                    $totalTagihan = 0;

                    foreach ($this->rows as $student) {

                        // =========================
                        // TOTAL TAGIHAN
                        // =========================
                        $billsThisMonth = collect($student->payments ?? [])
                            ->flatMap(fn($p) => $p->bills ?? [])
                            ->filter(function ($b) use ($num) {

                                if (Carbon::parse($b->tanggal_jatuh_tempo)->month !== $num) {
                                    return false;
                                }

                                if ($this->startDate && Carbon::parse($b->tanggal_jatuh_tempo)->lt($this->startDate)) {
                                    return false;
                                }

                                if ($this->endDate && Carbon::parse($b->tanggal_jatuh_tempo)->gt($this->endDate)) {
                                    return false;
                                }

                                if (!empty($this->categoryIds)) {
                                    if (empty($b->category_ids)) return false;

                                    foreach ($this->categoryIds as $cid) {
                                        if (in_array((int)$cid, $b->category_ids)) {
                                            return true;
                                        }
                                    }
                                    return false;
                                }

                                return true;
                            });

                        $totalTagihan += $billsThisMonth->sum('amount');

                        // =========================
                        // TOTAL DIBAYAR (LOGIKA SAMA DENGAN MAP)
                        // =========================
                        $relevantPayments = collect($student->payments ?? [])
                            ->filter(function ($p) use ($num) {
                                return collect($p->bills)
                                    ->contains(fn($b) => Carbon::parse($b->tanggal_jatuh_tempo)->month === $num);
                            });

                        foreach ($relevantPayments as $payment) {

                            $tglBayar = Carbon::parse($payment->payment_date ?? $payment->created_at);

                            if ($this->startDate && $tglBayar->lt(Carbon::parse($this->startDate)->startOfDay())) {
                                continue;
                            }

                            if ($this->endDate && $tglBayar->gt(Carbon::parse($this->endDate)->endOfDay())) {
                                continue;
                            }

                            $totalSemuaBill = collect($payment->bills)->sum('amount');

                            $billBulanIni = collect($payment->bills)
                                ->filter(fn($b) => Carbon::parse($b->tanggal_jatuh_tempo)->month === $num)
                                ->sum('amount');

                            if ($totalSemuaBill > 0 && $billBulanIni > 0) {
                                $portion = $payment->paid_amount * ($billBulanIni / $totalSemuaBill);
                                $totalDibayar += $portion;
                            }
                        }
                    }

                    $totalDibayar = round($totalDibayar);
                    $totalTagihan = round($totalTagihan);
                    $totalBelumDibayar = max(0, $totalTagihan - $totalDibayar);

                    $sheet->setCellValue("{$colLetter}{$rowTotal}", "Rp" . number_format($totalDibayar, 0, ',', '.'));
                    $sheet->setCellValue("{$colLetter}{$rowTotalTagihan}", "Rp" . number_format($totalTagihan, 0, ',', '.'));
                    $sheet->setCellValue("{$colLetter}{$rowTotalBelumDibayar}", "Rp" . number_format($totalBelumDibayar, 0, ',', '.'));

                    $colIndex += 2; // loncat kolom tanggal
                }
            }
        ];
    }
}
