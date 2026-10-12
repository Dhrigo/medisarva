<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PembelianExport implements FromArray, WithEvents
{
    protected $headers;

    protected $rows;

    protected $tanggalAwal;

    protected $tanggalAkhir;

    protected $jenis;

    protected $supplier;

    public function __construct(array $headers, array $rows, $tanggalAwal = null, $tanggalAkhir = null, $jenis = null, $supplier = null)
    {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->tanggalAwal = $tanggalAwal;
        $this->tanggalAkhir = $tanggalAkhir;
        $this->jenis = $jenis ?: 'Semua Jenis';
        $this->supplier = $supplier ?: 'Semua Supplier';
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Hapus semua data yang sudah ditulis oleh FromArray
                $sheet->removeRow(1, count($this->rows));

                $lastRow = count($this->rows) + 5; // +5 karena header di row 5
                $lastCol = chr(64 + count($this->headers)); // A=65, jadi 64+1=A

                // Row 1: Judul
                $sheet->setCellValue('A1', 'LAPORAN PEMBELIAN');
                $sheet->mergeCells('A1:'.$lastCol.'1');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(25);

                // Row 2: Info filter
                $filterInfo = [];
                if ($this->tanggalAwal) {
                    $filterInfo[] = 'Tanggal Awal: '.$this->tanggalAwal;
                }
                if ($this->tanggalAkhir) {
                    $filterInfo[] = 'Tanggal Akhir: '.$this->tanggalAkhir;
                }
                if ($this->jenis) {
                    $filterInfo[] = 'Jenis: '.$this->jenis;
                }
                if ($this->supplier) {
                    $filterInfo[] = 'Supplier: '.$this->supplier;
                }

                if (! empty($filterInfo)) {
                    $sheet->setCellValue('A2', 'Tanggal');
                    $sheet->setCellValue('C2', 'Jenis');
                    $sheet->setCellValue('E2', 'Supplier');

                    $tanggalRange = $this->tanggalAwal && $this->tanggalAkhir
                        ? ': '.$this->tanggalAwal.' - '.$this->tanggalAkhir
                        : ($this->tanggalAwal ? ': '.$this->tanggalAwal : ($this->tanggalAkhir ? ': '.$this->tanggalAkhir : ': Semua'));

                    $sheet->setCellValue('B2', $tanggalRange);
                    $sheet->setCellValue('D2', ': '.$this->jenis);
                    $sheet->setCellValue('F2', ': '.$this->supplier);

                    $sheet->getStyle('A2')->applyFromArray(['font' => ['bold' => true]]);
                    $sheet->getStyle('C2')->applyFromArray(['font' => ['bold' => true]]);
                    $sheet->getStyle('E2')->applyFromArray(['font' => ['bold' => true]]);
                }
                $sheet->getRowDimension(2)->setRowHeight(20);

                // Row 3: Kosong (untuk jarak)
                $sheet->getRowDimension(3)->setRowHeight(10);

                // Row 4: Kosong (untuk jarak tambahan)
                $sheet->getRowDimension(4)->setRowHeight(10);

                // Row 5: Header kolom
                $col = 'A';
                foreach ($this->headers as $header) {
                    $sheet->setCellValue($col.'5', $header);
                    $col++;
                }

                // Style header
                $sheet->getStyle('A5:'.$lastCol.'5')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'D3D3D3'], // Abu-abu
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getRowDimension(5)->setRowHeight(30);

                // Row 6+: Tulis data mulai dari row 6
                $rowIndex = 6;
                foreach ($this->rows as $row) {
                    $colIndex = 'A';
                    foreach ($row as $cellValue) {
                        $sheet->setCellValue($colIndex.$rowIndex, $cellValue);
                        $colIndex++;
                    }
                    $rowIndex++;
                }

                // Auto-size kolom
                foreach (range('A', $lastCol) as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                // Border untuk semua cell yang ada data
                $sheet->getStyle('A5:'.$lastCol.$lastRow)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                ]);

                // Center align untuk kolom tertentu (data mulai dari row 6)
                // No, Faktur, Jenis, Tanggal
                if ($lastRow >= 6) {
                    $sheet->getStyle('A6:A'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('B6:B'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('C6:C'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('J6:J'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Right align untuk kolom nominal (Sub Total, Diskon, PPN, Materai, Total)
                    $sheet->getStyle('E6:E'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle('F6:F'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle('G6:G'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle('H6:H'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle('I6:I'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    // Style untuk baris total (baris terakhir) - hanya kolom D dan I (label TOTAL dan Total)
                    $sheet->getStyle('D'.$lastRow.':D'.$lastRow)->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'FFEB9C'], // Kuning muda
                        ],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                    ]);

                    $sheet->getStyle('I'.$lastRow.':I'.$lastRow)->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'FFEB9C'], // Kuning muda
                        ],
                    ]);
                }
            },
        ];
    }
}
