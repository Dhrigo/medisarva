<?php

namespace App\Http\Requests\Lab;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi penyimpanan master parameter laboratorium.
 *
 * Nilai rujukan tidak disimpan di sini; itu milik rentang rujukan. Yang
 * dijaga di sini adalah keunikan kode, konsistensi satuan, dan bahwa parameter
 * numerik wajib memiliki satuan karena nilainya dibandingkan dengan rentang
 * yang dinyatakan eksplisit.
 */
class SimpanParameterLabRequest extends FormRequest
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
        $parameterId = $this->route('parameter')?->id;

        return [
            'kode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('lab_parameters', 'kode')->ignore($parameterId),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'satuan' => [
                Rule::requiredIf(fn (): bool => $this->boolean('numerik')),
                'nullable',
                'string',
                'max:30',
            ],
            'loinc' => ['nullable', 'string', 'max:30'],
            'metode' => ['nullable', 'string', 'max:100'],
            'numerik' => ['required', 'boolean'],
            'aktif' => ['required', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode parameter wajib diisi.',
            'kode.unique' => 'Kode parameter sudah dipakai parameter lain.',
            'nama.required' => 'Nama parameter wajib diisi.',
            'satuan.required' => 'Parameter numerik wajib memiliki satuan.',
            'urutan.integer' => 'Urutan harus berupa angka.',
            'urutan.min' => 'Urutan tidak boleh negatif.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode parameter',
            'nama' => 'nama parameter',
            'satuan' => 'satuan',
            'loinc' => 'kode LOINC',
            'metode' => 'metode',
            'urutan' => 'urutan',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode' => strtoupper(trim((string) $this->input('kode'))),
            'nama' => ucfirst(trim((string) $this->input('nama'))),
            'satuan' => $this->filled('satuan')
                ? trim((string) $this->input('satuan'))
                : null,
        ]);
    }
}
