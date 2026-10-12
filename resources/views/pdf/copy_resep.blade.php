<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Persetujuan Penerimaan Obat</title>
    <style>
        @page {
            size: A5 portrait;
            margin: 10mm 8mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            margin: 0;
            color: #000;
        }

        .header-table {
            width: 100%;
            margin-bottom: 6px;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }

        .clinic-name {
            font-size: 14px;
            font-weight: bold;
        }

        .clinic-info {
            font-size: 9px;
            line-height: 1.3;
        }

        .divider {
            border-top: 1px solid #000;
            margin: 6px 0 8px;
        }

        .title {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            margin: 4px 0 8px;
        }

        .info-row {
            margin-bottom: 6px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 2px 0;
            border: none;
            vertical-align: top;
            font-size: 9px;
        }

        .info-label {
            width: 100px;
            white-space: nowrap;
        }

        .info-separator {
            width: 8px;
            text-align: center;
        }

        .content-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .content-table thead tr {
            border-bottom: 1px solid #000;
        }

        .content-table th,
        .content-table td {
            padding: 6px 8px;
            text-align: left;
            border: none;
        }

        .content-table tbody tr.item-row {
            page-break-inside: avoid;
        }

        .dash-sep td {
            padding: 0 0 4px 0;
            font-family: "Courier New", monospace;
            font-size: 8px;
            letter-spacing: 1px;
        }

        /* Footer as table to ensure DomPDF compatibility */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .footer-table td {
            vertical-align: top;
            padding: 0 4px;
        }

        .checklist-title {
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 10px;
        }

        .checklist-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px 10px;
        }

        .checklist-col {
            display: grid;
            grid-auto-rows: min-content;
            row-gap: 4px;
            font-size: 9px;
        }

        .checkbox {
            display: inline-block;
            width: 12px;
            height: 12px;
            margin-right: 4px;
            vertical-align: middle;
            border: 1px solid #000;
        }

        .checkbox-checked {
            display: inline-block;
            width: 12px;
            height: 12px;
            margin-right: 4px;
            vertical-align: middle;
            position: relative;
        }

        .checkbox-checked::before {
            content: '✓';
            font-family: "DejaVu Sans", sans-serif;
            color: #000;
            font-size: 11px;
            position: absolute;
            top: -2px;
            left: 0;
            font-weight: bold;
        }

        .signature-cell {
            padding: 4px 6px;
        }

        .signature-title {
            text-align: center;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 10px;
        }

        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .sign-label {
            font-size: 9px;
            text-align: center;
        }

        /* Fixed footer at bottom */
       .footer-fixed {
           position: fixed;
           bottom: 8mm;
           width: 100%;
       }

        /* Reserve space so content doesn't overlap the fixed footer */
        .content-area {
            padding-bottom: 28mm;
        }
    </style>
</head>

