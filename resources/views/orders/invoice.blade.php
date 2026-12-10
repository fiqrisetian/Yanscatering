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
        .letterhead { background: #fff; border-bottom: 3px solid #ff7300; }
        .letterhead-table { width: 100%; border-collapse: collapse; background: #ffffff; }
        .letterhead-table td { padding: 14px 18px; vertical-align: middle; }
        .logo-cell { width: 132px; text-align: center; }
        .letterhead img { width: 108px; height: 108px; padding: 1px; background: #fff; object-fit: contain; }
        .brand-copy { text-align: center; padding-right: 132px !important; }
        .brand-name { color: #ff6200; font-size: 25px; font-weight: 800; letter-spacing: 0.5px; line-height: 1.2; white-space: nowrap; }
        .brand-group { margin-left: 7px; color: #0fa055; }
        .brand-details { margin-top: 7px; color: #292524; font-size: 11px; line-height: 1.45; }
        .brand-meta { margin-top: 5px; color: #292524; font-size: 10.5px; font-weight: 600; }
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
        .menu-options { margin: 3px 0 0; padding-left: 20px; color: #57534e; }
        .menu-options li { margin-bottom: 2px; }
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
        $itemsSubtotal = $order->items->sum('subtotal');
        $itemsByServiceDate = $order->items->groupBy(
            fn ($item) => ($item->service_date ?? $order->event_date)->toDateString()
        )->sortKeys();
    @endphp

    <main class="offer-card">
        <header class="letterhead">
            <table class="letterhead-table">
                <tr>
                    <td class="logo-cell">
                        <img src="{{ $logoDataUri }}" alt="Logo Yan's Catering">
                    </td>
                    <td class="brand-copy">
                        <div class="brand-name">CV.YAN's CATERING <span class="brand-group">Group</span></div>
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
                            </td>
                            <td class="amount">{{ $rp($item->unit_price) }}</td>
                            <td class="quantity">{{ number_format($item->quantity) }}</td>
                            <td class="amount">{{ $rp($item->subtotal) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="4" class="amount">Subtotal Item</td>
                        <td class="amount">{{ $rp($itemsSubtotal) }}</td>
                    </tr>
                    @if ($order->fee_amount > 0)
                        <tr>
                            <td colspan="4" class="amount">Potongan Fee</td>
                            <td class="amount">- {{ $rp($order->fee_amount) }}</td>
                        </tr>
                    @endif
                    @if ($order->ongkir_amount > 0)
                        <tr>
                            <td colspan="4" class="amount">Tambahan Ongkir</td>
                            <td class="amount">+ {{ $rp($order->ongkir_amount) }}</td>
                        </tr>
                    @endif
                    <tr class="total-row">
                        <td colspan="4" class="amount">Total Invoice</td>
                        <td class="amount">{{ $rp($order->total_amount) }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="section">
            <h2>Rincian Menu per Tanggal</h2>
            @foreach ($itemsByServiceDate as $serviceDate => $items)
                <div class="menu-entry">
                    <h3>{{ \Illuminate\Support\Carbon::parse($serviceDate)->translatedFormat('l, d F Y') }}</h3>
                    @foreach ($items as $item)
                        <div class="menu-entry">
                            <h3>
                                {{ $item->item_name }}
                                @if ($item->service_label)
                                    — {{ $item->service_label }}
                                @endif
                            </h3>
                            @if ($item->service_time)
                                <p>Waktu: {{ substr($item->service_time, 0, 5) }} WIB</p>
                            @endif
                            @if ($item->package_id && $item->selected_menu_groups)
                                @foreach ($item->selected_menu_groups as $group)
                                    <p><strong>{{ $group['name'] }} ({{ $group['percentage'] }}%)</strong></p>
                                    <ol class="menu-options">
                                        @foreach ($group['menus'] as $menuName)
                                            <li>{{ $menuName }}</li>
                                        @endforeach
                                    </ol>
                                @endforeach
                            @elseif ($item->package_id && $item->selected_menu_names)
                                <p><strong>Menu pilihan:</strong></p>
                                <ol class="menu-options">
                                    @foreach ($item->selected_menu_names as $menuName)
                                        <li>{{ $menuName }}</li>
                                    @endforeach
                                </ol>
                            @elseif ($item->menu_id && $item->item_description)
                                <p>{{ $item->item_description }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </section>

        @if ($order->notes)
            <section class="section">
                <h2>Catatan Khusus</h2>
                <p>{{ $order->notes }}</p>
            </section>
        @endif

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
                @if ($order->payment_notes)
                    <tr>
                        <th>Catatan Pembayaran</th>
                        <td>{{ $order->payment_notes }}</td>
                    </tr>
                @endif
            </table>
        </section>

        <div class="closing">
            @if ($order->payment_status === 'Lunas')
                <p>Terima kasih atas kepercayaan Anda kepada Yans Catering. Seluruh pembayaran telah kami terima. Kami akan menyiapkan pesanan sesuai rincian acara dan jadwal yang tercantum pada invoice ini.</p>
            @elseif ($order->payment_status === 'Bayar di Tempat')
                <p>Pembayaran dilakukan di tempat sesuai catatan pembayaran di atas. Terima kasih.</p>
            @else
                <p>Mohon konfirmasi pembayaran dengan melakukan transfer DP atau pelunasan ke rekening 
                    BCA 1371370272 a.n. Yanyan Sopian. Setelah transfer, mohon kirimkan bukti pembayaran. Terima kasih.</p>
            @endif
        </div>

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
                    <div class="signature-name">Yanyan Sopian</div>
                </td>
            </tr>
        </table>
        </div>
    </main>
</body>
</html>
