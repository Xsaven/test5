<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderShowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ensure an order can be retrieved by id.
     */
    public function test_it_returns_an_order_resource(): void
    {
        /** @var Order $order */
        $order = Order::factory()
            ->withSku('SKU-6001')
            ->withQuantity(3)
            ->reserved()
            ->create();

        $response = $this->getJson("/api/orders/{$order->id}");

        $response->assertOk();
        $response->assertJsonPath('data.id', $order->id);
        $response->assertJsonPath('data.sku', 'SKU-6001');
        $response->assertJsonPath('data.quantity', 3);
        $response->assertJsonPath('data.status', OrderStatus::Reserved->value);
    }

    /**
     * Ensure missing orders return a 404 response.
     */
    public function test_it_returns_not_found_for_missing_order(): void
    {
        $response = $this->getJson('/api/orders/999999');

        $response->assertNotFound();
    }
}
