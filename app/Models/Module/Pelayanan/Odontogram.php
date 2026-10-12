<?php

namespace App\Models\Module\Pelayanan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Odontogram extends Model
{
    protected $table = 'odontogram';

    protected $fillable = [
        'user_input',
        'nomor_rm',
        'nama',
        'no_rawat',
        'seks',
        'penjamin',
        'tanggal_lahir',
        'tooth_number',
        'diagnosis_code',
        'diagnosis_name',
        'procedure_code',
        'procedure_name',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get odontogram data by no_rawat
     */
    public static function getByNoRawat($noRawat)
    {
        return self::where('no_rawat', $noRawat)->get();
    }

    /**
     * Save odontogram data
     */
    public static function saveOdontogramData($noRawat, $toothElements, $patientData = [])
    {
        // Delete existing data for this no_rawat
        self::where('no_rawat', $noRawat)->delete();

        // Insert new data
        $data = [];
        foreach ($toothElements as $element) {
            $data[] = [
                'user_input' => Auth::user()->name ?? 'System',
                'nomor_rm' => $patientData['nomor_rm'] ?? null,
                'nama' => $patientData['nama'] ?? null,
                'no_rawat' => $noRawat,
                'seks' => $patientData['seks'] ?? null,
                'penjamin' => $patientData['penjamin'] ?? null,
                'tanggal_lahir' => $patientData['tanggal_lahir'] ?? null,
                'tooth_number' => $element['toothNumber'],
                'diagnosis_code' => $element['diagnosis'],
                'diagnosis_name' => $element['diagnosisName'],
                'procedure_code' => $element['procedure'] ?: null,
                'procedure_name' => $element['procedureName'] ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (! empty($data)) {
            self::insert($data);
        }
    }
}
