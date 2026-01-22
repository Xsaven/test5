<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\SupplierReservationStatus;
use App\Jobs\CheckSupplierReservationStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\SupplierReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CheckSupplierReservationStatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Configure the supplier client to use fake responses during tests.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supplier.fake' => true,
        ]);
    }

    /**
     * Ensure delayed reservations fail after the maximum retry attempts.
     */
    public function test_it_marks_reservation_failed_after_exceeding_retry_limit(): void
    {
        $sku = 'SKU-3001';
        $quantity = 3;

        /** @var Order $order */
        $order = Order::factory()
            ->withSku($sku)
            ->withQuantity($quantity)
            ->awaitingRestock()
            ->create();

        /** @var SupplierReservation $reservation */
        $reservation = SupplierReservation::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->accepted()
            ->state([
                'quantity' => $quantity,
                'status_check_attempts' => 2,
            ])
            ->create();

        $supplierReference = (string) $reservation->supplier_reference;

        Cache::put(
            "supplier:{$supplierReference}",
            ['status' => 'delayed', 'sku' => $sku, 'quantity' => $quantity],
            now()->addMinutes(10)
        );

        Bus::dispatchSync(new CheckSupplierReservationStatus($reservation->id));

        $order->refresh();
        $reservation->refresh();

        $this->assertSame(OrderStatus::Failed, $order->status);
        $this->assertSame(SupplierReservationStatus::Failed, $reservation->status);

        $this->assertDatabaseMissing('inventory_movements', [
            'sku' => $sku,
            'order_id' => $order->id,
        ]);
    }

    /**
     * Ensure an ok supplier response restocks, reserves, and updates order state.
     */
    public function test_it_applies_delivery_when_supplier_returns_ok(): void
    {
        $sku = 'SKU-3002';
        $quantity = 5;

        /** @var Order $order */
        $order = Order::factory()
            ->withSku($sku)
            ->withQuantity($quantity)
            ->awaitingRestock()
            ->create();

        /** @var SupplierReservation $reservation */
        $reservation = SupplierReservation::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->accepted()
            ->state(['quantity' => $quantity])
            ->create();

        $supplierReference = (string) $reservation->supplier_reference;

        /** @var Inventory $inventory */
        $inventory = Inventory::factory()
            ->withSku($sku)
            ->withQuantity(2)
            ->create();

        Cache::put(
            "supplier:{$supplierReference}",
            ['status' => 'ok', 'sku' => $sku, 'quantity' => $quantity],
            now()->addMinutes(10)
        );

        Bus::dispatchSync(new CheckSupplierReservationStatus($reservation->id));

        $order->refresh();
        $reservation->refresh();
        $inventory->refresh();

        $this->assertSame(OrderStatus::Reserved, $order->status);
        $this->assertSame(SupplierReservationStatus::Ok, $reservation->status);
        $this->assertSame(2, $inventory->quantity);

        $this->assertDatabaseHas('inventory_movements', [
            'sku' => $sku,
            'type' => InventoryMovementType::Restock->value,
            'quantity_delta' => $quantity,
            'order_id' => $order->id,
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'sku' => $sku,
            'type' => InventoryMovementType::Reserve->value,
            'quantity_delta' => -$quantity,
            'order_id' => $order->id,
        ]);
    }

    /**
     * Ensure delayed responses increment attempts and keep awaiting restock status.
     */
    public function test_it_retries_delayed_response_on_first_attempt(): void
    {
        $sku = 'SKU-3003';
        $quantity = 4;

        /** @var Order $order */
        $order = Order::factory()
            ->withSku($sku)
            ->withQuantity($quantity)
            ->awaitingRestock()
            ->create();

        /** @var SupplierReservation $reservation */
        $reservation = SupplierReservation::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->accepted()
            ->state([
                'quantity' => $quantity,
                'status_check_attempts' => 0,
            ])
            ->create();

        $supplierReference = (string) $reservation->supplier_reference;

        Cache::put(
            "supplier:{$supplierReference}",
            ['status' => 'delayed', 'sku' => $sku, 'quantity' => $quantity],
            now()->addMinutes(10)
        );

        Bus::dispatchSync(new CheckSupplierReservationStatus($reservation->id));

        $order->refresh();
        $reservation->refresh();

        $this->assertSame(OrderStatus::AwaitingRestock, $order->status);
        $this->assertSame(SupplierReservationStatus::Delayed, $reservation->status);
        $this->assertSame(1, $reservation->status_check_attempts);
    }

    /**
     * Ensure delayed responses increment attempts on subsequent retries.
     */
    public function test_it_retries_delayed_response_on_second_attempt(): void
    {
        $sku = 'SKU-3004';
        $quantity = 4;

        /** @var Order $order */
        $order = Order::factory()
            ->withSku($sku)
            ->withQuantity($quantity)
            ->awaitingRestock()
            ->create();

        /** @var SupplierReservation $reservation */
        $reservation = SupplierReservation::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->accepted()
            ->state([
                'quantity' => $quantity,
                'status_check_attempts' => 1,
            ])
            ->create();

        $supplierReference = (string) $reservation->supplier_reference;

        Cache::put(
            "supplier:{$supplierReference}",
            ['status' => 'delayed', 'sku' => $sku, 'quantity' => $quantity],
            now()->addMinutes(10)
        );

        Bus::dispatchSync(new CheckSupplierReservationStatus($reservation->id));

        $order->refresh();
        $reservation->refresh();

        $this->assertSame(OrderStatus::AwaitingRestock, $order->status);
        $this->assertSame(SupplierReservationStatus::Delayed, $reservation->status);
        $this->assertSame(2, $reservation->status_check_attempts);
    }

    /**
     * Ensure fail responses mark the reservation and order as failed.
     */
    public function test_it_marks_reservation_failed_when_supplier_returns_fail(): void
    {
        $sku = 'SKU-3005';
        $quantity = 2;

        /** @var Order $order */
        $order = Order::factory()
            ->withSku($sku)
            ->withQuantity($quantity)
            ->awaitingRestock()
            ->create();

        /** @var SupplierReservation $reservation */
        $reservation = SupplierReservation::factory()
            ->forOrder($order)
            ->withSku($sku)
            ->accepted()
            ->state(['quantity' => $quantity])
            ->create();

        $supplierReference = (string) $reservation->supplier_reference;

        Cache::put(
            "supplier:{$supplierReference}",
            ['status' => 'fail', 'sku' => $sku, 'quantity' => $quantity],
            now()->addMinutes(10)
        );

        Bus::dispatchSync(new CheckSupplierReservationStatus($reservation->id));

        $order->refresh();
        $reservation->refresh();

        $this->assertSame(OrderStatus::Failed, $order->status);
        $this->assertSame(SupplierReservationStatus::Failed, $reservation->status);
    }
}
