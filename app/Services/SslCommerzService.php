<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SslCommerzService
{
    public function __construct(
        private SiteSettingsService $settings,
        private FinancialTransactionService $financialTransactions,
    ) {}

    public function isConfigured(): bool
    {
        return $this->settings->sslCommerzConfigured();
    }

    public function initiatePayment(Order $order): string
    {
        $amountDue = $order->amountDue();

        if ($amountDue <= 0) {
            throw new RuntimeException('This order has no balance due.');
        }

        $response = Http::asForm()
            ->post($this->settings->sslCommerzApiUrl(), $this->payload($order, $amountDue))
            ->throw()
            ->json();

        if (($response['status'] ?? '') !== 'SUCCESS' || empty($response['GatewayPageURL'])) {
            throw new RuntimeException($response['failedreason'] ?? 'Could not start SSLCommerz payment session.');
        }

        return (string) $response['GatewayPageURL'];
    }

    public function validateTransaction(string $validationId): array
    {
        $response = Http::get($this->settings->sslCommerzValidationUrl(), [
            'val_id' => $validationId,
            'store_id' => $this->settings->sslCommerzStoreId(),
            'store_passwd' => $this->settings->sslCommerzStorePassword(),
            'v' => 1,
            'format' => 'json',
        ])->throw()->json();

        if (($response['status'] ?? '') !== 'VALID' && ($response['status'] ?? '') !== 'VALIDATED') {
            throw new RuntimeException($response['error'] ?? 'SSLCommerz payment validation failed.');
        }

        return $response;
    }

    public function markOrderPaid(Order $order, array $gatewayData): void
    {
        DB::transaction(function () use ($order, $gatewayData) {
            // Lock the order: the browser "success" redirect and the IPN callback can arrive at the same time.
            $locked = Order::query()->lockForUpdate()->find($order->id);

            if (! $locked) {
                return;
            }

            $reference = (string) ($gatewayData['bank_tran_id'] ?? $gatewayData['val_id'] ?? $gatewayData['tran_id'] ?? '');

            $alreadyRecorded = $reference !== '' && OrderPayment::query()
                ->where('order_id', $locked->id)
                ->where('payment_method', 'sslcommerz')
                ->where('notes', 'like', '%'.$reference.'%')
                ->exists();

            if ($alreadyRecorded || $locked->payment_status === 'paid') {
                $order->setRawAttributes($locked->getAttributes(), true);

                return;
            }

            $paidAmount = round((float) ($gatewayData['amount'] ?? $locked->amountDue()), 2);
            $newAmountPaid = min(round((float) $locked->amount_paid + $paidAmount, 2), (float) $locked->total);
            $cardType = $gatewayData['card_type'] ?? 'Online payment';

            $locked->fill([
                'payment_method' => in_array($locked->payment_method, [null, '', 'cod'], true) ? 'sslcommerz' : $locked->payment_method,
                'reference_code' => $gatewayData['bank_tran_id'] ?? $gatewayData['tran_id'] ?? $locked->reference_code,
                'amount_paid' => $newAmountPaid,
                'notes' => trim(($locked->notes ? $locked->notes.' ' : '').'SSLCommerz: '.$cardType),
            ]);
            $locked->recalculatePaymentStatus();

            $locked->save();

            // Save the gateway payment as a real payment row so it shows in Transactions, ledgers and reports.
            $payment = OrderPayment::create([
                'order_id' => $locked->id,
                'recorded_by' => null,
                'amount' => $paidAmount,
                'sale_amount' => $paidAmount,
                'payment_method' => 'sslcommerz',
                'bank_name' => 'SSLCommerz'.($cardType ? ' — '.$cardType : ''),
                'notes' => 'SSLCommerz ref: '.($reference ?: 'n/a').' | tran_id: '.($gatewayData['tran_id'] ?? $locked->number),
            ]);

            $this->financialTransactions->recordFromOrderPayment($payment->setRelation('order', $locked));

            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /** @return array<string, mixed> */
    private function payload(Order $order, float $amountDue): array
    {
        $items = $order->items()->get();
        $productNames = $items->pluck('product_name')->filter()->take(3)->implode(', ');

        return [
            'store_id' => $this->settings->sslCommerzStoreId(),
            'store_passwd' => $this->settings->sslCommerzStorePassword(),
            'total_amount' => number_format($amountDue, 2, '.', ''),
            'currency' => config('currency.code', 'BDT'),
            'tran_id' => $order->number,
            'success_url' => route('sslcommerz.success'),
            'fail_url' => route('sslcommerz.fail'),
            'cancel_url' => route('sslcommerz.cancel'),
            'ipn_url' => route('sslcommerz.ipn'),
            'cus_name' => $order->customer_name,
            'cus_email' => $order->customer_email,
            'cus_phone' => $order->customer_phone ?: '01700000000',
            'cus_add1' => $order->address ?: 'N/A',
            'cus_city' => $order->city ?: 'N/A',
            'cus_postcode' => $order->zip ?: '0000',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => $productNames ?: 'Store order',
            'product_category' => 'Ecommerce',
            'product_profile' => 'general',
            'value_a' => (string) $order->id,
        ];
    }
}
