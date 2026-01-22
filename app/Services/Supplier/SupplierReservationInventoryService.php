<?php

declare(strict_types=1);

namespace App\Services\Supplier;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\SupplierReservationStatus;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\SupplierReservation;

/**
 * Updates inventory and order state once supplier delivery is confirmed.
 */
final class SupplierReservationInventoryService
{
    /**
     * Apply inventory movements and mark order/reservation as reserved.
     */
    public function applyDelivery(SupplierReservation $reservation, Order $order): void
    {
        $inventory = $this->getOrCreateInventory($reservation);

        $this->restockInventory($inventory, $reservation, $order);
        $this->reserveInventory($inventory, $reservation, $order);

        $order->status = OrderStatus::Reserved;
        $order->save();

        $reservation->status = SupplierReservationStatus::Ok;
        $reservation->save();
    }

    private function getOrCreateInventory(SupplierReservation $reservation): Inventory
    {
        $inventory = Inventory::query()
            ->where('sku', $reservation->sku)
            ->lockForUpdate()
            ->first();

        if ($inventory !== null) {
            return $inventory;
        }

        return Inventory::create([
            'sku' => $reservation->sku,
            'quantity' => 0,
        ]);
    }

    private function restockInventory(Inventory $inventory, SupplierReservation $reservation, Order $order): void
    {
        $inventory->quantity += $reservation->quantity;
        $inventory->save();

        InventoryMovement::create([
            'sku' => $reservation->sku,
            'type' => InventoryMovementType::Restock,
            'quantity_delta' => $reservation->quantity,
            'order_id' => $order->id,
        ]);
    }

    private function reserveInventory(Inventory $inventory, SupplierReservation $reservation, Order $order): void
    {
        $inventory->quantity -= $reservation->quantity;
        $inventory->save();

        InventoryMovement::create([
            'sku' => $reservation->sku,
            'type' => InventoryMovementType::Reserve,
            'quantity_delta' => -$reservation->quantity,
            'order_id' => $order->id,
        ]);
    }
}
