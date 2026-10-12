<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KeuanganKlinikExport implements FromCollection, WithEvents, WithMapping, WithStyles
{
    protected Collection $rows;

    protected string $year;

    public function __construct($rows, $year)
    {
        $this->rows = collect($rows);
        $this->year = $year;
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function map($row): array
    {
        $item = is_array($row) ? $row : (method_exists($row, 'toArray') ? $row->toArray() : (array) $row);

        // Ensure numeric values, even if 0
        // Convert to float and ensure it's a number, not null or empty string
        $pendapatan = (float) ($item['total_pendapatan'] ?? 0);
        $pengeluaran = (float) ($item['total_pengeluaran'] ?? 0);
        $saldoAwal = (float) ($item['saldo_awal'] ?? 0);
        $saldoAkhir = (float) ($item['saldo_akhir'] ?? 0);

        return [
            $item['bulan'] ?? '-',
            $pendapatan === 0.0 ? 0 : $pendapatan,
            $pengeluaran === 0.0 ? 0 : $pengeluaran,
            $saldoAwal === 0.0 ? 0 : $saldoAwal,
            $saldoAkhir === 0.0 ? 0 : $saldoAkhir,
        ];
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

                // Insert 3 rows di atas untuk judul dan info
                $sheet->insertNewRowBefore(1, 3);

                // Row 1: Judul (merged A1:E1)
                $sheet->mergeCells('A1:E1');
                $sheet->setCellValue('A1', 'LAPORAN KEUANGAN KLINIK');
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

                // Row 2: Tahun
                $sheet->setCellValue('A2', 'Tahun');
                $sheet->setCellValue('B2', ': '.$this->year);
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true],
                ]);

                // Row 3: Kosong (untuk jarak)

                // Row 4: Header kolom
                $headers = [
                    'Bulan',
                    'Total Pendapatan',
                    'Total Pengeluaran',
                    'Saldo Awal',
                    'Saldo Akhir',
                ];

                $col = 'A';
                foreach ($headers as $header) {
                    $sheet->setCellValue($col.'4', $header);
                    $col++;
                }

                // Style untuk header row 4
                $sheet->getStyle('A4:E4')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E8E8E8'],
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
                $sheet->getRowDimension(4)->setRowHeight(30);

                // Set column widths
                $sheet->getColumnDimension('A')->setWidth(15);
                $sheet->getColumnDimension('B')->setWidth(20);
                $sheet->getColumnDimension('C')->setWidth(20);
                $sheet->getColumnDimension('D')->setWidth(15);
                $sheet->getColumnDimension('E')->setWidth(15);

                // Apply borders to all data cells (header dan data)
                $lastRow = $sheet->getHighestRow();
                $sheet->getStyle('A4:E'.$lastRow)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                ]);

                // Center align untuk kolom Bulan
                $sheet->getStyle('A5:A'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Right align untuk kolom angka
                $sheet->getStyle('B5:E'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Manually set cells and format - ensure 0 is displayed
                for ($row = 5; $row <= $lastRow; $row++) {
                    foreach (['B', 'C', 'D', 'E'] as $col) {
                        $cellValue = $sheet->getCell($col.$row)->getValue();

                        // If empty or null, set to 0
                        if ($cellValue === null || $cellValue === '' || $cellValue === 0 || $cellValue === '0' || $cellValue === 0.0) {
                            $sheet->setCellValueExplicit($col.$row, '0', DataType::TYPE_STRING);
                        } else {
                            // For non-zero values, format as number with thousand separator
                            $numValue = (float) $cellValue;
                            $sheet->setCellValue($col.$row, $numValue);
                            $sheet->getStyle($col.$row)->getNumberFormat()->setFormatCode('#,##0');
                        }
                    }
                }
            },
        ];
    }
}
