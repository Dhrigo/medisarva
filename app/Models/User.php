<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Dokter;
use App\Models\Module\SDM\Staff;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Nama peran pengguna, diturunkan dari posker.
     *
     * Mengembalikan array kosong bila pengguna tidak terhubung ke posker atau
     * poskernya belum memiliki peran. Sebelumnya fungsi ini mengembalikan
     * `['Admin']` sebagai nilai bawaan, sehingga setiap pengguna tanpa posker
     * otomatis menjadi superuser. Kekurangan tersebut membuat satu akun
     * terputus dari data kepegawaian otomatis memegang seluruh izin aplikasi.
     *
     * @return list<string>
     */
    public function getRolesFromPosker(): array
    {
        $posker = $this->getPosker();

        if ($posker === null || $posker->roles->isEmpty()) {
            return [];
        }

        return $posker->roles->pluck('name')->all();
    }

    /**
     * Apakah pengguna memiliki izin granular tertentu?
     *
     * Otorisasi mengikuti rantai User -> Staff/Dokter/Perawat -> Posker -> Role
     * -> Permission. Role tidak diberikan langsung ke User karena struktur
     * kepegawaian SIMGOS memakai Posker sebagai sumber kebenaran.
     *
     * Pengguna tanpa posker tidak memiliki izin apa pun.
     */
    public function hasIzin(string $permission): bool
    {
        return $this->getPermissionNames()->contains($permission);
    }

    /**
     * Seluruh nama izin yang dimiliki pengguna, dari role melalui posker.
     *
     * @return Collection<int, string>
     */
    public function getPermissionNames(): Collection
    {
        $posker = $this->getPosker();

        if ($posker === null) {
            return collect();
        }

        return $posker->roles
            ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
            ->unique()
            ->values();
    }

    /**
     * Posker yang terhubung dengan pengguna ini, atau null bila tidak ada.
     */
    public function getPosker(): ?Posker
    {
        $staff = Staff::where('users', $this->id)->first()
            ?? Dokter::where('users', $this->id)->first()
            ?? perawat::where('users', $this->id)->first();

        if (! $staff || ! $staff->status_pegawaian) {
            return null;
        }

        return Posker::with(['roles.permissions'])->find($staff->status_pegawaian);
    }
}
