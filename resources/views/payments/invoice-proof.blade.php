<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran {{ $invoice->invoice_number }}</title>
<style>
        @page { size: A5 portrait; margin: 14mm 15mm 12mm; }
        body {
            background: #ffffff;
            color: #111111;
            font-family: "Times New Roman", Times, serif;
            font-size: 10.5pt;
            line-height: 1.35;
        }
        .header {
            border-bottom: 1px solid #087f5b;
            padding-bottom: 9px;
            text-align: center;
        }
        .logo { height: 40px; margin-bottom: 4px; }
        .brand {
            color: #111111;
            font-size: 16pt;
            font-weight: bold;
            letter-spacing: .6px;
        }
        .subbrand { font-size: 9.5pt; font-weight: bold; }
        h1 {
            color: #111111;
            font-size: 19pt;
            font-weight: bold;
            letter-spacing: .7px;
            margin: 16px 0 5px;
            text-align: center;
        }
        .receipt-kicker {
            color: #555555;
            font-size: 9pt;
            text-align: center;
        }
        .status {
            border: 1px solid #087f5b;
            color: #111111;
            display: block;
            font-size: 10pt;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 13px auto 10px;
            padding: 5px 12px;
            text-align: center;
            width: 82px;
        }
        table {
            border-collapse: collapse;
            margin-top: 10px;
            width: 100%;
        }
        td {
            border-bottom: 1px solid #c9c9c9;
            padding: 6px 5px;
            vertical-align: top;
        }
        td:first-child {
            font-weight: bold;
            width: 39%;
        }
        td:last-child { font-weight: normal; }
        .amount {
            color: #111111;
            font-size: 16pt;
            font-weight: bold;
        }
        .footer {
            border-top: 1px solid #c9c9c9;
            color: #555555;
            font-size: 0;
            margin-top: 22px;
            padding-top: 7px;
            text-align: center;
        }
        .footer::after {
            content: "SIDIKMA - Dokumen resmi bukti pembayaran";
            font-size: 8pt;
        }
    </style>
    <style>
        @page { size: A5 landscape; margin: 10mm 12mm 8mm; }
        * { box-sizing: border-box; }
        body { background: #fff; color: #111; font-family: "Times New Roman", Times, serif; font-size: 10pt; line-height: 1.25; }
        .receipt { border: 1px solid #d2d8d5; min-height: 126mm; overflow: hidden; position: relative; }
        .accent { background: #087f5b; height: 4px; width: 100%; }
        .watermark { height: 105px; left: 53%; opacity: .055; position: absolute; top: 39%; width: 105px; }
        .header { border-bottom: 1px solid #d2d8d5; padding: 13px 18px 10px; position: relative; }
        .header-grid, .title-row, .body-grid, .field-grid { width: 100%; }
        .header-left { width: 62%; }
        .header-right { color: #555; font-size: 8.5pt; line-height: 1.35; text-align: right; width: 38%; }
        .logo { height: 34px; margin-right: 8px; vertical-align: middle; }
        .brand { color: #111; display: inline-block; font-size: 16pt; font-weight: bold; letter-spacing: .5px; vertical-align: middle; }
        .institution { font-size: 9.5pt; font-weight: bold; margin-top: 5px; }
        .contact { margin-top: 2px; }
        .content { padding: 13px 18px 10px; position: relative; }
        .title-block { width: 65%; }
        .title { font-size: 19pt; font-weight: bold; letter-spacing: .8px; line-height: 1; margin: 0; }
        .subtitle { color: #555; font-size: 9pt; margin-top: 5px; }
        .status-block { text-align: right; vertical-align: top; width: 35%; }
        .status { border: 1px solid #087f5b; color: #111; display: inline-block; font-size: 10pt; font-weight: bold; letter-spacing: 1.2px; margin: 0; padding: 5px 13px; width: auto; }
        .body-grid { margin-top: 15px; }
        .details { padding-right: 18px; vertical-align: top; width: 66%; }
        .amount-panel { border-left: 1px solid #087f5b; padding: 9px 0 9px 18px; vertical-align: top; width: 34%; }
        .field { border-bottom: 1px solid #e1e4e2; padding: 5px 0; vertical-align: top; width: 50%; }
        .field + .field { padding-left: 14px; }
        .label { color: #555; display: block; font-size: 8.5pt; margin-bottom: 2px; }
        .value { font-size: 10.5pt; font-weight: bold; }
        .amount-label { color: #555; font-size: 9pt; }
        .amount { color: #111; font-size: 20pt; font-weight: bold; line-height: 1.05; margin: 7px 0 10px; }
        .amount-note { border-top: 1px solid #e1e4e2; color: #555; font-size: 8.5pt; padding-top: 7px; }
        .footer { border-top: 1px solid #d2d8d5; color: #555; font-size: 8pt; margin: 0 18px; padding: 7px 0 8px; text-align: center; }
        body > .header, body > h1, body > .receipt-kicker, body > .status, body > table, body > .footer { display: none; }
    </style>
</head>
<body>
    <div class="header">
        @if ($logoData)
            <img class="logo" src="{{ $logoData }}" alt="Logo SIDIKMA">
        @endif
        <div class="brand">SIDIKMA</div>
        <div class="subbrand">LP. MA'ARIF NU PCNU GUNUNGKIDUL</div>
    </div>

    <h1>BUKTI PEMBAYARAN</h1>
    <div class="receipt-kicker">Dokumen resmi pembayaran SIDIKMA</div>
    <div class="status">LUNAS</div>

    <table>
        <tr><td>Nomor Invoice</td><td>{{ $invoice->invoice_number }}</td></tr>
        <tr><td>Nama Sekolah/Madrasah</td><td>{{ $invoice->school?->name ?? '-' }}</td></tr>
        <tr><td>Jenis Pembayaran</td><td>{{ $invoice->description ?: '-' }}</td></tr>
        <tr><td>Tahun</td><td>{{ $invoice->academic_year ?: '-' }}</td></tr>
        <tr><td>Periode</td><td>{{ $invoice->due_date?->format('d-m-Y') ?? '-' }}</td></tr>
        <tr><td>Nominal Pembayaran</td><td class="amount">Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</td></tr>
        <tr><td>Tanggal Pembayaran</td><td>{{ $invoice->paid_at?->format('d-m-Y H:i') ?? '-' }}</td></tr>
        <tr><td>Metode Pembayaran</td><td>{{ $invoice->paymentMethodLabel() }}</td></tr>
        @if ($reference)
            <tr><td>Referensi Transaksi</td><td>{{ $reference }}</td></tr>
        @endif
    </table>

    <div class="footer">© SIDIKMA - Dokumen resmi bukti pembayaran</div>
    <div class="receipt">
        <div class="accent"></div>
        @if ($logoData)<img class="watermark" src="{{ $logoData }}" alt="">@endif
        <div class="header">
            <table class="header-grid"><tr>
                <td class="header-left">
                    @if ($logoData)<img class="logo" src="{{ $logoData }}" alt="Logo SIDIKMA">@endif
                    <span class="brand">SIDIKMA</span>
                    <div class="institution">LP. MA'ARIF NU PCNU GUNUNGKIDUL</div>
                </td>
                <td class="header-right">0851-2201-6369<br>maarifgunungkidul@gmail.com<br>app.sidikma.id</td>
            </tr></table>
        </div>
        <div class="content">
            <table class="title-row"><tr>
                <td class="title-block"><h1 class="title">KUITANSI PEMBAYARAN</h1><div class="subtitle">Dokumen resmi pembayaran aplikasi SIDIKMA</div></td>
                <td class="status-block"><span class="status">LUNAS</span></td>
            </tr></table>
            <table class="body-grid"><tr>
                <td class="details"><table class="field-grid">
                    <tr><td class="field"><span class="label">Nomor Kuitansi</span><span class="value">{{ $invoice->invoice_number }}</span></td><td class="field"><span class="label">Diterima dari</span><span class="value">{{ $invoice->school?->name ?? '-' }}</span></td></tr>
                    <tr><td class="field"><span class="label">Untuk pembayaran</span><span class="value">{{ $invoice->description ?: '-' }}</span></td><td class="field"><span class="label">Tahun</span><span class="value">{{ $invoice->academic_year ?: '-' }}</span></td></tr>
                    <tr><td class="field"><span class="label">Periode</span><span class="value">{{ $invoice->due_date?->format('d-m-Y') ?? '-' }}</span></td><td class="field"><span class="label">Tanggal pembayaran</span><span class="value">{{ $invoice->paid_at?->format('d-m-Y H:i') ?? '-' }}</span></td></tr>
                    <tr><td class="field"><span class="label">Metode pembayaran</span><span class="value">{{ $invoice->payment_method === \App\Models\PaymentInvoice::METHOD_QRIS ? 'Online QRIS Midtrans' : $invoice->paymentMethodLabel() }}</span></td><td class="field"><span class="label">Referensi transaksi</span><span class="value">{{ $reference ?: '-' }}</span></td></tr>
                    <tr><td class="field"><span class="label">Terbilang</span><span class="value">-</span></td><td class="field"></td></tr>
                </table></td>
                <td class="amount-panel"><div class="amount-label">Jumlah pembayaran</div><div class="amount">Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</div><div class="amount-note">Pembayaran telah diterima dan tercatat sebagai lunas.</div></td>
            </tr></table>
        </div>
        <div class="footer">Kuitansi ini diterbitkan secara elektronik oleh SIDIKMA.<br>Copyright &copy; app.sidikma.id</div>
    </div>
</body>
</html>
