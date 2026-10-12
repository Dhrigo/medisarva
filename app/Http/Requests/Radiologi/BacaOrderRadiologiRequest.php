<?php

namespace App\Http\Requests\Radiologi;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi bacaan radiolog.
 *
 * Temuan maupun kesan wajib ada; keduanya kosong ditolak supaya order tidak
 * dapat "selesai dibaca" tanpa isi. `abnormal` adalah penilaian radiolog, bukan
 * hitungan sistem, sehingga tidak divalidasi terhadap rentang rujukan.
 */
class BacaOrderRadiologiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('radiologi.baca') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'temuan' => ['required', 'string', 'max:5000'],
            'kesan' => ['required', 'string', 'max:5000'],
            'abnormal' => ['required', 'boolean'],
            'study_instance_uid' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'temuan.required' => 'Temuan wajib dituliskan.',
            'kesan.required' => 'Kesan wajib dituliskan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'temuan' => 'temuan',
            'kesan' => 'kesan',
            'study_instance_uid' => 'identitas studi DICOM',
        ];
    }
}
