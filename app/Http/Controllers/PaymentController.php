<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['order.customer'])->latest('paid_at')->latest('id');

        if ($search = $request->string('q')->trim()->toString()) {
            $query->whereHas('order', function ($oq) use ($search) {
                $oq->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($method = $request->string('method')->toString()) {
            if (array_key_exists($method, Payment::METHODS)) {
                $query->where('method', $method);
            }
        }

        if ($type = $request->string('type')->toString()) {
            if (array_key_exists($type, Payment::TYPES)) {
                $query->where('type', $type);
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('paid_at', '>=', $from);
        }
        if ($to = $request->string('to')->toString()) {
            $query->whereDate('paid_at', '<=', $to);
        }

        $payments = $query->paginate(20)->withQueryString();

        // Rekap Metode Pembayaran (Sangat penting untuk catering yang banyak offline/kasir tunai)
        $methodStats = [
            'tunai' => (int) Payment::where('method', 'tunai')->sum('amount'),
            'qris' => (int) Payment::where('method', 'qris')->sum('amount'),
            'transfer' => (int) Payment::where('method', 'transfer')->sum('amount'),
            'debit' => (int) Payment::where('method', 'debit')->sum('amount'),
            'total' => (int) Payment::sum('amount'),
        ];

        return view('payments.index', [
            'payments' => $payments,
            'methodStats' => $methodStats,
            'methods' => Payment::METHODS,
            'types' => Payment::TYPES,
            'selectedMethod' => $method,
            'selectedType' => $type,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'amount' => 'required|numeric|min:1',
            'type' => 'required|in:'.implode(',', array_keys(Payment::TYPES)),
            'method' => 'required|in:'.implode(',', array_keys(Payment::METHODS)),
            'paid_at' => 'required|date',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|extensions:jpg,jpeg,png,pdf|max:5120',
        ]);

        $paymentProofPath = null;
        if ($request->hasFile('payment_proof')) {
            $paymentProofPath = $request->file('payment_proof')->store('payment-proofs', 'local');
            if ($paymentProofPath === false) {
                throw new \RuntimeException('Unable to store payment proof.');
            }
        }

        $transactionCommitted = false;
        try {
            DB::transaction(function () use ($validated, $paymentProofPath) {
                $order = Order::withSum('payments', 'amount')->findOrFail($validated['order_id']);

                $payment = Payment::create([
                    'order_id' => $order->id,
                    'type' => $validated['type'],
                    'amount' => (int) $validated['amount'],
                    'method' => $validated['method'],
                    'paid_at' => $validated['paid_at'],
                    'proof_path' => $paymentProofPath,
                ]);

                $newPaid = $order->paid_amount + $payment->amount;
                if ($newPaid >= $order->total_amount && in_array($order->status, ['baru', 'dikonfirmasi'], true)) {
                    $order->update(['status' => 'diproses']);
                }
            });
            $transactionCommitted = true;
        } finally {
            if (! $transactionCommitted && $paymentProofPath !== null) {
                Storage::disk('local')->delete($paymentProofPath);
            }
        }

        return back()->with('success', 'Pembayaran sebesar Rp '.number_format((int) $validated['amount'], 0, ',', '.').' berhasil dicatat.');
    }

    public function proof(Payment $payment): StreamedResponse
    {
        abort_unless(
            $payment->proof_path !== null && Storage::disk('local')->exists($payment->proof_path),
            404,
            'Bukti pembayaran tidak ditemukan.'
        );

        $extension = pathinfo($payment->proof_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $payment->proof_path,
            'bukti-pembayaran-'.$payment->id.($extension !== '' ? '.'.$extension : '')
        );
    }

    public function receipt(Payment $payment): Response
    {
        $payment->load(['order.customer']);
        $payment->order->loadSum('payments', 'amount');

        return Pdf::loadView('payments.receipt', [
            'payment' => $payment,
        ])
            ->setPaper('a5', 'landscape')
            ->download('kuitansi-KW-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT).'.pdf');
    }

    public function destroy(Payment $payment)
    {
        $proofPath = $payment->proof_path;
        $payment->delete();

        if ($proofPath !== null) {
            Storage::disk('local')->delete($proofPath);
        }

        return back()->with('success', 'Data pembayaran berhasil dihapus.');
    }
}
