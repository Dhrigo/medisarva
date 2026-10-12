<?php

namespace App\Services\Apotek;

use App\Exceptions\PelanggaranKeselamatanException;

/**
 * Hasil pemeriksaan gerbang keselamatan.
 *
 * Pemisahan antara "temuan yang memblokir" dan "temuan yang boleh dilewati"
 * dilakukan di sini agar pemanggil tidak perlu mengingat aturan mana yang
 * keras dan mana yang lunak.
 */
final readonly class HasilGerbang
{
    /**
     * @param  list<TemuanKeselamatan>  $temuan
     * @param  list<int>  $temuanBypass  Indeks temuan yang justru dicatat lewat keputusan bypass.
     */
    public function __construct(
        public array $temuan,
        public array $temuanBypass = [],
        public ?string $catatanBypass = null,
    ) {}

    /**
     * Temuan yang aktif: bukan yang sudah dicatat sebagai bypass.
     *
     * @return list<TemuanKeselamatan>
     */
    public function aktif(): array
    {
        return array_values(array_filter(
            $this->temuan,
            fn (TemuanKeselamatan $temuan, int $index): bool => ! in_array($index, $this->temuanBypass, true),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /**
     * Temuan yang masih menghalangi finalisasi.
     *
     * Seluruh temuan aktif dihitung, bukan hanya yang tidak dapat dilewati.
     * Alasannya: aturan yang boleh dilewati pun tetap dilanggar sampai seseorang
     * benar-benar melewatinya beserta alasannya. Bila hanya yang tidak dapat
     * dilewati dihitung, pelanggaran restriksi hari atau variabel dapat
     * terdorong tanpa siapa pun menyetujui.
     *
     * @return list<TemuanKeselamatan>
     */
    public function memblokir(): array
    {
        return $this->aktif();
    }

    public function adaYangMemblokir(): bool
    {
        return $this->memblokir() !== [];
    }

    /**
     * Temuan yang tidak dapat dilewati sama sekali.
     *
     * @return list<TemuanKeselamatan>
     */
    public function tidakDapatDilewati(): array
    {
        return array_values(array_filter(
            $this->aktif(),
            fn (TemuanKeselamatan $temuan): bool => ! $temuan->bolehDilewati(),
        ));
    }

    public function adaBypass(): bool
    {
        return $this->temuanBypass !== [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function ringkasanBypass(): array
    {
        return array_map(
            fn (int $index): array => $this->temuan[$index]->keArray(),
            $this->temuanBypass,
        );
    }

    /**
     * Lempar galat bila masih ada temuan yang memblokir.
     *
     * @throws PelanggaranKeselamatanException
     */
    public function pastikanBolehDfinalisasi(): void
    {
        if (! $this->adaYangMemblokir()) {
            return;
        }

        $daftar = array_map(
            fn (TemuanKeselamatan $temuan): string => $temuan->jenis->label().': '.$temuan->pesan,
            $this->memblokir(),
        );

        throw PelanggaranKeselamatanException::dariTemuan($daftar);
    }
}
