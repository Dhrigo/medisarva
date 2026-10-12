<?php

namespace App\Services\Apotek;

use App\Enums\Apotek\PelanggaranKeselamatan;

/**
 * Satu temuan dari gerbang keselamatan.
 *
 * `context` menyimpan detail yang dibutuhkan untuk memahami temuan di layar
 * dan untuk menulis audit log ketika petugas memutuskan melewati aturan.
 */
final readonly class TemuanKeselamatan
{
    /**
     * @param  array<string, string|int|float|null>  $context
     */
    public function __construct(
        public PelanggaranKeselamatan $jenis,
        public string $pesan,
        public array $context = [],
    ) {}

    public function bolehDilewati(): bool
    {
        return $this->jenis->bypassable();
    }

    /**
     * @return array<string, mixed>
     */
    public function keArray(): array
    {
        return [
            'jenis' => $this->jenis->value,
            'kode' => $this->jenis->kode(),
            'label' => $this->jenis->label(),
            'pesan' => $this->pesan,
            'context' => $this->context,
            'bypassable' => $this->bolehDilewati(),
        ];
    }
}
