<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Surat Rujukan FKTP</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 2;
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
            padding: 15px;
        }

        .inner-box {
            border: 1px solid #000;
            padding: 12px;
            margin-bottom: 10px;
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
            padding-left: 20px;
        }

        .barcode-container svg {
            height: 40px;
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

        .doctor-name {
            font-weight: bold;
            text-decoration: underline;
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
                    <td style="">{{ $kedeputian_wilayah ?? 'KEDEPUTIAN WILAYAH IV' }}</td>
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
                    <td style="width: 70%; vertical-align: top;">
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
                    <td style="width: 30%; vertical-align: top;" class="barcode-container">
                        @php
                            $noRujukan = $no_rujukan ?? '000000000000';
                            $barcodeImage = '';
                            if (class_exists(\Picqer\Barcode\BarcodeGeneratorPNG::class)) {
                                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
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
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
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

        <div style="margin-bottom: 8px;">
            <strong>Mohon pemeriksaan dan penanganan lebih lanjut pasien :</strong>
        </div>

        <!-- Patient Information -->
        @php
            use Carbon\Carbon;
            $tanggalLahir = $tanggal_lahir ?? '2000-01-01';
            $umur = Carbon::parse($tanggalLahir)->age;
            $jenisKelamin = $jenis_kelamin ?? 'L';
        @endphp
        
        <table style="width: 100%; border-collapse: collapse; margin: 8px 0;">
            <tr>
                <td style="width: 100px; padding: 5px 0; vertical-align: top;">Nama</td>
                <td style="width: 10px; padding: 5px 0; vertical-align: top;">:</td>
                <td style="width: 300px; padding: 5px 5px 5px 0; vertical-align: top;"><strong>{{ $nama_pasien }}</strong></td>
                <td style="padding: 5px 0; vertical-align: top;">
                    Umur : {{ $umur }}&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Tahun : {{ date('d-M-Y', strtotime($tanggal_lahir)) }}
                </td>
            </tr>
            <tr>
                <td style="padding: 5px 0; vertical-align: top;">No. Kartu BPJS</td>
                <td style="padding: 5px 0; vertical-align: top;">:</td>
                <td style="padding: 5px 5px 5px 0; vertical-align: top;">{{ $no_bpjs }}</td>
                <td style="padding: 5px 0; vertical-align: top;">
                    Status : <span class="status-box">{{ $status ?? '3' }}</span> Utama/Tanggungan&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <span class="status-box">{{ $jenisKelamin }}</span> (L / P)
                </td>
            </tr>
            <tr>
                <td style="padding: 5px 0; vertical-align: top;">Diagnosa</td>
                <td style="padding: 5px 0; vertical-align: top;">:</td>
                <td colspan="2" style="padding: 5px 5px 5px 0; vertical-align: top;">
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
            </tr>
            <tr>
                <td style="padding: 5px 0; vertical-align: top;">Telah diberikan</td>
                <td style="padding: 5px 0; vertical-align: top;">:</td>
                <td colspan="2" style="padding: 5px 5px 5px 0; vertical-align: top;">{{ $telah_diberikan ?? '' }}</td>
            </tr>
            <tr>
                <td style="padding: 5px 0; vertical-align: top;">Catatan</td>
                <td style="padding: 5px 0; vertical-align: top;">:</td>
                <td colspan="2" style="padding: 5px 5px 5px 0; vertical-align: top;">{{ $catatan ?? '' }}</td>
            </tr>
        </table>

        <!-- Footer and Signature - Side by Side -->
        <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
            <tr>
                <td style="width: 65%; vertical-align: top; padding-right: 20px;">
                    <!-- Left Column - Footer Info -->
                    <div style="margin-bottom: 8px;">Atas bantuannya, diucapkan terima kasih</div>
                    <div style="margin-bottom: 8px;">
                        Tgl. Rencana Berkunjung : {{ date('d-M-Y', strtotime($tanggal_kunjungan ?? now())) }}
                    </div>
                    <div style="margin-bottom: 8px;">
                        Jadwal Praktek : {{ $jadwal_praktek ?? 'Selasa : 10.00 - 13.00, 12.30 - 15.30' }}
                    </div>
                    <div>
                        Surat rujukan berlaku {{$berlaku_sampai ? '[Tetap] kali kunjungan, berlaku sampai dengan : ' . date('d-M-Y', strtotime($berlaku_sampai)) : ''}}
                    </div>
                </td>
                <td style="width: 35%; vertical-align: top; text-align: right;">
                    <!-- Right Column - Signature -->
                    <div style="margin-bottom: 5px;">Salam sejawat,</div>
                    <div style="margin-bottom: 50px;">{{ \Carbon\Carbon::parse($tanggal_rujukan ?? now())->format('d F Y') }}</div>
                    <div class="doctor-name">{{ strtoupper($dokter_pengirim ?? 'SISKA MAYASARI') }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
