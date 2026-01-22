<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\SupplierReservationStatus;
use App\Jobs\CheckSupplierReservationStatus;
use App\Jobs\ReserveInventoryForOrder;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\SupplierReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReserveInventoryForOrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ensure inventory is reserved and the movement is recorded when stock is available.
     */
    public function test_it_reserves_inventory_when_stock_is_available(): void
    {
        $sku = 'SKU-1001';
        $quantity = 4;

        /** @var Inventory $inventory */
        $inventory = Inventory::factory()
            ->withSku($sku)
            ->withQuantity(10)
            ->create();

        /** @var Order $order */
        $order = Order::factory()
            ->withSku($sku)
            ->withQuantity($quantity)
            ->create();

        Bus::dispatchSync(new ReserveInventoryForOrder($order->id));

        $order->refresh();
        $inventory->refresh();

        $this->assertSame(OrderStatus::Reserved, $order->status);
        $this->assertSame(6, $inventory->quantity);

        $this->assertDatabaseHas('inventory_movements', [
            'sku' => $sku,
            'type' => InventoryMovementType::Reserve->value,
            'quantity_delta' => -$quantity,
            'order_id' => $order->id,
        ]);
    }

    /**
     * Ensure an awaiting restock order triggers a supplier reservation request.
     */
    public function test_it_requests_supplier_reservation_when_stock_is_insufficient(): void
    {
        config([
            'services.supplier.fake' => true,
            'services.supplier.fake_outcome' => 'ok',
        ]);

        Queue::fake([
            CheckSupplierReservationStatus::class,
        ]);

        $sku = 'SKU-2001';
        $quantity = 5;

        /** @var Inventory $inventory */
        $inventory = Inventory::factory()
            ->withSku($sku)
            ->withQuantity(2)
            ->create();

        /** @var Order $order */
        $order = Order::factory()
            ->withSku($sku)
            ->withQuantity($quantity)
            ->create();

        Bus::dispatchSync(new ReserveInventoryForOrder($order->id));

        $order->refresh();
        $inventory->refresh();

        $this->assertSame(OrderStatus::AwaitingRestock, $order->status);
        $this->assertSame(2, $inventory->quantity);

        /** @var SupplierReservation $reservation */
        $reservation = SupplierReservation::query()
            ->where('order_id', $order->id)
            ->firstOrFail();

        $this->assertSame(SupplierReservationStatus::Accepted, $reservation->status);
        $this->assertNotNull($reservation->supplier_reference);
        $this->assertIsString($reservation->supplier_reference);

        Queue::assertPushed(CheckSupplierReservationStatus::class);

        $this->assertDatabaseMissing('inventory_movements', [
            'sku' => $sku,
            'type' => InventoryMovementType::Reserve->value,
            'order_id' => $order->id,
        ]);
    }
}
