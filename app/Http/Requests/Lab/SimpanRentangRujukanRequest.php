<?php

namespace App\Http\Requests\Lab;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

/**
 * Validasi rentang rujukan untuk satu parameter laboratorium.
 *
 * Aturan paling penting di sini adalah konsistensi antis: batas minimum tidak
 * boleh lebih besar dari batas maksimum, dan nilai kritis tidak boleh berada di
 * dalam rentang normal. Kombinasi yang tidak masuk akal akan menghasilkan
 * bendera abnormal yang menyesatkan.
 */
class SimpanRentangRujukanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('lab.parameter_manage') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'lab_parameter_id' => ['required', 'integer', 'exists:lab_parameters,id'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'usia_min_bulan' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'usia_max_bulan' => ['nullable', 'integer', 'min:0', 'max:1440', 'gte:usia_min_bulan'],
            'nilai_min' => ['nullable', 'numeric'],
            'nilai_max' => ['nullable', 'numeric', 'gte:nilai_min'],
            'nilai_min_kritis' => ['nullable', 'numeric', 'lt:nilai_min'],
            'nilai_max_kritis' => ['nullable', 'numeric', 'gt:nilai_max'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'aktif' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lab_parameter_id.required' => 'Parameter wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            'usia_max_bulan.gte' => 'Batas usia maksimal tidak boleh lebih kecil dari batas minimal.',
            'nilai_max.gte' => 'Nilai normal maksimal tidak boleh lebih kecil dari nilai normal minimal.',
            'nilai_min_kritis.lt' => 'Ambang kritis bawah harus berada di bawah nilai normal minimal.',
            'nilai_max_kritis.gt' => 'Ambang kritis atas harus berada di atas nilai normal maksimal.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lab_parameter_id' => 'parameter',
            'jenis_kelamin' => 'jenis kelamin',
            'usia_min_bulan' => 'usia minimal',
            'usia_max_bulan' => 'usia maksimal',
            'nilai_min' => 'nilai normal minimal',
            'nilai_max' => 'nilai normal maksimal',
            'nilai_min_kritis' => 'ambang kritis bawah',
            'nilai_max_kritis' => 'ambang kritis atas',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function failedValidation(Validator $validator): void
    {
        Log::warning('Validasi rentang rujukan ditolak', [
            'parameter' => $this->input('lab_parameter_id'),
            'nilai' => $this->only(['nilai_min', 'nilai_max', 'nilai_min_kritis', 'nilai_max_kritis']),
            'errors' => $validator->errors()->all(),
        ]);

        parent::failedValidation($validator);
    }
}
