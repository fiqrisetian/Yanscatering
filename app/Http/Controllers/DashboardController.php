<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private const PERIODS = [
        'bulan_ini' => 'Bulan ini',
        'bulan_lalu' => 'Bulan lalu',
        '3_bulan' => '3 bulan terakhir',
        'tahun_ini' => 'Tahun ini',
    ];

    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function index(Request $request)
    {
        $period = $this->selectedPeriod($request);
        [$start, $end, $prevStart, $prevEnd] = $this->range($period);

        $between = fn ($q, Carbon $a, Carbon $b, string $col = 'event_date') => $q->whereBetween($col, [$a->toDateString(), $b->toDateString()]);

        // ---- Kartu ringkasan -------------------------------------------------
        $periodOrders = fn () => $between(Order::active(), $start, $end);

        $orderCount = $periodOrders()->count();
        $prevCount = $between(Order::active(), $prevStart, $prevEnd)->count();
        $orderValue = (int) $periodOrders()->sum('total_amount');
        $periodPayments = Payment::query()
            ->whereHas('order', fn ($query) => $between($query, $start, $end))
            ->with('order:id,event_date')
            ->get(['id', 'order_id', 'paid_at', 'amount']);
        $received = (int) $periodPayments->sum('amount');
        $monthlyIncome = $this->monthlyIncomeSummary($periodPayments, $start, $end);

        // Piutang: sisa tagihan semua pesanan aktif yang belum lunas (tidak terbatas periode)
        $open = Order::active()->withSum('payments', 'amount')->get()
            ->filter(fn (Order $o) => $o->remaining_amount > 0);
        $outstanding = (int) $open->sum('remaining_amount');

        // Analisis Kanal: Pesanan Offline vs Online
        $offlineCount = $periodOrders()->whereIn('source', ['datang_langsung', 'telepon', 'pelanggan_tetap'])->count();
        $onlineCount = $periodOrders()->whereIn('source', ['whatsapp', 'lainnya'])->count();
        $offlineValue = (int) $periodOrders()->whereIn('source', ['datang_langsung', 'telepon', 'pelanggan_tetap'])->sum('total_amount');
        $onlineValue = (int) $periodOrders()->whereIn('source', ['whatsapp', 'lainnya'])->sum('total_amount');
        $offlinePercent = $orderCount > 0 ? (int) round(($offlineCount / $orderCount) * 100) : 0;
        $onlinePercent = $orderCount > 0 ? 100 - $offlinePercent : 0;

        $stats = [
            'order_count' => $orderCount,
            'order_delta' => $prevCount > 0 ? (int) round(($orderCount - $prevCount) / $prevCount * 100) : null,
            'order_value' => $orderValue,
            'received' => $received,
            'collection_rate' => $orderValue > 0 ? min(100, (int) round($received / $orderValue * 100)) : 0,
            'outstanding' => $outstanding,
            'outstanding_count' => $open->count(),
            'offline_count' => $offlineCount,
            'offline_value' => $offlineValue,
            'offline_percent' => $offlinePercent,
            'online_count' => $onlineCount,
            'online_value' => $onlineValue,
            'online_percent' => $onlinePercent,
        ];

        // ---- Grafik 6 bulan terakhir ----------------------------------------
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i));
        $from = $months->first()->toDateString();
        $chartEnd = $months->last()->copy()->endOfMonth()->toDateString();

        $valueByMonth = Order::active()->whereBetween('event_date', [$from, $chartEnd])->get(['event_date', 'total_amount'])
            ->groupBy(fn ($o) => $o->event_date->format('Y-m'))->map->sum('total_amount');
        $paidByMonth = Payment::query()
            ->whereHas('order', fn ($query) => $query->whereBetween('event_date', [$from, $chartEnd]))
            ->with('order:id,event_date')
            ->get(['id', 'order_id', 'amount'])
            ->groupBy(fn ($payment) => $payment->order->event_date->format('Y-m'))
            ->map->sum('amount');

        $chart = [
            'labels' => $months->map(fn ($m) => self::MONTHS[$m->month - 1])->all(),
            'value' => $months->map(fn ($m) => round(($valueByMonth[$m->format('Y-m')] ?? 0) / 1_000_000, 1))->all(),
            'received' => $months->map(fn ($m) => round(($paidByMonth[$m->format('Y-m')] ?? 0) / 1_000_000, 1))->all(),
        ];

        // ---- Sumber pesanan --------------------------------------------------
        $bySource = $periodOrders()->select('source', DB::raw('COUNT(*) as c'))->groupBy('source')->pluck('c', 'source');
        $sources = [
            'labels' => array_values(Order::SOURCES),
            'data' => collect(array_keys(Order::SOURCES))->map(fn ($k) => (int) ($bySource[$k] ?? 0))->all(),
        ];

        // ---- Pesanan terdekat ------------------------------------------------
        $upcoming = Order::active()->where('status', '!=', 'selesai')
            ->whereDate('event_date', '>=', today())
            ->with('customer')->withSum('payments', 'amount')
            ->orderBy('event_date')->limit(6)->get();

        // ---- Menu / paket terlaris ------------------------------------------
        $topItems = OrderItem::select('item_name', DB::raw('SUM(quantity) as qty'))
            ->whereHas('order', fn ($q) => $between($q->active(), $start, $end))
            ->groupBy('item_name')->orderByDesc('qty')->limit(5)->get();

        // ---- Perlu tindak lanjut --------------------------------------------
        $todo = [
            ['text' => 'Acara hari ini', 'count' => Order::active()->whereDate('event_date', today())->where('status', '!=', 'selesai')->count(), 'color' => 'bg-orange-500'],
            ['text' => 'Pesanan baru belum dikonfirmasi', 'count' => Order::where('status', 'baru')->count(), 'color' => 'bg-sky-500'],
            ['text' => 'Acara H-3 belum dikonfirmasi', 'count' => Order::where('status', 'baru')->whereBetween('event_date', [today()->toDateString(), today()->addDays(3)->toDateString()])->count(), 'color' => 'bg-amber-500'],
            ['text' => 'Pesanan belum lunas', 'count' => $open->count(), 'color' => 'bg-red-500'],
        ];

        // ---- Pembayaran terbaru ---------------------------------------------
        $recentPayments = Payment::with('order.customer')->latest('paid_at')->latest('id')->limit(5)->get();

        return view('dashboard', [
            'periods' => self::PERIODS,
            'period' => $period,
            'stats' => $stats,
            'monthlyIncome' => $monthlyIncome,
            'chart' => $chart,
            'sources' => $sources,
            'upcoming' => $upcoming,
            'topItems' => $topItems,
            'todo' => $todo,
            'recentPayments' => $recentPayments,
        ]);
    }

    public function exportMonthlyCsv(Request $request): StreamedResponse
    {
        $period = $this->selectedPeriod($request);
        [$start, $end] = $this->range($period);

        $payments = Payment::query()
            ->whereHas('order', fn ($query) => $query->whereBetween('event_date', [$start->toDateString(), $end->toDateString()]))
            ->with('order:id,event_date')
            ->get(['id', 'order_id', 'paid_at', 'amount']);
        $monthlyIncome = $this->monthlyIncomeSummary($payments, $start, $end);
        $filename = "laporan-pendapatan-bulan-acara-{$start->toDateString()}-sd-{$end->toDateString()}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($monthlyIncome) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Bulan Acara', 'Jumlah Pembayaran', 'Total Uang Diterima (Rp)'], ';', '"', '\\');

            foreach ($monthlyIncome as $month) {
                fputcsv($handle, [
                    $month['month_key'],
                    $month['transaction_count'],
                    $month['total_amount'],
                ], ';', '"', '\\');
            }

            fputcsv($handle, [
                'TOTAL PERIODE ACARA',
                array_sum(array_column($monthlyIncome, 'transaction_count')),
                array_sum(array_column($monthlyIncome, 'total_amount')),
            ], ';', '"', '\\');

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function selectedPeriod(Request $request): string
    {
        $period = $request->string('periode')->toString();

        return array_key_exists($period, self::PERIODS) ? $period : 'bulan_ini';
    }

    /** @return array{Carbon, Carbon, Carbon, Carbon} [mulai, selesai, mulai pembanding, selesai pembanding] */
    private function range(string $period): array
    {
        $n = now();

        return match ($period) {
            'bulan_lalu' => [
                $n->copy()->subMonthNoOverflow()->startOfMonth(), $n->copy()->subMonthNoOverflow()->endOfMonth(),
                $n->copy()->subMonthsNoOverflow(2)->startOfMonth(), $n->copy()->subMonthsNoOverflow(2)->endOfMonth(),
            ],
            '3_bulan' => [
                $n->copy()->subMonthsNoOverflow(2)->startOfMonth(), $n->copy()->endOfMonth(),
                $n->copy()->subMonthsNoOverflow(5)->startOfMonth(), $n->copy()->subMonthsNoOverflow(3)->endOfMonth(),
            ],
            'tahun_ini' => [
                $n->copy()->startOfYear(), $n->copy()->endOfYear(),
                $n->copy()->subYear()->startOfYear(), $n->copy()->subYear()->endOfYear(),
            ],
            default => [
                $n->copy()->startOfMonth(), $n->copy()->endOfMonth(),
                $n->copy()->subMonthNoOverflow()->startOfMonth(), $n->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
        };
    }

    /**
     * @return list<array{month_key: string, month_label: string, transaction_count: int, total_amount: int}>
     */
    private function monthlyIncomeSummary(Collection $payments, Carbon $start, Carbon $end): array
    {
        /** @var array<string, array{month_key: string, month_label: string, transaction_count: int, total_amount: int}> $summary */
        $summary = [];
        $month = $start->copy()->startOfMonth();
        $lastMonth = $end->copy()->startOfMonth();

        while ($month->lessThanOrEqualTo($lastMonth)) {
            $monthKey = $month->format('Y-m');
            $summary[$monthKey] = [
                'month_key' => $monthKey,
                'month_label' => $month->translatedFormat('F Y'),
                'transaction_count' => 0,
                'total_amount' => 0,
            ];
            $month->addMonth();
        }

        foreach ($payments as $payment) {
            $monthKey = $payment->order->event_date->format('Y-m');
            if (isset($summary[$monthKey])) {
                $summary[$monthKey]['transaction_count']++;
                $summary[$monthKey]['total_amount'] += $payment->amount;
            }
        }

        return array_values($summary);
    }
}
