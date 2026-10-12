<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Permintaan Surat Keterangan Dokter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            margin: 0mm;
            padding: 0;
        }

        .divider {
            border-top: 1px solid #000;
            margin: 5px 0;
        }

        .document-title {
            font-size: 11px;
            font-weight: bold;
            margin: 0;
            text-align: center;
        }

        .kode-surat {
            font-size: 9px;
            font-weight: bold;
            margin: 0;
            text-align: center;
        }

        .footer {
            position: fixed;
            bottom: 5px;
            width: 100%;
        }

        .signature-table {
            width: 180%;
            text-align: center;
        }

        .signature-line {
            border-top: 1px solid #000;
            width: 120px;
            margin: 0 auto;
            margin-top: 40px;
        }

        .page-break {
            page-break-after: always;
        }

        .info-table {
            width: 90%;
            margin: 0;
            margin-left: 10px;
        }

        .info-table td {
            padding: 3px 0;
            vertical-align: top;
            border: none;
        }

        .info-label {
            width: 73px;
        }

        .info-separator {
            width: 10px;
            text-align: center;
        }

        /* Ensure spacing around bold inline text within paragraphs */
        p.teks b,
        p.teks strong {
            margin: 0 0 0 2px;
        }
    </style>
</head>

<body>
    <table style="width: 100%; margin-bottom: 10px;">
        <tr>
            <td style="width: 60px; text-align: center; vertical-align: middle;">
                <img src="{{ public_path($logoPath ?? 'profile/default.png') }}" alt="Logo"
                    style="width: 75px; height: 75px; border-radius: 50%;">
            </td>
            <td style="text-align: center;">
                <div style="font-size: 14px; font-weight: bold; margin: 0;">
                    {{ $namaKlinik }}
                </div>
                <div style="font-size: 9px; line-height: 1.3; margin: 0;">
                    {!! nl2br(e($alamatKlinik)) !!}
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <div class="document-title">SURAT KETERANGAN DOKTER</div>
    @if($kode_surat)
    <div class="kode-surat">{{ $kode_surat }}</div>
    @endif

    <p class="teks">Yang bertanda tangan dibawah ini, menerangkan bahwa : </p>

    <table class="info-table" style="width: 100%;">
        <tr>
            <td class="info-label">Nama</td>
            <td class="info-separator">:</td>
            <td>{{ $nama_pasien }}</td>
        </tr>

        @php $isUmum = isset($penjamin) && strtoupper(trim((string)$penjamin)) === 'UMUM'; @endphp
        <tr>
            <td class="info-label">{{ $isUmum ? 'No Rawat' : 'No BPJS' }}</td>
            <td class="info-separator">:</td>
            <td>{{ $isUmum ? ($no_rawat ?? '-') : ($no_bpjs ?? '-') }}</td>
        </tr>

        <tr>
            <td class="info-label">Umur</td>
            <td class="info-separator">:</td>
            <td>{{ $umur }}</td>
        </tr>

        <tr>
            <td class="info-label">Tanggal Periksa</td>
            <td class="info-separator">:</td>
            <td>{{ isset($tgl_pemeriksaan) && $tgl_pemeriksaan ? \Carbon\Carbon::parse($tgl_pemeriksaan)->format('d-m-Y H:i') : ($now?->format('d-m-Y') ?? date('d-m-Y')) }}</td>
        </tr>

        <tr>
            <td class="info-label">Kelamin/Tgl Lahir</td>
            <td class="info-separator">:</td>
            <td>{{ $jenis_kelamin }} ({{ \Carbon\Carbon::parse($tanggal_lahir)->format('d-m-Y') }})</td>
        </tr>

        <tr>
            <td class="info-label">Alamat</td>
            <td class="info-separator">:</td>
            <td>{{ $alamat }}</td>
        </tr>
    </table>

    <p class="teks">Berdasarkan hasil pemeriksaan pada {{ \Carbon\Carbon::parse($tgl_pemeriksaan)->format('d-m-Y H:i') }}, pasien yang bersangkutan dinyatakan dalam kondisi <b>"SAKIT"</b>, dengan rincian sebagai berikut:</p>


    <table class="info-table" style="width: 100%;">
        <tr>
            <td class="info-label">Untuk</td>
            <td class="info-separator">:</td>
            <td>{{ $untuk ?? '-' }}</td>
        </tr>

        <tr>
            <td class="info-label">Pada</td>
            <td class="info-separator">:</td>
            <td>{{ $pada ? \Carbon\Carbon::parse($pada)->format('d-m-Y') : '-' }}</td>
        </tr>

        <tr>
            <td class="info-label">Poli/Unit</td>
            <td class="info-separator">:</td>
            <td>{{ $poli_unit ?? '-' }}</td>
        </tr>

        <tr>
            <td class="info-label">Alasan</td>
            <td class="info-separator">:</td>
            <td>
                @if($alasan1 && $alasan2)
                1. {{ $alasan1 }}<br>
                2. {{ $alasan2 }}
                @elseif($alasan1)
                {{ $alasan1 }}
                @elseif($alasan2)
                {{ $alasan2 }}
                @else
                -
                @endif
            </td>
        </tr>

        <tr>
            <td class="info-label">Rencana</td>
            <td class="info-separator">:</td>
            <td>
                @if($rencana1 && $rencana2)
                1. {{ $rencana1 }}<br>
                2. {{ $rencana2 }}
                @elseif($rencana1)
                {{ $rencana1 }}
                @elseif($rencana2)
                {{ $rencana2 }}
                @else
                -
                @endif
            </td>
        </tr>
    </table>

    <p class="teks">Demikian surat keterangan ini dibuat dengan sebenar-benarnya dan untuk dipergunakan sebagai mestinya.</p>

    <div class="footer">
        <table class="signature-table">
            <tr>
                <td>Tangerang, {{ $now->format('d-m-Y') }}</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Dokter Pemeriksan</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td style="height: 15px;"></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>
                    <div class="signature-line"></div>
                </td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>{{ $dokter_pengirim ?? auth()->user()->name ?? 'Petugas' }}</td>
                <td></td>
                <td></td>
            </tr>
        </table>
    </div>

    @if($auto_print ?? false)
    <script>
        // Auto print saat halaman selesai load
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500); // Delay 500ms untuk memastikan halaman selesai render
        };
    </script>
    @endif
</body>

</html>