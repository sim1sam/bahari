<?php

namespace App\Support;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;

/**
 * One row of the unified transaction feed (checkout submissions, order payments,
 * gateway payments, advance payments, expenses, bank transfers).
 */
class TransactionFeedItem
{
    public const KIND_CHECKOUT = 'checkout';

    public const KIND_ORDER_PAYMENT = 'order_payment';

    public const KIND_UNRECORDED = 'unrecorded';

    public const KIND_ADVANCE = 'advance';

    public const KIND_EXPENSE = 'expense';

    public const KIND_TRANSFER = 'transfer';

    public string $kind;

    public int $id;

    public ?int $order_id;

    public ?int $user_id;

    public float $amount;

    public ?string $method;

    public ?string $bank_name;

    public ?string $screenshot;

    public string $status;

    public ?string $notes;

    public string $direction;

    public Carbon $created_at;

    public ?Order $order = null;

    public ?User $user = null;

    public static function fromRow(object $row): self
    {
        $item = new self;
        $item->kind = (string) $row->kind;
        $item->id = (int) $row->record_id;
        $item->order_id = $row->order_id !== null ? (int) $row->order_id : null;
        $item->user_id = $row->user_id !== null ? (int) $row->user_id : null;
        $item->amount = (float) $row->amount;
        $item->method = $row->method;
        $item->bank_name = $row->bank_name;
        $item->screenshot = $row->screenshot;
        $item->status = (string) $row->status;
        $item->notes = $row->notes;
        $item->direction = (string) $row->direction;
        $item->created_at = Carbon::parse($row->created_at);

        return $item;
    }

    /** Admin notes alias so old views (`$transaction->admin_notes`) keep working. */
    public function __get(string $name): mixed
    {
        return $name === 'admin_notes' ? $this->notes : null;
    }

    public function isCheckout(): bool
    {
        return $this->kind === self::KIND_CHECKOUT;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isOutgoing(): bool
    {
        return $this->direction === 'debit';
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            self::KIND_CHECKOUT => 'Checkout Submission',
            self::KIND_ORDER_PAYMENT => $this->method === 'sslcommerz' ? 'Online Payment' : 'Order Payment',
            self::KIND_UNRECORDED => $this->method === 'sslcommerz' ? 'Online Payment' : 'Order Paid',
            self::KIND_ADVANCE => 'Advance Payment',
            self::KIND_EXPENSE => 'Expense',
            self::KIND_TRANSFER => 'Bank Transfer',
            default => ucfirst(str_replace('_', ' ', $this->kind)),
        };
    }

    public function methodLabel(): string
    {
        return match ($this->method) {
            'cod', 'order_code' => 'COD',
            'bank_transfer' => 'Bank Transfer',
            'cash' => 'Cash',
            'sslcommerz' => 'SSLCommerz',
            'advance' => 'Advance',
            null, '' => '—',
            default => ucfirst(str_replace('_', ' ', $this->method)),
        };
    }

    public function statusLabel(): string
    {
        if ($this->kind === self::KIND_CHECKOUT) {
            return match ($this->status) {
                'approved' => 'Paid',
                'rejected' => 'Rejected',
                default => 'Pending Review',
            };
        }

        return match ($this->status) {
            'pending' => 'Pending',
            'rejected' => 'Rejected',
            default => $this->isOutgoing() ? 'Paid Out' : 'Received',
        };
    }

    /** Tailwind classes (customer panel). */
    public function statusColor(): string
    {
        return match ($this->status) {
            'approved' => 'bg-green-100 text-green-700',
            'rejected' => 'bg-red-100 text-red-700',
            default => 'bg-amber-100 text-amber-700',
        };
    }

    public function screenshotUrl(): ?string
    {
        if (! $this->screenshot) {
            return null;
        }

        return app(\App\Services\MediaStorageService::class)->url($this->screenshot);
    }

    public function customerName(): string
    {
        return $this->order?->customer_name ?? $this->user?->name ?? '—';
    }

    public function customerEmail(): ?string
    {
        return $this->order?->customer_email ?? $this->user?->email;
    }
}
