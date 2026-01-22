<?php

namespace Database\Factories;

use App\Enums\InventoryMovementType;
use App\Models\Order;
use App\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryMovementFactory extends Factory
{
    protected $model = InventoryMovement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => $this->faker->bothify('SKU-###'),
            'type' => $this->faker->randomElement(InventoryMovementType::cases()),
            'quantity_delta' => $this->faker->numberBetween(-20, 20),
            'order_id' => null,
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
     * @param  int  $quantityDelta
     * @return static
     */
    public function withQuantityDelta(int $quantityDelta): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity_delta' => $quantityDelta,
        ]);
    }

    /**
     * @param  \App\Models\Order  $order
     * @return static
     */
    public function forOrder(Order $order): static
    {
        return $this->state(fn (array $attributes) => [
            'order_id' => $order->id,
        ]);
    }

    /**
     * @return static
     */
    public function reserve(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InventoryMovementType::Reserve,
            'quantity_delta' => -abs($attributes['quantity_delta'] ?? $this->faker->numberBetween(1, 20)),
        ]);
    }

    /**
     * @return static
     */
    public function restock(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InventoryMovementType::Restock,
            'quantity_delta' => abs($attributes['quantity_delta'] ?? $this->faker->numberBetween(1, 20)),
        ]);
    }
}
