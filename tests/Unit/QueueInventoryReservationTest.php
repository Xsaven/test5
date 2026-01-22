<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Events\OrderCreated;
use App\Jobs\ReserveInventoryForOrder;
use App\Listeners\QueueInventoryReservation;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class QueueInventoryReservationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ensure the listener dispatches the reservation job.
     */
    public function test_it_dispatches_reservation_job(): void
    {
        Queue::fake();

        /** @var Order $order */
        $order = Order::factory()->create();

        $listener = new QueueInventoryReservation();
        $listener->handle(new OrderCreated($order));

        Queue::assertPushed(ReserveInventoryForOrder::class, fn (ReserveInventoryForOrder $job): bool => $job->orderId === $order->id);
    }
}
