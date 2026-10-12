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

class PendaftaranExport implements FromArray, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings
{
    protected array $rows;

    protected array $headers;

    protected ?string $tanggalAwal;

    protected ?string $tanggalAkhir;

    protected ?string $poli;

    protected ?string $dokter;

    public function __construct(
        array $headers,
        array $rows,
        ?string $tanggalAwal = null,
        ?string $tanggalAkhir = null,
        ?string $poli = null,
        ?string $dokter = null
    ) {
        $this->headers = $headers;
        $this->rows = $rows;
        $this->tanggalAwal = $tanggalAwal;
        $this->tanggalAkhir = $tanggalAkhir;
        $this->poli = $poli;
        $this->dokter = $dokter;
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
        // Data + headings start at A6 (beri jarak untuk info filter)
        return 'A6';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No
            'B' => 15,  // No RM
            'C' => 25,  // Nama
            'D' => 20,  // No Rawat
            'E' => 12,  // JK
            'F' => 12,  // Tanggal
            'G' => 8,   // Jam
            'H' => 20,  // Poli
            'I' => 20,  // Dokter
            'J' => 15,  // Penjamin
            'K' => 10,  // Antrian
            'L' => 12,  // Perawat Tgl
            'M' => 8,   // Perawat Jam
            'N' => 12,  // Panggil Dokter Tgl
            'O' => 8,   // Panggil Dokter Jam
            'P' => 12,  // Dokter Tgl
            'Q' => 8,   // Dokter Jam
            'R' => 12,  // Apotek Tgl
            'S' => 8,   // Apotek Jam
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

                $lastCol = Coordinate::stringFromColumnIndex(count($this->headers)); // S

                // Row 1: Title (merged, bold, center)
                $titleRange = "A1:{$lastCol}1";
                $sheet->mergeCells($titleRange);
                $sheet->setCellValue('A1', 'LAPORAN PENDAFTARAN PASIEN');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Row 3: Info periode
                $sheet->setCellValue('A3', 'Periode');
                $periode = 'Semua Data';
                if ($this->tanggalAwal && $this->tanggalAkhir) {
                    $periode = $this->formatDate($this->tanggalAwal).' s/d '.$this->formatDate($this->tanggalAkhir);
                } elseif ($this->tanggalAwal) {
                    $periode = 'Sejak '.$this->formatDate($this->tanggalAwal);
                } elseif ($this->tanggalAkhir) {
                    $periode = 'Sampai '.$this->formatDate($this->tanggalAkhir);
                }
                $sheet->setCellValue('A3', 'Periode: '.$periode);

                // Row 4: Info poli (jika ada filter)
                if ($this->poli) {
                    $sheet->setCellValue('A4', 'Poli');
                    $sheet->setCellValue('B4', $this->poli);
                }

                // Row 5: Info dokter (jika ada filter)
                if ($this->dokter) {
                    $row = $this->poli ? 5 : 4;
                    $sheet->setCellValue("A{$row}", 'Dokter');
                    $sheet->setCellValue("B{$row}", $this->dokter);
                }

                // Header styling row 6 (A6:S6)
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
                    $sheet->getStyle('B7:B'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No RM
                    $sheet->getStyle('D7:D'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No Rawat
                    $sheet->getStyle('E7:E'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // JK
                    $sheet->getStyle('F7:F'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Tanggal
                    $sheet->getStyle('G7:G'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Jam
                    $sheet->getStyle('K7:K'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Antrian
                    $sheet->getStyle('L7:S'.(6 + $totalRows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Timestamps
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
