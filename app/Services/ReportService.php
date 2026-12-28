<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\TransactionStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Sales figures for the dashboard and reports. Revenue only ever counts payments that were
 * verified (by the gateway, or by cash being collected), minus completed refunds.
 */
class ReportService
{
    public function grossRevenue(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): int
    {
        return (int) $this->verifiedPayments($from, $to)->sum('amount');
    }

    public function refunds(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): int
    {
        return (int) $this->between(Refund::where('status', 'completed'), 'processed_at', $from, $to)->sum('amount');
    }

    public function netRevenue(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): int
    {
        return $this->grossRevenue($from, $to) - $this->refunds($from, $to);
    }

    /**
     * @return array{gross: int, refunds: int, net: int, orders: int, cancelled: int, average_order: int, customers: int}
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $gross = $this->grossRevenue($from, $to);
        $refunds = $this->refunds($from, $to);
        $valid = $this->between(Order::where('status', '!=', OrderStatus::Cancelled->value), 'created_at', $from, $to);
        $orders = (clone $valid)->count();

        return [
            'gross' => $gross,
            'refunds' => $refunds,
            'net' => $gross - $refunds,
            'orders' => $orders,
            'cancelled' => $this->between(Order::where('status', OrderStatus::Cancelled->value), 'created_at', $from, $to)->count(),
            'average_order' => $orders > 0 ? intdiv((int) $valid->sum('total_amount'), $orders) : 0,
            'customers' => $this->between(User::customers(), 'created_at', $from, $to)->count(),
        ];
    }

    /**
     * Verified payments and placed orders per day, or per month for ranges longer than about two months.
     *
     * @return Collection<int, array{key: string, label: string, revenue: int, orders: int}>
     */
    public function series(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $monthly = $from->diffInDays($to) > 62;
        $format = $monthly ? '%Y-%m' : '%Y-%m-%d';

        $revenue = $this->verifiedPayments($from, $to)
            ->selectRaw('strftime(?, paid_at) as period, SUM(amount) as total', [$format])->groupBy('period')->pluck('total', 'period');
        $orders = $this->between(Order::where('status', '!=', OrderStatus::Cancelled->value), 'created_at', $from, $to)
            ->selectRaw('strftime(?, created_at) as period, COUNT(*) as total', [$format])->groupBy('period')->pluck('total', 'period');

        $points = collect();
        $cursor = $monthly ? $from->startOfMonth() : $from->startOfDay();
        while ($cursor <= $to) {
            $key = $cursor->format($monthly ? 'Y-m' : 'Y-m-d');
            $points->push([
                'key' => $key,
                'label' => $cursor->format($monthly ? 'M Y' : 'd M'),
                'revenue' => (int) ($revenue[$key] ?? 0),
                'orders' => (int) ($orders[$key] ?? 0),
            ]);
            $cursor = $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return $points;
    }

    /**
     * @return Collection<int, OrderItem> rows with product_name, sku, units and revenue
     */
    public function bestSellers(CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        return OrderItem::whereHas('order', fn (Builder $order) => $this->between(
            $order->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]), 'created_at', $from, $to,
        ))
            ->selectRaw('product_id, MAX(product_name) as product_name, SUM(quantity) as units, SUM(total_price) as revenue')
            ->groupBy('product_id')->orderByDesc('units')->orderByDesc('revenue')->limit($limit)->get();
    }

    /**
     * @return Collection<int, Category> rows with name, units and revenue
     */
    public function categorySales(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Category::join('products', 'products.category_id', '=', 'categories.id')
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->whereBetween('orders.created_at', [$from, $to])
            ->selectRaw('categories.name, SUM(order_items.quantity) as units, SUM(order_items.total_price) as revenue')
            ->groupBy('categories.id', 'categories.name')->orderByDesc('revenue')->get();
    }

    /**
     * @return Collection<string, int> number of orders per status
     */
    public function ordersByStatus(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->between(Order::query(), 'created_at', $from, $to)
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->orderByDesc('total')->pluck('total', 'status');
    }

    /**
     * @return Collection<int, PaymentTransaction> rows with gateway name, payments and total
     */
    public function paymentMethods(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->verifiedPayments($from, $to)->with('gateway')
            ->selectRaw('payment_gateway_id, COUNT(*) as payments, SUM(amount) as total')
            ->groupBy('payment_gateway_id')->orderByDesc('total')->get();
    }

    /**
     * @return Builder<PaymentTransaction>
     */
    private function verifiedPayments(?CarbonImmutable $from, ?CarbonImmutable $to): Builder
    {
        return $this->between(
            PaymentTransaction::whereIn('status', [TransactionStatus::Paid->value, TransactionStatus::Refunded->value])->whereNotNull('verified_at'),
            'paid_at', $from, $to,
        );
    }

    private function between(Builder $query, string $column, ?CarbonImmutable $from, ?CarbonImmutable $to): Builder
    {
        return $query->when($from, fn (Builder $q) => $q->where($column, '>=', $from))->when($to, fn (Builder $q) => $q->where($column, '<=', $to));
    }
}
