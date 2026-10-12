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

class KasHarianExport implements FromCollection, WithEvents, WithMapping, WithStyles
{
    protected Collection $rows;

    protected string $filterType;

    protected string $filterValue;

    public function __construct($rows, $filterType = 'Harian', $filterValue = '')
    {
        $this->rows = collect($rows);
        $this->filterType = $filterType;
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

        // Format payment method
        $paymentMethod = $item['payment_method_1'] ?? '-';
        if ($paymentMethod && $paymentMethod !== '-') {
            $paymentMethod = ucfirst(strtolower($paymentMethod));
        }

        return [
            $tanggal ?: '-',
            $item['nama'] ?? '-',
            $item['no_rm'] ?? '-',
            $item['jenis_perawatan'] ?? '-',
            $item['dokter'] ?? '-',
            $item['penjamin'] ?? '-',
            $paymentMethod,
            $item['no_rawat'] ?? '-',
            $item['total'] ?? '0',
            $item['keterangan'] ?? '-',
            $item['user_input_name'] ?? '-',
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

                // Insert 2 rows di atas untuk judul
                $sheet->insertNewRowBefore(1, 2);

                // Row 1: Judul (merged A1:K1)
                $sheet->mergeCells('A1:K1');
                $sheet->setCellValue('A1', 'LAPORAN KAS HARIAN');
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

                // Row 2: Kosong (untuk jarak)

                // Row 3: Header kolom (sudah ada dari data)
                $headers = [
                    'Tanggal',
                    'Nama Pasien',
                    'No. Rekam Medis',
                    'Jenis Layanan',
                    'Dokter Penanggung Jawab',
                    'Penjamin',
                    'Jenis Pembayaran',
                    'No. Kwitansi',
                    'Total Pembayaran',
                    'Keterangan',
                    'Nama Petugas',
                ];

                $col = 'A';
                foreach ($headers as $header) {
                    $sheet->setCellValue($col.'3', $header);
                    $col++;
                }

                // Style untuk header row 3
                $sheet->getStyle('A3:K3')->applyFromArray([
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
                $sheet->getRowDimension(2)->setRowHeight(10);
                $sheet->getRowDimension(3)->setRowHeight(30);

                // Auto-size columns
                foreach (range('A', 'K') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                // Apply borders to all data cells (header dan data)
                $lastRow = $sheet->getHighestRow();
                $sheet->getStyle('A3:K'.$lastRow)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                ]);

                // Center align untuk kolom tertentu (data mulai dari row 4)
                $sheet->getStyle('A4:A'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('C4:C'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('G4:H'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Right align untuk total pembayaran
                $sheet->getStyle('I4:I'.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            },
        ];
    }
}
