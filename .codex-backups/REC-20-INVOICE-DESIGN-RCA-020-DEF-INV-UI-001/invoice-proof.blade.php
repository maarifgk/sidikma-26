<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran {{ $invoice->invoice_number }}</title>
<style>
    body { line-height: 1.45; }
    .brand { font-size: 16pt; font-weight: 700; letter-spacing: .4px; }
    .subbrand { font-size: 8.5pt; font-weight: 600; }
    h1 { font-size: 17pt; font-weight: 700; letter-spacing: 1px; }
    .status { font-weight: 700; letter-spacing: .8px; margin-bottom: 8px; }
    table { margin-top: 12px; }
    td:first-child { font-weight: 600; }
    td:last-child { font-weight: 500; }
    .amount { font-weight: 700; }
@page { size: A5 portrait; margin: 14mm; }
        body { color: #17352d; font-family: DejaVu Sans, sans-serif; font-size: 10pt; }
        .header { border-bottom: 2px solid #087f5b; padding-bottom: 8px; text-align: center; }
        .logo { height: 42px; margin-bottom: 4px; }
        .brand { color: #087f5b; font-size: 14pt; font-weight: bold; }
        .subbrand { font-size: 9pt; }
        h1 { color: #087f5b; font-size: 16pt; letter-spacing: 1px; margin: 20px 0 14px; text-align: center; }
        .status { background: #d1fae5; border: 1px solid #10b981; color: #047857; font-size: 12pt; font-weight: bold; padding: 8px; text-align: center; }
        table { border-collapse: collapse; margin-top: 14px; width: 100%; }
        td { border-bottom: 1px solid #d1d5db; padding: 7px 4px; vertical-align: top; }
        td:first-child { color: #527268; width: 38%; }
        td:last-child { font-weight: bold; }
        .amount { color: #087f5b; font-size: 15pt; }
        .footer { border-top: 1px solid #d1d5db; color: #6b7280; font-size: 8pt; margin-top: 28px; padding-top: 8px; text-align: center; }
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
</body>
</html>
