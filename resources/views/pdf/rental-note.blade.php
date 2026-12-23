@php
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
    $tanggal = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d-m-Y') : null;

    // Jumlah hari sewa: hari yang sama dihitung 1 hari.
    $days = 1;
    if (!empty($startDate) && !empty($endDate)) {
        $days = max(1, (int) \Carbon\Carbon::parse($startDate)->diffInDays(\Carbon\Carbon::parse($endDate)));
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Catatan Sewa</title>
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
        .title { font-size: 13px; font-weight: bold; text-align: right; color: #4b5bd6; }
        .notice {
            margin-top: 14px;
            background: #fdf5e6;
            border: 1px solid #f0dfbc;
            padding: 8px 12px;
            font-size: 10px;
            color: #7a5a1e;
        }
        table.items { width: 100%; border-collapse: collapse; margin-top: 16px; }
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
        .footer { margin-top: 26px; font-size: 9px; color: #5f6779; text-align: center; border-top: 1px dashed #d8dce5; padding-top: 10px; }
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
            <div class="title">CATATAN SEWA</div>
            <div class="muted">Dicetak: {{ now()->format('d-m-Y H:i') }} WIB</div>
            @if (!empty($customerName))
                <div class="muted">Pemesan: {{ $customerName }}</div>
            @endif
        </td>
    </tr>
</table>

<div class="notice">
    Dokumen ini adalah catatan sewa sementara, <strong>bukan invoice resmi</strong>. Ketersediaan unit
    dikonfirmasi oleh admin melalui WhatsApp sebelum transaksi disepakati.
</div>

<table class="items">
    <thead>
        <tr>
            <th width="6%" class="center">No</th>
            <th width="34%">Nama Alat</th>
            <th width="14%">Durasi</th>
            <th width="10%" class="center">Jumlah</th>
            <th width="14%" class="right">Harga/Hari</th>
            <th width="12%" class="center">Hari</th>
            <th width="14%" class="right">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $index => $item)
            @php
                $qty = (int) ($item['qty'] ?? 1);
                $price = (float) ($item['price'] ?? 0);
                $duration = $item['duration'] ?? '24 Jam';
            @endphp
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $item['name'] ?? '-' }}</td>
                <td>{{ $duration }}</td>
                <td class="center">{{ $qty }}</td>
                <td class="right">{{ $rupiah($price) }}</td>
                <td class="center">{{ $days }}</td>
                <td class="right">{{ $rupiah($price * $qty * $days) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

@php
    $startDate = $tanggal($startDate ?? null);
    $endDate = $tanggal($endDate ?? null);
@endphp

@if ($startDate || $endDate)
    <div style="margin-top: 12px;">
        <strong>Periode Sewa:</strong>
        {{ $startDate ?? '-' }} s.d. {{ $endDate ?? '-' }} ({{ $days }} hari)
    </div>
@endif

<table class="summary">
    <tr>
        <td class="muted">Jumlah Unit</td>
        <td class="right">{{ collect($items)->sum(fn ($i) => (int) ($i['qty'] ?? 1)) }} unit</td>
    </tr>
    <tr>
        <td class="muted">Durasi Sewa</td>
        <td class="right">{{ $days }} hari</td>
    </tr>
    @if (($discount ?? 0) > 0)
    <tr>
        <td class="muted">Potongan Promo (perkiraan)</td>
        <td class="right">- {{ $rupiah($discount) }}</td>
    </tr>
    @endif
    <tr class="total-row">
        <td>Total Estimasi</td>
        <td class="right">{{ $rupiah($total) }}</td>
    </tr>
</table>

<div class="footer">
    {{ $shop['name'] }}
    @if ($shop['whatsapp_number']) | WA {{ $shop['whatsapp_number'] }} @endif
    @if ($shop['instagram_account']) | {{ $shop['instagram_account'] }} @endif
</div>

</body>
</html>
