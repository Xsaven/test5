<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Services\Supplier\SupplierClient;
use App\Services\Supplier\SupplierReservationRequestService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Reserve inventory for a newly created order or request supplier restock.
 */
class ReserveInventoryForOrder implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $orderId)
    {
    }

    /**
     * Execute the reservation workflow.
     *
     * @param SupplierClient $supplierClient
     * @param SupplierReservationRequestService $reservationRequestService
     * @return void
     */
    public function handle(
        SupplierClient $supplierClient,
        SupplierReservationRequestService $reservationRequestService,
    ): void {
        DB::transaction(function () use ($supplierClient, $reservationRequestService): void {
            $order = $this->lockOrder();

            if ($order === null || ! $this->isReservable($order)) {
                return;
            }

            $inventory = $this->lockInventory($order->sku);

            if ($inventory === null || (int) $inventory->quantity < (int) $order->quantity) {
                $this->markAwaitingRestock($order, $reservationRequestService, $supplierClient);

                return;
            }

            $this->reserveInStock($order, $inventory);
        });
    }

    /**
     * Lock and load the order for reservation processing.
     *
     * @return Order|null
     */
    private function lockOrder(): ?Order
    {
        return Order::query()->lockForUpdate()->find($this->orderId);
    }

    /**
     * Confirm the order can be reserved now.
     *
     * @param Order $order
     * @return bool
     */
    private function isReservable(Order $order): bool
    {
        return $order->status === OrderStatus::Pending;
    }

    /**
     * Lock the inventory row for the SKU.
     *
     * @param string $sku
     * @return Inventory|null
     */
    private function lockInventory(string $sku): ?Inventory
    {
        return Inventory::query()
            ->where('sku', $sku)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Flag the order for restock and request supplier reservation.
     *
     * @param Order $order
     * @param SupplierReservationRequestService $reservationRequestService
     * @param SupplierClient $supplierClient
     * @return void
     */
    private function markAwaitingRestock(
        Order $order,
        SupplierReservationRequestService $reservationRequestService,
        SupplierClient $supplierClient,
    ): void {
        Order::query()->whereKey($order->id)->update([
            'status' => OrderStatus::AwaitingRestock->value,
        ]);

        $order->refresh();

        $reservationRequestService->requestForOrder($order, $supplierClient);
    }

    /**
     * Deduct stock, set status, and record movement.
     *
     * @param Order $order
     * @param Inventory $inventory
     * @return void
     */
    private function reserveInStock(Order $order, Inventory $inventory): void
    {
        $inventory->quantity -= $order->quantity;
        $inventory->save();

        $order->status = OrderStatus::Reserved;
        $order->save();

        $this->recordMovement($order);
    }

    /**
     * Record the reservation movement for inventory tracking.
     *
     * @param Order $order
     * @return void
     */
    private function recordMovement(Order $order): void
    {
        InventoryMovement::create([
            'sku' => $order->sku,
            'type' => InventoryMovementType::Reserve,
            'quantity_delta' => -$order->quantity,
            'order_id' => $order->id,
        ]);
    }
}