<body>
    <div class="content-area">
    <table class="header-table">
        <tr>
            <td style="width: 70px; text-align:center;">
                @php
                    $logoPath = $logoPath ?? 'profile/default.png';
                @endphp
                <img src="{{ public_path($logoPath) }}" alt="Logo"
                    style="width: 65px; height: 65px; border-radius: 50%; object-fit: cover;">
            </td>
            <td style="text-align: center;">
                <div class="clinic-name">{{ $namaKlinik ?? 'Nama Klinik' }}</div>
                <div class="clinic-info">{!! nl2br(e($alamatKlinik ?? 'Alamat klinik')) !!}</div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <div class="title">COPY RESEP</div>

    <div style="border:1px solid #000; padding:6px; margin-bottom:8px;">
        <table class="info-table">
            <tr>
                <td class="info-label">Resep dari Dokter</td>
                <td class="info-separator">:</td>
                <td>{{ $dokter_pemeriksa ?? '-' }}</td>
                <td class="info-label" style="padding-left:10px;">Poli</td>
                <td class="info-separator">:</td>
                <td>{{ $poli ?? '-' }}</td>
            </tr>
            <tr>
                <td class="info-label">Tanggal</td>
                <td class="info-separator">:</td>
                <td>{{ $tanggal_periksa ?? '-' }}</td>
                @php $useBpjs = isset($no_bpjs) && trim((string)$no_bpjs) !== ''; @endphp
                <td class="info-label" style="padding-left:10px;">{{ $useBpjs ? 'No-BPJS' : 'No-rawat' }}</td>
                <td class="info-separator">:</td>
                <td>{{ $useBpjs ? $no_bpjs : ($no_rawat ?? '-') }}</td>
            </tr>
            <tr>
                <td class="info-label">Untuk</td>
                <td class="info-separator">:</td>
                <td>{{ $nama_pasien ?? '-' }}</td>
                <td class="info-label" style="padding-left:10px;">Umur</td>
                <td class="info-separator">:</td>
                <td>
                    @php
                        // Parse umur: dari "25Y 10M 1D" jadi "25 Tahun"
                        $umurDisplay = '-';
                        if (isset($umur_ymd) && trim($umur_ymd) !== '') {
                            preg_match('/(\d+)Y/', $umur_ymd, $matches);
                            if (!empty($matches[1])) {
                                $umurDisplay = $matches[1] . ' Tahun';
                            } else {
                                $umurDisplay = $umur_ymd;
                            }
                        }
                    @endphp
                    {{ $umurDisplay }}
                </td>
            </tr>
            <tr>
                <td class="info-label">Alamat</td>
                <td class="info-separator">:</td>
                <td>{{ isset($alamat_pasien) ? ucwords(strtolower($alamat_pasien)) : '-' }}</td>
                <td class="info-label" style="padding-left:10px;">No. HP</td>
                <td class="info-separator">:</td>
                <td>{{ $no_hp_pasien ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <table class="content-table">
        <thead>
            <tr>
                <th style="width: 12%;">Jumlah Dispen</th>
                <th style="width: 35%;">Nama Obat</th>
                <th style="width: 5%;">Iter</th>
                <th style="width: 35%; text-align: center;">Aturan Pakai</th>
                <th style="width: 13%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @php
                // Helper function: Convert Latin signa to Indonesian
                function convertSignaToIndonesian($signa) {
                    if (empty(trim($signa))) return '';
                    
                    $result = [];
                    $signa = trim($signa);
                    
                    // Remove "S." prefix if exists
                    $signa = preg_replace('/^S\.\s*/i', '', $signa);
                    
                    // Parse frequency: "3 dd" or "3 dd/2h"
                    if (preg_match('/(\d+(?:\.\d+)?)\s*dd(?:\/(\d+)h)?/i', $signa, $matches)) {
                        $freq = $matches[1];
                        $freqHari = isset($matches[2]) ? $matches[2] : 1;
                        if ($freqHari == 1) {
                            $result[] = "Diminum {$freq} kali sehari";
                        } else {
                            $result[] = "Diminum {$freq} kali setiap {$freqHari} hari";
                        }
                    }
                    
                    // Skip dose parsing - sudah ada di kolom Jumlah
                    // Dose info tidak perlu ditampilkan di Aturan Pakai
                    
                    // Parse timing: a.c., p.c., h.s., etc
                    $timingMap = [
                        'h.s.' => 'sebelum tidur', 'a.c.' => 'sebelum makan', 'p.c.' => 'setelah makan',
                        'd.c.' => 'bersama makan', 'mane' => 'pagi hari', 'nocte' => 'malam hari',
                        'p.r.n.' => 'bila perlu', 'o.d.' => 'setiap hari', 'e.c.' => 'jauh dari makan'
                    ];
                    foreach ($timingMap as $latin => $indo) {
                        if (stripos($signa, $latin) !== false) {
                            $result[] = $indo;
                            break;
                        }
                    }
                    
                    // Parse duration: "No. X", "No. VII", etc
                    if (preg_match('/No\.\s*([IVXLCDM]+|\d+)/i', $signa, $matches)) {
                        $durasi = $matches[1];
                        // Convert Roman to Arabic if needed
                        $romanMap = [
                            'I' => '1', 'II' => '2', 'III' => '3', 'IV' => '4', 'V' => '5',
                            'VI' => '6', 'VII' => '7', 'VIII' => '8', 'IX' => '9', 'X' => '10',
                            'XI' => '11', 'XII' => '12', 'XIII' => '13', 'XIV' => '14', 'XV' => '15',
                            'XX' => '20', 'XXX' => '30'
                        ];
                        $durasiNum = $romanMap[strtoupper($durasi)] ?? $durasi;
                        $result[] = "selama {$durasiNum} hari";
                    }
                    
                    return !empty($result) ? implode(', ', $result) : $signa;
                }
                
                $list = $obats ?? [];
                // Kumpulkan racikan per racikan_id atau nama_racikan (fallback) urut sesuai kemunculan pertama
                // key contoh: "ID:1" atau "NM:Nama Racikan"
                $racikGroups = []; // key => ['id' => id|null, 'nama' => string, 'items' => []]
                $racikOrder = [];
                $nonRacik = [];

                $pushItem = function(&$arr, $obat) {
                    $arr[] = $obat;
                };

                foreach ($list as $obat) {
                    $rid = is_array($obat) ? ($obat['racikan_id'] ?? null) : ($obat->racikan_id ?? null);
                    $rnm = trim(is_array($obat) ? ($obat['nama_racikan'] ?? '') : ($obat->nama_racikan ?? ''));
                    $key = null;
                    if ($rid !== null && $rid !== '') {
                        $key = 'ID:' . $rid;
                    } elseif ($rnm !== '') {
                        $key = 'NM:' . $rnm;
                    }
                    if ($key !== null) {
                        if (!isset($racikGroups[$key])) {
                            $racikGroups[$key] = ['id' => ($rid !== '' ? $rid : null), 'nama' => $rnm, 'items' => []];
                            $racikOrder[] = $key;
                        }
                        $racikGroups[$key]['items'][] = $obat;
                    } else {
                        $nonRacik[] = $obat;
                    }
                }
            @endphp

            @if(empty($list))
                <tr>
                    <td colspan="5" style="text-align:center; padding: 10px;">Tidak ada data obat.</td>
                </tr>
            @else
                {{-- Tampilkan setiap grup racikan berdasarkan urutan kemunculan (header sejajar kolom) --}}
                @foreach($racikOrder as $gkey)
                    @php 
                        $group = $racikGroups[$gkey]; 
                        $racikNama = $group['nama'] ?? '';
                        // ambil komponen shared dari salah satu item racikan
                        $racikDtd = '';
                        $racikInstruksi = '';
                        $racikDtdMode = '';
                        $racikDtdSatuan = '';
                        $racikSignaDesc = '';
                        $racikFreq = '';
                        $racikFreqHari = '';
                        $racikDose = '';
                        $racikDurasi = '';
                        $racikDurasiSatuan = '';
                        $racikPenggunaan = '';
                        $racikSatuan = '';
                        foreach (($group['items'] ?? []) as $it) {
                            $dtdTmp = is_array($it) ? (string)($it['dtd'] ?? '') : (string)($it->dtd ?? '');
                            if (trim($dtdTmp) !== '') { $racikDtd = $dtdTmp; }
                            if ($racikInstruksi === '') {
                                $racikInstruksi = is_array($it) ? (string)($it['instruksi'] ?? '') : (string)($it->instruksi ?? '');
                            }
                            if ($racikDtdMode === '') {
                                $racikDtdMode = is_array($it) ? (string)($it['dtd_mode'] ?? '') : (string)($it->dtd_mode ?? '');
                            }
                            if ($racikDtdSatuan === '') {
                                // dtd_satuan mungkin tidak disimpan; fallback ke satuan_signa/gudang
                                $racikDtdSatuan = is_array($it) 
                                    ? ((string)($it['dtd_satuan'] ?? '')) 
                                    : ((string)($it->dtd_satuan ?? ''));
                                if (trim($racikDtdSatuan) === '') {
                                    $racikDtdSatuan = is_array($it) 
                                        ? ((string)($it['satuan_signa'] ?? ($it['satuan_gudang'] ?? ''))) 
                                        : ((string)($it->satuan_signa ?? ($it->satuan_gudang ?? '')));
                                }
                            }
                            if ($racikSignaDesc === '') {
                                $racikSignaDesc = is_array($it) ? (string)($it['signa_deskriptif'] ?? '') : (string)($it->signa_deskriptif ?? '');
                            }
                            if ($racikFreq === '') {
                                $racikFreq = is_array($it) ? (string)($it['signa_frekuensi_obat'] ?? '') : (string)($it->signa_frekuensi_obat ?? '');
                            }
                            if ($racikFreqHari === '') {
                                $racikFreqHari = is_array($it) ? (string)($it['signa_frekuensi_hari'] ?? '') : (string)($it->signa_frekuensi_hari ?? '');
                            }
                            if ($racikDose === '') {
                                $racikDose = is_array($it) ? (string)($it['signa_dosis'] ?? '') : (string)($it->signa_dosis ?? '');
                            }
                            if ($racikDurasi === '') {
                                $racikDurasi = is_array($it) ? (string)($it['signa_durasi'] ?? '') : (string)($it->signa_durasi ?? '');
                            }
                            if ($racikDurasiSatuan === '') {
                                $racikDurasiSatuan = is_array($it) ? (string)($it['signa_durasi_satuan'] ?? '') : (string)($it->signa_durasi_satuan ?? '');
                            }
                            if ($racikPenggunaan === '') {
                                $racikPenggunaan = is_array($it) ? (string)($it['penggunaan'] ?? '') : (string)($it->penggunaan ?? '');
                            }
                            if ($racikSatuan === '') {
                                $racikSatuan = is_array($it) ? (string)($it['satuan_signa'] ?? '') : (string)($it->satuan_signa ?? '');
                            }
                        }
                        // Susun teks aturan pakai untuk header racikan: HANYA Signa (tanpa Instruksi dan DTD)
                        $racikAturanParts = [];
                        // REMOVED: Instruksi dan DTD tidak ditampilkan di Aturan Pakai
                        // if (trim($racikInstruksi) !== '') { $racikAturanParts[] = trim($racikInstruksi); }
                        // if (strtoupper(trim($racikDtdMode)) === 'DTD' && trim($racikDtd) !== '') {
                        //     $dtUnit = trim($racikDtdSatuan) !== '' ? trim($racikDtdSatuan) . ' ' : '';
                        //     $racikAturanParts[] = 'd.t.d. ' . $dtUnit . trim($racikDtd);
                        // }
                        $racikAturan = '';
                        if (trim($racikSignaDesc) !== '') {
                            // Convert Latin signa to Indonesian
                            $racikAturan = convertSignaToIndonesian($racikSignaDesc);
                        } else {
                            $parts = [];
                            if (trim($racikFreq) !== '') {
                                $freqNum = intval($racikFreq);
                                $freqHari = intval($racikFreqHari ?? 1);
                                if ($freqHari == 1) {
                                    $parts[] = 'Diminum ' . $freqNum . ' kali sehari';
                                } else {
                                    $parts[] = 'Diminum ' . $freqNum . ' kali setiap ' . $freqHari . ' hari';
                                }
                            }
                            // Skip dose - sudah ada di kolom Jumlah
                            if (trim($racikDurasi) !== '' && trim($racikDurasiSatuan) !== '') $parts[] = 'selama ' . trim($racikDurasi) . ' ' . trim($racikDurasiSatuan);
                            // Convert penggunaan to human readable
                            $penggunaanText = '';
                            $pUpper = strtoupper(trim($racikPenggunaan));
                            if (stripos($pUpper, 'SEBELUM MAKAN') !== false || stripos($pUpper, 'SEBELUM TIDUR') !== false) {
                                $penggunaanText = strtolower(trim($racikPenggunaan));
                            } elseif (stripos($pUpper, 'SETELAH MAKAN') !== false || stripos($pUpper, 'SESUDAH MAKAN') !== false) {
                                $penggunaanText = 'setelah makan';
                            } elseif (stripos($pUpper, 'BERSAMA MAKAN') !== false) {
                                $penggunaanText = 'bersama makan';
                            } elseif (trim($racikPenggunaan) !== '') {
                                $penggunaanText = strtolower(trim($racikPenggunaan));
                            }
                            if ($penggunaanText !== '') $parts[] = $penggunaanText;
                            if (!empty($parts)) {
                                $racikAturan = implode(', ', $parts);
                            } else {
                                // Fallback: parse signa lama NxM dari salah satu item
                                $signaOld = '';
                                foreach (($group['items'] ?? []) as $it) {
                                    $tmp = is_array($it) ? (string)($it['signa'] ?? '') : (string)($it->signa ?? '');
                                    if (trim($tmp) !== '') { $signaOld = $tmp; break; }
                                }
                                $signaOld = trim($signaOld);
                                if ($signaOld !== '' && stripos($signaOld, 'x') !== false) {
                                    $po = preg_split('/x/i', $signaOld);
                                    $f = isset($po[0]) ? trim($po[0]) : '';
                                    $d = isset($po[1]) ? trim($po[1]) : '';
                                    $tmp2 = [];
                                    if ($f !== '') $tmp2[] = 'Diminum ' . $f . ' kali sehari';
                                    // Skip dose - sudah ada di kolom Jumlah
                                    // Convert penggunaan
                                    $pUpper2 = strtoupper(trim($racikPenggunaan));
                                    if (stripos($pUpper2, 'SETELAH MAKAN') !== false || stripos($pUpper2, 'SESUDAH MAKAN') !== false) {
                                        $tmp2[] = 'setelah makan';
                                    } elseif (stripos($pUpper2, 'SEBELUM MAKAN') !== false) {
                                        $tmp2[] = 'sebelum makan';
                                    } elseif (stripos($pUpper2, 'SEBELUM TIDUR') !== false) {
                                        $tmp2[] = 'sebelum tidur';
                                    } elseif (trim($racikPenggunaan) !== '') {
                                        $tmp2[] = strtolower(trim($racikPenggunaan));
                                    }
                                    $racikAturan = !empty($tmp2) ? implode(', ', $tmp2) : '';
                                }
                            }
                        }
                        if (trim($racikAturan) !== '') { $racikAturanParts[] = $racikAturan; }
                        $racikAturanFinal = !empty($racikAturanParts) ? implode(' | ', $racikAturanParts) : '';
                        
                        // Jumlah Dispen untuk header racikan = DTD + satuan
                        $racikJumlahDispen = '';
                        if (trim($racikDtd) !== '') {
                            $racikJumlahDispen = trim($racikDtd) . ' ' . trim($racikDtdSatuan);
                        }
                        
                        // Format nama racikan dengan instruksi dalam kurung
                        $racikNamaFinal = $racikNama ?: 'Racikan';
                        if (trim($racikInstruksi) !== '') {
                            $racikNamaFinal .= ' (' . trim($racikInstruksi) . ')';
                        }
                    @endphp
                    <tr class="item-row">
                        <td><strong>{{ $racikJumlahDispen }}</strong></td>
                        <td><strong>{{ $racikNamaFinal }}</strong></td>
                        <td></td>
                        <td style="text-align:center;">{{ $racikAturanFinal ?: '' }}</td>
                        <td></td>
                    </tr>
                    <tr class="dash-sep">
                        <td colspan="5">- - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -</td>
                    </tr>
                    @foreach($group['items'] as $obat)
                        @php
                            // Jumlah Dispen = KOSONG untuk item racikan (DTD sudah ada di header)
                            $jumlahDispen = '';
                            
                            $nama = is_array($obat) ? ($obat['nama_obat'] ?? '-') : ($obat->nama_obat ?? '-');
                            
                            // Iter dikosongkan
                            $iter = '';
                            
                            // Jumlah (kolom kanan) = jumlah_diberikan + satuan_gudang
                            $jumlahDiberikanRacik = is_array($obat) ? ($obat['jumlah_diberikan'] ?? ($obat['jumlah'] ?? '')) : ($obat->jumlah_diberikan ?? ($obat->jumlah ?? ''));
                            $satuanRacik = is_array($obat) ? (string)($obat['satuan_gudang'] ?? ($obat['satuan_signa'] ?? '')) : (string)($obat->satuan_gudang ?? ($obat->satuan_signa ?? ''));
                            // Pastikan satuan selalu ditampilkan
                            if (trim($jumlahDiberikanRacik) !== '' && trim($satuanRacik) !== '') {
                                $jDosis = trim($jumlahDiberikanRacik) . ' ' . strtoupper(trim($satuanRacik));
                            } else {
                                $jDosis = '-';
                            }
                            // Aturan Pakai untuk item racikan: KOSONGKAN (sudah ada di header)
                            $aturan = '';
                        @endphp
                        <tr class="item-row">
                            <td>{{ $jumlahDispen }}</td>
                            <td>{{ $nama }}</td>
                            <td>{{ $iter }}</td>
                            <td style="text-align:center;">{{ $aturan }}</td>
                            <td>{{ $jDosis }}</td>
                        </tr>
                        @if(!($loop->last && $loop->parent->last && !empty($nonRacik)))
                            <tr class="dash-sep">
                                <td colspan="5">- - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -</td>
                            </tr>
                        @endif
                    @endforeach
                @endforeach

                

                @if(!empty($nonRacik))
                    <tr>
                        <td colspan="5" style="text-align:center; padding:4px 0;">= = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = = =</td>
                    </tr>
                    @foreach($nonRacik as $obat)
                        @php
                            // Jumlah Dispen = KOSONG untuk non-racikan
                            $jumlahDiberikanNR = is_array($obat) ? ($obat['jumlah_diberikan'] ?? ($obat['jumlah'] ?? '')) : ($obat->jumlah_diberikan ?? ($obat->jumlah ?? ''));
                            $satuanNR = is_array($obat) ? (string)($obat['satuan_gudang'] ?? ($obat['satuan_signa'] ?? '')) : (string)($obat->satuan_gudang ?? ($obat->satuan_signa ?? ''));
                            $jumlahDispen = ''; // Kosongkan untuk non-racikan
                            
                            $nama = is_array($obat) ? ($obat['nama_obat'] ?? '-') : ($obat->nama_obat ?? '-');
                            
                            // Iter dikosongkan
                            $iter = '';
                            
                            // Jumlah (kolom kanan) = jumlah_diberikan + satuan_gudang
                            if (trim($jumlahDiberikanNR) !== '' && trim($satuanNR) !== '') {
                                $jDosis = trim($jumlahDiberikanNR) . ' ' . strtoupper(trim($satuanNR));
                            } else {
                                $jDosis = '-';
                            }
                            // Aturan Pakai: prioritas gunakan signa_deskriptif jika ada, fallback ke signa + penggunaan
                            $signaDesc = is_array($obat)
                                ? (string)($obat['signa_deskriptif'] ?? '')
                                : (string)($obat->signa_deskriptif ?? '');
                            
                            if (trim($signaDesc) !== '') {
                                // Convert Latin signa to Indonesian
                                $aturan = convertSignaToIndonesian($signaDesc);
                            } else {
                                // Build dari komponen baru jika ada
                                $freq = is_array($obat) ? (string)($obat['signa_frekuensi_obat'] ?? '') : (string)($obat->signa_frekuensi_obat ?? '');
                                $dose = is_array($obat) ? (string)($obat['signa_dosis'] ?? '') : (string)($obat->signa_dosis ?? '');
                                $durasi = is_array($obat) ? (string)($obat['signa_durasi'] ?? '') : (string)($obat->signa_durasi ?? '');
                                $durasiSatuan = is_array($obat) ? (string)($obat['signa_durasi_satuan'] ?? '') : (string)($obat->signa_durasi_satuan ?? '');
                                $penggunaanVal = is_array($obat) ? (string)($obat['penggunaan'] ?? '') : (string)($obat->penggunaan ?? '');
                                $satuan = is_array($obat) ? (string)($obat['satuan_signa'] ?? '') : (string)($obat->satuan_signa ?? '');
                                
                                // Cek apakah ada signa lama yang perlu di-parse
                                $signaStr = is_array($obat) ? (string)($obat['signa'] ?? '') : (string)($obat->signa ?? '');
                                $signaStr = trim($signaStr);
                                $hasOldSigna = ($signaStr !== '' && stripos($signaStr, 'x') !== false);
                                
                                // Jika tidak ada freq dan tidak ada dose, tapi ada signa lama, gunakan signa lama
                                if (trim($freq) === '' && trim($dose) === '' && $hasOldSigna) {
                                    // Parse format lama "NxM" dari kolom signa
                                    $partsOld = preg_split('/x/i', $signaStr);
                                    $f = isset($partsOld[0]) ? trim($partsOld[0]) : '';
                                    $d = isset($partsOld[1]) ? trim($partsOld[1]) : '';
                                    $tmp = [];
                                    if ($f !== '') $tmp[] = $f . ' kali sehari';
                                    if ($d !== '' && trim($satuan) !== '') $tmp[] = $d . ' ' . trim($satuan);
                                    if (trim($penggunaanVal) !== '') $tmp[] = strtoupper(trim($penggunaanVal));
                                    $aturan = !empty($tmp) ? implode(', ', $tmp) : '-';
                                } else {
                                    // Build dari komponen baru (human readable untuk non-racikan)
                                    $signaParts = [];
                                    if (trim($freq) !== '') {
                                        $freqNum = intval($freq);
                                        $freqHariVal = is_array($obat) ? intval($obat['signa_frekuensi_hari'] ?? 1) : intval($obat->signa_frekuensi_hari ?? 1);
                                        if ($freqHariVal == 1) {
                                            $signaParts[] = 'Diminum ' . $freqNum . ' kali sehari';
                                        } else {
                                            $signaParts[] = 'Diminum ' . $freqNum . ' kali setiap ' . $freqHariVal . ' hari';
                                        }
                                    }
                                    // Skip dose - sudah ada di kolom Jumlah
                                    if (trim($durasi) !== '' && trim($durasiSatuan) !== '') $signaParts[] = 'selama ' . trim($durasi) . ' ' . trim($durasiSatuan);
                                    // Convert penggunaan
                                    $pUpper4 = strtoupper(trim($penggunaanVal));
                                    if (stripos($pUpper4, 'SETELAH MAKAN') !== false || stripos($pUpper4, 'SESUDAH MAKAN') !== false) {
                                        $signaParts[] = 'setelah makan';
                                    } elseif (stripos($pUpper4, 'SEBELUM MAKAN') !== false) {
                                        $signaParts[] = 'sebelum makan';
                                    } elseif (stripos($pUpper4, 'SEBELUM TIDUR') !== false) {
                                        $signaParts[] = 'sebelum tidur';
                                    } elseif (stripos($pUpper4, 'BERSAMA MAKAN') !== false) {
                                        $signaParts[] = 'bersama makan';
                                    } elseif (trim($penggunaanVal) !== '') {
                                        $signaParts[] = strtolower(trim($penggunaanVal));
                                    }
                                    
                                    $aturan = !empty($signaParts) ? implode(', ', $signaParts) : '-';
                                }
                            }
                        @endphp
                        <tr class="item-row">
                            <td>{{ $jumlahDispen }}</td>
                            <td>{{ $nama }}</td>
                            <td>{{ $iter }}</td>
                            <td style="text-align:center;">{{ $aturan }}</td>
                            <td>{{ $jDosis }}</td>
                        </tr>
                        <tr class="dash-sep">
                            <td colspan="5">- - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -</td>
                        </tr>
                    @endforeach
                @endif
            @endif
        </tbody>
    </table>
    </div>

    <div class="footer-fixed">
        <table class="footer-table" style="width: 100%; border-collapse: collapse;">
            <tr>
                <!-- Left Column: Checklist -->
                <td style="width: 66%; vertical-align: top; padding: 0 4px;">
                    <div style="font-weight: bold; font-size: 10px; margin-bottom: 8px;">Saya telah menerima obat dan memahami informasi yang diberikan, antara lain:</div>
                    
                    <table style="width: 100%; font-size: 9px; border-collapse: collapse;">
                        <tr>
                            <td style="width: 50%; vertical-align: top;">
                                <div style="margin-bottom: 4px;"><span class="{{ in_array('stmt1', $checked_statements ?? []) ? 'checkbox-checked' : 'checkbox' }}"></span>Nama dan dosis obat</div>
                                <div style="margin-bottom: 4px;"><span class="{{ in_array('stmt2', $checked_statements ?? []) ? 'checkbox-checked' : 'checkbox' }}"></span>Indikasi dan cara kerja obat</div>
                                <div style="margin-bottom: 4px;"><span class="{{ in_array('stmt3', $checked_statements ?? []) ? 'checkbox-checked' : 'checkbox' }}"></span>Jumlah obat yang diterima</div>
                                <div style="margin-bottom: 4px;"><span class="{{ in_array('stmt4', $checked_statements ?? []) ? 'checkbox-checked' : 'checkbox' }}"></span>Jumlah dan isi racikan sesuai</div>
                            </td>
                            <td style="width: 50%; vertical-align: top;">
                                <div style="margin-bottom: 4px;"><span class="{{ in_array('stmt5', $checked_statements ?? []) ? 'checkbox-checked' : 'checkbox' }}"></span>Efek samping obat</div>
                                <div style="margin-bottom: 4px;"><span class="{{ in_array('stmt6', $checked_statements ?? []) ? 'checkbox-checked' : 'checkbox' }}"></span>Penyimpanan obat</div>
                                <div style="margin-bottom: 4px;"><span class="{{ in_array('stmt7', $checked_statements ?? []) ? 'checkbox-checked' : 'checkbox' }}"></span>Expiry Date Obat</div>
                                <div style="margin-bottom: 4px;"><span class="{{ in_array('stmt8', $checked_statements ?? []) ? 'checkbox-checked' : 'checkbox' }}"></span>Copy resep</div>
                            </td>
                        </tr>
                    </table>
                </td>

                <!-- Right Column: Signature -->
                <td style="width: 34%; vertical-align: top; padding: 0 4px;">
                    <div style="font-weight: bold; font-size: 10px; margin-bottom: 8px; text-align: center;">Tanda Tangan</div>
                    
                    <table style="width: 100%; font-size: 9px; border-collapse: collapse;">
                        <!-- Row 1: Image / Spacer -->
                        <tr>
                            <td style="width: 50%; vertical-align: bottom; text-align: center; height: 100px;">
                                @if(isset($signature_base64) && $signature_base64)
                                    <div style="margin-bottom: 2px;">
                                        <img src="{{ $signature_base64 }}" style="max-width: 200%; height: auto; max-height: 200px;">
                                    </div>
                                @endif
                            </td>
                            <td style="width: 50%; vertical-align: bottom; text-align: center; height: 100px;">
                                <!-- Spacer for Farmasi -->
                            </td>
                        </tr>
                        <!-- Row 2: Text Labels -->
                        <tr>
                            <td style="text-align: center; vertical-align: top;">(Pasien)</td>
                            <td style="text-align: center; vertical-align: top;">(Farmasi)</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    @if($auto_print ?? false)
    <script>
        window.onload = function () {
            setTimeout(function () { window.print(); }, 400);
        };
    </script>
    @endif
    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->get_font("Arial", "normal");
            $size = 8;
            $text = "Page " . $PAGE_NUM . " of " . $PAGE_COUNT;
            $width = $fontMetrics->get_text_width($text, $font, $size);
            $x = $pdf->get_width() - $width - 20;
            $y = $pdf->get_height() - 20;
            $pdf->page_text($x, $y, $text, $font, $size, array(0,0,0));
        }
    </script>
</body>

</html>
