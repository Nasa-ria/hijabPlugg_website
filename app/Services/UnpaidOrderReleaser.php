<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;

/**
 * Unpaid orders hold their stock so nobody else can buy the same units while the customer pays.
 * After INVENTORY_RELEASE_UNPAID_AFTER_HOURS the order is cancelled and its stock put back.
 * If a payment still arrives later, PaymentController takes the stock again.
 *
 * Runs from the hourly `orders:release-unpaid` command when a scheduler is set up, and also
 * from normal shop traffic (releaseIfDue, at most every 10 minutes), so expired orders are
 * released even when no cron is running (as on Railway without a cron service).
 */
class UnpaidOrderReleaser
{
    public function __construct(
        private InventoryService $inventory,
        private OrderStatusService $statuses,
    ) {
    }

    public static function holdHours(): int
    {
        return (int) config('shop.inventory.release_unpaid_after_hours', 2);
    }

    /** @return int number of orders released */
    public function release(?int $hours = null): int
    {
        $hours ??= self::holdHours();
        if ($hours <= 0) {
            return 0;
        }

        $released = 0;
        Order::where('payment_status', '!=', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereNull('stock_released_at')
            ->where('created_at', '<', now()->subHours($hours))
            ->orderBy('id')
            ->each(function (Order $order) use (&$released) {
                if ($this->inventory->releaseOrder($order, "Unpaid for more than the payment window: order {$order->order_number} cancelled")) {
                    $this->statuses->changeStatus($order, 'cancelled', notify: false);
                    $released++;
                }
            });

        return $released;
    }

    /** Release expired orders, at most once every 10 minutes; never breaks the page it runs in. */
    public function releaseIfDue(): void
    {
        if (! Cache::add('unpaid-orders:released-recently', true, now()->addMinutes(10))) {
            return;
        }

        try {
            $this->release();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
