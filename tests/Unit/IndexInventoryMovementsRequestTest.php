<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\IndexInventoryMovementsRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IndexInventoryMovementsRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ensure per_page parameter accepts valid integers within bounds.
     */
    public function test_it_validates_per_page_parameter(): void
    {
        $request = new IndexInventoryMovementsRequest();
        $rules = $request->rules();

        $validator = Validator::make(['per_page' => 25], $rules);

        $this->assertTrue($validator->passes());
    }

    /**
     * Ensure per_page defaults to 50 when not provided.
     */
    public function test_it_uses_default_per_page_when_not_provided(): void
    {
        $request = IndexInventoryMovementsRequest::create('/api/inventory/SKU-TEST/movements', 'GET');

        $this->assertSame(50, $request->perPage());
    }

    /**
     * Ensure per_page rejects values below 1.
     */
    public function test_it_rejects_per_page_below_minimum(): void
    {
        $request = new IndexInventoryMovementsRequest();
        $rules = $request->rules();

        $validator = Validator::make(['per_page' => 0], $rules);

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('per_page'));
    }

    /**
     * Ensure per_page rejects values above 100.
     */
    public function test_it_rejects_per_page_above_maximum(): void
    {
        $request = new IndexInventoryMovementsRequest();
        $rules = $request->rules();

        $validator = Validator::make(['per_page' => 101], $rules);

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('per_page'));
    }
}
