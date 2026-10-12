<?php

namespace App\Services\Bridging;

use Carbon\CarbonImmutable;

/**
 * Tanda tangan BPJS VClaim.
 *
 * BPJS meminta trio header: X-Cons-ID, X-Timestamp, dan X-Signature. Signature
 * dihitung HMAC-SHA256 atas password memakai consId dan timestamp; analisis
 * mencatat itu disimpan ke `aplikasi.signature`. Apps Klinik menegakkan
 * ketiga header selalu terisi bersama.
 */
final class PenandatanganBpjs
{
    public function __construct(
        private readonly string $consId,
        private readonly string $secret,
        private readonly ?string $userKey = null,
    ) {}

    /**
     * Buat trio header pada satu momen.
     *
     * @return array{cons_id: string, timestamp: string, signature: string}
     */
    public function tandatangan(): array
    {
        if ($this->consId === '' || $this->secret === '') {
            throw new \RuntimeException('consId dan secret BPJS wajib terisi.');
        }

        $waktu = CarbonImmutable::now();
        $timestamp = $waktu->timestamp;

        return [
            'cons_id' => $this->consId,
            'timestamp' => (string) $timestamp,
            'signature' => hash_hmac('sha256', $this->consId.'&'.$timestamp, $this->secret),
        ];
    }

    /**
     * Sebagai trio header siap dipasang pada HTTP.
     *
     * @return array<string, string>
     */
    public function header(): array
    {
        $t = $this->tandatangan();

        return [
            'X-Cons-ID' => $t['cons_id'],
            'X-Timestamp' => $t['timestamp'],
            'X-Signature' => $t['signature'],
            'Content-Type' => 'application/x-www-form-urlencoded',
        ];
    }

    /**
     * cegah sisi lain untuk memanggil dengan userKey yang belum terisi bila
     * masih ada sekian tandaURL harus lengkap.
     */
    public function siapUntukVclaim(): bool
    {
        return $this->consId !== '' && $this->secret !== '' && $this->userKey !== null && $this->userKey !== '';
    }
}
