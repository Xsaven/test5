<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderRequestValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ensure sku is required when creating orders.
     */
    public function test_it_requires_sku(): void
    {
        $response = $this->postJson('/api/order', [
            'quantity' => 1,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['sku']);
    }

    /**
     * Ensure quantity or qty is required.
     */
    public function test_it_requires_quantity_or_qty(): void
    {
        $response = $this->postJson('/api/order', [
            'sku' => 'SKU-7001',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['quantity', 'qty']);
    }

    /**
     * Ensure quantities must be positive integers.
     */
    public function test_it_rejects_invalid_quantity(): void
    {
        $response = $this->postJson('/api/order', [
            'sku' => 'SKU-7002',
            'quantity' => 0,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['quantity']);
    }
}
