<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Surat Rujukan FKTP - Full</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            padding: 10mm;
        }

        .header-container {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }

        .header-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }

        .header-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: right;
        }

        .bpjs-logo {
            height: auto;
            max-height: 35px;
        }

        .wilayah-info {
            font-size: 12px;
            line-height: 1.6;
        }

        .wilayah-info strong {
            display: inline-block;
            width: 140px;
        }

        .title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            margin: 15px 0 10px 0;
        }

        .outer-box {
            border: 1px solid #000;
            padding: 10px;
            margin-bottom: 15px;
        }

        .inner-box {
            border: 1px solid #000;
            padding: 8px;
            margin-bottom: 8px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 3px 0;
            vertical-align: top;
        }

        .info-table td:first-child {
            width: 120px;
        }

        .info-table td:nth-child(2) {
            width: 10px;
        }

        .barcode-container {
            text-align: right;
            vertical-align: top;
            padding-left: 10px;
        }

        .barcode-container svg {
            height: 30px;
        }

        .section-title {
            font-weight: bold;
            margin: 8px 0 5px 0;
        }

        .patient-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }

        .patient-table td {
            padding: 3px 5px 3px 0;
            vertical-align: top;
        }

        .patient-table td:nth-child(1) {
            width: 120px;
        }

        .patient-table td:nth-child(2) {
            width: 10px;
        }

        .patient-table td:nth-child(3) {
            width: auto;
        }

        .patient-table td:nth-child(4) {
            width: 150px;
            padding-left: 20px;
        }

        .status-box {
            display: inline-block;
            border: 1px solid #000;
            padding: 2px 8px;
            margin: 0 3px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        .footer-section {
            margin-top: 10px;
        }

        .signature-section {
            margin-top: 15px;
            text-align: right;
        }

        .signature-text {
            margin-bottom: 50px;
        }

        .doctor-name {
            font-weight: bold;
            text-decoration: underline;
        }

        /* Rujukan Balik Section */
        .rujukan-balik-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            margin: 15px 0 10px 0;
        }

        .checkbox-section {
            margin-top: 10px;
        }

        .checkbox-item {
            margin: 5px 0;
        }

        .checkbox-box {
            display: inline-block;
            width: 15px;
            height: 15px;
            border: 1px solid #000;
            margin-right: 5px;
            vertical-align: middle;
        }

        .two-column {
            display: table;
            width: 100%;
            margin-top: 10px;
        }

        .column-left, .column-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }

        .column-left {
            padding-right: 10px;
        }

        strong {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header-container">
        <div class="header-left">
            @if(file_exists(public_path('images/BPJS.png')))
                <img src="{{ public_path('images/BPJS.png') }}" alt="BPJS Kesehatan" class="bpjs-logo">
            @else
                <div style="font-size: 14px; font-weight: bold; color: #009688;">BPJS Kesehatan<br><span style="font-size: 10px;">Badan Penyelenggara Jaminan Sosial</span></div>
            @endif
        </div>
        <div class="header-right">
            <table style="border-collapse: collapse; float: right;">
                <tr>
                    <td style="padding: 2px 5px 2px 0; text-align: left;"><strong>Kedeputian Wilayah</td>
                    <td style=""> {{ $kedeputian_wilayah ?? 'KEDEPUTIAN WILAYAH IV' }}</td>
                </tr>
                <tr>
                    <td style="padding: 2px 5px 2px 0; text-align: left;"><strong>Kantor Cabang</td>
                    <td style="">{{ $kantor_cabang ?? 'TIGARAKSA' }}</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Title -->
    <div class="title">Surat Rujukan FKTP</div>

    <!-- Main Content Box -->
    <div class="outer-box">
        <!-- Reference Info Box -->
        <div class="inner-box">
            <table style="width: 100%;">
                <tr>
                    <td style="width: 90%; vertical-align: top;">
                        <table class="info-table">
                            <tr>
                                <td>No. Rujukan</td>
                                <td>:</td>
                                <td>{{ $no_rujukan }}</td>
                            </tr>
                            <tr>
                                <td>FKTP</td>
                                <td>:</td>
                                <td>{{ $fktp }}</td>
                            </tr>
                            <tr>
                                <td>Kabupaten / Kota</td>
                                <td>:</td>
                                <td>{{ $kabupaten_kota }}</td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 10%; vertical-align: top;" class="barcode-container">
                        @php
                            $noRujukan = $no_rujukan ?? '000000000000';
                            $barcodeImage = '';
                            if (class_exists(\Picqer\Barcode\BarcodeGeneratorPNG::class)) {
                                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                                // Generate barcode as PNG with width multiplier 1 and height 30
                                $barcode = $generator->getBarcode($noRujukan, $generator::TYPE_CODE_128, 1, 30);
                                $barcodeImage = 'data:image/png;base64,' . base64_encode($barcode);
                            }
                        @endphp
                        @if ($barcodeImage)
                            <img src="{{ $barcodeImage }}" alt="Barcode" style="height: 30px; width: auto;">
                        @else
                            <div style="font-size: 10px;">{{ $noRujukan }}</div>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <!-- Destination Info -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px; margin-left: 20px;">
            <tr>
                <td style="width: 150px; padding: 3px 0;"><strong>Kepada Yth. TS Dokter</strong></td>
                <td style="width: 10px; padding: 3px 0;">:</td>
                <td style="padding: 3px 0;">{{ $subspesialis }}</td>
            </tr>
            <tr>
                <td style="padding: 3px 0;"><strong>Di</strong></td>
                <td style="padding: 3px 0;">:</td>
                <td style="padding: 3px 0;">{{ $lokasi }}</td>
            </tr>
        </table>

        <div style="margin-bottom: 8px; margin-left: 20px;">
            <strong>Mohon pemeriksaan dan penanganan lebih lanjut pasien :</strong>
        </div>

        <!-- Patient Information -->
        <table style="width: 100%; border-collapse: collapse; margin: 8px 0 8px 20px;">
            @php
                use Carbon\Carbon;
                $tanggalLahir = $tanggal_lahir ?? '2000-01-01';
                $umur = Carbon::parse($tanggalLahir)->age;
                $jenisKelamin = $jenis_kelamin ?? 'L';
            @endphp
            <tr>
                <td style="width: 100px; padding: 3px 0; vertical-align: top;">Nama</td>
                <td style="width: 10px; padding: 3px 0; vertical-align: top;">:</td>
                <td style="width: 300px; padding: 3px 5px 3px 0; vertical-align: top;"><strong>{{ $nama_pasien }}</strong></td>
                <td style="padding: 3px 0; vertical-align: top;">
                    Umur : {{ $umur }}&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Tahun : {{ date('d-M-Y', strtotime($tanggal_lahir)) }}
                </td>
            </tr>
            <tr>
                <td style="padding: 3px 0; vertical-align: top;">No. Kartu BPJS</td>
                <td style="padding: 3px 0; vertical-align: top;">:</td>
                <td style="padding: 3px 5px 3px 0; vertical-align: top;">{{ $no_bpjs }}</td>
                <td style="padding: 3px 0; vertical-align: top;">
                    Status : <span class="status-box">{{ $status ?? '3' }}</span> Utama/Tanggungan&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <span class="status-box">{{ $jenisKelamin }}</span> (L / P)
                </td>
            </tr>
            <tr>
                <td style="padding: 3px 0; vertical-align: top;">Diagnosa</td>
                <td style="padding: 3px 0; vertical-align: top;">:</td>
                <td style="padding: 3px 5px 3px 0; vertical-align: top;">
                    @php
                        $diagnosaText = '-';
                        if (is_object($diagnosa) && isset($diagnosa->nama_icd10)) {
                            $kode = isset($diagnosa->kode_icd10) ? $diagnosa->kode_icd10 : '';
                            $diagnosaText = trim($diagnosa->nama_icd10 . ($kode ? ' (' . $kode . ')' : ''));
                        } elseif (is_string($diagnosa)) {
                            $diagnosaText = $diagnosa;
                        }
                    @endphp
                    {{ $diagnosaText }}
                </td>
                <td style="padding: 3px 0; vertical-align: top;">
                    Catatan : {{ $catatan ?? '' }}
                </td>
            </tr>
            <tr>
                <td style="padding: 3px 0; vertical-align: top;">Telah diberikan</td>
                <td style="padding: 3px 0; vertical-align: top;">:</td>
                <td colspan="2" style="padding: 3px 5px 3px 0; vertical-align: top;">{{ $telah_diberikan ?? '' }}</td>
            </tr>
        </table>

        <!-- Body text -->
        <div style="margin-left: 20px; margin-bottom: 8px;">Atas bantuannya, diucapkan terima kasih</div>

        <br><br><br>

        <!-- Footer and Signature - Side by Side -->
        <table style="width: 100%; margin-left: 20px; border-collapse: collapse;">
            <tr>
                <td style="width: 60%; vertical-align: top; padding-right: 20px;">
                    <!-- Left Column - Footer Info -->
                    <div style="margin-bottom: 8px;">
                        Tgl. Rencana Berkunjung : {{ date('d-M-Y', strtotime($tanggal_kunjungan ?? now())) }}
                    </div>
                    <div style="margin-bottom: 8px;">
                        Jadwal Praktek : {{ $jadwal_praktek ?? 'Selasa : 10.00 - 13.00, 12.30 - 15.30' }}
                    </div>
                    <div>
                        @if($berlaku_sampai)
                            Surat rujukan berlaku [ ] kali kunjungan. Berlaku sampai dengan: {{ date('d-M-Y', strtotime($berlaku_sampai)) }}
                        @endif
                    </div>
                </td>
                <td style="width: 40%; vertical-align: top; text-align: right; padding-right: 20px;">
                    <!-- Right Column - Signature -->
                    <div style="margin-bottom: 5px;">Salam sejawat,</div>
                    <div style="margin-bottom: 50px;">{{ \Carbon\Carbon::parse($tanggal_rujukan ?? now())->format('d F Y') }}</div>
                    <div class="doctor-name">{{ strtoupper($dokter_pengirim ?? 'SISKA MAYASARI') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- SURAT RUJUKAN BALIK Section -->
    <div class="outer-box" style="padding-left: 20px;">
        <div class="rujukan-balik-title">SURAT RUJUKAN BALIK</div>
        <div style="margin-bottom: 8px;">
            <strong>Teman sejawat Yth.</strong><br>
            Mohon kontrol selanjutnya penderita :
        </div>

        <table class="info-table" style="margin-bottom: 10px;">
            <tr>
                <td style="width: 100px;">Nama</td>
                <td style="width: 10px;">:</td>
                <td><strong>{{ $nama_pasien }}</strong></td>
            </tr>
            <tr>
                <td>Diagnosa</td>
                <td>:</td>
                <td>.....................................................................................................................................</td>
            </tr>
            <tr>
                <td>Terapi</td>
                <td>:</td>
                <td>.....................................................................................................................................</td>
            </tr>
        </table>

        <div style="margin: 10px 0;"><strong>Tidak lanjut yang dianjurkan</strong></div>

        <div class="two-column">
            <div class="column-left">
                <div class="checkbox-item">
                    <span class="checkbox-box"></span> Pengobatan dengan obat - obatan :.........................................................................................
                </div>
                <div class="checkbox-item" style="margin-top: 15px;">
                    <span class="checkbox-box"></span> Kontrol kembali ke RS tanggal :.............................
                </div>
                <div class="checkbox-item">
                    <span class="checkbox-box"></span> Lain-lain :...............................................................
                </div>
            </div>
            <div class="column-right">
                <div class="checkbox-item">
                    <span class="checkbox-box"></span> Perlu rawat inap
                </div>
                <div class="checkbox-item">
                    <span class="checkbox-box"></span> Konsultasi selesai
                </div>
                <div style="margin-top: 30px; text-align: right; padding-right: 20px;">
                    <div style="margin-bottom: 5px;">................................tgl ...............................</div>
                    <div style="margin-bottom: 50px;">Dokter RS,</div>
                    <div>(...........................................................)</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
