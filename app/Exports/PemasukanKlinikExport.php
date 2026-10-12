<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PemasukanKlinikExport implements FromCollection, WithEvents, WithMapping, WithStyles
{
    protected Collection $rows;

    protected string $frekuensi;

    protected string $filterValue;

    public function __construct($rows, $frekuensi, $filterValue)
    {
        $this->rows = collect($rows);
        $this->frekuensi = $frekuensi;
        $this->filterValue = $filterValue;
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function map($row): array
    {
        $item = is_array($row) ? $row : (method_exists($row, 'toArray') ? $row->toArray() : (array) $row);

        // Format tanggal
        $tanggal = $item['tanggal'] ?? '';
        if ($tanggal) {
            $s = (string) $tanggal;
            if (strpos($s, 'T') !== false) {
                $tanggal = substr($s, 0, 10);
            } elseif (strpos($s, ' ') !== false) {
                $tanggal = substr($s, 0, 10);
            }
        }

        // Ensure numeric values
        $jumlah = (float) ($item['jumlah'] ?? 0);

        // Format jenis pembayaran
        $jenisPembayaran = $this->formatJenisPembayaran($item['jenis_pembayaran'] ?? '-');

        return [
            $tanggal ?: '-',
            $item['kategori'] ?? '-',
            $item['deskripsi'] ?? '-',
            $jumlah === 0.0 ? 0 : $jumlah,
            $jenisPembayaran,
            $item['keterangan'] ?? '-',
        ];
    }

    private function formatJenisPembayaran($value): string
    {
        if (empty($value) || $value === '-') {
            return '-';
        }

        // Convert underscore to space and capitalize
        $formatted = str_replace('_', ' ', $value);

        // // Handle specific cases
        // if (stripos($formatted, 'penjamin') !== false) {
        //     // Remove 'penjamin' prefix
        //     $formatted = trim(str_ireplace('penjamin', '', $formatted));
        // }

        // Capitalize each word
        $formatted = ucwords(strtolower($formatted));

        // Handle specific replacements
        $formatted = str_replace('Bpjs', 'BPJS', $formatted);

        return $formatted;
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

                // Row 1: Judul (merged A1:F1)
                $sheet->mergeCells('A1:F1');
                $sheet->setCellValue('A1', 'LAPORAN PEMASUKAN KLINIK');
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
                $sheet->setCellValue('A2', ucfirst($this->frekuensi));

                // Parse filter value untuk split bulan dan tahun jika bulanan
                if (strtolower($this->frekuensi) === 'bulanan' && ! empty($this->filterValue)) {
                    $parts = explode(' ', trim($this->filterValue), 2);
                    $bulan = isset($parts[0]) ? trim($parts[0]) : '-';
                    $tahun = isset($parts[1]) ? trim($parts[1]) : '-';

                    $sheet->setCellValue('B2', ': '.$bulan); // Bulan
                    $sheet->setCellValue('C2', 'Tahun');
                    $sheet->setCellValue('D2', ': '.$tahun); // Tahun

                    $sheet->getStyle('C2')->applyFromArray([
                        'font' => ['bold' => true],
                    ]);
                } else {
                    $sheet->setCellValue('B2', ': '.$this->filterValue);
                }

                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true],
                ]);

                // Row 3: Kosong (untuk jarak)

                // Insert 1 more row for header (row 4)
                $sheet->insertNewRowBefore(4, 1);

                // Row 4: Header kolom
                $headers = [
                    'Tanggal',
                    'Kategori Pemasukan',
                    'Deskripsi',
                    'Jumlah',
                    'Jenis Pembayaran',
                    'Keterangan',
                ];

                $col = 'A';
                foreach ($headers as $header) {
                    $sheet->setCellValue($col.'4', $header);
                    $col++;
                }

                // Style untuk header row 4
                $sheet->getStyle('A4:F4')->applyFromArray([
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
                $sheet->getColumnDimension('B')->setWidth(30);
                $sheet->getColumnDimension('C')->setWidth(40);
                $sheet->getColumnDimension('D')->setWidth(15);
                $sheet->getColumnDimension('E')->setWidth(20);
                $sheet->getColumnDimension('F')->setWidth(25);

                // Apply borders to all data cells (header dan data)
                $lastRow = $sheet->getHighestRow();

                // Center align untuk kolom tertentu
                $sheet->getStyle('A5:A'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('E5:E'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Right align untuk kolom Jumlah
                $sheet->getStyle('D5:D'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Calculate total and format cells with Rp prefix
                $total = 0;
                for ($row = 5; $row <= $lastRow; $row++) {
                    $cellValue = $sheet->getCell('D'.$row)->getValue();

                    // If empty or null, set to Rp 0
                    if ($cellValue === null || $cellValue === '' || $cellValue === 0 || $cellValue === '0' || $cellValue === 0.0) {
                        $sheet->setCellValue('D'.$row, 'Rp 0');
                    } else {
                        // For non-zero values, format as Rp with thousand separator
                        $numValue = (float) $cellValue;
                        $formatted = 'Rp '.number_format($numValue, 0, ',', '.');
                        $sheet->setCellValue('D'.$row, $formatted);
                        $total += $numValue;
                    }
                }

                // Add total row
                $totalRow = $lastRow + 1;
                $sheet->mergeCells('A'.$totalRow.':C'.$totalRow);
                $sheet->setCellValue('A'.$totalRow, 'TOTAL');
                $formattedTotal = 'Rp '.number_format($total, 0, ',', '.');
                $sheet->setCellValue('D'.$totalRow, $formattedTotal);

                // Style for total row
                $sheet->getStyle('A'.$totalRow.':F'.$totalRow)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E8E8E8'],
                    ],
                ]);

                $sheet->getStyle('A'.$totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D'.$totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Apply borders to all cells including total row
                $sheet->getStyle('A4:F'.$totalRow)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                ]);
            },
        ];
    }
}
