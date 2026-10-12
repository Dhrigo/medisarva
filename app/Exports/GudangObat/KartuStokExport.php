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

class KartuStokExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings
{
    /** @var array<int, array<int, mixed>> */
    protected array $rows;

    /** @var array<int, string> */
    protected array $headers;

    protected ?string $frekuensi;

    protected ?string $tanggal;

    protected ?string $bulan;

    protected ?string $tahun;

    protected ?string $namaObat;

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(array $headers, array $rows, ?string $frekuensi = null, ?string $tanggal = null, ?string $bulan = null, ?string $tahun = null, ?string $namaObat = null)
    {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->frekuensi = $frekuensi;
        $this->tanggal = $tanggal;
        $this->bulan = $bulan;
        $this->tahun = $tahun;
        $this->namaObat = $namaObat;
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
        return 'A7';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No
            'B' => 18,  // Tanggal
            'C' => 30,  // Nama Obat
            'D' => 20,  // Jenis Transaksi
            'E' => 15,  // Batch
            'F' => 15,  // Expired
            'G' => 12,  // Stok Masuk
            'H' => 12,  // Stok Keluar
            'I' => 12,  // Sisa Stok
            'J' => 20,  // Referensi
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_NUMBER,
            'G' => NumberFormat::FORMAT_NUMBER,
            'H' => NumberFormat::FORMAT_NUMBER,
            'I' => NumberFormat::FORMAT_NUMBER,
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
                $lastCol = Coordinate::stringFromColumnIndex(count($this->headers)); // should be J

                // Title row A1:J1
                $titleRange = "A1:{$lastCol}1";
                $sheet->mergeCells($titleRange);
                $sheet->setCellValue('A1', 'LAPORAN KARTU STOK');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Info rows
                $sheet->setCellValue('A3', 'PILIH FREKUENSI');
                $sheet->setCellValue('A4', 'Harian');
                $sheet->setCellValue('B4', ': Pilih Tanggal');
                if ($this->frekuensi === 'harian' && $this->tanggal) {
                    $sheet->setCellValue('B4', ': '.$this->tanggal);
                }

                $sheet->setCellValue('A5', 'Bulanan');
                $sheet->setCellValue('B5', ': Pilih Bulan');
                $sheet->setCellValue('C5', 'Pilih Tahun');
                if ($this->frekuensi === 'bulanan' && $this->bulan && $this->tahun) {
                    $sheet->setCellValue('B5', ': '.$this->monthName($this->bulan));
                    $sheet->setCellValue('C5', $this->tahun);
                }

                // Nama Obat filter
                if ($this->namaObat) {
                    $sheet->setCellValue('A6', 'Obat');
                    $sheet->setCellValue('B6', ': '.$this->namaObat);
                    $sheet->getStyle('B6')->getFont()->setBold(true);
                }

                // Header styling row 7 (A7:J7)
                $headerRange = 'A7:'.$lastCol.'7';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(7)->setRowHeight(20);

                // Determine total rows (data count) to style borders
                $totalRows = count($this->rows);
                if ($totalRows > 0) {
                    $lastRow = 7 + $totalRows;
                    $dataRange = "A7:{$lastCol}{$lastRow}";

                    // Apply borders to all data cells including header
                    $sheet->getStyle($dataRange)->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['argb' => 'FF000000'],
                            ],
                        ],
                    ]);

                    // Right align numeric columns (No and stock columns)
                    $sheet->getStyle("A8:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("G8:I{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                // Freeze panes at A8
                $sheet->freezePane('A8');
            },
        ];
    }
}
