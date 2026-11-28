<?php

namespace App\Console\Commands;

use App\Services\UnpaidOrderReleaser;
use Illuminate\Console\Command;

/**
 * Unpaid orders hold their stock so nobody else can buy the same units while the customer pays.
 * After INVENTORY_RELEASE_UNPAID_AFTER_HOURS (default 2) the order is cancelled and the stock released
 * (see App\Services\UnpaidOrderReleaser, which also runs from normal shop traffic).
 * If a payment still arrives later, PaymentController takes the stock again.
 */
class ReleaseUnpaidOrders extends Command
{
    protected $signature = 'orders:release-unpaid {--hours= : Override the configured number of hours}';

    protected $description = 'Cancel unpaid orders past the payment window and put their stock back';

    public function handle(UnpaidOrderReleaser $releaser): int
    {
        $hours = (int) ($this->option('hours') ?? UnpaidOrderReleaser::holdHours());
        if ($hours <= 0) {
            $this->info('Releasing unpaid orders is turned off.');

            return self::SUCCESS;
        }

        $released = $releaser->release($hours);
        $this->info("Released stock from {$released} unpaid " . str('order')->plural($released) . '.');

        return self::SUCCESS;
    }
}
