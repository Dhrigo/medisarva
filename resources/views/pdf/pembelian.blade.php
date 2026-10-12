<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Tanda Terima Apotek</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            margin: 15px;
            padding: 0;
        }

        .header-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .header-address,
        .header-phone {
            font-size: 10px;
            margin-bottom: 3px;
        }

        .divider {
            border-top: 1px solid #000;
            margin: 8px 0;
        }

        .document-title {
            font-size: 14px;
            font-weight: bold;
            margin: 10px 0;
            text-align: center;
        }

        .info-table {
            width: 100%;
            margin-bottom: 10px;
        }

        .info-table td {
            padding: 2px 0;
            vertical-align: top;
            border: none;
        }

        .info-label {
            width: 120px;
        }

        .info-separator {
            width: 10px;
            text-align: center;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        table.items th {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            background-color: #f2f2f2;
            font-weight: bold;
        }

        table.items td {
            border: 1px solid #000;
            padding: 5px;
            text-align: left;
        }

        table.items td:first-child {
            text-align: left;
        }

        table.items td:nth-child(2),
        table.items td:nth-child(3),
        table.items td:nth-child(4),
        table.items td:nth-child(5),
        table.items td:nth-child(6),
        table.items td:last-child {
            text-align: center;
        }

        .summary-table {
            width: 350px;
            margin-left: auto;
            margin-right: 0;
            margin-top: 10px;
            margin-bottom: 20px;
        }

        .summary-table td {
            padding: 3px 5px;
            vertical-align: top;
            border: none;
        }

        .summary-label {
            text-align: left;
        }

        .summary-value {
            text-align: right;
        }

        .total-row td {
            font-weight: bold;
            padding-top: 5px;
            border-top: 1px solid #000;
        }

        .signature-table {
            width: 100%;
            margin-top: 40px;
        }

        .signature-table td {
            text-align: center;
            padding: 10px;
            width: 33.33%;
        }

        .signature-line {
            border-top: 1px solid #000;
            width: 80%;
            margin: 30px auto 5px;
        }

        .signature-label {
            font-weight: bold;
            margin-top: 5px;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header-title">{{ $namaKlinik }}</div>
    <div class="header-address">{!! nl2br(e($alamatKlinik)) !!}</div>
    <div class="header-phone">{{ $teleponKlinik }}</div>

    <div class="divider"></div>

    <!-- Document Title -->
    <div class="document-title">Tanda Terima Apotek (TT. APOTEK)</div>

    <!-- Info Faktur -->
    <table class="info-table">
        <tr>
            <td class="info-label">No. Faktur</td>
            <td class="info-separator">:</td>
            <td>{{ $pembelian->nomor_faktur }}</td>
        </tr>
        <tr>
            <td class="info-label">Tanggal Faktur</td>
            <td class="info-separator">:</td>
            <td>{{ $pembelian->tanggal_faktur ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">No. SP/PO</td>
            <td class="info-separator">:</td>
            <td>{{ $pembelian->no_po_sp ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">Jatuh Tempo</td>
            <td class="info-separator">:</td>
            <td>{{ $tanggalJatuhTempo }}</td>
        </tr>
        <tr>
            <td class="info-label">Faktur Supplier</td>
            <td class="info-separator">:</td>
            <td>{{ $pembelian->no_faktur_supplier ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">PPN</td>
            <td class="info-separator">:</td>
            <td>{{ $ppnDisplay }}</td>
        </tr>
        <tr>
            <td class="info-label">Supplier</td>
            <td class="info-separator">:</td>
            <td>{{ $pembelian->supplier ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">Tanggal Terima</td>
            <td class="info-separator">:</td>
            <td>{{ $pembelian->tanggal_terima_barang ?? '-' }}</td>
        </tr>
    </table>

    <!-- Tabel Barang -->
    <table class="items">
        <thead>
            <tr>
                <th style="width: 40%">Nama Barang</th>
                <th style="width: 8%">Qty</th>
                <th style="width: 12%">Harga.Sat</th>
                <th style="width: 10%">Expired</th>
                <th style="width: 8%">Disc</th>
                <th style="width: 10%">Batch No</th>
                <th style="width: 12%">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($details as $detail)
            <tr>
                <td>{{ $detail['nama_barang'] }}</td>
                <td>{{ number_format($detail['qty'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($detail['harga_satuan'], 0, ',', '.') }}</td>
                <td>{{ $detail['expired'] }}</td>
                <td>{{ $detail['diskon'] }}</td>
                <td>{{ $detail['batch'] }}</td>
                <td>Rp {{ number_format($detail['subtotal'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Summary -->
    <table class="summary-table">
        <tr>
            <td class="summary-label">Sub Total</td>
            <td class="info-separator">:</td>
            <td class="summary-value">Rp. {{ number_format((float) ($pembelian->sub_total ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="summary-label">PPN</td>
            <td class="info-separator">:</td>
            <td class="summary-value">Rp. {{ number_format((float) ($pembelian->ppn_total ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="summary-label">Materai</td>
            <td class="info-separator">:</td>
            <td class="summary-value">Rp. {{ number_format((float) ($pembelian->materai ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="summary-label">Koreksi</td>
            <td class="info-separator">:</td>
            <td class="summary-value">Rp. {{ number_format((float) ($pembelian->koreksi ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr class="total-row">
            <td class="summary-label">Total</td>
            <td class="info-separator">:</td>
            <td class="summary-value">Rp. {{ number_format((float) ($pembelian->total ?? 0), 0, ',', '.') }}</td>
        </tr>
    </table>

    <!-- Tanda Tangan -->
    <table class="signature-table">
        <tr>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Petugas Entry Apotik</div>
            </td>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Petugas Penerima Apotik</div>
            </td>
            <td>
                <div class="signature-line"></div>
                <div class="signature-label">Penanggung Jawab Apotek</div>
            </td>
        </tr>
    </table>
</body>

</html>

