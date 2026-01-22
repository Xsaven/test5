<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\SupplierReservationStatus;
use App\Models\Order;
use App\Models\SupplierReservation;
use App\Services\Supplier\SupplierClient;
use App\Services\Supplier\SupplierReservationInventoryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Polls the supplier API and updates reservation and order state.
 */
class CheckSupplierReservationStatus implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $reservationId)
    {
    }

    /**
     * Check the supplier status and apply the appropriate order updates.
     */
    public function handle(
        SupplierClient $supplierClient,
        SupplierReservationInventoryService $inventoryService,
    ): void {
        DB::transaction(function () use ($supplierClient, $inventoryService): void {
            $reservation = $this->loadReservation();

            if ($reservation === null) {
                return;
            }

            $order = $this->loadOrder($reservation);

            if ($order === null) {
                return;
            }

            $this->applyStatus($supplierClient, $inventoryService, $reservation, $order);
        });
    }

    /**
     * Handle delayed supplier response and schedule a retry if allowed.
     */
    private function handleDelay(SupplierReservation $reservation, Order $order): void
    {
        $reservation->status_check_attempts++;

        if ($reservation->status_check_attempts > 2) {
            $this->markFailed($reservation, $order);

            return;
        }

        $reservation->status = SupplierReservationStatus::Delayed;
        $reservation->save();

        $this->release(15);
    }

    /**
     * Mark the supplier reservation as failed and fail the order.
     */
    private function markFailed(SupplierReservation $reservation, Order $order): void
    {
        $reservation->status = SupplierReservationStatus::Failed;
        $reservation->save();

        $order->status = OrderStatus::Failed;
        $order->save();
    }

    /**
     * Load the reservation with relevant checks and a row lock.
     */
    private function loadReservation(): ?SupplierReservation
    {
        $reservation = SupplierReservation::query()->lockForUpdate()->find($this->reservationId);

        if ($reservation === null) {
            return null;
        }

        if ($reservation->supplier_reference === null) {
            return null;
        }

        if (in_array($reservation->status, [SupplierReservationStatus::Ok, SupplierReservationStatus::Failed], true)) {
            return null;
        }

        return $reservation;
    }

    /**
     * Load the associated order with a row lock.
     */
    private function loadOrder(SupplierReservation $reservation): ?Order
    {
        return Order::query()->lockForUpdate()->find($reservation->order_id);
    }

    /**
     * Apply the supplier status to the reservation and order state.
     */
    private function applyStatus(
        SupplierClient $supplierClient,
        SupplierReservationInventoryService $inventoryService,
        SupplierReservation $reservation,
        Order $order,
    ): void {
        $reference = $reservation->supplier_reference;

        if ($reference === null) {
            return;
        }

        $response = $supplierClient->status($reference);

        match ($response->status) {
            SupplierReservationStatus::Ok => $inventoryService->applyDelivery($reservation, $order),
            SupplierReservationStatus::Delayed => $this->handleDelay($reservation, $order),
            default => $this->markFailed($reservation, $order),
        };
    }

}
