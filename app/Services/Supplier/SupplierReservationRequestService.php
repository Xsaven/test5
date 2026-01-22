<?php

declare(strict_types=1);

namespace App\Services\Supplier;

use App\Enums\OrderStatus;
use App\Enums\SupplierReservationStatus;
use App\Jobs\CheckSupplierReservationStatus;
use App\Models\Order;
use App\Models\SupplierReservation;
use App\Services\Supplier\Responses\SupplierReserveResponse;

/**
 * Handles supplier reservation requests for out-of-stock orders.
 */
final class SupplierReservationRequestService
{
    /**
     * Request a supplier reservation for the provided order.
     */
    public function requestForOrder(Order $order, SupplierClient $supplierClient): void
    {
        $reservation = $this->getOrCreateReservation($order);

        if ($this->shouldSkipSupplierRequest($reservation)) {
            return;
        }

        $response = $supplierClient->reserve($order->sku, $order->quantity);
        $reference = $this->extractReference($response);

        if ($reference === null) {
            $this->failSupplierReservation($reservation, $order);

            return;
        }

        $this->acceptSupplierReservation($reservation, $reference);
        $this->scheduleStatusCheck($reservation);
    }

    private function getOrCreateReservation(Order $order): SupplierReservation
    {
        return SupplierReservation::query()->firstOrCreate(
            ['order_id' => $order->id],
            [
                'sku' => $order->sku,
                'quantity' => $order->quantity,
                'status' => SupplierReservationStatus::Requested,
            ]
        );
    }

    private function shouldSkipSupplierRequest(SupplierReservation $reservation): bool
    {
        return $reservation->supplier_reference !== null
            || $reservation->status !== SupplierReservationStatus::Requested;
    }

    private function extractReference(SupplierReserveResponse $response): ?string
    {
        if (! $response->accepted) {
            return null;
        }

        return $response->reference;
    }

    private function acceptSupplierReservation(SupplierReservation $reservation, string $reference): void
    {
        $reservation->status = SupplierReservationStatus::Accepted;
        $reservation->supplier_reference = $reference;
        $reservation->save();
    }

    private function failSupplierReservation(SupplierReservation $reservation, Order $order): void
    {
        $reservation->status = SupplierReservationStatus::Failed;
        $reservation->save();

        $order->status = OrderStatus::Failed;
        $order->save();
    }

    private function scheduleStatusCheck(SupplierReservation $reservation): void
    {
        CheckSupplierReservationStatus::dispatch($reservation->id)->delay(now()->addSeconds(15));
    }
}
