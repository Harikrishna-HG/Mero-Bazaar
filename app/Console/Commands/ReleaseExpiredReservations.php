<?php

namespace App\Console\Commands;

use App\Services\InventoryService;
use Illuminate\Console\Command;

class ReleaseExpiredReservations extends Command
{
    protected $signature = 'inventory:release-expired {--limit=500 : Maximum number of expired orders to process per run}';

    protected $description = 'Release stock reservations for expired unpaid orders and cancel those orders';

    public function handle(InventoryService $inventory): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $released = $inventory->releaseExpired($limit);

        $this->info("Released {$released} expired stock reservation(s).");

        return self::SUCCESS;
    }
}
