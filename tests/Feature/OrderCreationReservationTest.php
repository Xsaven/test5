<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Models\Inventory;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationReservationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ensure creating an order with sufficient stock reserves inventory immediately.
     */
    public function test_order_creation_reserves_inventory_when_stock_is_available(): void
    {
        $sku = 'SKU-4001';
        $quantity = 6;

        Inventory::factory()
            ->withSku($sku)
            ->withQuantity(12)
            ->create();

        $response = $this->postJson('/api/order', [
            'sku' => $sku,
            'quantity' => $quantity,
        ]);

        $response->assertCreated();

        $orderId = $response->json('data.id');
        $this->assertIsInt($orderId);
        $this->assertGreaterThan(0, $orderId);

        /** @var Order $order */
        $order = Order::query()->findOrFail($orderId);

        $this->assertSame(OrderStatus::Reserved, $order->status);

        $this->assertDatabaseHas('inventory_movements', [
            'sku' => $sku,
            'type' => InventoryMovementType::Reserve->value,
            'quantity_delta' => -$quantity,
            'order_id' => $order->id,
        ]);
    }
}
