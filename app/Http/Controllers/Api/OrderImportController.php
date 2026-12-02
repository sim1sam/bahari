<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderTransferSetting;
use App\Services\FinancialTransactionService;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class OrderImportController extends Controller
{
    public function __construct(private MediaStorageService $media) {}

    public function __invoke(Request $request): JsonResponse
    {
        $setting = OrderTransferSetting::current();

        if (! $setting->isConfigured()) {
            return response()->json(['message' => 'Order import API is not configured.'], 403);
        }

        if (! hash_equals((string) $setting->api_key, (string) $request->header('X-API-Key'))) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        if (! hash_equals((string) $setting->access_token, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Invalid access token.'], 401);
        }

        $validated = $request->validate([
            'order' => 'required|array',
            'order.number' => 'required|string|max:100',
            'order.status' => ['nullable', Rule::in(['pending', 'processing', 'shipped', 'completed', 'cancelled'])],
            'order.type' => 'nullable|string|max:50',
            'order.customer_name' => 'nullable|string|max:200',
            'order.customer_email' => 'nullable|email|max:150',
            'order.customer_phone' => 'nullable|string|max:50',
            'order.address' => 'nullable|string|max:255',
            'order.city' => 'nullable|string|max:100',
            'order.zip' => 'nullable|string|max:50',
            'order.shipping_address' => 'nullable|string|max:255',
            'order.shipping_city' => 'nullable|string|max:100',
            'order.shipping_zip' => 'nullable|string|max:50',
            'order.shipping_phone' => 'nullable|string|max:50',
            'order.shipping_name' => 'nullable|string|max:200',
            'order.delivery_address' => 'nullable|string|max:255',
            'order.delivery_city' => 'nullable|string|max:100',
            'order.delivery_zip' => 'nullable|string|max:50',
            'order.delivery_phone' => 'nullable|string|max:50',
            'order.delivery_name' => 'nullable|string|max:200',
            'order.postal_code' => 'nullable|string|max:50',
            'order.shipping_zone' => 'nullable|string|max:50',
            'order.shipping_zone_label' => 'nullable|string|max:100',
            'order.payment_method' => 'nullable|string|max:50',
            'order.payment_status' => ['nullable', Rule::in(['pending', 'paid', 'partial', 'due', 'unpaid'])],
            'order.reference_code' => 'nullable|string|max:100',
            'order.bank_name' => 'nullable|string|max:100',
            'order.notes' => 'nullable|string|max:2000',
            'order.coupon_code' => 'nullable|string|max:30',
            'order.subtotal' => 'nullable|numeric|min:0',
            'order.discount' => 'nullable|numeric|min:0',
            'order.shipping' => 'nullable|numeric|min:0',
            'order.shipping_fee' => 'nullable|numeric|min:0',
            'order.shipping_cost' => 'nullable|numeric|min:0',
            'order.shipping_amount' => 'nullable|numeric|min:0',
            'order.total' => 'nullable|numeric|min:0',
            'order.amount_paid' => 'nullable|numeric|min:0',
            'order.created_at' => 'nullable|string',
            'shipping' => 'nullable|array',
            'shipping.name' => 'nullable|string|max:200',
            'shipping.phone' => 'nullable|string|max:50',
            'shipping.email' => 'nullable|email|max:150',
            'shipping.address' => 'nullable|string|max:255',
            'shipping.city' => 'nullable|string|max:100',
            'shipping.zip' => 'nullable|string|max:50',
            'shipping.postal_code' => 'nullable|string|max:50',
            'shipping.zone' => 'nullable|string|max:50',
            'shipping.zone_label' => 'nullable|string|max:100',
            'shipping.fee' => 'nullable|numeric|min:0',
            'shipping.cost' => 'nullable|numeric|min:0',
            'shipping.amount' => 'nullable|numeric|min:0',
            'items' => 'nullable|array',
            'items.*.product_slug' => 'nullable|string|max:255',
            'items.*.product_name' => 'nullable|string|max:255',
            'items.*.brand' => 'nullable|string|max:150',
            'items.*.brand_name' => 'nullable|string|max:150',
            'items.*.product_brand' => 'nullable|string|max:150',
            'items.*.product_link' => 'nullable|string|max:500',
            'items.*.image' => 'nullable|string|max:500',
            'items.*.image_url' => 'nullable|string|max:1000',
            'items.*.product_image' => 'nullable|string|max:1000',
            'items.*.size' => 'nullable|string|max:50',
            'items.*.color' => 'nullable|string|max:50',
            'items.*.quantity' => 'nullable|integer|min:1',
            'items.*.price' => 'nullable|numeric|min:0',
            'payments' => 'nullable|array',
            'payments.*.amount' => 'nullable|numeric|min:0',
            'payments.*.payment_method' => 'nullable|string|max:50',
            'payments.*.bank_name' => 'nullable|string|max:100',
            'payments.*.notes' => 'nullable|string|max:500',
            'payments.*.created_at' => 'nullable|string',
        ]);

        try {
            $order = DB::transaction(function () use ($validated) {
                $data = $validated['order'];
                $shipping = $validated['shipping'] ?? [];

                $address = $data['address']
                    ?? $data['shipping_address']
                    ?? $data['delivery_address']
                    ?? ($shipping['address'] ?? null);

                $city = $data['city']
                    ?? $data['shipping_city']
                    ?? $data['delivery_city']
                    ?? ($shipping['city'] ?? null);

                $zip = $data['zip']
                    ?? $data['shipping_zip']
                    ?? $data['delivery_zip']
                    ?? $data['postal_code']
                    ?? ($shipping['zip'] ?? null)
                    ?? ($shipping['postal_code'] ?? null);

                $phone = $data['customer_phone']
                    ?? $data['shipping_phone']
                    ?? $data['delivery_phone']
                    ?? ($shipping['phone'] ?? null);

                $name = $data['customer_name']
                    ?? $data['shipping_name']
                    ?? $data['delivery_name']
                    ?? ($shipping['name'] ?? null)
                    ?? 'Unknown';

                $email = $data['customer_email']
                    ?? ($shipping['email'] ?? null)
                    ?? '';

                $shippingFee = $data['shipping']
                    ?? $data['shipping_fee']
                    ?? $data['shipping_cost']
                    ?? $data['shipping_amount']
                    ?? ($shipping['fee'] ?? null)
                    ?? ($shipping['cost'] ?? null)
                    ?? ($shipping['amount'] ?? null)
                    ?? 0;

                $shippingZone = $data['shipping_zone']
                    ?? ($shipping['zone'] ?? null);

                $paymentStatus = $data['payment_status'] ?? 'pending';
                if ($paymentStatus === 'unpaid') {
                    $paymentStatus = 'due';
                }

                $order = Order::query()->updateOrCreate(
                    ['number' => $data['number']],
                    [
                        'order_type' => $data['type'] ?? 'standard',
                        'customer_name' => $name,
                        'customer_email' => $email,
                        'customer_phone' => $phone,
                        'address' => $address,
                        'city' => $city,
                        'zip' => $zip,
                        'payment_method' => $data['payment_method'] ?? 'card',
                        'payment_status' => $paymentStatus,
                        'reference_code' => $data['reference_code'] ?? null,
                        'bank_name' => $data['bank_name'] ?? null,
                        'notes' => $data['notes'] ?? null,
                        'coupon_code' => $data['coupon_code'] ?? null,
                        'subtotal' => round((float) ($data['subtotal'] ?? 0), 2),
                        'discount' => round((float) ($data['discount'] ?? 0), 2),
                        'shipping' => round((float) $shippingFee, 2),
                        'shipping_zone' => $shippingZone,
                        'total' => round((float) ($data['total'] ?? 0), 2),
                        'amount_paid' => round((float) ($data['amount_paid'] ?? 0), 2),
                        'status' => $data['status'] ?? 'processing',
                        'external_transfer_status' => 'sent',
                        'external_transfer_message' => 'Imported from API.',
                    ]
                );

                $order->items()->delete();

                foreach ($validated['items'] ?? [] as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_slug' => $item['product_slug'] ?? 'imported-item',
                        'product_name' => $item['product_name'] ?? 'Imported item',
                        'brand' => OrderItem::resolveBrandForSlug(
                            $item['product_slug'] ?? null,
                            $item['brand'] ?? $item['brand_name'] ?? $item['product_brand'] ?? null
                        ),
                        'product_link' => $item['product_link'] ?? null,
                        'image' => $this->storeItemImage(
                            $item['image'] ?? $item['image_url'] ?? $item['product_image'] ?? null
                        ),
                        'size' => $item['size'] ?? null,
                        'color' => $item['color'] ?? null,
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'price' => round((float) ($item['price'] ?? 0), 2),
                    ]);
                }

                if (! empty($validated['payments'])) {
                    $ledger = app(FinancialTransactionService::class);

                    foreach ($order->payments()->get() as $oldPayment) {
                        $ledger->deleteForSource($oldPayment);
                    }

                    $order->payments()->delete();

                    foreach ($validated['payments'] as $payment) {
                        $amount = round((float) ($payment['amount'] ?? 0), 2);

                        if ($amount <= 0) {
                            continue;
                        }

                        $newPayment = OrderPayment::create([
                            'order_id' => $order->id,
                            'amount' => $amount,
                            'sale_amount' => $amount,
                            'payment_method' => $payment['payment_method'] ?? 'bank_transfer',
                            'bank_name' => $payment['bank_name'] ?? null,
                            'notes' => $payment['notes'] ?? null,
                        ]);

                        $ledger->recordFromOrderPayment($newPayment);
                    }
                }

                return $order->fresh(['items', 'payments']);
            });
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Server Error',
                'error' => $exception->getMessage(),
            ], 500);
        }

        return response()->json([
            'message' => 'Order received',
            'order_number' => $order->number,
        ]);
    }

    private function storeItemImage(?string $image): ?string
    {
        $image = trim((string) $image);

        if ($image === '') {
            return null;
        }

        if ($this->media->isExternal($image)) {
            try {
                return $this->media->storeFromUrl($image, 'orders/items', field: 'image');
            } catch (Throwable) {
                return $image;
            }
        }

        $absolute = url($image);

        if ($this->media->isExternal($absolute)) {
            try {
                return $this->media->storeFromUrl($absolute, 'orders/items', field: 'image');
            } catch (Throwable) {
                return $absolute;
            }
        }

        return $image;
    }
}
