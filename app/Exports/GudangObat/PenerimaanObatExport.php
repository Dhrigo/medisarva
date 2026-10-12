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

class PenerimaanObatExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings
{
    /** @var array<int, array<int, mixed>> */
    protected array $rows;

    /** @var array<int, string> */
    protected array $headers;

    protected ?string $bulan;

    protected ?string $tahun;

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(array $headers, array $rows, ?string $bulan = null, ?string $tahun = null)
    {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->bulan = $bulan;
        $this->tahun = $tahun;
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
        return 'A5';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18,  // Tanggal Terima
            'B' => 35,  // Nama Obat
            'C' => 12,  // Satuan
            'D' => 15,  // Kode Batch
            'E' => 12,  // Jumlah
            'F' => 15,  // Harga Satuan
            'G' => 18,  // Total Harga
            'H' => 25,  // Nama Supplier
            'I' => 20,  // No. Faktur
        ];
    }

    public function columnFormats(): array
    {
        return [
            'E' => NumberFormat::FORMAT_NUMBER,
            'F' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'G' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
        ];
    }

    private function monthName(string $month): string
    {
        $m = (int) $month;
        $names = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $names[$m] ?? '';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = Coordinate::stringFromColumnIndex(count($this->headers)); // should be I

                // Title row A1:I1
                $titleRange = "A1:{$lastCol}1";
                $sheet->mergeCells($titleRange);
                $sheet->setCellValue('A1', 'LAPORAN PENERIMAAN OBAT');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Filter info
                $sheet->setCellValue('A3', 'PILIH FREKUENSI');
                $sheet->setCellValue('A4', 'Bulanan');
                $sheet->setCellValue('B4', ': Pilih Bulan, Tahun');

                if ($this->bulan && $this->tahun) {
                    $sheet->setCellValue('B4', ': '.$this->monthName($this->bulan).', '.$this->tahun);
                }

                // Header styling row 5 (A5:I5)
                $headerRange = 'A5:'.$lastCol.'5';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(5)->setRowHeight(20);

                // Determine total rows (data count) to style borders
                $totalRows = count($this->rows);
                if ($totalRows > 0) {
                    $lastRow = 5 + $totalRows;
                    $dataRange = "A5:{$lastCol}{$lastRow}";

                    // Apply borders to all data cells including header
                    $sheet->getStyle($dataRange)->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['argb' => 'FF000000'],
                            ],
                        ],
                    ]);

                    // Center align date and right align numeric columns
                    $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E6:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                // Freeze panes at A6
                $sheet->freezePane('A6');
            },
        ];
    }
}
