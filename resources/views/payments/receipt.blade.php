<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuitansi Pembayaran #{{ $payment->id }} - {{ config('app.name', 'Yans Catering') }}</title>
    <style>
        @page { size: A5 landscape; margin: 1cm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #292524; margin: 0; padding: 0; font-size: 12px; line-height: 1.45; }
        .receipt-card { width: 100%; margin: 0 auto; padding: 20px; border: 1px solid #e7e5e4; }
        .header { width: 100%; border-bottom: 2px solid #ea580c; padding-bottom: 12px; margin-bottom: 16px; }
        .header-table, .details-table, .summary-table, .signatures { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .brand-name { color: #c2410c; font-size: 20px; font-weight: 800; letter-spacing: 0.4px; }
        .brand-sub { margin-top: 3px; color: #78716c; font-size: 10px; }
        .title { text-align: right; }
        .title h1 { margin: 0; color: #292524; font-size: 16px; letter-spacing: 0.6px; }
        .title .num { margin-top: 4px; color: #57534e; font-size: 11px; font-weight: 700; }
        .details-table { margin-bottom: 14px; }
        .details-table th, .details-table td { padding: 5px 7px; border-bottom: 1px solid #f0eeec; text-align: left; vertical-align: top; }
        .details-table th { width: 24%; color: #78716c; font-weight: 600; }
        .details-table td { color: #292524; font-weight: 600; }
        .details-table .subtext { margin-top: 2px; color: #78716c; font-size: 10px; font-weight: 400; }
        .amount-box { margin: 14px 0; padding: 10px 14px; background: #fff7ed; border: 1px solid #fed7aa; text-align: center; }
        .amount-label { color: #9a3412; font-size: 10px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; }
        .amount { margin-top: 2px; color: #9a3412; font-size: 22px; font-weight: 800; }
        .summary-table { margin-top: 12px; }
        .summary-table td { width: 33.33%; padding: 8px 10px; border: 1px solid #e7e5e4; vertical-align: top; }
        .summary-label { display: block; color: #78716c; font-size: 10px; }
        .summary-value { display: block; margin-top: 3px; color: #292524; font-size: 13px; font-weight: 700; }
        .receipt-note { margin: 12px 0 0; color: #57534e; font-size: 10px; }
        .signatures { margin-top: 18px; text-align: center; page-break-inside: avoid; }
        .signatures td { width: 50%; padding: 0 18px; vertical-align: top; }
        .signatures p { margin: 0 0 4px; }
        .sig-space { height: 42px; }
        .sig-line { padding-top: 4px; border-top: 1px solid #78716c; font-size: 10px; font-weight: 600; }
    </style>
</head>
<body>
    @php
        $rp = fn ($amount) => 'Rp ' . number_format($amount, 0, ',', '.');
    @endphp

    <main class="receipt-card">
        <header class="header">
            <table class="header-table">
                <tr>
                    <td>
                        <div class="brand-name">{{ config('app.name', 'Yans Catering') }}</div>
                        <div class="brand-sub">Layanan Catering Prasmanan, Nasi Box &amp; Tumpeng Bandung</div>
                    </td>
                    <td class="title">
                        <h1>KUITANSI PEMBAYARAN</h1>
                        <div class="num">No. KW-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</div>
                    </td>
                </tr>
            </table>
        </header>

        <table class="details-table">
            <tr>
                <th>Telah diterima dari</th>
                <td>{{ $payment->order->customer->name }} ({{ ucfirst($payment->order->customer->type) }})</td>
            </tr>
            <tr>
                <th>Untuk pembayaran</th>
                <td>
                    {{ $payment->type_label }} untuk pesanan {{ $payment->order->order_number }}
                    <div class="subtext">
                        Acara {{ $payment->order->event_date->translatedFormat('d F Y') }}
                        @if ($payment->order->event_end_date)
                            s.d. {{ $payment->order->event_end_date->translatedFormat('d F Y') }}
                        @endif
                        — {{ $payment->order->event_location }}
                    </div>
                </td>
            </tr>
            <tr>
                <th>Metode pembayaran</th>
                <td>{{ $payment->method_label }}</td>
            </tr>
            <tr>
                <th>Tanggal diterima</th>
                <td>{{ $payment->paid_at->translatedFormat('l, d F Y') }}</td>
            </tr>
            @if ($payment->notes)
                <tr>
                    <th>Keterangan</th>
                    <td>{{ $payment->notes }}</td>
                </tr>
            @endif
        </table>

        <div class="amount-box">
            <div class="amount-label">Jumlah pembayaran diterima</div>
            <div class="amount">{{ $rp($payment->amount) }}</div>
        </div>

        <table class="summary-table">
            <tr>
                <td>
                    <span class="summary-label">Total tagihan pesanan</span>
                    <span class="summary-value">{{ $rp($payment->order->total_amount) }}</span>
                </td>
                <td>
                    <span class="summary-label">Total sudah dibayar</span>
                    <span class="summary-value">{{ $rp($payment->order->paid_amount) }}</span>
                </td>
                <td>
                    <span class="summary-label">Sisa tagihan</span>
                    <span class="summary-value">{{ $rp($payment->order->remaining_amount) }}</span>
                </td>
            </tr>
        </table>

        <p class="receipt-note">Kuitansi ini merupakan bukti penerimaan pembayaran yang sah untuk pesanan tersebut.</p>

        <table class="signatures">
            <tr>
                <td>
                    <p>Penyetor,</p>
                    <div class="sig-space"></div>
                    <div class="sig-line">{{ $payment->order->customer->name }}</div>
                </td>
                <td>
                    <p>Penerima,</p>
                    <div class="sig-space"></div>
                    <div class="sig-line">{{ config('app.name', 'Yans Catering') }} — Bagian Keuangan</div>
                </td>
            </tr>
        </table>
    </main>
</body>
</html>
