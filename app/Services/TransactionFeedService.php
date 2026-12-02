<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\User;
use App\Support\TransactionFeedItem;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Builds one list of every money movement in the shop:
 *  - checkout / account payment submissions (payment_transactions)
 *  - payments recorded on orders: admin cash/COD/bank, approved submissions, SSLCommerz (order_payments)
 *  - orders whose paid amount was never recorded as a payment row (old SSLCommerz, manual "paid", API imports)
 *  - customer advance payments (customer_payments without an order)
 *  - expenses and bank inter-transfers (financial_transactions) — admin only
 */
class TransactionFeedService
{
    public const KINDS = [
        TransactionFeedItem::KIND_CHECKOUT,
        TransactionFeedItem::KIND_ORDER_PAYMENT,
        TransactionFeedItem::KIND_UNRECORDED,
        TransactionFeedItem::KIND_ADVANCE,
        TransactionFeedItem::KIND_EXPENSE,
        TransactionFeedItem::KIND_TRANSFER,
    ];

    /**
     * @param  array{kind?: string|null, status?: string|null, search?: string|null, order_ids?: iterable<int>|null, user_id?: int|null, include_outgoing?: bool}  $filters
     */
    public function query(array $filters = []): Builder
    {
        $includeOutgoing = $filters['include_outgoing'] ?? true;
        $parts = [];

        if (Schema::hasTable('payment_transactions')) {
            $parts[] = DB::table('payment_transactions')->selectRaw(
                "'checkout' as kind, id as record_id, order_id, user_id, amount, 'bank_transfer' as method,
                 bank_name, screenshot, status, admin_notes as notes, 'credit' as direction, created_at"
            );
        }

        if (Schema::hasTable('order_payments')) {
            $hasTxnLink = Schema::hasColumn('order_payments', 'payment_transaction_id');

            $parts[] = DB::table('order_payments as op')
                ->leftJoin('orders as o', 'o.id', '=', 'op.order_id')
                ->when($hasTxnLink, fn ($q) => $q->whereNull('op.payment_transaction_id'))
                ->selectRaw(
                    "'order_payment' as kind, op.id as record_id, op.order_id, o.user_id, op.amount, op.payment_method as method,
                     op.bank_name, op.screenshot, 'approved' as status, op.notes, 'credit' as direction, op.created_at"
                );
        }

        // Money marked as paid on an order but with no payment row behind it.
        $parts[] = DB::table('orders as o')
            ->where('o.amount_paid', '>', 0)
            ->whereRaw('o.amount_paid - COALESCE((select SUM(p.amount) from order_payments p where p.order_id = o.id), 0) > 0.009')
            ->selectRaw(
                "'unrecorded' as kind, o.id as record_id, o.id as order_id, o.user_id,
                 o.amount_paid - COALESCE((select SUM(p.amount) from order_payments p where p.order_id = o.id), 0) as amount,
                 o.payment_method as method, NULL as bank_name, NULL as screenshot, 'approved' as status,
                 o.reference_code as notes, 'credit' as direction, o.updated_at as created_at"
            );

        if (Schema::hasTable('customer_payments')) {
            $parts[] = DB::table('customer_payments')
                ->whereNull('order_id')
                ->selectRaw(
                    "'advance' as kind, id as record_id, NULL as order_id, user_id, amount, 'advance' as method,
                     bank_name, NULL as screenshot, 'approved' as status, notes, 'credit' as direction, created_at"
                );
        }

        if ($includeOutgoing && Schema::hasTable('financial_transactions')) {
            $parts[] = DB::table('financial_transactions as ft')
                ->leftJoin('payment_banks as pb', 'pb.id', '=', 'ft.payment_bank_id')
                ->whereIn('ft.type', [FinancialTransaction::TYPE_PAYMENT_OUT, FinancialTransaction::TYPE_INTER_TRANSFER_OUT])
                ->selectRaw(
                    "CASE WHEN ft.type = ? THEN 'expense' ELSE 'transfer' END as kind, ft.source_id as record_id,
                     NULL as order_id, NULL as user_id, ft.total_amount as amount, ft.type as method,
                     pb.name as bank_name, NULL as screenshot, 'approved' as status, ft.description as notes,
                     'debit' as direction, ft.created_at",
                    [FinancialTransaction::TYPE_PAYMENT_OUT]
                );
        }

        $union = array_shift($parts);
        foreach ($parts as $part) {
            $union->unionAll($part);
        }

        $query = DB::query()->fromSub($union, 'feed');

        if (! empty($filters['kind']) && in_array($filters['kind'], self::KINDS, true)) {
            $query->where('kind', $filters['kind']);
        }

        if (! empty($filters['status']) && in_array($filters['status'], ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $filters['status']);
        }

        if (array_key_exists('order_ids', $filters) && $filters['order_ids'] !== null) {
            $orderIds = collect($filters['order_ids'])->map(fn ($id) => (int) $id)->all();
            $userId = $filters['user_id'] ?? null;

            $query->where(function ($q) use ($orderIds, $userId) {
                $q->whereIn('order_id', $orderIds ?: [0]);

                if ($userId) {
                    $q->orWhere(fn ($q) => $q->where('kind', TransactionFeedItem::KIND_ADVANCE)->where('user_id', $userId));
                }
            });
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim($filters['search']).'%';

            $query->where(function ($q) use ($term) {
                $q->whereIn('order_id', DB::table('orders')
                    ->where('number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term)
                    ->select('id'))
                    ->orWhere('bank_name', 'like', $term)
                    ->orWhere('notes', 'like', $term);
            });
        }

        return $query;
    }

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $paginator = $this->query($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('record_id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->setCollection($this->hydrate($paginator->getCollection()));

        return $paginator;
    }

    /** @return array{total: int, pending: int, approved: int, rejected: int, money_in: float, money_out: float} */
    public function stats(array $filters = []): array
    {
        $row = $this->query(array_merge($filters, ['kind' => null, 'status' => null]))
            ->selectRaw(
                "COUNT(*) as total,
                 SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                 SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                 SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                 SUM(CASE WHEN status = 'approved' AND direction = 'credit' THEN amount ELSE 0 END) as money_in,
                 SUM(CASE WHEN status = 'approved' AND direction = 'debit' THEN amount ELSE 0 END) as money_out"
            )
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'pending' => (int) ($row->pending ?? 0),
            'approved' => (int) ($row->approved ?? 0),
            'rejected' => (int) ($row->rejected ?? 0),
            'money_in' => (float) ($row->money_in ?? 0),
            'money_out' => (float) ($row->money_out ?? 0),
        ];
    }

    /** @return array<string, int> */
    public function kindCounts(array $filters = []): array
    {
        return $this->query(array_merge($filters, ['kind' => null]))
            ->selectRaw('kind, COUNT(*) as aggregate')
            ->groupBy('kind')
            ->pluck('aggregate', 'kind')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    private function hydrate(Collection $rows): Collection
    {
        $items = $rows->map(fn ($row) => TransactionFeedItem::fromRow($row));

        $orders = Order::query()
            ->whereIn('id', $items->pluck('order_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $users = User::query()
            ->whereIn('id', $items->pluck('user_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        return $items->each(function (TransactionFeedItem $item) use ($orders, $users) {
            $item->order = $item->order_id ? $orders->get($item->order_id) : null;
            $item->user = $item->user_id ? $users->get($item->user_id) : null;
        });
    }
}
