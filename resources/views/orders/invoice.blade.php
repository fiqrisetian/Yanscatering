<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice Catering - {{ $order->order_number }} - Yans Catering</title>
    <style>
        @page { size: A4 portrait; margin: 1.4cm 1.5cm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #292524; background: #f5f5f4; margin: 0; padding: 20px; font-size: 12px; line-height: 1.5; }
        .offer-card { background: #fff; max-width: 800px; margin: 0 auto; padding: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.12); }
        .letterhead { background: #fff; border-bottom: 3px solid #e26c09; }
        .letterhead-table { width: 100%; border-collapse: collapse; background: #ffffff; }
        .letterhead-table td { padding: 16px 18px; vertical-align: middle; }
        .logo-cell { width: 112px; text-align: center; }
        .letterhead img { width: 78px; height: 78px; padding: 2px; background: #fff; }
        .brand-copy { text-align: center; }
        .brand-name { color: #f2a271; font-size: 23px; font-weight: 800; letter-spacing: 0.3px; line-height: 1.25; }
        .brand-group { margin-left: 8px; color: #78c89e; }
        .brand-details { margin-top: 5px; color: #292524; font-size: 10px; line-height: 1.45; }
        .brand-meta { margin-top: 3px; color: #292524; font-size: 10px; font-weight: 600; }
        .brand-meta div { margin-top: 2px; }
        .brand-meta strong { font-weight: 700; }
        .invoice-content { padding: 28px 40px 34px; }
        .document-heading { display: table; width: 100%; margin: 22px 0 16px; }
        .document-heading h1, .document-number { display: table-cell; vertical-align: bottom; }
        .document-heading h1 { width: 68%; margin: 0; color: #292524; font-size: 19px; letter-spacing: 0.8px; }
        .document-number { color: #78716c; text-align: right; }
        .document-number strong { color: #292524; font-size: 14px; }
        .recipient { margin: 0 0 4px; font-weight: 700; }
        .intro { margin: 0 0 18px; }
        .section { margin-top: 18px; page-break-inside: avoid; }
        .section h2 { margin: 0 0 8px; padding-bottom: 5px; color: #292524; font-size: 13px; border-bottom: 1px solid #d6d3d1; }
        .details-table, .items-table { width: 100%; border-collapse: collapse; }
        .details-table th, .details-table td { padding: 5px 8px; text-align: left; vertical-align: top; border-bottom: 1px solid #f0eeec; }
        .details-table th { width: 31%; color: #57534e; font-weight: 600; }
        .items-table th { padding: 8px; background: #f5f5f4; color: #57534e; text-align: left; font-size: 10px; }
        .items-table td { padding: 8px; border-bottom: 1px solid #e7e5e4; vertical-align: top; }
        .items-table .number, .items-table .amount { text-align: right; white-space: nowrap; }
        .items-table .quantity { text-align: center; white-space: nowrap; }
        .item-description { margin-top: 2px; color: #57534e; font-size: 10px; white-space: pre-line; }
        .total-row td { border-top: 2px solid #a8a29e; font-weight: 700; }
        .menu-entry { margin: 0 0 12px; page-break-inside: avoid; }
        .menu-entry h3 { margin: 0 0 3px; color: #292524; font-size: 12px; }
        .menu-entry p { margin: 0; color: #57534e; white-space: pre-line; }
        .closing { margin-top: 22px; }
        .signatures { width: 100%; margin-top: 28px; border-collapse: collapse; text-align: center; page-break-inside: avoid; }
        .signature { width: 50%; padding: 0 18px; vertical-align: top; }
        .signature-space { height: 65px; }
        .signature-name { padding-top: 5px; border-top: 1px solid #78716c; font-weight: 600; }
        @media print {
            body { background: #fff; padding: 0; }
            .offer-card { max-width: none; box-shadow: none; }
            .invoice-content { padding: 24px 12px; }
        }
    </style>
</head>
<body>
    @php
        $rp = fn ($amount) => 'Rp ' . number_format($amount, 0, ',', '.');
    @endphp

    <main class="offer-card">
        <header class="letterhead">
            <table class="letterhead-table">
                <tr>
                    <td class="logo-cell">
                        <img src="{{ $logoDataUri }}" alt="Logo Yan's Catering">
                    </td>
                    <td class="brand-copy">
                        <div class="brand-name">YAN'S-MANAGEMENT <span class="brand-group">Group</span></div>
                        <div class="brand-details">Jl. Kolonel Masturi No. 20 RT 03/RW 07, Kertawangi, Cisarua, Kab. Bandung Barat</div>
                        <div class="brand-meta">
                            <div><strong>Contact Us :</strong> 085722254878 / 085797992823</div>
                            <div>www.yanscateringgroup.com</div>
                        </div>
                    </td>
                </tr>
            </table>
        </header>

        <div class="invoice-content">
        <div class="document-heading">
            <h1>INVOICE</h1>
            <div class="document-number">Nomor Invoice<br><strong>{{ $order->order_number }}</strong></div>
        </div>

        <p class="recipient">Yth. {{ $order->customer->name }}</p>
        <p class="intro">Dengan hormat, berikut rincian invoice catering untuk acara Anda.</p>

        <section class="section">
            <h2>Tempat dan Jumlah Peserta</h2>
            <table class="details-table">
                <tr>
                    <th>Lokasi Acara</th>
                    <td>{{ $order->event_location }}</td>
                </tr>
                <tr>
                    <th>Jumlah Peserta</th>
                    <td>{{ $order->participant_count ? number_format($order->participant_count) . ' peserta' : '-' }}</td>
                </tr>
            </table>
        </section>

        <section class="section">
            <h2>Waktu dan Acara</h2>
            <table class="details-table">
                <tr>
                    <th>Tanggal Acara</th>
                    <td>
                        {{ $order->event_date->translatedFormat('l, d F Y') }}
                        @if ($order->event_end_date)
                            s.d. {{ $order->event_end_date->translatedFormat('l, d F Y') }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Jadwal / Keterangan</th>
                    <td>{{ $order->event_schedule ?: '-' }}</td>
                </tr>
                <tr>
                    <th>Tanggal Invoice</th>
                    <td>{{ $order->order_date->translatedFormat('d F Y') }}</td>
                </tr>
            </table>
        </section>

        @if ($order->items->contains(fn ($item) => $item->service_label))
            <section class="section">
                <h2>Sesi Penyajian</h2>
                @foreach ($order->items as $item)
                    @if ($item->service_label)
                        <div class="menu-entry">
                            <h3>{{ $item->service_label }}</h3>
                            <p>{{ $item->item_name }} ({{ number_format($item->quantity) }} x {{ $rp($item->unit_price) }})</p>
                        </div>
                    @endif
                @endforeach
            </section>
        @endif

        <section class="section">
            <h2>Harga Paket</h2>
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 28px;">No.</th>
                        <th>Menu / Paket</th>
                        <th class="amount">Harga Satuan</th>
                        <th class="quantity">Jumlah</th>
                        <th class="amount">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $item->item_name }}</strong>
                                <div class="item-description">{{ $item->package_id ? 'Paket Catering' : 'Menu Satuan' }}</div>
                                @if ($item->selected_menu_names)
                                    <div class="item-description">Menu pilihan: {{ implode(', ', $item->selected_menu_names) }}</div>
                                @endif
                            </td>
                            <td class="amount">{{ $rp($item->unit_price) }}</td>
                            <td class="quantity">{{ number_format($item->quantity) }}</td>
                            <td class="amount">{{ $rp($item->subtotal) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="4" class="amount">Total Invoice</td>
                        <td class="amount">{{ $rp($order->total_amount) }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="section">
            <h2>Ringkasan Pembayaran</h2>
            <table class="details-table">
                <tr>
                    <th>Total Tagihan</th>
                    <td>{{ $rp($order->total_amount) }}</td>
                </tr>
                <tr>
                    <th>Sudah Dibayar</th>
                    <td>{{ $rp($order->paid_amount) }}</td>
                </tr>
                <tr>
                    <th>Sisa Tagihan</th>
                    <td>{{ $rp($order->remaining_amount) }}</td>
                </tr>
                <tr>
                    <th>Status Pembayaran</th>
                    <td>{{ $order->payment_status }}</td>
                </tr>
            </table>
        </section>

        <section class="section">
            <h2>Menu Catering</h2>
            @foreach ($order->items as $item)
                <div class="menu-entry">
                    <h3>{{ $item->item_name }}</h3>
                    @if ($item->package_id && $item->selected_menu_names)
                        <p><strong>Menu pilihan:</strong> {{ implode(', ', $item->selected_menu_names) }}</p>
                    @elseif ($item->menu_id && $item->item_description)
                        <p>{{ $item->item_description }}</p>
                    @endif
                </div>
            @endforeach
        </section>

        @if ($order->notes)
            <section class="section">
                <h2>Catatan Khusus</h2>
                <p>{{ $order->notes }}</p>
            </section>
        @endif

        <p class="closing">
            Demikian rincian invoice ini kami sampaikan. Terima kasih telah mempercayakan kebutuhan catering
            Anda kepada Yans Catering.
        </p>

        <table class="signatures">
            <tr>
                <td class="signature">
                    <p>Pemesan / Klien,</p>
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $order->customer->name }}</div>
                </td>
                <td class="signature">
                    <p>Hormat Kami,<br>YAN'S Catering</p>
                    <div class="signature-space"></div>
                    <div class="signature-name">Bagian Administrasi</div>
                </td>
            </tr>
        </table>
        </div>
    </main>
</body>
</html>
