<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderPayment;
use App\Models\PaymentTransaction;
use App\Services\FinancialTransactionService;
use App\Services\TransactionFeedService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private FinancialTransactionService $financialTransactions) {}

    public function index(Request $request, TransactionFeedService $feed): View
    {
        $status = $request->query('status', 'all');
        $kind = $request->query('type', 'all');
        $search = trim((string) $request->query('q', ''));

        $filters = [
            'status' => $status !== 'all' ? $status : null,
            'kind' => $kind !== 'all' ? $kind : null,
            'search' => $search !== '' ? $search : null,
        ];

        return view('admin.transactions.index', [
            'transactions' => $feed->paginate($filters, 20),
            'status' => $status,
            'kind' => $kind,
            'search' => $search,
            'stats' => $feed->stats(['search' => $filters['search']]),
            'kindCounts' => $feed->kindCounts(['search' => $filters['search'], 'status' => $filters['status']]),
        ]);
    }

    public function show(PaymentTransaction $transaction): View
    {
        $transaction->load(['order.items', 'user', 'reviewer']);

        return view('admin.transactions.show', compact('transaction'));
    }

    public function approve(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        if (! $transaction->isPending()) {
            return back()->with('error', 'This transaction has already been reviewed.');
        }

        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $approved = DB::transaction(function () use ($transaction, $validated) {
            // Lock the row so a double click cannot approve (and credit) the same payment twice.
            $transaction = PaymentTransaction::query()->lockForUpdate()->find($transaction->id);

            if (! $transaction || ! $transaction->isPending() || ! $transaction->order) {
                return false;
            }

            $order = $transaction->order;
            $saleAmount = (float) ($transaction->sale_amount ?? $order->total);
            $totalPaid = (float) $transaction->amount;
            $settlementAmount = min($saleAmount, (float) $order->amountDue());

            $transaction->update([
                'status' => PaymentTransaction::STATUS_APPROVED,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'admin_notes' => $validated['admin_notes'] ?? null,
            ]);

            $orderPayment = OrderPayment::create([
                'order_id' => $order->id,
                'recorded_by' => auth()->id(),
                'payment_bank_id' => $transaction->payment_bank_id,
                'payment_transaction_id' => $transaction->id,
                'amount' => $totalPaid,
                'sale_amount' => $saleAmount,
                'bank_charge_percent' => (float) ($transaction->bank_charge_percent ?? 0),
                'bank_charge_amount' => (float) ($transaction->bank_charge_amount ?? 0),
                'payment_method' => 'bank_transfer',
                'bank_name' => $transaction->bank_name,
                'screenshot' => $transaction->screenshot,
                'notes' => 'Approved from payment transaction #'.$transaction->id,
            ]);

            $order->amount_paid = round((float) $order->amount_paid + $settlementAmount, 2);
            $order->recalculatePaymentStatus();

            if ($order->status === 'pending') {
                $order->status = 'processing';
            }

            $order->save();

            $this->financialTransactions->confirmPaymentTransaction($transaction->fresh());

            return true;
        });

        if (! $approved) {
            return back()->with('error', 'This transaction has already been reviewed or its order no longer exists.');
        }

        return redirect()
            ->route('admin.transactions.index')
            ->with('success', 'Payment approved. Order marked as '.$transaction->order->fresh()->paymentStatusLabel().'.');
    }

    public function reject(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        if (! $transaction->isPending()) {
            return back()->with('error', 'This transaction has already been reviewed.');
        }

        $validated = $request->validate([
            'admin_notes' => 'required|string|max:500',
        ]);

        $transaction->update([
            'status' => PaymentTransaction::STATUS_REJECTED,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'admin_notes' => $validated['admin_notes'],
        ]);

        // A rejected submission is not money received — drop its pending ledger entry.
        $this->financialTransactions->deleteForSource($transaction);

        return redirect()
            ->route('admin.transactions.index')
            ->with('success', 'Payment rejected.');
    }
}
