<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KasirExport implements FromArray, WithEvents, WithStyles
{
    protected array $rows;

    protected array $headers;

    protected ?string $tanggalAwal;

    protected ?string $tanggalAkhir;

    protected ?string $poli;

    public function __construct(array $headers, array $rows, ?string $tanggalAwal = null, ?string $tanggalAkhir = null, ?string $poli = null)
    {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->tanggalAwal = $tanggalAwal;
        $this->tanggalAkhir = $tanggalAkhir;
        $this->poli = $poli ?? 'Semua Poli';
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Hitung jumlah data yang sudah ada
                $dataRowCount = count($this->rows);
                $lastCol = chr(64 + count($this->headers)); // A=65, jadi 64+count

                // Insert 5 rows di atas (untuk judul, filter info, spasi, dan header)
                $sheet->insertNewRowBefore(1, 5);

                // Row 1: Judul (merged A1:lastCol1)
                $sheet->mergeCells('A1:'.$lastCol.'1');
                $sheet->setCellValue('A1', 'LAPORAN KASIR');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 14,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Row 2: Filter info
                $filterInfo = [];
                if ($this->tanggalAwal) {
                    $filterInfo[] = 'Tanggal Awal: '.$this->tanggalAwal;
                }
                if ($this->tanggalAkhir) {
                    $filterInfo[] = 'Tanggal Akhir: '.$this->tanggalAkhir;
                }
                if ($this->poli) {
                    $filterInfo[] = 'Poli: '.$this->poli;
                }

                if (! empty($filterInfo)) {
                    $sheet->setCellValue('A2', 'Tanggal');
                    $sheet->setCellValue('C2', 'Poli');
                    $sheet->setCellValue('B2', ': '.$this->tanggalAwal.' - '.$this->tanggalAkhir);
                    $sheet->setCellValue('D2', ': '.$this->poli);
                    $sheet->getStyle('A2')->applyFromArray([
                        'font' => ['bold' => true],
                    ]);
                    $sheet->getStyle('C2')->applyFromArray([
                        'font' => ['bold' => true],
                    ]);
                }

                // Row 3: Kosong (untuk jarak)

                // Row 4: Kosong (untuk jarak tambahan)

                // Row 5: Header kolom
                $col = 'A';
                foreach ($this->headers as $header) {
                    $sheet->setCellValue($col.'5', $header);
                    $col++;
                }

                // Style untuk header row 5
                $sheet->getStyle('A5:'.$lastCol.'5')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'D3D3D3'], // Abu-abu
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Set row height
                $sheet->getRowDimension(1)->setRowHeight(25);
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getRowDimension(3)->setRowHeight(10);
                $sheet->getRowDimension(4)->setRowHeight(10);
                $sheet->getRowDimension(5)->setRowHeight(30);

                // Auto-size columns
                foreach (range('A', $lastCol) as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                // Apply borders to all data cells (header dan data)
                // Data sekarang mulai dari row 6
                $lastRow = 5 + $dataRowCount;
                $sheet->getStyle('A5:'.$lastCol.$lastRow)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                ]);

                // Center align untuk kolom tertentu (data mulai dari row 6)
                // No, Invoice, No RM, No Rawat, Tanggal, Pembayaran
                if ($lastRow >= 6) {
                    $sheet->getStyle('A6:A'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('B6:B'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('C6:C'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('D6:D'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('J6:J'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('K6:K'.($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Right align untuk kolom Total
                    $sheet->getStyle('I6:I'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    // Style untuk baris total (baris terakhir)
                    $sheet->getStyle('H'.$lastRow.':I'.$lastRow)->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'FFEB9C'], // Kuning muda
                        ],
                    ]);

                    // Right align untuk label TOTAL
                    $sheet->getStyle('H'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
            },
        ];
    }
}
