<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => $this->faker->bothify('SKU-###'),
            'quantity' => $this->faker->numberBetween(1, 50),
            'status' => OrderStatus::Pending,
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
     * @return static
     */
    public function reserved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Reserved,
        ]);
    }

    /**
     * @return static
     */
    public function awaitingRestock(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::AwaitingRestock,
        ]);
    }

    /**
     * @return static
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Failed,
        ]);
    }
}
