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

class TopIcd10Export implements FromArray, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings
{
    protected array $rows;

    protected array $headers;

    protected ?string $tanggalAwal;

    protected ?string $tanggalAkhir;

    protected ?string $search;

    public function __construct(array $headers, array $rows, ?string $tanggalAwal = null, ?string $tanggalAkhir = null, ?string $search = null)
    {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->tanggalAwal = $tanggalAwal;
        $this->tanggalAkhir = $tanggalAkhir;
        $this->search = $search;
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
        // Data + headings start at A6 (after title, date, periode, search, empty row)
        return 'A6';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No
            'B' => 15,  // Kode ICD-10
            'C' => 40,  // Nama Diagnosa
            'D' => 18,  // Jumlah Kunjungan
            'E' => 18,  // Jumlah Pasien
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

                $lastCol = Coordinate::stringFromColumnIndex(count($this->headers)); // E

                // Title row A1:E1
                $titleRange = "A1:{$lastCol}1";
                $sheet->mergeCells($titleRange);
                $sheet->setCellValue('A1', 'LAPORAN TOP 10 ICD-10');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Tanggal Cetak di row 2
                $sheet->setCellValue('A2', 'Tanggal Cetak');
                $sheet->setCellValue('B2', now()->format('d/m/Y H:i:s'));

                // Info periode di row 3
                $currentRow = 3;
                if ($this->tanggalAwal || $this->tanggalAkhir) {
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
                    $currentRow = 4;
                }

                // Info search jika ada
                if ($this->search) {
                    $sheet->setCellValue("A{$currentRow}", 'Pencarian');
                    $sheet->setCellValue("B{$currentRow}", $this->search);
                    $currentRow++;
                }

                // Total data
                $sheet->setCellValue("A{$currentRow}", 'Total Data');
                $sheet->setCellValue("B{$currentRow}", count($this->rows));

                // Header styling row 6 (A6:E6)
                $headerRange = "A6:{$lastCol}6";
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(6)->setRowHeight(20);

                // Determine total rows (data count) to style borders
                $totalRows = count($this->rows);
                if ($totalRows > 0) {
                    $bodyRange = "A7:{$lastCol}".(6 + $totalRows);
                    $sheet->getStyle($bodyRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                    // Borders for header + body
                    $fullRange = "A6:{$lastCol}".(6 + $totalRows);
                    $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                    // Center align untuk kolom tertentu
                    $sheet->getStyle('A7:A'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No
                    $sheet->getStyle('B7:B'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Kode ICD-10
                    $sheet->getStyle('D7:D'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Jumlah Kunjungan
                    $sheet->getStyle('E7:E'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Jumlah Pasien

                    // Left align untuk nama diagnosa
                    $sheet->getStyle('C7:C'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                } else {
                    // Borders for header only
                    $sheet->getStyle("A6:{$lastCol}6")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                }

                // Freeze header row
                $sheet->freezePane('A7');
            },
        ];
    }
}
