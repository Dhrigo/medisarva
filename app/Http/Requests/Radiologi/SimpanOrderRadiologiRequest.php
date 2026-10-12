<?php

namespace App\Http\Requests\Radiologi;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi order radiologi.
 *
 * Status kehamilan wajib dipilih, bukan dibiarkan kosong. Pemeriksaan radiologi
 * tidak dapat diverifikasi tanpa informasi tersebut karena menentukan
 * pemaparan radiasi.
 */
class SimpanOrderRadiologiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('radiologi.order') ?? false;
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
            'modality' => ['nullable', 'string', 'max:20'],
            'prioritas' => ['required', 'in:rutin,segera,darurat'],
            'tanggal' => ['required', 'date'],

            // Wajib tahu ya atau tidak; null berarti belum diketahui dan akan
            // memblokir verifikasi.
            'hamil' => ['required', 'boolean'],

            'berat_badan_kg' => ['nullable', 'integer', 'min:1', 'max:400'],
            'catatan' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.nama_pemeriksaan' => ['required', 'string', 'max:191'],
            'items.*.pemeriksaan_id' => ['nullable', 'integer'],
            'items.*.jenis_id' => ['nullable', 'integer'],
            'items.*.ruang_id' => ['nullable', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Order harus memiliki minimal satu pemeriksaan.',
            'items.min' => 'Order harus memiliki minimal satu pemeriksaan.',
            'items.*.nama_pemeriksaan.required' => 'Nama pemeriksaan wajib diisi.',
            'hamil.required' => 'Status kehamilan wajib dipilih sebelum pemeriksaan radiologi.',
            'prioritas.in' => 'Prioritas harus rutin, segera, atau darurat.',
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
            'prioritas' => 'prioritas',
            'hamil' => 'status kehamilan',
            'items' => 'item pemeriksaan',
        ];
    }
}
