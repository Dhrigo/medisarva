<?php

namespace App\Exports\GudangObat;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ObatByDiagnosaExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings
{
    /** @var array<int, array<int, mixed>> */
    protected array $rows;

    /** @var array<int, string> */
    protected array $headers;

    protected ?string $month;

    protected ?string $year;

    protected ?string $monthEnd;

    protected ?string $yearEnd;

    protected ?string $diagnosa;

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(array $headers, array $rows, ?string $month = null, ?string $year = null, ?string $diagnosa = null, ?string $monthEnd = null, ?string $yearEnd = null)
    {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->month = $month;
        $this->year = $year;
        $this->monthEnd = $monthEnd;
        $this->yearEnd = $yearEnd;
        $this->diagnosa = $diagnosa;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headers;
    }

    public function startCell(): string
    {
        // Data + headings start at A6
        return 'A6';
    }

    public function columnWidths(): array
    {
        // A: No, B: Nama Obat, C: Satuan, D: Jumlah
        return [
            'A' => 6,
            'B' => 40,
            'C' => 12,
            'D' => 14,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_NUMBER,
        ];
    }

    protected function monthName(?string $m): string
    {
        $map = [
            '01' => 'Januari', '1' => 'Januari',
            '02' => 'Februari', '2' => 'Februari',
            '03' => 'Maret', '3' => 'Maret',
            '04' => 'April', '4' => 'April',
            '05' => 'Mei', '5' => 'Mei',
            '06' => 'Juni', '6' => 'Juni',
            '07' => 'Juli', '7' => 'Juli',
            '08' => 'Agustus', '8' => 'Agustus',
            '09' => 'September', '9' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        return $m !== null && isset($map[$m]) ? $map[$m] : '';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $lastCol = Coordinate::stringFromColumnIndex(count($this->headers)); // should be D
                // Title row A1:D1
                $titleRange = "A1:{$lastCol}1";
                $sheet->mergeCells($titleRange);
                $sheet->setCellValue('A1', 'LAPORAN PEMAKAIAN OBAT BERDASARKAN DIAGNOSA');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Info rows
                $sheet->setCellValue('A3', 'Bulanan');
                // Build period text: single month or range
                $hasStart = ! empty($this->month) && ! empty($this->year);
                $hasEnd = ! empty($this->monthEnd) && ! empty($this->yearEnd);
                if ($hasStart && $hasEnd) {
                    $startMonthName = $this->monthName($this->month);
                    $endMonthName = $this->monthName($this->monthEnd);
                    if ($this->year === $this->yearEnd) {
                        $period = sprintf('%s - %s, %s', $startMonthName, $endMonthName, $this->year);
                    } else {
                        $period = sprintf('%s %s - %s %s', $startMonthName, $this->year, $endMonthName, $this->yearEnd);
                    }
                } elseif ($hasStart) {
                    $period = sprintf('%s, %s', $this->monthName($this->month), $this->year);
                } else {
                    $period = 'Pilih Bulan, Pilih Tahun';
                }
                $sheet->setCellValue('B3', $period);

                $sheet->setCellValue('A4', 'Diagnosa');
                $sheet->setCellValue('B4', $this->diagnosa ? (string) $this->diagnosa : 'Pilih Diagnosa');

                // Header styling row 6 (A6:D6)
                $headerRange = 'A6:'.$lastCol.'6';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(6)->setRowHeight(20);

                // Determine total rows (data count) to style borders
                $totalRows = count($this->rows); // data rows only
                if ($totalRows > 0) {
                    $bodyRange = 'A7:'.$lastCol.(6 + $totalRows);
                    $sheet->getStyle($bodyRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    // Borders for header + body
                    $fullRange = 'A6:'.$lastCol.(6 + $totalRows);
                    $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                    // Right align jumlah column (D)
                    $sheet->getStyle('D7:D'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                } else {
                    // Borders for header only
                    $sheet->getStyle('A6:'.$lastCol.'6')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                }

                // Freeze header row
                $sheet->freezePane('A7');
            },
        ];
    }
}
