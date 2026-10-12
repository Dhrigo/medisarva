<?php

namespace App\Exports\Pelayanan;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class AntrianExport implements FromArray, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings
{
    protected array $rows;

    protected array $headers;

    protected ?string $tanggalAwal;

    protected ?string $tanggalAkhir;

    public function __construct(array $headers, array $rows, ?string $tanggalAwal = null, ?string $tanggalAkhir = null)
    {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->tanggalAwal = $tanggalAwal;
        $this->tanggalAkhir = $tanggalAkhir;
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
        // Data + headings start at A5 (beri jarak 1 row kosong setelah info)
        return 'A5';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No
            'B' => 15,  // No RM
            'C' => 18,  // NIK
            'D' => 30,  // Nama Pasien
            'E' => 15,  // Jenis Kelamin
            'F' => 18,  // Nomor Antrian
            'G' => 15,  // Tanggal
        ];
    }

    protected function formatDate(?string $date): string
    {
        if (! $date) {
            return '-';
        }
        try {
            $d = new \DateTime($date);

            return $d->format('d/m/Y');
        } catch (\Exception $e) {
            return $date;
        }
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $lastCol = Coordinate::stringFromColumnIndex(count($this->headers)); // G

                // Title row A1:G1
                $titleRange = "A1:{$lastCol}1";
                $sheet->mergeCells($titleRange);
                $sheet->setCellValue('A1', 'LAPORAN ANTRIAN PASIEN');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Info periode di row 3
                $sheet->setCellValue('A3', 'Periode');
                $periode = 'Semua Data';
                if ($this->tanggalAwal && $this->tanggalAkhir) {
                    $periode = $this->formatDate($this->tanggalAwal).' s/d '.$this->formatDate($this->tanggalAkhir);
                } elseif ($this->tanggalAwal) {
                    $periode = 'Sejak '.$this->formatDate($this->tanggalAwal);
                } elseif ($this->tanggalAkhir) {
                    $periode = 'Sampai '.$this->formatDate($this->tanggalAkhir);
                }
                $sheet->setCellValue('B3', $periode);

                // Header styling row 5 (A5:G5)
                $headerRange = "A5:{$lastCol}5";
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(5)->setRowHeight(20);

                // Determine total rows (data count) to style borders
                $totalRows = count($this->rows);
                if ($totalRows > 0) {
                    $bodyRange = "A6:{$lastCol}".(5 + $totalRows);
                    $sheet->getStyle($bodyRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                    // Borders for header + body
                    $fullRange = "A5:{$lastCol}".(5 + $totalRows);
                    $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                    // Center align untuk kolom tertentu
                    $sheet->getStyle('A6:A'.(5 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No
                    $sheet->getStyle('B6:B'.(5 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No RM
                    $sheet->getStyle('C6:C'.(5 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // NIK
                    $sheet->getStyle('E6:E'.(5 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Jenis Kelamin
                    $sheet->getStyle('F6:F'.(5 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Nomor Antrian
                    $sheet->getStyle('G6:G'.(5 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Tanggal
                } else {
                    // Borders for header only
                    $sheet->getStyle("A5:{$lastCol}5")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                }

                // Freeze header row
                $sheet->freezePane('A6');
            },
        ];
    }
}
