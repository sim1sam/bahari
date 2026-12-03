<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\User;
use App\Services\FinancialTransactionService;
use App\Services\MediaStorageService;
use App\Services\OrderTransferService;
use App\Services\SiteSettingsService;
use App\Support\ShippingZone;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private SiteSettingsService $siteSettings) {}

    public function index(): View
    {
        $today = now()->startOfDay();

        return view('admin.orders.index', [
            'orders' => Order::query()->latest()->paginate(20),
            'stats' => [
                'total' => Order::count(),
                'pending' => Order::where('status', 'pending')->count(),
                'processing' => Order::where('status', 'processing')->count(),
                'today' => Order::where('created_at', '>=', $today)->count(),
                'revenue' => (float) Order::sum('total'),
                'collected' => (float) Order::sum('amount_paid'),
            ],
        ]);
    }

    public function create(): View
    {
        $customers = User::customers()
            ->with(['addresses' => fn ($query) => $query->orderByDesc('is_default')->orderBy('id')])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.orders.create', [
            'banks' => config('payment.banks', []),
            'customers' => $customers,
            'shippingFeeInside' => $this->siteSettings->shippingFeeInsideDhaka(),
            'shippingFeeOutside' => $this->siteSettings->shippingFeeOutsideDhaka(),
            'freeShippingThreshold' => $this->siteSettings->freeShippingThreshold(),
            'shippingZones' => ShippingZone::labels(),
        ]);
    }

    public function store(Request $request, MediaStorageService $media, OrderTransferService $transfer): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'customer_name' => 'required|string|max:200',
            'customer_email' => 'required|email|max:150',
            'customer_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'zip' => 'nullable|string|max:20',
            'status' => 'required|in:pending,processing,shipped,completed,cancelled',
            'order_type' => 'nullable|in:standard,custom',
            'payment_method' => 'required|string|max:50',
            'reference_code' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:2000',
            'coupon_code' => 'nullable|string|max:30',
            'subtotal' => 'required|numeric|min:0',
            'discount' => 'required|numeric|min:0',
            'shipping' => 'required|numeric|min:0',
            'shipping_zone' => 'required|in:inside_dhaka,outside_dhaka',
            'total' => 'required|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|in:pending,paid,partial,due',
            'payment_screenshot' => 'nullable|image|max:5120',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.brand' => 'nullable|string|max:255',
            'items.*.product_link' => 'nullable|string|max:500',
            'items.*.image' => 'nullable|image|max:5120',
            'items.*.size' => 'nullable|string|max:50',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'payments' => 'nullable|array',
            'payments.*.amount' => 'required_with:payments|numeric|min:0.01',
            'payments.*.payment_method' => 'required_with:payments|in:cod,cash,bank_transfer',
            'payments.*.bank_name' => 'nullable|string|max:100',
            'payments.*.notes' => 'nullable|string|max:500',
        ]);

        $orderNumber = $this->siteSettings->generateOrderNumber();

        $order = DB::transaction(function () use ($request, $media, $validated, $orderNumber) {
            $screenshotPath = null;
            if ($request->hasFile('payment_screenshot')) {
                $screenshotPath = $media->storeUpload(
                    $request->file('payment_screenshot'),
                    'orders/payments',
                    field: 'payment_screenshot'
                );
            }

            $order = Order::create([
                'user_id' => $validated['user_id'] ?? null,
                'number' => $orderNumber,
                'order_type' => $validated['order_type'] ?? 'standard',
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'zip' => $validated['zip'] ?? null,
                'status' => $validated['status'],
                'payment_method' => $validated['payment_method'],
                'reference_code' => $validated['reference_code'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'payment_screenshot' => $screenshotPath,
                'notes' => $validated['notes'] ?? null,
                'coupon_code' => $validated['coupon_code'] ?? null,
                'subtotal' => round((float) $validated['subtotal'], 2),
                'discount' => round((float) $validated['discount'], 2),
                'shipping' => round((float) $validated['shipping'], 2),
                'shipping_zone' => $validated['shipping_zone'],
                'total' => round((float) $validated['total'], 2),
                'payment_status' => $validated['payment_status'] ?? 'pending',
                'amount_paid' => 0,
            ]);

            foreach ($validated['items'] as $index => $itemData) {
                if (empty($itemData['product_name'])) {
                    continue;
                }

                $slug = $this->resolveProductSlug($itemData);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_name' => $itemData['product_name'],
                    'product_slug' => $slug,
                    'product_source' => OrderItem::resolveSourceForSlug($slug),
                    'brand' => $this->resolveItemBrand($itemData),
                    'product_link' => $itemData['product_link'] ?? null,
                    'image' => $this->resolveItemImage(
                        $request,
                        $media,
                        "items.{$index}.image"
                    ),
                    'size' => $itemData['size'] ?? null,
                    'color' => null,
                    'quantity' => (int) $itemData['quantity'],
                    'price' => round((float) $itemData['price'], 2),
                ]);
            }

            foreach ($validated['payments'] ?? [] as $paymentData) {
                if (empty($paymentData['amount']) || (float) $paymentData['amount'] <= 0) {
                    continue;
                }

                $bankLabel = ! empty($paymentData['bank_name'])
                    ? (config('payment.banks')[$paymentData['bank_name']] ?? $paymentData['bank_name'])
                    : null;

                $newPayment = OrderPayment::create([
                    'order_id' => $order->id,
                    'recorded_by' => Auth::id(),
                    'amount' => round((float) $paymentData['amount'], 2),
                    'sale_amount' => round((float) $paymentData['amount'], 2),
                    'payment_method' => $paymentData['payment_method'],
                    'bank_name' => $bankLabel,
                    'notes' => $paymentData['notes'] ?? null,
                ]);

                app(FinancialTransactionService::class)->recordFromOrderPayment($newPayment);
            }

            $order->refresh()->load('payments');

            if ($order->payments->isNotEmpty()) {
                $order->amount_paid = round((float) $order->payments->sum('amount'), 2);
                $order->recalculatePaymentStatus();
            } else {
                $paymentStatus = $validated['payment_status'] ?? 'pending';
                $amountPaid = min(round((float) ($validated['amount_paid'] ?? 0), 2), (float) $validated['total']);
                $order->amount_paid = $amountPaid;
                $order->payment_status = $paymentStatus;
                if ($paymentStatus === 'paid') {
                    $order->amount_paid = (float) $validated['total'];
                } elseif ($paymentStatus === 'due') {
                    $order->amount_paid = 0;
                }
            }

            $order->save();

            return $order;
        });

        $message = 'Order created successfully.';

        if ($order->status === 'processing') {
            $message .= $transfer->transfer($order->fresh())
                ? ' Order transferred to API site.'
                : ' Order transfer did not complete. Check transfer status.';
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', $message);
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'payments.recorder', 'paymentTransactions']);

        foreach ($order->items as $item) {
            $item->ensureBrandSaved();
        }

        return view('admin.orders.show', [
            'order' => $order->fresh(['items', 'payments.recorder', 'paymentTransactions']),
            'banks' => config('payment.banks', []),
        ]);
    }

    public function invoice(Order $order): View
    {
        return view('admin.orders.invoice', $this->invoiceViewData($order));
    }

    public function invoiceDownload(Order $order): Response
    {
        $filename = 'invoice-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', $order->number).'.pdf';

        return Pdf::loadView('admin.orders.invoice-pdf', $this->invoiceViewData($order))
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function invoiceViewData(Order $order): array
    {
        return [
            'order' => $order->load('items'),
            'settings' => $this->siteSettings->get(),
            'siteName' => $this->siteSettings->siteName(),
            'logoUrl' => $this->invoiceLogoUrl(),
            'logoInitial' => $this->siteSettings->logoInitial(),
        ];
    }

    private function invoiceLogoUrl(): ?string
    {
        $logoUrl = $this->siteSettings->logoUrl();

        if ($logoUrl === null || $logoUrl === '') {
            return null;
        }

        if (str_starts_with($logoUrl, 'http://') || str_starts_with($logoUrl, 'https://')) {
            return $logoUrl;
        }

        return url($logoUrl);
    }

    public function edit(Order $order): View
    {
        $customers = User::customers()
            ->with(['addresses' => fn ($query) => $query->orderByDesc('is_default')->orderBy('id')])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.orders.edit', [
            'order' => $order->load(['items', 'payments']),
            'banks' => config('payment.banks', []),
            'customers' => $customers,
            'shippingFeeInside' => $this->siteSettings->shippingFeeInsideDhaka(),
            'shippingFeeOutside' => $this->siteSettings->shippingFeeOutsideDhaka(),
            'freeShippingThreshold' => $this->siteSettings->freeShippingThreshold(),
            'shippingZones' => ShippingZone::labels(),
        ]);
    }

    public function update(Request $request, Order $order, MediaStorageService $media, OrderTransferService $transfer): RedirectResponse
    {
        $banks = array_keys(config('payment.banks', []));
        $wasProcessing = $order->status === 'processing';

        $validated = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'customer_name' => 'required|string|max:200',
            'customer_email' => 'required|email|max:150',
            'customer_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'zip' => 'nullable|string|max:20',
            'status' => 'required|in:pending,processing,shipped,completed,cancelled',
            'payment_method' => 'required|string|max:50',
            'reference_code' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:2000',
            'coupon_code' => 'nullable|string|max:30',
            'subtotal' => 'required|numeric|min:0',
            'discount' => 'required|numeric|min:0',
            'shipping' => 'required|numeric|min:0',
            'shipping_zone' => 'required|in:inside_dhaka,outside_dhaka',
            'total' => 'required|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|in:pending,paid,partial,due',
            'payment_screenshot' => 'nullable|image|max:5120',
            'remove_payment_screenshot' => 'nullable|boolean',
            'items' => 'nullable|array',
            'items.*.product_name' => 'required_with:items|string|max:255',
            'items.*.brand' => 'nullable|string|max:255',
            'items.*.product_link' => 'nullable|string|max:500',
            'items.*.image' => 'nullable|image|max:5120',
            'items.*.size' => 'nullable|string|max:50',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.price' => 'required_with:items|numeric|min:0',
            'new_items' => 'nullable|array',
            'new_items.*.product_name' => 'required_with:new_items|string|max:255',
            'new_items.*.brand' => 'nullable|string|max:255',
            'new_items.*.product_link' => 'nullable|string|max:500',
            'new_items.*.image' => 'nullable|image|max:5120',
            'new_items.*.size' => 'nullable|string|max:50',
            'new_items.*.quantity' => 'required_with:new_items|integer|min:1',
            'new_items.*.price' => 'required_with:new_items|numeric|min:0',
            'delete_items' => 'nullable|array',
            'delete_items.*' => 'integer|exists:order_items,id',
            'payments' => 'nullable|array',
            'payments.*.amount' => 'required_with:payments|numeric|min:0',
            'payments.*.payment_method' => 'required_with:payments|in:cod,cash,bank_transfer',
            'payments.*.bank_name' => 'nullable|string|max:100',
            'payments.*.notes' => 'nullable|string|max:500',
            'delete_payments' => 'nullable|array',
            'delete_payments.*' => 'integer|exists:order_payments,id',
            'new_payments' => 'nullable|array',
            'new_payments.*.amount' => 'required_with:new_payments|numeric|min:0.01',
            'new_payments.*.payment_method' => 'required_with:new_payments|in:cod,cash,bank_transfer',
            'new_payments.*.bank_name' => 'nullable|string|max:100',
            'new_payments.*.notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request, $order, $media, $validated, $banks) {
            $order->load(['items', 'payments']);

            foreach ($validated['delete_items'] ?? [] as $itemId) {
                $item = $order->items->firstWhere('id', $itemId);
                if ($item) {
                    if ($item->image && ! str_starts_with($item->image, 'http')) {
                        $media->delete($item->image);
                    }
                    OrderItem::query()->whereKey($item->getKey())->delete();
                }
            }

            foreach ($validated['items'] ?? [] as $itemId => $itemData) {
                $item = $order->items->firstWhere('id', (int) $itemId);
                if (! $item) {
                    continue;
                }

                $item->update([
                    'product_name' => $itemData['product_name'],
                    'product_slug' => $this->resolveProductSlug($itemData),
                    'brand' => $this->resolveItemBrand($itemData),
                    'product_link' => $itemData['product_link'] ?? null,
                    'image' => $this->resolveItemImage(
                        $request,
                        $media,
                        "items.{$itemId}.image",
                        $item->image
                    ),
                    'size' => $itemData['size'] ?? null,
                    'quantity' => (int) $itemData['quantity'],
                    'price' => round((float) $itemData['price'], 2),
                ]);
            }

            foreach ($validated['new_items'] ?? [] as $index => $itemData) {
                if (empty($itemData['product_name'])) {
                    continue;
                }

                $slug = $this->resolveProductSlug($itemData);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_name' => $itemData['product_name'],
                    'product_slug' => $slug,
                    'product_source' => OrderItem::resolveSourceForSlug($slug),
                    'brand' => $this->resolveItemBrand($itemData),
                    'product_link' => $itemData['product_link'] ?? null,
                    'image' => $this->resolveItemImage(
                        $request,
                        $media,
                        "new_items.{$index}.image"
                    ),
                    'size' => $itemData['size'] ?? null,
                    'color' => null,
                    'quantity' => (int) $itemData['quantity'],
                    'price' => round((float) $itemData['price'], 2),
                ]);
            }

            foreach ($validated['delete_payments'] ?? [] as $paymentId) {
                $payment = $order->payments->firstWhere('id', $paymentId);
                if ($payment) {
                    $media->delete($payment->screenshot);
                    app(FinancialTransactionService::class)->deleteForSource($payment);
                    OrderPayment::query()->whereKey($payment->getKey())->delete();
                }
            }

            foreach ($validated['payments'] ?? [] as $paymentId => $paymentData) {
                $payment = $order->payments->firstWhere('id', (int) $paymentId);
                if (! $payment) {
                    continue;
                }

                $bankLabel = ! empty($paymentData['bank_name'])
                    ? (config('payment.banks')[$paymentData['bank_name']] ?? $paymentData['bank_name'])
                    : null;

                $payment->update([
                    'amount' => round((float) $paymentData['amount'], 2),
                    'sale_amount' => round((float) $paymentData['amount'], 2),
                    'payment_method' => $paymentData['payment_method'],
                    'bank_name' => $bankLabel,
                    'notes' => $paymentData['notes'] ?? null,
                ]);

                app(FinancialTransactionService::class)->recordFromOrderPayment($payment->fresh());
            }

            foreach ($validated['new_payments'] ?? [] as $paymentData) {
                if (empty($paymentData['amount']) || (float) $paymentData['amount'] <= 0) {
                    continue;
                }

                $bankLabel = ! empty($paymentData['bank_name'])
                    ? (config('payment.banks')[$paymentData['bank_name']] ?? $paymentData['bank_name'])
                    : null;

                $newPayment = OrderPayment::create([
                    'order_id' => $order->id,
                    'recorded_by' => Auth::id(),
                    'amount' => round((float) $paymentData['amount'], 2),
                    'sale_amount' => round((float) $paymentData['amount'], 2),
                    'payment_method' => $paymentData['payment_method'],
                    'bank_name' => $bankLabel,
                    'notes' => $paymentData['notes'] ?? null,
                ]);

                app(FinancialTransactionService::class)->recordFromOrderPayment($newPayment);
            }

            $screenshotPath = $order->payment_screenshot;
            if ($request->boolean('remove_payment_screenshot')) {
                $media->delete($screenshotPath);
                $screenshotPath = null;
            }
            if ($request->hasFile('payment_screenshot')) {
                $media->delete($screenshotPath);
                $screenshotPath = $media->storeUpload(
                    $request->file('payment_screenshot'),
                    'orders/payments',
                    field: 'payment_screenshot'
                );
            }

            $order->update([
                'user_id' => $validated['user_id'] ?? $order->user_id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'zip' => $validated['zip'] ?? null,
                'status' => $validated['status'],
                'payment_method' => $validated['payment_method'],
                'reference_code' => $validated['reference_code'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'coupon_code' => $validated['coupon_code'] ?? null,
                'subtotal' => round((float) $validated['subtotal'], 2),
                'discount' => round((float) $validated['discount'], 2),
                'shipping' => round((float) $validated['shipping'], 2),
                'shipping_zone' => $validated['shipping_zone'],
                'total' => round((float) $validated['total'], 2),
                'payment_screenshot' => $screenshotPath,
            ]);

            $order->refresh()->load('payments');

            if ($order->payments->isNotEmpty()) {
                $order->amount_paid = round((float) $order->payments->sum('amount'), 2);
                $order->recalculatePaymentStatus();
            } else {
                $paymentStatus = $validated['payment_status'] ?? $order->payment_status;
                $amountPaid = min(round((float) ($validated['amount_paid'] ?? $order->amount_paid), 2), (float) $validated['total']);
                $order->amount_paid = $amountPaid;
                $order->payment_status = $paymentStatus;
                if ($paymentStatus === 'paid') {
                    $order->amount_paid = (float) $validated['total'];
                } elseif ($paymentStatus === 'due') {
                    $order->amount_paid = 0;
                }
            }

            $order->save();
        });

        $message = 'Order updated successfully.';

        if (! $wasProcessing && $order->fresh()->status === 'processing') {
            $message .= $transfer->transfer($order->fresh())
                ? ' Order transferred to API site.'
                : ' Order transfer did not complete. Check transfer status.';
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', $message);
    }

    public function updateStatus(Request $request, Order $order, OrderTransferService $transfer): RedirectResponse
    {
        $adminStatuses = \App\Http\Controllers\Api\OrderStatusUpdateController::ADMIN_STATUSES;
        $allowed = array_keys(Order::workflowStatusOptions());

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($allowed)],
            'admin_status' => ['nullable', 'string', Rule::in($adminStatuses)],
        ]);

        $incoming = $validated['admin_status'] ?? $validated['status'];
        $normalized = Order::normalizeAdminStatus($incoming) ?: $incoming;

        // Processing → transfer to sale API; one status "Processing" until API sends update.
        if ($normalized === 'processing') {
            $wasProcessing = $order->status === 'processing';
            $order->status = 'processing';
            $order->receiver_status = null;
            $order->save();

            $message = 'Order status updated to Place Order to K2D.';

            if (! $wasProcessing) {
                $message .= $transfer->transfer($order->fresh())
                    ? ' Order transferred to API site.'
                    : ' Order transfer did not complete. Check transfer status.';
            }

            return back()->with('success', $message);
        }

        // Pending (before/without receiver workflow)
        if ($normalized === 'pending' && ! $request->filled('admin_status')) {
            $order->status = 'pending';
            $order->receiver_status = null;
            $order->save();

            return back()->with('success', 'Order status updated to Pending.');
        }

        // Completed (local) maps to delivered workflow
        if ($normalized === 'completed') {
            $normalized = 'delivered';
        }

        // API workflow statuses — same label for admin + customer
        if (in_array($normalized, $adminStatuses, true)) {
            $order->applyReceiverStatusUpdate(
                $normalized,
                null,
                null,
                'Status updated.',
            );
            $order->save();

            return back()->with(
                'success',
                'Status updated to '.$order->statusLabel().' (admin and customer see the same).'
            );
        }

        // Fallback local statuses (e.g. shipped without receiver key)
        $order->status = $normalized;
        if (in_array($normalized, ['shipped', 'cancelled'], true)) {
            $order->receiver_status = $normalized === 'shipped' ? 'shipped' : 'cancelled';
        }
        $order->save();

        return back()->with('success', 'Order status updated to '.$order->statusLabel().'.');
    }

    public function updateReceiverStatus(Request $request, Order $order): RedirectResponse
    {
        $request->merge(['status' => $request->input('admin_status')]);

        return $this->updateStatus($request, $order, app(OrderTransferService::class));
    }

    public function approve(Request $request, Order $order, OrderTransferService $transfer): RedirectResponse
    {
        if ($order->status !== 'pending') {
            return back()->with('error', 'Only pending orders can be approved.');
        }

        $validated = $request->validate([
            'payment_status' => 'required|in:paid,partial,due',
            'amount_paid' => 'required_if:payment_status,partial|nullable|numeric|min:0',
        ]);

        $order->status = 'processing';

        if ($validated['payment_status'] === 'paid') {
            $order->amount_paid = $order->total;
            $order->payment_status = 'paid';
        } elseif ($validated['payment_status'] === 'due') {
            $order->amount_paid = 0;
            $order->payment_status = 'due';
        } else {
            $amountPaid = min((float) ($validated['amount_paid'] ?? 0), (float) $order->total);
            $order->amount_paid = $amountPaid;
            $order->recalculatePaymentStatus();
        }

        $order->save();

        $message = 'Order approved. Payment status: '.$order->paymentStatusLabel().'.';
        $message .= $transfer->transfer($order)
            ? ' Order transferred to API site.'
            : ' Order transfer did not complete. Check transfer status.';

        return back()->with('success', $message);
    }

    public function retransfer(Order $order, OrderTransferService $transfer): RedirectResponse
    {
        $ok = $transfer->transfer($order->fresh(['items', 'payments']), force: true);

        return back()->with(
            $ok ? 'success' : 'error',
            $ok
                ? 'Order re-transferred to API site with product images.'
                : 'Re-transfer failed. Check transfer status/message.'
        );
    }

    public function storePayment(Request $request, Order $order, MediaStorageService $media, OrderTransferService $transfer): RedirectResponse
    {
        $banks = array_keys(config('payment.banks', []));

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cod,cash,bank_transfer',
            'bank_name' => 'nullable|required_if:payment_method,bank_transfer|string|in:'.implode(',', $banks),
            'screenshot' => 'nullable|image|max:5120',
            'notes' => 'nullable|string|max:500',
        ]);

        $amount = round((float) $validated['amount'], 2);
        $due = $order->amountDue();

        if ($amount > $due) {
            return back()->with('error', 'Payment amount cannot exceed balance due ('.money($due).').');
        }

        $screenshotPath = null;
        if ($request->hasFile('screenshot')) {
            $screenshotPath = $media->storeUpload(
                $request->file('screenshot'),
                'orders/payments',
                field: 'screenshot'
            );
        }

        $bankLabel = isset($validated['bank_name'])
            ? (config('payment.banks')[$validated['bank_name']] ?? $validated['bank_name'])
            : null;

        $orderPayment = OrderPayment::create([
            'order_id' => $order->id,
            'recorded_by' => Auth::id(),
            'amount' => $amount,
            'sale_amount' => $amount,
            'payment_method' => $validated['payment_method'],
            'bank_name' => $bankLabel,
            'screenshot' => $screenshotPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        app(FinancialTransactionService::class)->recordFromOrderPayment($orderPayment);

        $order->amount_paid = round((float) $order->amount_paid + $amount, 2);
        $order->recalculatePaymentStatus();

        $movedToProcessing = $order->status === 'pending';

        if ($movedToProcessing) {
            $order->status = 'processing';
        }

        $order->save();

        $message = 'Payment of '.money($amount).' recorded.';

        if ($movedToProcessing) {
            $message .= $transfer->transfer($order)
                ? ' Order transferred to API site.'
                : ' Order transfer did not complete. Check transfer status.';
        }

        return back()->with('success', $message);
    }

    public function destroy(Order $order, MediaStorageService $media): RedirectResponse
    {
        if (! $order->canBeDeleted()) {
            return back()->with('error', 'Cannot delete an order after processing has started.');
        }

        $order->load(['items', 'payments']);

        $media->delete($order->payment_screenshot);

        foreach ($order->items as $item) {
            if ($item->image && ! str_starts_with($item->image, 'http')) {
                $media->delete($item->image);
            }
        }

        foreach ($order->payments as $payment) {
            $media->delete($payment->screenshot);
        }

        \App\Models\FinancialTransaction::query()->where('order_id', $order->getKey())->delete();

        Order::query()->whereKey($order->getKey())->delete();

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'Order deleted successfully.');
    }

    private function resolveProductSlug(array $itemData): string
    {
        if (filled($itemData['product_slug'] ?? null)) {
            return $itemData['product_slug'];
        }

        return Str::slug($itemData['product_name'] ?? '') ?: 'custom';
    }

    private function resolveItemBrand(array $itemData): ?string
    {
        return OrderItem::resolveBrandForSlug(
            $this->resolveProductSlug($itemData),
            $itemData['brand'] ?? null
        );
    }

    private function resolveItemImage(
        Request $request,
        MediaStorageService $media,
        string $fileField,
        ?string $current = null
    ): ?string {
        if ($request->hasFile($fileField)) {
            $replace = $current && ! $media->isExternal($current) ? $current : null;

            return $media->storeUpload(
                $request->file($fileField),
                'orders/items',
                $replace,
                field: $fileField
            );
        }

        return $current;
    }
}
