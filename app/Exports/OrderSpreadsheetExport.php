<?php

namespace App\Exports;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderSpreadsheetExport
{
    public function download(
        Collection $orders,
        string $periodDescription,
        string $filename,
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Yans Catering')
            ->setTitle('Laporan Pesanan Catering');

        $addSheet = static function (
            Worksheet $sheet,
            string $title,
            array $headers,
            iterable $rows,
            array $widths,
            array $moneyColumns = [],
            array $wrapColumns = [],
        ) use ($periodDescription): void {
            $sheet->setTitle($title);
            $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->mergeCells("A1:{$lastColumn}1");
            $sheet->mergeCells("A2:{$lastColumn}2");
            $sheet->setCellValue('A1', 'Laporan Pesanan Catering');
            $sheet->setCellValue('A2', $periodDescription);
            $sheet->fromArray($headers, null, 'A4');

            $rowNumber = 5;
            foreach ($rows as $row) {
                foreach (array_values($row) as $columnIndex => $value) {
                    $coordinate = Coordinate::stringFromColumnIndex($columnIndex + 1).$rowNumber;

                    if (is_string($value) || $value === null) {
                        $sheet->setCellValueExplicit($coordinate, $value ?? '', DataType::TYPE_STRING);
                    } else {
                        $sheet->setCellValue($coordinate, $value);
                    }
                }

                $rowNumber++;
            }

            $lastRow = max(4, $rowNumber - 1);
            $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '292524']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("A2:{$lastColumn}2")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '78716C']],
            ]);
            $sheet->getStyle("A4:{$lastColumn}4")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'C2410C'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ]);
            $sheet->getRowDimension(1)->setRowHeight(26);
            $sheet->getRowDimension(4)->setRowHeight(32);
            $sheet->freezePane('A5');
            $sheet->setAutoFilter("A4:{$lastColumn}{$lastRow}");
            $sheet->getSheetView()->setZoomScale(85);

            foreach ($widths as $columnIndex => $width) {
                $column = Coordinate::stringFromColumnIndex($columnIndex + 1);
                $sheet->getColumnDimension($column)->setWidth($width);
            }

            foreach ($moneyColumns as $column) {
                $sheet->getStyle("{$column}5:{$column}{$lastRow}")
                    ->getNumberFormat()
                    ->setFormatCode('#,##0');
            }

            foreach ($wrapColumns as $column) {
                $sheet->getStyle("{$column}5:{$column}{$lastRow}")
                    ->getAlignment()
                    ->setWrapText(true)
                    ->setVertical(Alignment::VERTICAL_TOP);
            }
        };

        $ordersSheet = $spreadsheet->getActiveSheet();
        $addSheet(
            $ordersSheet,
            'Pesanan',
            [
                'No Pesanan',
                'Pelanggan',
                'No. Telepon',
                'Alamat Pelanggan',
                'Tipe Pelanggan',
                'Kanal (Offline/Online)',
                'Sumber Pesanan',
                'Tanggal Pesan',
                'Tanggal Acara Mulai',
                'Tanggal Acara Selesai',
                'Lokasi Acara / Pengiriman',
                'Jadwal Acara',
                'Jumlah Peserta',
                'Subtotal Item',
                'Potongan Fee',
                'Ongkir Tambahan',
                'Total Tagihan',
                'Pembayaran Diterima',
                'Sisa Piutang',
                'Status Pembayaran',
                'Status Pesanan',
                'Catatan Pesanan',
                'Catatan Pembayaran',
            ],
            $orders->map(fn (Order $order): array => [
                $order->order_number,
                $order->customer->name,
                $order->customer->phone,
                $order->customer->address,
                ucfirst($order->customer->type),
                $order->channel,
                $order->source_label,
                $order->order_date->format('Y-m-d'),
                $order->event_date->format('Y-m-d'),
                $order->event_end_date?->format('Y-m-d'),
                $order->event_location,
                $order->event_schedule,
                $order->participant_count,
                $order->items->sum('subtotal'),
                $order->fee_amount,
                $order->ongkir_amount,
                $order->total_amount,
                $order->paid_amount,
                $order->remaining_amount,
                $order->payment_status,
                Order::STATUSES[$order->status] ?? $order->status,
                $order->notes,
                $order->payment_notes,
            ]),
            [16, 24, 18, 30, 16, 20, 26, 16, 18, 18, 34, 32, 16, 18, 16, 16, 18, 18, 18, 20, 18, 36, 36],
            ['N', 'O', 'P', 'Q', 'R', 'S'],
            ['D', 'K', 'L', 'V', 'W'],
        );

        $itemRows = $orders->flatMap(fn (Order $order) => $order->items->map(function (OrderItem $item) use ($order): array {
            $selectedMenus = $item->selected_menu_groups
                ? collect($item->selected_menu_groups)
                    ->map(fn (array $group): string => "{$group['name']} ({$group['percentage']}%): ".implode(', ', $group['menus']))
                    ->implode("\n")
                : implode(', ', $item->selected_menu_names ?? []);

            return [
                $order->order_number,
                $order->customer->name,
                $item->package_id ? 'Paket' : ($item->menu_id ? 'Menu' : 'Custom'),
                $item->item_name,
                $item->item_description,
                $item->quantity,
                $item->unit_price,
                $item->subtotal,
                $item->service_label,
                $item->service_date?->format('Y-m-d'),
                $item->service_time,
                $selectedMenus,
            ];
        }));
        $itemsSheet = $spreadsheet->createSheet();
        $addSheet(
            $itemsSheet,
            'Rincian Item',
            ['No Pesanan', 'Pelanggan', 'Jenis', 'Nama Item', 'Keterangan Item', 'Jumlah', 'Harga Satuan', 'Subtotal', 'Label Layanan', 'Tanggal Layanan', 'Waktu', 'Menu dalam Paket'],
            $itemRows,
            [16, 24, 14, 28, 36, 12, 18, 18, 22, 18, 14, 48],
            ['G', 'H'],
            ['E', 'L'],
        );

        $paymentRows = $orders->flatMap(fn (Order $order) => $order->payments->map(fn (Payment $payment): array => [
            $order->order_number,
            $order->customer->name,
            $order->event_date->format('Y-m-d'),
            $order->event_end_date?->format('Y-m-d'),
            $payment->paid_at->format('Y-m-d'),
            $payment->type_label,
            $payment->method_label,
            $payment->amount,
            $payment->notes,
        ]));
        $paymentsSheet = $spreadsheet->createSheet();
        $addSheet(
            $paymentsSheet,
            'Pembayaran',
            ['No Pesanan', 'Pelanggan', 'Tanggal Acara Mulai', 'Tanggal Acara Selesai', 'Tanggal Bayar', 'Jenis Pembayaran', 'Metode', 'Nominal', 'Catatan'],
            $paymentRows,
            [16, 24, 20, 20, 18, 24, 20, 18, 40],
            ['H'],
            ['I'],
        );

        return response()->streamDownload(function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
