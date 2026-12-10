<?php

namespace App\Http\Controllers;

use App\Exports\OrderSpreadsheetExport;
use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->string('from', now()->startOfMonth()->toDateString())->toString();
        $to = $request->string('to', now()->endOfMonth()->toDateString())->toString();

        $fromDate = Carbon::parse($from)->startOfDay();
        $toDate = Carbon::parse($to)->endOfDay();

        // Orders within range
        $ordersInRange = Order::active()
            ->whereDate('order_date', '>=', $fromDate->toDateString())
            ->whereDate('order_date', '<=', $toDate->toDateString())
            ->with(['customer'])
            ->withSum('payments', 'amount')
            ->get();

        $totalOrderCount = $ordersInRange->count();
        $totalOrderValue = (int) $ordersInRange->sum('total_amount');

        // Payments received within range
        $paymentsInRange = Payment::whereDate('paid_at', '>=', $fromDate->toDateString())
            ->whereDate('paid_at', '<=', $toDate->toDateString())
            ->get();
        $totalReceived = (int) $paymentsInRange->sum('amount');

        // Offline vs Online Analysis
        $offlineOrders = $ordersInRange->filter(fn (Order $o) => $o->isOffline());
        $onlineOrders = $ordersInRange->filter(fn (Order $o) => ! $o->isOffline());

        $offlineCount = $offlineOrders->count();
        $offlineValue = (int) $offlineOrders->sum('total_amount');
        $offlineAvg = $offlineCount > 0 ? (int) round($offlineValue / $offlineCount) : 0;
        $offlinePercent = $totalOrderCount > 0 ? round(($offlineCount / $totalOrderCount) * 100, 1) : 0;

        $onlineCount = $onlineOrders->count();
        $onlineValue = (int) $onlineOrders->sum('total_amount');
        $onlineAvg = $onlineCount > 0 ? (int) round($onlineValue / $onlineCount) : 0;
        $onlinePercent = $totalOrderCount > 0 ? round(($onlineCount / $totalOrderCount) * 100, 1) : 0;

        // Payment method breakdown in period
        $methodBreakdown = $paymentsInRange->groupBy('method')->map(function ($group) {
            return [
                'count' => $group->count(),
                'total' => (int) $group->sum('amount'),
            ];
        });

        // Source breakdown
        $sourceBreakdown = $ordersInRange->groupBy('source')->map(function ($group, $src) {
            return [
                'label' => Order::SOURCES[$src] ?? ucfirst($src),
                'count' => $group->count(),
                'total' => (int) $group->sum('total_amount'),
            ];
        });

        // Outstanding receivables (Piutang)
        $receivables = Order::active()
            ->with(['customer'])
            ->withSum('payments', 'amount')
            ->get()
            ->filter(fn (Order $o) => $o->remaining_amount > 0)
            ->sortBy('event_date');

        $totalReceivables = (int) $receivables->sum('remaining_amount');

        return view('reports.index', [
            'from' => $fromDate->toDateString(),
            'to' => $toDate->toDateString(),
            'totalOrderCount' => $totalOrderCount,
            'totalOrderValue' => $totalOrderValue,
            'totalReceived' => $totalReceived,
            'totalReceivables' => $totalReceivables,
            'offlineCount' => $offlineCount,
            'offlineValue' => $offlineValue,
            'offlineAvg' => $offlineAvg,
            'offlinePercent' => $offlinePercent,
            'onlineCount' => $onlineCount,
            'onlineValue' => $onlineValue,
            'onlineAvg' => $onlineAvg,
            'onlinePercent' => $onlinePercent,
            'methodBreakdown' => $methodBreakdown,
            'sourceBreakdown' => $sourceBreakdown,
            'receivables' => $receivables,
        ]);
    }

    public function exportXlsx(Request $request, OrderSpreadsheetExport $spreadsheetExport): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->endOfMonth()->toDateString();

        $orders = Order::active()
            ->whereDate('order_date', '>=', $from)
            ->whereDate('order_date', '<=', $to)
            ->with(['customer', 'items', 'payments'])
            ->withSum('payments', 'amount')
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        return $spreadsheetExport->download(
            $orders,
            "Periode tanggal pesanan: {$from} s/d {$to}",
            "laporan-pesanan-catering-{$from}-sd-{$to}.xlsx",
        );
    }
}
