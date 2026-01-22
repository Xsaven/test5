<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryMovementHistoryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ensure inventory movement history returns newest records first.
     */
    public function test_it_returns_inventory_movements_in_descending_order(): void
    {
        $sku = 'SKU-5001';
        /** @var Order $order */
        $order = Order::factory()->withSku($sku)->withQuantity(2)->create();

        /** @var InventoryMovement $olderMovement */
        $olderMovement = InventoryMovement::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->reserve()
            ->state(['created_at' => now()->subDay()])
            ->create();

        /** @var InventoryMovement $latestMovement */
        $latestMovement = InventoryMovement::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->restock()
            ->state(['created_at' => now()])
            ->create();

        $response = $this->getJson("/api/inventory/{$sku}/movements?per_page=10");

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('data.0.id', $latestMovement->id);
        $response->assertJsonPath('data.1.id', $olderMovement->id);
        $response->assertJsonPath('data.0.sku', $sku);
    }

    /**
     * Ensure unknown SKUs return an empty movement collection.
     */
    public function test_it_returns_empty_results_for_unknown_sku(): void
    {
        $response = $this->getJson('/api/inventory/UNKNOWN-SKU/movements');

        $response->assertOk();
        $response->assertJsonCount(0, 'data');
        $response->assertJsonPath('meta.total', 0);
    }

    /**
     * Ensure inventory movement pagination respects per_page.
     */
    public function test_it_paginates_inventory_movements(): void
    {
        $sku = 'SKU-5002';

        /** @var Order $order */
        $order = Order::factory()->withSku($sku)->withQuantity(1)->create();

        InventoryMovement::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->reserve()
            ->state(['created_at' => now()->subMinute()])
            ->create();

        /** @var InventoryMovement $latestMovement */
        $latestMovement = InventoryMovement::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->restock()
            ->state(['created_at' => now()])
            ->create();

        $response = $this->getJson("/api/inventory/{$sku}/movements?per_page=1");

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $latestMovement->id);
        $response->assertJsonPath('meta.total', 2);
        $response->assertJsonPath('meta.per_page', 1);
    }
}
