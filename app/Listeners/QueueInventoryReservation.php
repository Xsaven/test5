<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Jobs\ReserveInventoryForOrder;

/**
 * Queue reservation processing when a new order is created.
 */
class QueueInventoryReservation
{
    /**
     * @param OrderCreated $event
     * @return void
     */
    public function handle(OrderCreated $event): void
    {
        ReserveInventoryForOrder::dispatch($event->order->id);
    }
}
