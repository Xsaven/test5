<?php

namespace Database\Factories;

use App\Models\Inventory;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryFactory extends Factory
{
    protected $model = Inventory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => $this->faker->bothify('SKU-###'),
            'quantity' => $this->faker->numberBetween(0, 200),
        ];
    }

    /**
     * @param  string  $sku
     * @return static
     */
    public function withSku(string $sku): static
    {
        return $this->state(fn (array $attributes) => [
            'sku' => $sku,
        ]);
    }

    /**
     * @param  int  $quantity
     * @return static
     */
    public function withQuantity(int $quantity): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => $quantity,
        ]);
    }

    /**
     * @param  int  $quantity
     * @return static
     */
    public function sufficientStock(int $quantity = 50): static
    {
        return $this->withQuantity($quantity);
    }

    /**
     * @param  int  $quantity
     * @return static
     */
    public function insufficientStock(int $quantity = 2): static
    {
        return $this->withQuantity($quantity);
    }
}
