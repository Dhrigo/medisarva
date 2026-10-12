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

class DokterExport implements FromArray, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings
{
    protected array $rows;

    protected array $headers;

    protected ?string $tanggalAwal;

    protected ?string $tanggalAkhir;

    protected ?string $poliNama;

    protected ?string $dokterNama;

    protected ?string $search;

    public function __construct(
        array $headers,
        array $rows,
        ?string $tanggalAwal = null,
        ?string $tanggalAkhir = null,
        ?string $poliNama = null,
        ?string $dokterNama = null,
        ?string $search = null
    ) {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->tanggalAwal = $tanggalAwal;
        $this->tanggalAkhir = $tanggalAkhir;
        $this->poliNama = $poliNama;
        $this->dokterNama = $dokterNama;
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
        // Data + headings start at A7 (after title, date, periode, poli, dokter, search, empty row)
        return 'A7';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 12,  // No RM
            'B' => 25,  // Nama
            'C' => 15,  // No Rawat
            'D' => 8,   // JK
            'E' => 12,  // Tanggal
            'F' => 8,   // Jam
            'G' => 20,  // Poli
            'H' => 20,  // Dokter
            'I' => 15,  // Penjamin
            'J' => 10,  // Tensi
            'K' => 10,  // Sistol
            'L' => 10,  // Distol
            'M' => 10,  // Suhu
            'N' => 10,  // Nadi
            'O' => 10,  // RR
            'P' => 10,  // SpO2
            'Q' => 10,  // Tinggi
            'R' => 10,  // Berat
            'S' => 12,  // Lingkar Perut
            'T' => 10,  // BMI
            'U' => 15,  // Status BMI
            'V' => 15,  // Kesadaran
            'W' => 10,  // GCS Eye
            'X' => 12,  // GCS Verbal
            'Y' => 12,  // GCS Motorik
            'Z' => 30,  // HTT
            'AA' => 30, // Assessment
            'AB' => 30, // Plan
            'AC' => 30, // Expertise
            'AD' => 30, // Evaluasi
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

                $lastCol = Coordinate::stringFromColumnIndex(count($this->headers)); // AD

                // Title row A1:AD1
                $titleRange = "A1:{$lastCol}1";
                $sheet->mergeCells($titleRange);
                $sheet->setCellValue('A1', 'LAPORAN PELAYANAN DOKTER');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Tanggal Cetak di row 2
                $sheet->setCellValue('A2', 'Tanggal Cetak');
                $sheet->setCellValue('B2', now()->format('d/m/Y H:i:s'));

                $currentRow = 3;

                // Info periode
                if ($this->tanggalAwal || $this->tanggalAkhir) {
                    $sheet->setCellValue("A{$currentRow}", 'Periode');
                    $periode = 'Semua Data';
                    if ($this->tanggalAwal && $this->tanggalAkhir) {
                        $periode = $this->formatDate($this->tanggalAwal).' s/d '.$this->formatDate($this->tanggalAkhir);
                    } elseif ($this->tanggalAwal) {
                        $periode = 'Sejak '.$this->formatDate($this->tanggalAwal);
                    } elseif ($this->tanggalAkhir) {
                        $periode = 'Sampai '.$this->formatDate($this->tanggalAkhir);
                    }
                    $sheet->setCellValue("B{$currentRow}", $periode);
                    $currentRow++;
                }

                // Info poli
                if ($this->poliNama) {
                    $sheet->setCellValue("A{$currentRow}", 'Poli');
                    $sheet->setCellValue("B{$currentRow}", $this->poliNama);
                    $currentRow++;
                }

                // Info dokter
                if ($this->dokterNama) {
                    $sheet->setCellValue("A{$currentRow}", 'Dokter');
                    $sheet->setCellValue("B{$currentRow}", $this->dokterNama);
                    $currentRow++;
                }

                // Info search
                if ($this->search) {
                    $sheet->setCellValue("A{$currentRow}", 'Pencarian');
                    $sheet->setCellValue("B{$currentRow}", $this->search);
                    $currentRow++;
                }

                // Total data
                $sheet->setCellValue("A{$currentRow}", 'Total Data');
                $sheet->setCellValue("B{$currentRow}", count($this->rows));

                // Header styling row 7 (A7:AD7)
                $headerRange = "A7:{$lastCol}7";
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle($headerRange)->getAlignment()->setWrapText(true);
                $sheet->getRowDimension(7)->setRowHeight(30);

                // Determine total rows (data count) to style borders
                $totalRows = count($this->rows);
                if ($totalRows > 0) {
                    $bodyRange = "A8:{$lastCol}".(7 + $totalRows);
                    $sheet->getStyle($bodyRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                    // Borders for header + body
                    $fullRange = "A7:{$lastCol}".(7 + $totalRows);
                    $sheet->getStyle($fullRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                    // Center align untuk kolom tertentu
                    $sheet->getStyle('A8:A'.(7 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No RM
                    $sheet->getStyle('C8:C'.(7 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No Rawat
                    $sheet->getStyle('D8:D'.(7 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // JK
                    $sheet->getStyle('E8:E'.(7 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Tanggal
                    $sheet->getStyle('F8:F'.(7 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Jam
                    $sheet->getStyle('J8:Y'.(7 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Vital signs & GCS

                    // Left align untuk nama, poli, dokter, penjamin
                    $sheet->getStyle('B8:B'.(7 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle('G8:I'.(7 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                    // Wrap text untuk kolom assessment, plan, expertise, evaluasi
                    $sheet->getStyle('Z8:AD'.(7 + $totalRows))->getAlignment()->setWrapText(true);
                } else {
                    // Borders for header only
                    $sheet->getStyle("A7:{$lastCol}7")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                }

                // Freeze header row
                $sheet->freezePane('A8');
            },
        ];
    }
}
