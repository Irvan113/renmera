@php
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
    $tanggal = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d-m-Y') : '-';
    $statusLabel = [
        'paid' => 'LUNAS',
        'down_payment' => 'DP TERBAYAR',
        'unpaid' => 'BELUM LUNAS',
    ][$invoice->payment_status] ?? strtoupper((string) $invoice->payment_status);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 11px;
            color: #1f2430;
            margin: 0;
            padding: 28px 32px;
        }
        .header { width: 100%; border-bottom: 2px solid #d8dce5; padding-bottom: 12px; }
        .header td { vertical-align: top; }
        .shop-name { font-size: 14px; font-weight: bold; }
        .muted { color: #5f6779; }
        .invoice-number { font-size: 13px; font-weight: bold; color: #4b5bd6; text-align: right; }
        .section-title { font-size: 11px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #5f6779; }
        .box { background: #f4f6fa; border: 1px solid #e2e6ef; padding: 10px 12px; margin-top: 14px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.items th {
            background: #eef1f8;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: #5f6779;
            padding: 7px 8px;
            border-bottom: 1px solid #d8dce5;
        }
        table.items td { padding: 7px 8px; border-bottom: 1px solid #edf0f6; }
        .right { text-align: right; }
        .center { text-align: center; }
        .summary { width: 55%; margin-left: 45%; margin-top: 10px; }
        .summary td { padding: 4px 8px; }
        .total-row td { border-top: 1px solid #d8dce5; font-weight: bold; font-size: 12px; padding-top: 8px; }
        .badge { display: inline-block; padding: 3px 10px; border: 1px solid #4b5bd6; color: #4b5bd6; font-weight: bold; font-size: 9px; letter-spacing: 1px; }
        .terms { margin-top: 18px; border-top: 1px dashed #d8dce5; padding-top: 10px; }
        .terms p { margin: 4px 0; line-height: 1.5; white-space: pre-line; }
        .footer { margin-top: 24px; font-size: 9px; color: #5f6779; text-align: center; }
        .sign { width: 100%; margin-top: 26px; }
        .sign td { width: 50%; vertical-align: bottom; }
        .sign-line { border-top: 1px solid #1f2430; width: 70%; padding-top: 4px; margin-top: 34px; }
    </style>
</head>
<body>

<table class="header">
    <tr>
        <td width="62%">
            @if (!empty($shop['logo_data']))
                <img src="{{ $shop['logo_data'] }}" alt="Logo" style="height: 42px; margin-bottom: 6px;">
            @endif
            <div class="shop-name">{{ $shop['name'] }}</div>
            <div class="muted">{{ $shop['address'] }}</div>
            <div class="muted">{{ $shop['phone_number'] }}</div>
        </td>
        <td width="38%" class="right">
            <div class="invoice-number">{{ $invoice->invoice_number }}</div>
            <div class="muted">Tanggal: {{ $tanggal($invoice->invoice_date) }}</div>
            @if ($invoice->due_date)
                <div class="muted">Jatuh Tempo: {{ $tanggal($invoice->due_date) }}</div>
            @endif
            <div style="margin-top: 6px;"><span class="badge">{{ $statusLabel }}</span></div>
        </td>
    </tr>
</table>

<div class="box">
    <div class="section-title">Diterbitkan Kepada</div>
    <div style="font-weight: bold; font-size: 12px; margin-top: 4px;">{{ $recipientName }}</div>
    @if ($invoice->borrower)
        <div class="muted">{{ $invoice->borrower->whatsapp_number }} | {{ $invoice->borrower->email }}</div>
        <div class="muted">{{ $invoice->borrower->address }}</div>
    @endif
</div>

<table class="items">
    <thead>
        <tr>
            <th width="40%">Nama Barang</th>
            <th width="16%">Durasi</th>
            <th width="16%" class="right">Harga</th>
            <th width="8%" class="center">Qty</th>
            <th width="20%" class="right">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($invoice->items ?? [] as $item)
            @php
                $qty = (int) ($item['qty'] ?? 1);
                $price = (float) ($item['price'] ?? 0);
                $subtotal = isset($item['subtotal']) ? (float) $item['subtotal'] : $price * $qty;
            @endphp
            <tr>
                <td>{{ $item['name'] ?? '-' }}</td>
                <td>{{ $item['duration'] ?? '-' }}</td>
                <td class="right">{{ $rupiah($price) }}</td>
                <td class="center">{{ $qty }}</td>
                <td class="right">{{ $rupiah($subtotal) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="summary">
    <tr>
        <td class="muted">Subtotal</td>
        <td class="right">{{ $rupiah($invoice->subtotal) }}</td>
    </tr>
    <tr>
        <td class="muted">Diskon</td>
        <td class="right">- {{ $rupiah($invoice->discount) }}</td>
    </tr>
    <tr class="total-row">
        <td>Total</td>
        <td class="right">{{ $rupiah($invoice->total_amount) }}</td>
    </tr>
    @if ((float) $invoice->down_payment > 0)
        <tr>
            <td class="muted">Uang Muka (DP)</td>
            <td class="right">{{ $rupiah($invoice->down_payment) }}</td>
        </tr>
        <tr>
            <td class="muted">Sisa Pelunasan</td>
            <td class="right">{{ $rupiah($invoice->payment_status === 'paid' ? 0 : $invoice->balance_due) }}</td>
        </tr>
    @endif
</table>

<div class="terms">
    <div class="section-title">Syarat dan Ketentuan</div>
    <p>{{ $terms !== '' ? $terms : 'Barang sewa wajib dikembalikan sesuai tanggal yang disepakati. Kerusakan atau kehilangan menjadi tanggung jawab penyewa.' }}</p>
</div>

@if ($invoice->notes)
    <div class="terms">
        <div class="section-title">Catatan</div>
        <p>{{ $invoice->notes }}</p>
    </div>
@endif

<table class="sign">
    <tr>
        <td>
            <div class="muted">Penerima,</div>
            <div class="sign-line">{{ $recipientName }}</div>
        </td>
        <td class="right">
            <div class="muted">Dibuat oleh,</div>
            <div class="sign-line" style="margin-left: auto;">{{ $creatorName }}</div>
            <div class="muted" style="margin-top: 4px;">{{ $tanggal($invoice->invoice_date) }}</div>
        </td>
    </tr>
</table>

<div class="footer">
    {{ $shop['name'] }}
    @if ($shop['whatsapp_number']) | WA {{ $shop['whatsapp_number'] }} @endif
    @if ($shop['instagram_account']) | {{ $shop['instagram_account'] }} @endif
</div>

</body>
</html>
