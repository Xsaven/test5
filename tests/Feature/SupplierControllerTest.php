<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SupplierControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ensure supplier reserve responses include a reference.
     */
    public function test_it_reserves_and_returns_reference(): void
    {
        $response = $this->postJson('/api/supplier/reserve', [
            'sku' => 'SKU-8001',
            'quantity' => 3,
        ]);

        $response->assertOk();
        $response->assertJsonPath('accepted', true);
        $response->assertJsonPath('sku', 'SKU-8001');
        $response->assertJsonPath('quantity', 3);

        $reference = $response->json('reference');
        $this->assertIsString($reference);
        $this->assertNotEmpty($reference);
    }

    /**
     * Ensure supplier reserve validates payload.
     */
    public function test_it_validates_supplier_reserve_request(): void
    {
        $response = $this->postJson('/api/supplier/reserve', [
            'sku' => '',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['sku', 'quantity']);
    }

    /**
     * Ensure supplier status returns cached outcome when present.
     */
    public function test_it_returns_cached_supplier_status(): void
    {
        $reference = 'SUP-OK01';

        Cache::put("supplier:{$reference}", ['outcome' => 'ok'], now()->addMinutes(10));

        $response = $this->getJson("/api/supplier/status/{$reference}");

        $response->assertOk();
        $response->assertJsonPath('reference', $reference);
        $response->assertJsonPath('status', 'ok');
    }

    /**
     * Ensure unknown references return a 404 response.
     */
    public function test_it_returns_not_found_for_unknown_reference(): void
    {
        $response = $this->getJson('/api/supplier/status/SUP-MISSING');

        $response->assertNotFound();
        $response->assertJsonPath('status', 'fail');
    }
}
