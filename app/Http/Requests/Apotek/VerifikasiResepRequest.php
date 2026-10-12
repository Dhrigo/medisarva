<?php

namespace App\Http\Requests\Apotek;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi permintaan verifikasi resep.
 *
 * Melewati aturan keselamatan dibatasi pada temuan yang memang boleh
 * dilewati, dan wajib disertai alasan. Izin `apotek.resep_bypass` terpisah
 * dari `apotek.resep_verify` supaya fasilitas ini dapat dicabut tanpa
 * kehilangan kewenangan verifikasi rutin.
 */
class VerifikasiResepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('apotek.resep_verify') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Indeks temuan yang diputuskan dilewati.
            'temuan_bypass' => ['nullable', 'array'],
            'temuan_bypass.*' => ['integer', 'min:0', 'max:100'],

            'alasan_bypass' => [
                Rule::requiredIf(fn (): bool => $this->filled('temuan_bypass')),
                'nullable',
                'string',
                'min:10',
                'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'temuan_bypass.array' => 'Daftar temuan yang dilewati tidak valid.',
            'alasan_bypass.required' => 'Melewati aturan keselamatan wajib disertai alasan.',
            'alasan_bypass.min' => 'Alasan bypass minimal 10 karakter agar dapat ditelaah.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'temuan_bypass' => 'temuan yang dilewati',
            'alasan_bypass' => 'alasan bypass',
        ];
    }
}
