<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Surat Persetujuan Umum</title>
    <style>
        @page {
            margin: 10mm 15mm 10mm 15mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }

        .divider {
            border-top: 1px solid #000;
            margin: 5px 0;
        }

        .double-divider {
            border-top: 2px solid #000;
            margin-top: 5px;
            margin-bottom: 2px;
        }

        .document-title {
            font-size: 12px;
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 10px;
            text-align: center;
            text-transform: uppercase;
        }

        .section-title {
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 5px;
        }

        .content-text {
            text-align: justify;
            margin-bottom: 5px;
        }

        .info-table {
            width: 100%;
            margin-left: 10px;
            margin-bottom: 10px;
        }

        .info-table td {
            padding: 2px 0;
            vertical-align: top;
        }

        .info-label {
            width: 120px;
            font-weight: bold;
        }

        .info-separator {
            width: 10px;
            text-align: center;
        }

        .list-item {
            margin-left: 15px;
            margin-bottom: 5px;
        }

        .signature-section {
            margin-top: 20px;
            width: 100%;
        }

        .signature-table {
            width: 100%;
            margin-top: 10px;
        }

        .signature-table td {
            text-align: center;
            vertical-align: top;
        }

        .signature-space {
            height: 60px;
        }

        .small-note {
            font-size: 9px;
            font-style: italic;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <table style="width: 100%;">
        <tr>
            <td style="width: 60px; text-align: center; vertical-align: middle;">
                <img src="{{ public_path($logoPath ?? 'profile/default.png') }}" alt="Logo"
                    style="width: 60px; height: 60px; object-fit: contain;">
            </td>
            <td style="text-align: center;">
                <div style="font-size: 14px; font-weight: bold; margin: 0;">
                    {{ $namaKlinik }}
                </div>
                <div style="font-size: 9px; margin: 0;">
                    {!! nl2br(e($alamatKlinik)) !!}
                </div>
            </td>
        </tr>
    </table>

    <div class="double-divider"></div>

    <div class="document-title">SURAT PERSETUJUAN UMUM</div>

    <div class="section-title">IDENTITAS PASIEN</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Nama Lengkap</td>
            <td class="info-separator">:</td>
            <td>{{ $nama_pasien ?? '..................................................' }}</td>
        </tr>
        <tr>
            <td class="info-label">No. Rekam Medis</td>
            <td class="info-separator">:</td>
            <td>{{ $nomor_rm ?? ($no_rm ?? ($no_rawat ?? '..................................................')) }}</td>
        </tr>
        <tr>
            <td class="info-label">Tanggal Lahir</td>
            <td class="info-separator">:</td>
            <td>{{ isset($tanggal_lahir) ? \Carbon\Carbon::parse($tanggal_lahir)->format('d-m-Y') : '..................................................' }}</td>
        </tr>
        <tr>
            <td class="info-label">Alamat</td>
            <td class="info-separator">:</td>
            <td>{{ $alamat ?? '..................................................' }}</td>
        </tr>
    </table>

    <div class="section-title">PERNYATAAN PERSETUJUAN</div>
    <div class="content-text">
        Saya yang bertanda tangan di bawah ini, menyatakan setuju untuk menerima pelayanan kesehatan di <b>{{ $namaKlinik }}</b> dengan ketentuan sebagai berikut:
    </div>

    <div class="section-title">1. PERSETUJUAN PELAYANAN KESEHATAN</div>
    <div class="content-text">
        Saya menyetujui untuk dilakukan pemeriksaan fisik, prosedur diagnostik, pengobatan, dan tindakan medis rutin lainnya yang dianggap perlu oleh dokter atau tenaga medis demi kepentingan kesehatan saya. Saya memahami bahwa tindakan medis tertentu (seperti bedah minor) memerlukan persetujuan khusus tambahan (<i>Informed Consent</i>).
    </div>

    <div class="section-title">2. HAK DAN KEWAJIBAN PASIEN</div>
    <div class="content-text">
        Saya menyatakan telah membaca/mendapatkan penjelasan mengenai Hak dan Kewajiban Pasien sesuai dengan regulasi yang berlaku. Saya berkomitmen untuk memberikan informasi medis yang jujur dan mematuhi peraturan tata tertib di klinik.
    </div>

    <div class="section-title">3. PELEPASAN INFORMASI (PRIVASI)</div>
    <div class="content-text">
        Saya memberi izin kepada pihak klinik untuk membuka informasi medis saya (diagnosis, hasil laboratorium, dsb) kepada:
    </div>
    <div class="list-item">&bull; Pihak asuransi atau penjamin biaya kesehatan saya.</div>
    <div class="list-item">&bull; Fasilitas kesehatan rujukan jika diperlukan penanganan lebih lanjut.</div>

    <div class="section-title">4. BARANG BERHARGA</div>
    <div class="content-text">
        Saya memahami bahwa klinik tidak bertanggung jawab atas kehilangan atau kerusakan barang pribadi/berharga yang saya bawa ke lingkungan klinik.
    </div>

    <div class="section-title">5. TANGGUNG JAWAB PEMBAYARAN</div>
    <div class="content-text">
        Saya bersedia melunasi seluruh biaya perawatan yang timbul sesuai dengan tarif yang berlaku, baik secara mandiri maupun melalui mekanisme penjaminan (BPJS/Asuransi) yang telah disepakati.
    </div>

    <div class="section-title">PENGESAHAN</div>
    <div class="content-text">
        Demikian persetujuan ini saya berikan dalam keadaan sadar dan tanpa paksaan.
    </div>

    <div class="content-text" style="margin-top: 10px;">
        <b>Dibuat Pada Tanggal:</b> {{ now()->format('d-m-Y') }} <b>Jam:</b> {{ now()->format('H:i') }}
    </div>

    <table class="signature-table">
        <tr>
            <td width="50%"></td>
            <td width="50%">
                Pasien / Penanggung Jawab
                <div class="signature-space">
                    @if(isset($signature_path) && $signature_path && file_exists($signature_path))
                        <img src="{{ $signature_path }}" style="height: 60px; object-fit: contain;" alt="Tanda Tangan">
                    @endif
                </div>
                ( {{ $nama_pasien ?? '..................................................' }} )
            </td>
        </tr>
    </table>

    @if($auto_print ?? false)
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
    @endif
</body>

</html>
