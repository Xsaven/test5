<?php

namespace Database\Factories;

use App\Enums\SupplierReservationStatus;
use App\Models\Order;
use App\Models\SupplierReservation;
use Illuminate\Database\Eloquent\Factories\Factory;

class SupplierReservationFactory extends Factory
{
    protected $model = SupplierReservation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'sku' => $this->faker->bothify('SKU-###'),
            'quantity' => $this->faker->numberBetween(1, 50),
            'status' => $this->faker->randomElement(SupplierReservationStatus::cases()),
            'supplier_reference' => $this->faker->optional()->bothify('SUP-####'),
            'status_check_attempts' => 0,
        ];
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
     * @return static
     */
    public function requested(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SupplierReservationStatus::Requested,
            'supplier_reference' => null,
        ]);
    }

    /**
     * @param  string|null  $reference
     * @return static
     */
    public function accepted(?string $reference = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SupplierReservationStatus::Accepted,
            'supplier_reference' => $reference ?? $this->faker->bothify('SUP-####'),
        ]);
    }

    /**
     * @param  string|null  $reference
     * @return static
     */
    public function ok(?string $reference = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SupplierReservationStatus::Ok,
            'supplier_reference' => $reference ?? $this->faker->bothify('SUP-####'),
        ]);
    }

    /**
     * @return static
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SupplierReservationStatus::Failed,
        ]);
    }
}
