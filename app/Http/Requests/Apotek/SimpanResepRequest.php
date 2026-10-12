<?php

namespace App\Http\Requests\Apotek;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penyimpanan resep beserta baris-barisnya.
 *
 * Aturan keselamatan obat tidak divalidasi di sini. Form ini hanya menjaga
 * bentuk data; tegakan aturan dilakukan oleh GerbangKeselamatan saat
 * verifikasi, sesuai pola dua tingkat yang dipakai SIMGOS.
 */
class SimpanResepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('apotek.resep_create') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'pasien_id' => ['required', 'integer', 'exists:pasiens,id'],
            'dokter_id' => ['nullable', 'integer', 'exists:dokters,id'],
            'tanggal' => ['required', 'date'],
            'formularium' => ['required', 'integer', 'in:1,2,3'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.kode_barang' => ['required', 'string', 'max:100'],
            'items.*.nama_barang' => ['required', 'string', 'max:191'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.satuan' => ['nullable', 'string', 'max:30'],
            'items.*.ruang_id' => ['nullable', 'integer', 'min:0'],
            'items.*.asal_resep' => ['nullable', 'string', 'max:20'],
            'items.*.sisa_layanan_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.instruksi' => ['nullable', 'string', 'max:1000'],
            'items.*.signa' => ['nullable', 'string', 'max:191'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Resep harus memiliki minimal satu item obat.',
            'items.min' => 'Resep harus memiliki minimal satu item obat.',
            'items.*.kode_barang.required' => 'Kode barang wajib diisi.',
            'items.*.nama_barang.required' => 'Nama barang wajib diisi.',
            'items.*.qty.required' => 'Jumlah wajib diisi.',
            'items.*.qty.gt' => 'Jumlah harus lebih besar dari nol.',
            'formularium.in' => 'Formularium harus 1, 2, atau 3.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pendaftaran_id' => 'pendaftaran',
            'pasien_id' => 'pasien',
            'dokter_id' => 'dokter',
            'items' => 'item resep',
            'formularium' => 'formularium',
        ];
    }
}
