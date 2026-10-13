<?php

namespace App\Services;

use App\Models\Settings\License;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class LicenseService
{
    /**
     * Check if license is valid
     */
    public static function checkLicense(): array
    {
        try {
            // Saklar bypass tahap pembangunan: lisensi selalu dianggap aktif.
            // Produksi wajib membiarkannya false (atau tidak mengisi).
            if ((bool) config('license.bypass', false)) {
                return [
                    'valid' => true,
                    'status' => 'active',
                    'message' => 'Kabaikan lisensi masih dalam pembaharuan; tahap praproduksi.',
                    'license_data' => [
                        'license_key' => 'BYPASS',
                        'license_type' => 'dev',
                        'end_date' => null,
                    ],
                ];
            }

            $license = License::first();

            // Jika tidak ada license
            if (! $license) {
                return [
                    'valid' => false,
                    'status' => 'no_license',
                    'message' => 'License tidak ditemukan',
                    'can_renew' => true,
                ];
            }

            // Cek status license
            $status = strtolower($license->status ?? 'inactive');

            // Jika status inactive atau expired
            if (in_array($status, ['inactive', 'expired', 'suspended'])) {
                return [
                    'valid' => false,
                    'status' => $status,
                    'message' => 'License '.ucfirst($status),
                    'can_renew' => true,
                    'license_data' => [
                        'license_key' => $license->license_key,
                        'license_type' => $license->license_type,
                        'end_date' => $license->end_date ? $license->end_date->format('d-m-Y') : null,
                    ],
                ];
            }

            // Cek apakah end_date sudah terlewat
            if ($license->end_date) {
                $endDate = $license->end_date instanceof Carbon
                    ? $license->end_date
                    : Carbon::parse($license->end_date);

                if ($endDate->isPast()) {
                    // Update status ke expired
                    $license->status = 'expired';
                    $license->save();

                    return [
                        'valid' => false,
                        'status' => 'expired',
                        'message' => 'License telah kadaluarsa pada '.$endDate->format('d-m-Y'),
                        'can_renew' => true,
                        'license_data' => [
                            'license_key' => $license->license_key,
                            'license_type' => $license->license_type,
                            'end_date' => $endDate->format('d-m-Y'),
                        ],
                    ];
                }

                // Cek apakah akan expired dalam 7 hari (warning)
                if ($endDate->diffInDays(now()) <= 7 && $endDate->isFuture()) {
                    return [
                        'valid' => true,
                        'status' => 'active',
                        'warning' => true,
                        'message' => 'License akan berakhir dalam '.$endDate->diffInDays(now()).' hari',
                        'license_data' => [
                            'license_key' => $license->license_key,
                            'license_type' => $license->license_type,
                            'end_date' => $endDate->format('d-m-Y'),
                        ],
                    ];
                }
            }

            // License valid
            return [
                'valid' => true,
                'status' => 'active',
                'message' => 'License aktif',
                'license_data' => [
                    'license_key' => $license->license_key,
                    'license_type' => $license->license_type,
                    'end_date' => $license->end_date ? $license->end_date->format('d-m-Y') : null,
                ],
            ];

        } catch (\Exception $e) {
            Log::error('License check error: '.$e->getMessage());

            return [
                'valid' => false,
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat memeriksa license',
                'can_renew' => true,
            ];
        }
    }

    /**
     * Check if user can renew license (admin or manajemen role)
     *
     * @param  User  $user
     */
    public static function canRenewLicense($user): bool
    {
        if (! $user) {
            Log::warning('canRenewLicense: User is null');

            return false;
        }

        // Cek role user (sesuaikan dengan struktur role di aplikasi Anda)
        $allowedRoles = ['admin', 'manajemen', 'superadmin', 'Admin', 'Manajemen', 'SuperAdmin'];

        // Jika menggunakan Spatie Permission
        if (method_exists($user, 'hasRole')) {
            // Get all user roles
            $userRoles = $user->getRoleNames()->toArray();
            Log::info('canRenewLicense: User roles from Spatie', [
                'user_id' => $user->id,
                'roles' => $userRoles,
            ]);

            foreach ($allowedRoles as $role) {
                if ($user->hasRole($role)) {
                    Log::info('canRenewLicense: User has allowed role', [
                        'user_id' => $user->id,
                        'role' => $role,
                    ]);

                    return true;
                }
            }
        }

        // Cek dari method getRolesFromPosker jika ada
        if (method_exists($user, 'getRolesFromPosker')) {
            $poskerRoles = $user->getRolesFromPosker();
            Log::info('canRenewLicense: User roles from Posker', [
                'user_id' => $user->id,
                'roles' => $poskerRoles,
            ]);

            foreach ($poskerRoles as $role) {
                if (in_array(strtolower($role), array_map('strtolower', $allowedRoles))) {
                    Log::info('canRenewLicense: User has allowed role from Posker', [
                        'user_id' => $user->id,
                        'role' => $role,
                    ]);

                    return true;
                }
            }
        }

        // Jika menggunakan field role langsung
        if (isset($user->role)) {
            Log::info('canRenewLicense: Checking direct role field', [
                'user_id' => $user->id,
                'role' => $user->role,
            ]);

            if (in_array(strtolower($user->role), array_map('strtolower', $allowedRoles))) {
                return true;
            }
        }

        Log::warning('canRenewLicense: User does not have allowed role', [
            'user_id' => $user->id,
            'user_name' => $user->name ?? 'unknown',
        ]);

        return false;
    }
}
