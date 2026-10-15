<?php

namespace App\Http\Controllers\Module\Pasien;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Pcare_Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Satu_Sehat_Controller;
use App\Models\Module\Master\Data\Umum\Agama;
use App\Models\Module\Master\Data\Umum\Asuransi;
use App\Models\Module\Master\Data\Umum\Bahasa;
use App\Models\Module\Master\Data\Umum\Bangsa;
use App\Models\Module\Master\Data\Umum\Goldar;
use App\Models\Module\Master\Data\Umum\Kelamin;
use App\Models\Module\Master\Data\Umum\Pekerjaan;
use App\Models\Module\Master\Data\Umum\Pendidikan;
use App\Models\Module\Master\Data\Umum\Pernikahan;
use App\Models\Module\Master\Data\Umum\Suku;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pasien\Pasien_History;
use App\Models\Module\Pelayanan\Pelayanan;
use App\Models\Module\Pemdaftaran\Antrian_Pasien;
use App\Models\Settings\Web_Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log as FacadesLog;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\District;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Models\Village;

class PasienController extends Controller
{
    public function index(Request $request)
    {
        // Server-side pagination untuk performa yang lebih baik
        $perPage = $request->get('per_page', 25); // Default 25 records per page
        $search = $request->get('search', '');

        // Query builder dengan optimasi - tambahkan semua field yang diperlukan untuk edit/verifikasi
        $query = Pasien::query()
            ->select([
                'id',
                'no_rm',
                'nik',
                'nama',
                'tanggal_lahir',
                'seks',
                'telepon',
                'alamat',
                'goldar',
                'verifikasi',
                'created_at',
                'provinsi_kode',
                'kabupaten_kode',
                'kecamatan_kode',
                'desa_kode',
                'no_bpjs',
                // Tambahkan field yang diperlukan untuk edit/verifikasi
                'tempat_lahir',
                'rt',
                'rw',
                'kode_pos',
                'kode_ihs',
                'jenis_peserta_bpjs',
                'kelas_bpjs',
                'provide',
                'kodeprovide',
                'hubungan_keluarga',
                'tgl_exp_bpjs',
                'pernikahan',
                'kewarganegaraan',
                'agama',
                'pendidikan',
                'pekerjaan',
                'suku',
                'bangsa',
                'bahasa',
                'penjamin_2_nama',
                'penjamin_2_no',
                'penjamin_3_nama',
                'penjamin_3_no',
                'foto',
                'gen_const',
                'pst_prol',
                'pst_prb',
            ])
            ->with([
                'goldarRelation:id,nama,rhesus',
                'provinsi:code,name',
                'kabupaten:code,name',
                'kecamatan:code,name',
                'desa:code,name',
            ]);

        // Search functionality
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_rm', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('no_bpjs', 'like', "%{$search}%");
            });
        }

        // Filter by verification status if requested
        if ($request->has('verifikasi') && $request->verifikasi !== '') {
            $query->where('verifikasi', $request->verifikasi);
        }

        // Paginate with optimized ordering
        $pasiens = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Hitung statistik dengan query yang lebih efisien - gunakan cache
        $pasienallold = cache()->remember('pasien_verified_count', 300, function () {
            return Pasien::where('verifikasi', 2)->count();
        });

        $pasienallnewnow = cache()->remember('pasien_new_this_month', 300, function () {
            return Pasien::whereMonth('created_at', now()->month)->count();
        });

        $pasienall = cache()->remember('pasien_total_count', 300, function () {
            return Pasien::count();
        });

        $pasiennoverif = cache()->remember('pasien_unverified_count', 300, function () {
            return Pasien::where('verifikasi', 1)->count();
        });

        // Data master untuk dropdown - gunakan cache
        $provinsi = cache()->remember('provinces_list', 3600, function () {
            return Province::select('id', 'name', 'code')->orderBy('name')->get();
        });

        // Data master lainnya - gunakan cache
        $kelamin = cache()->remember('kelamin_list', 3600, function () {
            return Kelamin::select('id', 'nama')->get();
        });

        $goldar = cache()->remember('goldar_list', 3600, function () {
            return Goldar::select('id', 'nama', 'rhesus')->get();
        });

        $pernikahan = cache()->remember('pernikahan_list', 3600, function () {
            return Pernikahan::select('id', 'nama')->get();
        });

        $agama = cache()->remember('agama_list', 3600, function () {
            return Agama::select('id', 'nama')->get();
        });

        $pendidikan = cache()->remember('pendidikan_list', 3600, function () {
            return Pendidikan::select('id', 'nama')->get();
        });

        $pekerjaan = cache()->remember('pekerjaan_list', 3600, function () {
            return Pekerjaan::select('id', 'name')->get();
        });

        $suku = cache()->remember('suku_list', 3600, function () {
            return Suku::select('id', 'nama')->get();
        });

        $bangsa = cache()->remember('bangsa_list', 3600, function () {
            return Bangsa::select('id', 'nama')->get();
        });

        $bahasa = cache()->remember('bahasa_list', 3600, function () {
            return Bahasa::select('id', 'nama')->get();
        });

        $asuransi = cache()->remember('asuransi_list', 3600, function () {
            return Asuransi::select('id', 'nama')->get();
        });

        return Inertia::render('module/pasien/pasien', [
            'pasiensData' => $pasiens,
            'pasienallold' => $pasienallold,
            'pasienallnewnow' => $pasienallnewnow,
            'pasienall' => $pasienall,
            'pasiennoverif' => $pasiennoverif,
            'provinsi' => $provinsi,
            'kelamin' => $kelamin,
            'goldar' => $goldar,
            'pernikahan' => $pernikahan,
            'agama' => $agama,
            'pendidikan' => $pendidikan,
            'pekerjaan' => $pekerjaan,
            'suku' => $suku,
            'bangsa' => $bangsa,
            'bahasa' => $bahasa,
            'asuransi' => $asuransi,
            'filters' => [
                'search' => $search,
                'verifikasi' => $request->get('verifikasi', ''),
                'per_page' => $perPage,
            ],
        ]);
    }

    private function createNoRM()
    {
        // Ambil No RM terbesar di database
        $lastNoRM = Pasien::max('no_rm');

        if ($lastNoRM) {
            // Jika ada data, tambahkan 1 ke No RM terakhir
            $newNoRM = str_pad((int) $lastNoRM + 1, 6, '0', STR_PAD_LEFT);
        } else {
            // Jika tidak ada data pasien, mulai dari 000001
            $newNoRM = '000001';
        }

        return $newNoRM;
    }

    private function generateNomorAntrian($prefix = 'A')
    {
        $today = now()->toDateString();

        // Ambil antrian terakhir hari ini untuk prefix tertentu
        $lastAntrian = Antrian_Pasien::where('prefix', $prefix)
            ->whereDate('tanggal', $today)
            ->orderBy('nomor', 'desc')
            ->first();

        $nomor = $lastAntrian ? $lastAntrian->nomor + 1 : 1;

        return [
            'prefix' => $prefix,
            'nomor' => $nomor,
            'tanggal' => $today,
        ];
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'nama' => 'required|string|max:255',
                'umum_tanpa_nik' => 'nullable|in:0,1',
                // NIK wajib kecuali jika pasien umum tanpa NIK
                'nik' => 'nullable|string|max:20',
                'no_bpjs' => 'nullable|string|max:20',
                'tgl_lahir' => 'required|date',
                'kelamin' => 'required',
                'telepon' => 'nullable|string|max:20',
                'alamat' => 'nullable|string|max:255',
                'goldar' => 'nullable',
                'pernikahan' => 'nullable',
                'foto' => 'nullable|image|max:2048',
            ]);

            // Simpan foto jika ada
            $fotoPath = null;
            if ($request->hasFile('foto')) {
                $fotoPath = $request->file('foto')->store('pasien_foto', 'public');
            }

            // Coba ambil data dari BPJS, jika gagal gunakan data input
            $bpjsData = [];
            $ihsFromSatuSehat = null;
            // Hanya coba fetch jika NIK tersedia (bukan pasien umum tanpa NIK)
            if (! empty($request->nik)) {
                try {
                    $pcareController = new Pcare_Controller;
                    $response = $pcareController->get_peserta($request->nik);
                    $data = json_decode($response->getContent(), true);

                    if (isset($data['data']) && $data['data']) {
                        $bpjsData = $data['data'];
                    }
                } catch (\Exception $e) {
                    FacadesLog::error('BPJS data fetch failed: '.$e->getMessage());
                    // Lanjutkan dengan data input saja
                }
            }
            // Gunakan NIK dari BPJS jika tersedia dan tidak kosong, jika kosong fallback ke input request
            $nik = ! empty($bpjsData['noKTP']) ? $bpjsData['noKTP'] : $request->nik;

            // Jika bukan pasien umum dan NIK kosong -> tolak
            // if (empty($request->umum_tanpa_nik) && !$nik) {
            //     return redirect()->back()->with('error', 'NIK pasien wajib diisi!');
            // }

            try {
                // Fetch IHS hanya bila NIK tersedia
                if (! empty($nik)) {
                    $satuSehatController = new Satu_Sehat_Controller;
                    $responseIhs = $satuSehatController->get_peserta($nik);
                    $dataIhs = json_decode($responseIhs->getContent(), true);
                    if (($dataIhs['status'] ?? '') === 'success') {
                        $ihsFromSatuSehat = $dataIhs['data'] ?? null;
                    }
                }
            } catch (\Exception $e) {
                FacadesLog::error('Satu Sehat fetch failed: '.$e->getMessage());
            }

            // Simpan data pasien baru
            $pasienData = [
                'nik' => $nik,
                'nama' => $bpjsData['nama'] ?? $request->nama,
                'tanggal_lahir' => $request->tgl_lahir,
                'seks' => $request->kelamin,
                'telepon' => $bpjsData['noHP'] ?? $request->telepon,
                'alamat' => $request->alamat,
                'goldar' => $request->goldar,
                'pernikahan' => $request->pernikahan,
                'no_bpjs' => $bpjsData['noKartu'] ?? $request->no_bpjs ?? null,
                'tgl_exp_bpjs' => $bpjsData['tglAkhirBerlaku'] ?? null,
                'kelas_bpjs' => $bpjsData['jnsKelas']['nama'] ?? null,
                'jenis_peserta_bpjs' => $bpjsData['jnsPeserta']['nama'] ?? null,
                'provide' => $bpjsData['kdProviderPst']['nmProvider'] ?? null,
                'kodeprovide' => $bpjsData['kdProviderPst']['kdProvider'] ?? null,
                'hubungan_keluarga' => $bpjsData['hubunganKeluarga'] ?? null,
                'kode_ihs' => $ihsFromSatuSehat,
                'kewarganegaraan' => 'wni',
                'verifikasi' => 1,
                'foto' => $fotoPath,
                'pst_prol' => $bpjsData['pstProl'] ?? null,
                'pst_prb' => $bpjsData['pstPrb'] ?? null,
            ];

            // Pastikan UUID terisi saat insert pertama kali (kolom uuid NOT NULL)
            // Cari pasien existing hanya jika ada identifier yang valid (nik atau no_bpjs)
            $existing = null;
            if (! empty($nik)) {
                $existing = Pasien::where('nik', $nik)->first();
            }
            if (! $existing && ! empty($pasienData['no_bpjs'])) {
                $existing = Pasien::where('no_bpjs', $pasienData['no_bpjs'])->first();
            }

            if ($existing) {
                $existing->update($pasienData);
                $pasien = $existing;
                if (empty($pasien->uuid)) {
                    $pasien->uuid = Str::uuid()->toString();
                    $pasien->save();
                }
            } else {
                $pasien = Pasien::create(array_merge($pasienData, [
                    'uuid' => Str::uuid()->toString(),
                    'no_rm' => $this->createNoRM(),
                ]));
            }

            $antrianData = $this->generateNomorAntrian('A');

            $antrian = Antrian_Pasien::create([
                'pasien_id' => $pasien->id,
                'prefix' => $antrianData['prefix'],
                'nomor' => $antrianData['nomor'],
                'tanggal' => $antrianData['tanggal'],
            ]);

            $antrianRecord = $antrian->prefix.'-'.$antrian->nomor;

            // Clear cache setelah data berubah
            $this->clearPasienCache();

            return redirect()->back()->with([
                'success' => 'Pasien berhasil didaftarkan atau diperbarui!',
                'nomor_antrian' => $antrianRecord, // ambil field nomor, bukan object
            ]);
        } catch (\Exception $e) {
            FacadesLog::error('Error creating pasien: '.$e->getMessage());

            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan data pasien: '.$e->getMessage());
        }
    }

    public function verifikasi(Request $request)
    {
        $data = $request->validate([
            'nomor_rm' => 'required',
            'nama' => 'sometimes',
            'nik' => 'sometimes',
            'tempat_lahir' => 'sometimes',
            'tanggal_lahir' => 'sometimes|date',
            'provinsi' => 'sometimes',
            'kabupaten' => 'sometimes',
            'kecamatan' => 'sometimes',
            'desa' => 'sometimes',
            'rt' => 'sometimes',
            'rw' => 'sometimes',
            'kode_pos' => 'sometimes',
            'alamat' => 'sometimes',
            'noka' => 'sometimes|nullable',
            'noihs' => 'sometimes|nullable',
            'jenis_kartu' => 'sometimes|nullable',
            'kelas' => 'sometimes|nullable',
            'provide' => 'sometimes|nullable',
            'kodeprovide' => 'sometimes|nullable',
            'hubungan_keluarga' => 'sometimes|nullable',
            'tgl_exp_bpjs' => 'sometimes|nullable',
            'seks' => 'sometimes|exists:kelamins,id',
            'goldar' => 'sometimes',
            'pernikahan' => 'sometimes',
            'kewarganegaraan' => 'sometimes',
            'agama' => 'sometimes',
            'pendidikan' => 'sometimes',
            'status_kerja' => 'sometimes',
            'telepon' => 'sometimes',
            'suku' => 'sometimes',
            'bangsa' => 'sometimes',
            'bahasa' => 'sometimes',
            'penjamin_2' => 'sometimes|nullable',
            'penjamin_2_info' => 'sometimes|nullable',
            'penjamin_3' => 'sometimes|nullable',
            'penjamin_3_info' => 'sometimes|nullable',
            'aktif_penjamin_2' => 'nullable',
            'aktif_penjamin_3' => 'nullable',
            'pst_prol' => 'sometimes|nullable',
            'pst_prb' => 'sometimes|nullable',
        ]);

        $pasien = Pasien::with('goldarRelation')->where('no_rm', $request->nomor_rm)->first();

        if (! $pasien) {
            return redirect()->back()->withErrors(['msg' => 'Pasien tidak ditemukan']);
        }

        // Ambil kode untuk alamat dari ID atau CODE yang dikirim, fallback ke nilai existing
        $provinsiKode = $request->filled('provinsi') ? $this->resolveRegionCode($request->provinsi, Province::class) : $pasien->provinsi_kode;
        $kabupatenKode = $request->filled('kabupaten') ? $this->resolveRegionCode($request->kabupaten, City::class) : $pasien->kabupaten_kode;
        $kecamatanKode = $request->filled('kecamatan') ? $this->resolveRegionCode($request->kecamatan, District::class) : $pasien->kecamatan_kode;
        $desaKode = $request->filled('desa') ? $this->resolveRegionCode($request->desa, Village::class) : $pasien->desa_kode;

        $aktifPenjamin2 = $request->boolean('aktif_penjamin_2');
        $aktifPenjamin3 = $request->boolean('aktif_penjamin_3');
        // Jika nik diinput dan noihs kosong, coba ambil kode IHS dari Satu Sehat
        $resolvedNoIhs = $request->has('noihs') ? $request->noihs : $pasien->kode_ihs;
        if ($request->has('nik') && empty($resolvedNoIhs)) {
            try {
                $satuSehatController = new Satu_Sehat_Controller;
                $responseIhs = $satuSehatController->get_peserta($request->nik);
                $dataIhs = json_decode($responseIhs->getContent(), true);
                if (($dataIhs['status'] ?? '') === 'success' && ! empty($dataIhs['data'])) {
                    $resolvedNoIhs = $dataIhs['data'];
                }
            } catch (\Throwable $e) {
                // Diabaikan, lanjutkan tanpa IHS
            }
        }

        // Susun payload update terlebih dahulu (merge request + existing)
        $payload = [
            'nama' => $request->has('nama') ? $request->nama : $pasien->nama,
            'nik' => $request->has('nik') ? $request->nik : $pasien->nik,
            'tempat_lahir' => $request->has('tempat_lahir') ? $request->tempat_lahir : $pasien->tempat_lahir,
            'tanggal_lahir' => $request->has('tanggal_lahir') ? $request->tanggal_lahir : $pasien->tanggal_lahir,
            'provinsi_kode' => $provinsiKode,
            'kabupaten_kode' => $kabupatenKode,
            'kecamatan_kode' => $kecamatanKode,
            'desa_kode' => $desaKode,
            'rt' => $request->has('rt') ? $request->rt : $pasien->rt,
            'rw' => $request->has('rw') ? $request->rw : $pasien->rw,
            'kode_pos' => $request->has('kode_pos') ? $request->kode_pos : $pasien->kode_pos,
            'alamat' => $request->has('alamat') ? $request->alamat : $pasien->alamat,
            'no_bpjs' => $request->has('noka') ? $request->noka : $pasien->no_bpjs,
            'kode_ihs' => $resolvedNoIhs,
            'jenis_peserta_bpjs' => $request->has('jenis_kartu') ? $request->jenis_kartu : $pasien->jenis_peserta_bpjs,
            'kelas_bpjs' => $request->has('kelas') ? $request->kelas : $pasien->kelas_bpjs,
            'provide' => $request->has('provide') ? $request->provide : $pasien->provide,
            'kodeprovide' => ($request->kodeprovide === '-') ? null : ($request->has('kodeprovide') ? $request->kodeprovide : $pasien->kodeprovide),
            'hubungan_keluarga' => $request->has('hubungan_keluarga') ? $request->hubungan_keluarga : $pasien->hubungan_keluarga,
            'tgl_exp_bpjs' => $request->has('tgl_exp_bpjs') ? $request->tgl_exp_bpjs : $pasien->tgl_exp_bpjs,
            'seks' => $request->has('seks') ? $request->seks : $pasien->seks,
            'goldar' => $request->has('goldar') ? $request->goldar : $pasien->goldar,
            'pernikahan' => $request->has('pernikahan') ? $request->pernikahan : $pasien->pernikahan,
            'kewarganegaraan' => $request->has('kewarganegaraan') ? $request->kewarganegaraan : $pasien->kewarganegaraan,
            'agama' => $request->has('agama') ? $request->agama : $pasien->agama,
            'pendidikan' => $request->has('pendidikan') ? $request->pendidikan : $pasien->pendidikan,
            'pekerjaan' => $request->has('status_kerja') ? $request->status_kerja : $pasien->pekerjaan,
            'telepon' => $request->has('telepon') ? $request->telepon : $pasien->telepon,
            'suku' => $request->has('suku') ? $request->suku : $pasien->suku,
            'bangsa' => $request->has('bangsa') ? $request->bangsa : $pasien->bangsa,
            'bahasa' => $request->has('bahasa') ? $request->bahasa : $pasien->bahasa,
            'penjamin_2_no' => $aktifPenjamin2 ? $request->penjamin_2_info : null,
            'penjamin_3_nama' => $aktifPenjamin3 ? $request->penjamin_3 : null,
            'penjamin_3_no' => $aktifPenjamin3 ? $request->penjamin_3_info : null,
            'pst_prol' => $request->has('pst_prol') ? $request->pst_prol : $pasien->pst_prol,
            'pst_prb' => $request->has('pst_prb') ? $request->pst_prb : $pasien->pst_prb,
        ];

        // Cek kelengkapan berdasarkan payload akhir (bukan data lama)
        // NIK tidak termasuk field wajib untuk verifikasi (pasien umum tanpa NIK tetap bisa terverifikasi)
        $requiredPayloadKeys = [
            'tempat_lahir',
            'tanggal_lahir',
            'provinsi_kode',
            'kabupaten_kode',
            'kecamatan_kode',
            'desa_kode',
            'rt',
            'rw',
            'kode_pos',
            'alamat',
            'seks',
            'goldar',
            'pernikahan',
            'kewarganegaraan',
            'agama',
            'pendidikan',
            'pekerjaan',
            'telepon',
            'suku',
            'bangsa',
            'bahasa',
        ];
        $isDataComplete = true;
        foreach ($requiredPayloadKeys as $key) {
            if (empty($payload[$key])) {
                $isDataComplete = false;
                break;
            }
        }

        // Set status verifikasi pada payload dan update sekali saja
        $payload['verifikasi'] = $isDataComplete ? 2 : 1;

        $pasien->update($payload);

        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->storeAs('public/pasien', $filename);
            $pasien->update(['foto' => $filename]);
        }

        $message = $isDataComplete ? 'Data pasien berhasil dilengkapi dan terverifikasi!' : 'Data pasien berhasil diperbarui, namun masih perlu dilengkapi!';

        // Realtime sync ke remote apps jika grup=1
        if ((string) env('PASIEN_SYNC_GROUP', '0') === '1') {
            $this->sendPasienSyncToRemotes($pasien, 'upsert');
        }

        // Clear cache setelah data berubah
        $this->clearPasienCache();

        return redirect()->back()->with('success', $message);
    }

    public function update(Request $request)
    {
        // Validasi field wajib untuk verifikasi - gunakan nama field yang sama dengan form
        $request->validate([
            'nomor_rm' => 'required',
            'nama' => 'required',
            'nik' => 'required',
            'tempat_lahir' => 'required',
            'tanggal_lahir' => 'required|date',
            'provinsi' => 'required',
            'kabupaten' => 'required',
            'kecamatan' => 'required',
            'desa' => 'required',
            'rt' => 'required',
            'rw' => 'required',
            'kode_pos' => 'required',
            'alamat' => 'required',
            'noka' => 'nullable',
            'noihs' => 'nullable',
            'jenis_kartu' => 'nullable',
            'kelas' => 'nullable',
            'provide' => 'nullable',
            'kodeprovide' => 'nullable',
            'hubungan_keluarga' => 'nullable',
            'tgl_exp_bpjs' => 'nullable',
            'seks' => 'required|exists:kelamins,id',
            'goldar' => 'required',
            'pernikahan' => 'required',
            'kewarganegaraan' => 'required',
            'agama' => 'required',
            'pendidikan' => 'required',
            'status_kerja' => 'required',
            'telepon' => 'required',
            'suku' => 'required',
            'bangsa' => 'required',
            'bahasa' => 'required',
            'penjamin_2' => 'nullable',
            'penjamin_2_info' => 'nullable',
            'penjamin_3' => 'nullable',
            'penjamin_3_info' => 'nullable',
            'aktif_penjamin_2' => 'nullable',
            'aktif_penjamin_3' => 'nullable',
            'pst_prol' => 'nullable',
            'pst_prb' => 'nullable',
        ]);

        $pasien = Pasien::with('goldarRelation')->where('no_rm', $request->nomor_rm)->first();

        if (! $pasien) {
            return redirect()->back()->withErrors(['msg' => 'Pasien tidak ditemukan']);
        }

        // Cek apakah semua field wajib telah diisi untuk menentukan status verifikasi
        $isDataComplete = $this->checkDataCompleteness($request);

        // Ambil kode untuk alamat dari ID atau CODE yang dikirim
        $provinsiKode = $this->resolveRegionCode($request->provinsi, Province::class) ?? ($request->provinsi ?: null);
        $kabupatenKode = $this->resolveRegionCode($request->kabupaten, City::class) ?? ($request->kabupaten ?: null);
        $kecamatanKode = $this->resolveRegionCode($request->kecamatan, District::class) ?? ($request->kecamatan ?: null);
        $desaKode = $this->resolveRegionCode($request->desa, Village::class) ?? ($request->desa ?: null);

        $aktifPenjamin2 = $request->boolean('aktif_penjamin_2');
        $aktifPenjamin3 = $request->boolean('aktif_penjamin_3');

        $updateData = [
            'nama' => $request->nama,
            'nik' => $request->nik,
            'tempat_lahir' => $request->tempat_lahir,
            'tanggal_lahir' => $request->tanggal_lahir,
            'provinsi_kode' => $provinsiKode,
            'kabupaten_kode' => $kabupatenKode,
            'kecamatan_kode' => $kecamatanKode,
            'desa_kode' => $desaKode,
            'rt' => $request->rt,
            'rw' => $request->rw,
            'kode_pos' => $request->kode_pos,
            'alamat' => $request->alamat,
            'no_bpjs' => $request->noka,
            'kode_ihs' => $request->noihs,
            'jenis_peserta_bpjs' => $request->jenis_kartu,
            'kelas_bpjs' => $request->kelas,
            'provide' => $request->provide,
            'kodeprovide' => ($request->kodeprovide === '-') ? null : $request->kodeprovide,
            'hubungan_keluarga' => $request->hubungan_keluarga,
            'tgl_exp_bpjs' => $request->tgl_exp_bpjs,
            'seks' => $request->seks,
            'goldar' => $request->goldar,
            'pernikahan' => $request->pernikahan,
            'kewarganegaraan' => $request->kewarganegaraan,
            'agama' => $request->agama,
            'pendidikan' => $request->pendidikan,
            'pekerjaan' => $request->status_kerja,
            'telepon' => $request->telepon,
            'suku' => $request->suku,
            'bangsa' => $request->bangsa,
            'bahasa' => $request->bahasa,
            'penjamin_2_nama' => $aktifPenjamin2 ? $request->penjamin_2 : null,
            'penjamin_2_no' => $aktifPenjamin2 ? $request->penjamin_2_info : null,
            'penjamin_3_nama' => $aktifPenjamin3 ? $request->penjamin_3 : null,
            'penjamin_3_no' => $aktifPenjamin3 ? $request->penjamin_3_info : null,
            'pst_prol' => $request->pst_prol,
            'pst_prb' => $request->pst_prb,
            'verifikasi' => $isDataComplete ? 2 : 1, // Otomatis set status verifikasi
        ];

        $pasien->update($updateData);

        // Realtime sync ke remote apps jika grup=1
        if ((string) env('PASIEN_SYNC_GROUP', '0') === '1') {
            $fresh = $pasien->fresh();
            $this->sendPasienSyncToRemotes($fresh, 'upsert');
        }

        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->storeAs('public/pasien', $filename);
            $pasien->update(['foto' => $filename]);
        }

        // Clear cache setelah data berubah
        $this->clearPasienCache();

        $message = $isDataComplete ? 'Data pasien berhasil diperbarui dan terverifikasi!' : 'Data pasien berhasil diperbarui!';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Endpoint untuk menerima apply sinkronisasi pasien dari remote apps
     */
    public function syncApply(Request $request)
    {
        $payload = $request->validate([
            'event' => 'required|string',
            'data' => 'required|array',
            'data.no_rm' => 'required|string',
        ]);

        $data = $payload['data'];
        $lookup = ['no_rm' => $data['no_rm']];

        // Ambil field yang aman untuk di-update
        $write = collect($data)->only([
            'uuid',
            'no_rm',
            'nik',
            'nama',
            'kode_ihs',
            'tempat_lahir',
            'tanggal_lahir',
            'no_bpjs',
            'tgl_exp_bpjs',
            'kelas_bpjs',
            'jenis_peserta_bpjs',
            'provide',
            'kodeprovide',
            'hubungan_keluarga',
            'alamat',
            'rt',
            'rw',
            'kode_pos',
            'kewarganegaraan',
            'seks',
            'agama',
            'pendidikan',
            'goldar',
            'pernikahan',
            'pekerjaan',
            'telepon',
            'provinsi_kode',
            'kabupaten_kode',
            'kecamatan_kode',
            'desa_kode',
            'suku',
            'bahasa',
            'bangsa',
            'verifikasi',
            'penjamin_2_nama',
            'penjamin_2_no',
            'penjamin_3_nama',
            'penjamin_3_no',
            'foto',
            'pst_prol',
            'pst_prb',
        ])->toArray();

        // Upsert berdasarkan no_rm
        Pasien::updateOrCreate($lookup, $write);

        return response()->json(['status' => 'ok']);
    }

    private function sendPasienSyncToRemotes(Pasien $pasien, string $event): void
    {
        try {
            $json = [
                'event' => $event,
                'data' => [
                    'uuid' => $pasien->uuid,
                    'no_rm' => $pasien->no_rm,
                    'nik' => $pasien->nik,
                    'nama' => $pasien->nama,
                    'kode_ihs' => $pasien->kode_ihs,
                    'tempat_lahir' => $pasien->tempat_lahir,
                    'tanggal_lahir' => $pasien->tanggal_lahir,
                    'no_bpjs' => $pasien->no_bpjs,
                    'tgl_exp_bpjs' => $pasien->tgl_exp_bpjs,
                    'kelas_bpjs' => $pasien->kelas_bpjs,
                    'jenis_peserta_bpjs' => $pasien->jenis_peserta_bpjs,
                    'provide' => $pasien->provide,
                    'kodeprovide' => $pasien->kodeprovide,
                    'hubungan_keluarga' => $pasien->hubungan_keluarga,
                    'alamat' => $pasien->alamat,
                    'rt' => $pasien->rt,
                    'rw' => $pasien->rw,
                    'kode_pos' => $pasien->kode_pos,
                    'kewarganegaraan' => $pasien->kewarganegaraan,
                    'seks' => $pasien->seks,
                    'agama' => $pasien->agama,
                    'pendidikan' => $pasien->pendidikan,
                    'goldar' => $pasien->goldar,
                    'pernikahan' => $pasien->pernikahan,
                    'pekerjaan' => $pasien->pekerjaan,
                    'telepon' => $pasien->telepon,
                    'provinsi_kode' => $pasien->provinsi_kode,
                    'kabupaten_kode' => $pasien->kabupaten_kode,
                    'kecamatan_kode' => $pasien->kecamatan_kode,
                    'desa_kode' => $pasien->desa_kode,
                    'suku' => $pasien->suku,
                    'bahasa' => $pasien->bahasa,
                    'bangsa' => $pasien->bangsa,
                    'verifikasi' => $pasien->verifikasi,
                    'penjamin_2_nama' => $pasien->penjamin_2_nama,
                    'penjamin_2_no' => $pasien->penjamin_2_no,
                    'penjamin_3_nama' => $pasien->penjamin_3_nama,
                    'penjamin_3_no' => $pasien->penjamin_3_no,
                    'foto' => $pasien->foto,
                    'pst_prol' => $pasien->pst_prol,
                    'pst_prb' => $pasien->pst_prb,
                ],
            ];

            $endpoints = preg_split('/\s*,\s*/', (string) env('PASIEN_SYNC_REMOTES', ''), -1, PREG_SPLIT_NO_EMPTY);
            $token = env('PASIEN_SYNC_TOKEN');
            if (! $endpoints || ! $token) {
                return;
            }

            foreach ($endpoints as $url) {
                try {
                    Http::withHeaders(['X-Sync-Token' => $token])
                        ->timeout(3)
                        ->post(rtrim($url, '/').'/api/sync/pasien/upsert', $json);
                } catch (\Throwable $e) {
                    // Jangan ganggu proses utama
                }
            }
        } catch (\Throwable $e) {
            // Diabaikan
        }
    }

    /**
     * Method helper untuk mengecek kelengkapan data
     */
    private function checkDataCompleteness($request, $pasien = null)
    {
        // NIK tidak termasuk field wajib untuk verifikasi (pasien umum tanpa NIK tetap bisa terverifikasi)
        $requiredFields = [
            'tempat_lahir',
            'tanggal_lahir',
            'provinsi',
            'kabupaten',
            'kecamatan',
            'desa',
            'rt',
            'rw',
            'kode_pos',
            'alamat',
            'seks',
            'goldar',
            'pernikahan',
            'kewarganegaraan',
            'agama',
            'pendidikan',
            'status_kerja',
            'telepon',
            'suku',
            'bangsa',
            'bahasa',
        ];

        // Helper to check value validity
        $isValid = function ($value) {
            return ! empty($value) && $value !== '-';
        };

        if ($pasien) {
            // Peta fallback dari field request ke kolom pasien
            $fallbackMap = [
                'tempat_lahir' => 'tempat_lahir',
                'tanggal_lahir' => 'tanggal_lahir',
                'provinsi' => 'provinsi_kode',
                'kabupaten' => 'kabupaten_kode',
                'kecamatan' => 'kecamatan_kode',
                'desa' => 'desa_kode',
                'rt' => 'rt',
                'rw' => 'rw',
                'kode_pos' => 'kode_pos',
                'alamat' => 'alamat',
                'seks' => 'seks',
                'goldar' => 'goldar',
                'pernikahan' => 'pernikahan',
                'kewarganegaraan' => 'kewarganegaraan',
                'agama' => 'agama',
                'pendidikan' => 'pendidikan',
                'status_kerja' => 'pekerjaan',
                'telepon' => 'telepon',
                'suku' => 'suku',
                'bangsa' => 'bangsa',
                'bahasa' => 'bahasa',
                'no_bpjs' => 'no_bpjs',
                'kodeprovide' => 'kodeprovide',
            ];

            foreach ($requiredFields as $field) {
                // Cek value dari request
                $val = $request->$field;
                if (! $isValid($val)) {
                    // Cek fallback ke pasien
                    $patientAttr = $fallbackMap[$field] ?? null;
                    if (! $patientAttr || ! $isValid($pasien->$patientAttr)) {
                        return false;
                    }
                }
            }

            // Logic tambahan: Jika ada No BPJS, maka Kodeprovide juga harus lengkap
            $noBpjs = $request->noka ?? $pasien->no_bpjs;
            if ($isValid($noBpjs)) {
                $kodeprovide = $request->kodeprovide ?? $pasien->kodeprovide;
                if (! $isValid($kodeprovide)) {
                    return false;
                }
            }
        } else {
            foreach ($requiredFields as $field) {
                if (! $isValid($request->$field)) {
                    return false;
                }
            }
            // Logic tambahan: Jika ada No BPJS (field noka), maka Kodeprovide juga harus lengkap
            if ($isValid($request->noka)) {
                if (! $isValid($request->kodeprovide)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Menyelesaikan nilai wilayah menjadi code, menerima input berupa ID atau CODE.
     */
    private function resolveRegionCode($value, $modelClass)
    {
        if (empty($value)) {
            return null;
        }

        // Utamakan mencari berdasarkan code terlebih dahulu
        $record = $modelClass::where('code', $value)->first();
        if ($record) {
            return $record->code;
        }

        // Jika tidak ketemu dan input numeric, coba cari berdasarkan ID
        if (is_numeric($value)) {
            $record = $modelClass::find($value);
            if ($record) {
                return $record->code;
            }
        }

        // Terakhir, kembalikan value apa adanya (diasumsikan sudah berupa code)
        return $value;
    }

    // Method untuk cascading dropdown daerah
    public function getKabupaten($provinceId)
    {
        try {
            // Cari provinsi berdasarkan ID untuk mendapatkan code
            $province = Province::find($provinceId);

            if (! $province) {
                return response()->json([]);
            }

            $kabupaten = City::where('province_code', $province->code)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'province_code']);

            return response()->json($kabupaten);
        } catch (\Exception $e) {
            FacadesLog::error('Error getting kabupaten: '.$e->getMessage());

            return response()->json([]);
        }
    }

    public function getKecamatan($regencyId)
    {
        try {
            // Cari kabupaten berdasarkan ID untuk mendapatkan code
            $regency = City::find($regencyId);

            if (! $regency) {
                return response()->json([]);
            }

            $kecamatan = District::where('city_code', $regency->code)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'city_code']);

            return response()->json($kecamatan);
        } catch (\Exception $e) {
            FacadesLog::error('Error getting kecamatan: '.$e->getMessage());

            return response()->json([]);
        }
    }

    public function getDesa($districtId)
    {
        try {
            // Cari kecamatan berdasarkan ID untuk mendapatkan code
            $district = District::find($districtId);

            if (! $district) {
                return response()->json([]);
            }

            $desa = Village::where('district_code', $district->code)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'district_code']);

            return response()->json($desa);
        } catch (\Exception $e) {
            FacadesLog::error('Error getting desa: '.$e->getMessage());

            return response()->json([]);
        }
    }

    // Ambil pasien yang dishare dalam grup klinik.
    // Selain kode klinik, pemanggil wajib menyertakan header X-Sync-Token
    // yang sama dengan PASIEN_SYNC_TOKEN bila token tersebut dikonfigurasi.
    public function shared(Request $request)
    {
        // Validasi input kode_klinik
        $request->validate([
            'kode_klinik' => 'required|string',
        ]);

        $token = (string) env('PASIEN_SYNC_TOKEN', '');

        if ($token !== '' && ! hash_equals($token, (string) $request->header('X-Sync-Token', ''))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token sinkronisasi tidak valid.',
            ], 403);
        }

        $kodeKlinikRequest = $request->kode_klinik;

        // Ambil setting kode klinik dan kode grup dari web_settings
        $setting = DB::table('web_settings')
            ->select('kode_klinik', 'kode_group_klinik')
            ->first();

        if (! $setting) {
            return response()->json([
                'status' => 'error',
                'message' => 'Setting web klinik belum tersedia.',
            ], 404);
        }

        // Cek apakah kode klinik request sesuai dengan setting
        if ($setting->kode_klinik != $kodeKlinikRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode klinik tidak sesuai.',
            ], 403);
        }

        // Optimized query - hanya ambil kolom yang diperlukan dengan pagination
        $perPage = $request->get('per_page', 50);
        $patients = Pasien::select([
            'id',
            'no_rm',
            'nik',
            'nama',
            'tanggal_lahir',
            'seks',
            'telepon',
            'alamat',
            'verifikasi',
            'created_at',
        ])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        // Ambil no_rm dari patients yang sudah dipaginate
        $noRmList = $patients->pluck('no_rm')->filter()->unique()->values();

        // Ambil histori sesuai no_rm dengan optimasi
        $histories = Pasien_History::select(['id', 'no_rm', 'nama', 'history', 'created_at', 'updated_at'])
            ->whereIn('no_rm', $noRmList)
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('no_rm')
            ->map(function ($items) {
                return $items->map(function ($row) {
                    return [
                        'id' => $row->id,
                        'no_rm' => $row->no_rm,
                        'nama' => $row->nama,
                        'history' => $row->history,
                        'created_at' => optional($row->created_at)->toISOString(),
                        'updated_at' => optional($row->updated_at)->toISOString(),
                    ];
                })->all();
            });

        // Transform data untuk response dengan pagination info
        $patientsWithHistories = $patients->getCollection()->map(function ($patient) use ($histories) {
            return [
                'patient' => $patient,
                'histories' => $histories->get($patient->no_rm, []),
            ];
        });

        // Update collection dengan data yang sudah di-transform
        $patients->setCollection($patientsWithHistories);

        return response()->json([
            'status' => 'success',
            'data' => $patients, // Return paginated data with meta info
        ]);
    }

    /**
     * Clear cache untuk data pasien dan statistik
     */
    private function clearPasienCache()
    {
        Cache::forget('pasien_verified_count');
        Cache::forget('pasien_new_this_month');
        Cache::forget('pasien_total_count');
        Cache::forget('pasien_unverified_count');
    }

    /**
     * Clear semua cache master data
     */
    public function clearMasterDataCache()
    {
        Cache::forget('provinces_list');
        Cache::forget('kelamin_list');
        Cache::forget('goldar_list');
        Cache::forget('pernikahan_list');
        Cache::forget('agama_list');
        Cache::forget('pendidikan_list');
        Cache::forget('pekerjaan_list');
        Cache::forget('suku_list');
        Cache::forget('bangsa_list');
        Cache::forget('bahasa_list');
        Cache::forget('asuransi_list');

        return response()->json(['message' => 'Master data cache cleared successfully']);
    }

    /**
     * Method untuk singkronisasi pasien
     */
    public function singkron()
    {
        try {
            // Clear cache terlebih dahulu
            $this->clearPasienCache();
            $this->clearMasterDataCache();

            return redirect()->back()->with('success', 'Data pasien berhasil disingkronisasi!');
        } catch (\Exception $e) {
            FacadesLog::error('Error during sync: '.$e->getMessage());

            return redirect()->back()->with('error', 'Terjadi kesalahan saat singkronisasi: '.$e->getMessage());
        }
    }

    /**
     * Sinkronisasi data pasien dari BPJS
     * Data diambil dari API BPJS get_peserta
     */
    public function sinkronBPJS(Request $request)
    {
        try {
            $validated = $request->validate([
                'pasien_id' => 'required|exists:pasiens,id',
                'no_rm' => 'required|string',
                'bpjs_data' => 'required|array',
                'bpjs_data.no_bpjs' => 'nullable|string',
                'bpjs_data.nik' => 'nullable|string',
                'bpjs_data.nama' => 'nullable|string',
                'bpjs_data.jenis_kelamin' => 'nullable|string',
                'bpjs_data.tanggal_lahir' => 'nullable|string',
                'bpjs_data.telepon' => 'nullable|string',
                'bpjs_data.kode_provider' => 'nullable|string',
                'bpjs_data.nama_provider' => 'nullable|string',
                'bpjs_data.jenis_peserta' => 'nullable|string',
                'bpjs_data.kode_jenis_peserta' => 'nullable|string',
                'bpjs_data.kelas_bpjs' => 'nullable|string',
                'bpjs_data.kode_kelas' => 'nullable|string',
                'bpjs_data.hubungan_keluarga' => 'nullable|string',
                'bpjs_data.tgl_mulai_aktif' => 'nullable|string',
                'bpjs_data.tgl_akhir_berlaku' => 'nullable|string',
            ]);

            // Cari pasien
            $pasien = Pasien::where('id', $validated['pasien_id'])
                ->orWhere('no_rm', $validated['no_rm'])
                ->first();

            if (! $pasien) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pasien tidak ditemukan',
                ], 404);
            }

            $bpjsData = $validated['bpjs_data'];
            $updateData = [];

            // Helper function untuk parse tanggal BPJS (DD-MM-YYYY) ke Y-m-d
            $parseTanggal = function ($tanggal) {
                if (empty($tanggal)) {
                    return null;
                }
                try {
                    $date = Carbon::createFromFormat('d-m-Y', $tanggal);

                    return $date->format('Y-m-d');
                } catch (\Exception $e) {
                    return null;
                }
            };

            // Konversi jenis kelamin L/P ke ID (1=Laki-laki, 2=Perempuan)
            $getGenderId = function ($sex) {
                if ($sex === 'L') {
                    return 1;
                }
                if ($sex === 'P') {
                    return 2;
                }

                return null;
            };

            // Update field yang kosong dengan data dari BPJS
            if (empty($pasien->no_bpjs) && ! empty($bpjsData['no_bpjs'])) {
                $updateData['no_bpjs'] = $bpjsData['no_bpjs'];
            }

            if (empty($pasien->nik) && ! empty($bpjsData['nik'])) {
                $updateData['nik'] = $bpjsData['nik'];
            }

            if (! empty($bpjsData['nama'])) {
                $updateData['nama'] = $bpjsData['nama'];
            }

            if (empty($pasien->seks) && ! empty($bpjsData['jenis_kelamin'])) {
                $genderId = $getGenderId($bpjsData['jenis_kelamin']);
                if ($genderId) {
                    $updateData['seks'] = $genderId;
                }
            }

            if (empty($pasien->tanggal_lahir) && ! empty($bpjsData['tanggal_lahir'])) {
                $tanggalLahir = $parseTanggal($bpjsData['tanggal_lahir']);
                if ($tanggalLahir) {
                    $updateData['tanggal_lahir'] = $tanggalLahir;
                }
            }

            if (empty($pasien->telepon) && ! empty($bpjsData['telepon'])) {
                $updateData['telepon'] = $bpjsData['telepon'];
            }

            // Update kode provider (ini yang paling penting untuk bridging PCare)
            if (! empty($bpjsData['kode_provider'])) {
                $updateData['kodeprovide'] = $bpjsData['kode_provider'];
            }

            if (! empty($bpjsData['nama_provider'])) {
                $updateData['provide'] = $bpjsData['nama_provider'];
            }

            // Update data BPJS lainnya
            if (! empty($bpjsData['jenis_peserta'])) {
                $updateData['jenis_peserta_bpjs'] = $bpjsData['jenis_peserta'];
            }

            if (! empty($bpjsData['kelas_bpjs'])) {
                $updateData['kelas_bpjs'] = $bpjsData['kelas_bpjs'];
            }

            if (! empty($bpjsData['hubungan_keluarga'])) {
                $updateData['hubungan_keluarga'] = $bpjsData['hubungan_keluarga'];
            }

            if (! empty($bpjsData['tgl_akhir_berlaku'])) {
                $tglExp = $parseTanggal($bpjsData['tgl_akhir_berlaku']);
                if ($tglExp) {
                    $updateData['tgl_exp_bpjs'] = $tglExp;
                }
            }

            // Update data
            if (! empty($updateData)) {
                $oldData = $pasien->toArray();
                $pasien->update($updateData);

                return response()->json([
                    'success' => true,
                    'message' => 'Data pasien berhasil disinkronkan dari BPJS',
                    'data' => $pasien->fresh(),
                    'updated_fields' => array_keys($updateData),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data pasien sudah lengkap, tidak ada yang perlu diupdate',
                'data' => $pasien,
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error sinkronisasi BPJS: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Menampilkan halaman riwayat pasien dengan CPPT timeline
     *
     * @return Response
     */
    public function riwayat(string $no_rm)
    {
        try {
            // Ambil data pasien
            $pasien = Pasien::where('no_rm', $no_rm)
                ->select('id', 'no_rm', 'nama', 'nik', 'tanggal_lahir', 'seks', 'telepon', 'alamat')
                ->first();

            if (! $pasien) {
                return redirect()->route('pasien.index')->with('error', 'Pasien tidak ditemukan');
            }

            // Ambil history pasien berdasarkan no_rm untuk CPPT timeline
            $histories = Pasien_History::where('no_rm', $no_rm)
                ->orderBy('created_at', 'desc')
                ->get();

            $entries = [];

            // Optimasi: Ambil data pendukung sekaligus untuk menghindari N+1 query
            $noRawats = $histories->map(function ($h) {
                $history = $h->history ?? [];
                $data = $history['data'] ?? [];

                return $history['no_rawat'] ?? ($data['no_rawat'] ?? null);
            })->filter()->unique()->values();

            $pelayananMetas = Pelayanan::with(['dokter.namauser'])
                ->whereIn('nomor_register', $noRawats)
                ->get()
                ->keyBy('nomor_register');

            $defaultKlinikName = optional(Web_Setting::first())->nama;

            foreach ($histories as $hist) {
                $history = $hist->history ?? [];
                $type = $history['type'] ?? '';

                // Normalisasi type menjadi base_type dan action (tambah/edit)
                $baseType = $type;
                $actionType = null;
                if (str_contains($type, '_tambah')) {
                    $baseType = str_replace('_tambah', '', $type);
                    $actionType = 'tambah';
                } elseif (str_contains($type, '_edit')) {
                    $baseType = str_replace('_edit', '', $type);
                    $actionType = 'edit';
                }

                $data = $history['data'] ?? [];
                $noRawat = $history['no_rawat'] ?? ($data['no_rawat'] ?? null);

                // Ambil nama dokter & klinik
                $dokterName = $history['dokter_name'] ?? ($data['dokter_name'] ?? null);
                $perawatName = $history['perawat_name'] ?? ($data['perawat_name'] ?? null);
                $klinikName = $history['klinik_name'] ?? ($data['klinik_name'] ?? null);

                if ((! $dokterName || ! $klinikName) && ! empty($noRawat)) {
                    $pelayananMeta = $pelayananMetas->get($noRawat);
                    if ($pelayananMeta) {
                        if (! $dokterName) {
                            $dokterName = optional(optional($pelayananMeta->dokter)->namauser)->name
                                ?? (optional($pelayananMeta->dokter)->nama ?? null);
                        }
                        $klinikName = $klinikName ?? $defaultKlinikName;
                    }
                }

                // Tentukan profesi berdasarkan baseType
                $profesi = 'perawat';
                if ($baseType === 'soap_dokter') {
                    $profesi = 'dokter';
                } elseif ($baseType === 'so_perawat') {
                    $profesi = 'perawat';
                }

                $soapDetails = [];
                $tableData = $data['tableData'] ?? [];
                if (is_string($tableData)) {
                    $decoded = json_decode($tableData, true);
                    $tableData = is_array($decoded) ? $decoded : [];
                }

                // Build SOAP details (subjective & objective)
                if ($baseType === 'soap_dokter' || $baseType === 'so_perawat') {
                    $soapDetails[] = [
                        'tipe_soap' => 'subjective',
                        'content' => '-',
                    ];
                    $soapDetails[] = [
                        'tipe_soap' => 'objective',
                        'content' => '-',
                    ];
                }

                $entries[] = [
                    'id' => $hist->id,
                    'nomor_register' => $noRawat ?? '-',
                    'tanggal_waktu' => $hist->created_at->toIso8601String(),
                    'profesi' => $profesi,
                    'aksi' => $actionType,
                    'nama_dokter' => $dokterName,
                    'nama_perawat' => $perawatName,
                    'nama_klinik' => $klinikName,
                    'soap_details' => $soapDetails,
                    'history' => $history,
                    'data' => $data,
                ];
            }

            return Inertia::render('module/pasien/riwayat-pasien', [
                'pasien' => $pasien,
                'entries' => $entries,
            ]);

        } catch (\Exception $e) {
            \Log::error('Error mengambil riwayat pasien: '.$e->getMessage());

            return redirect()->route('pasien.index')->with('error', 'Terjadi kesalahan saat mengambil riwayat pasien');
        }
    }

    /**
     * Generate PDF Surat Persetujuan Umum
     */
    public function generateSuratPersetujuanPdf($id)
    {
        $pasien = Pasien::findOrFail($id);

        // Get web settings
        $webSetting = DB::table('web_settings')->first();

        $logoPath = public_path($webSetting->foto ?? 'default.png');

        $data = [
            'nama_pasien' => $pasien->nama,
            'no_rm' => $pasien->no_rm,
            'tanggal_lahir' => $pasien->tanggal_lahir,
            'alamat' => $pasien->alamat,
            'namaKlinik' => $webSetting->nama_instansi ?? 'Klinik',
            'alamatKlinik' => $webSetting->alamat ?? '',
            'logoPath' => $logoPath,
        ];

        $pdf = Pdf::loadView('pdf.surat_persetujuan_umum', $data);
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream('surat-persetujuan-umum-'.$pasien->nama.'.pdf');
    }

    /**
     * Get patient data for frontend PDF generation with embedded signature
     */
    public function getPatientDataForPdf(Request $request)
    {
        $request->validate([
            'pasien_id' => 'required|exists:pasiens,id',
        ]);

        $pasien = Pasien::findOrFail($request->pasien_id);

        // Get web settings
        $webSetting = DB::table('web_settings')->first();

        // Get logo path relative to public folder
        $logoPath = $webSetting->profile_image ?? 'default.png';

        return response()->json([
            'success' => true,
            'data' => [
                'pasien' => [
                    'nama' => $pasien->nama,
                    'no_rm' => $pasien->no_rm,
                    'tanggal_lahir' => $pasien->tanggal_lahir,
                    'alamat' => $pasien->alamat,
                ],
                'klinik' => [
                    'nama' => $webSetting->nama_instansi ?? 'Klinik',
                    'alamat' => $webSetting->alamat ?? '',
                    'logo_path' => $logoPath,
                    'app_url' => config('app.url'),
                ],
            ],
        ]);
    }

    /**
     * Update gen_const field to mark signature as completed
     */
    public function updateGenConst(Request $request)
    {
        $request->validate([
            'pasien_id' => 'required|exists:pasiens,id',
        ]);

        $pasien = Pasien::findOrFail($request->pasien_id);
        $pasien->update(['gen_const' => 1]);

        return response()->json([
            'success' => true,
            'message' => 'Status tanda tangan berhasil diperbarui',
        ]);
    }

    /**
     * Save PDF file to server
     *
     * Dokumen form persetujuan pasien disimpan di storage privat, bukan di public/,
     * karena isinya data medis yang hanya boleh diakses pengguna yang login.
     */
    public function savePdfToServer(Request $request)
    {
        $validated = $request->validate([
            'pasien_id' => 'required|exists:pasiens,id',
            'pdf_file' => 'required|string', // Base64 encoded PDF
            'filename' => 'required|string|max:255',
        ]);

        try {
            // Decode base64 PDF
            $pdfData = base64_decode(preg_replace('#^data:application/pdf;base64,#i', '', $validated['pdf_file']), true);

            if ($pdfData === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'File PDF tidak valid (bukan base64).',
                ], 422);
            }

            $extension = strtolower(pathinfo($validated['filename'], PATHINFO_EXTENSION));

            if (! in_array($extension, ['pdf'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya file PDF yang diizinkan.',
                ], 422);
            }

            // Nama file disanitasi penuh: cukup karakter alfanumerik, tanda hubung,
            // dan garis bawah. Ini mencegah path traversal sekaligus menutup celah
            // menulis berkas .php ke direktori yang dapat dieksekusi web server.
            $basename = pathinfo($validated['filename'], PATHINFO_FILENAME);
            $safeName = preg_replace('/[^A-Za-z0-9_-]/', '', $basename);
            $safeName = trim((string) $safeName, '-');

            if ($safeName === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Nama file tidak valid.',
                ], 422);
            }

            $relativePath = 'consent_forms/'.$safeName.'-'.Str::uuid().'.pdf';

            // Disimpan ke disk privat (bukan public/) agar tidak bisa diakses
            // tanpa autentikasi lewat URL.
            Storage::disk('local')->put($relativePath, $pdfData);

            return response()->json([
                'success' => true,
                'message' => 'PDF berhasil disimpan',
                'path' => $relativePath,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan PDF: '.$e->getMessage(),
            ], 500);
        }
    }
}
