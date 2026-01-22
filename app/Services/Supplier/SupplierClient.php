<?php

declare(strict_types=1);

namespace App\Services\Supplier;

use App\Enums\SupplierReservationStatus;
use App\Services\Supplier\Responses\SupplierReserveResponse;
use App\Services\Supplier\Responses\SupplierStatusResponse;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Provides supplier reservation and status integration.
 */
final class SupplierClient
{
    /**
     * Request a supplier reservation for the given SKU and quantity.
     *
     * @param string $sku
     * @param int $quantity
     * @return SupplierReserveResponse
     */
    public function reserve(string $sku, int $quantity): SupplierReserveResponse
    {
        if ($this->isFake()) {
            return $this->fakeReserve($sku, $quantity);
        }

        $response = $this->client()->post('/supplier/reserve', [
            'sku' => $sku,
            'quantity' => $quantity,
        ]);

        if (! $response->ok()) {
            return new SupplierReserveResponse(false, null);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return new SupplierReserveResponse(false, null);
        }

        $accepted = $payload['accepted'] ?? false;
        $reference = $payload['reference'] ?? null;

        $acceptedValue = is_bool($accepted) ? $accepted : (bool) $accepted;
        $referenceValue = is_string($reference) ? $reference : null;

        return new SupplierReserveResponse($acceptedValue, $referenceValue);
    }

    /**
     * Retrieve the supplier delivery status for a reservation reference.
     *
     * @param string $reference
     * @return SupplierStatusResponse
     */
    public function status(string $reference): SupplierStatusResponse
    {
        if ($this->isFake()) {
            return $this->fakeStatus($reference);
        }

        $response = $this->client()->get("/supplier/status/{$reference}");

        if (! $response->ok()) {
            return new SupplierStatusResponse(SupplierReservationStatus::Failed, $reference);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return new SupplierStatusResponse(SupplierReservationStatus::Failed, $reference);
        }

        $statusValue = $payload['status'] ?? '';

        if (! is_string($statusValue)) {
            $statusValue = '';
        }

        $status = $this->mapStatus($statusValue);

        return new SupplierStatusResponse($status, $reference);
    }

    /**
     * @param string $sku
     * @param int $quantity
     * @return SupplierReserveResponse
     */
    private function fakeReserve(string $sku, int $quantity): SupplierReserveResponse
    {
        $reference = Str::upper('SUP-' . Str::random(8));
        $outcome = $this->resolveOutcome();

        Cache::put(
            $this->cacheKey($reference),
            [
                'outcome' => $outcome,
                'sku' => $sku,
                'quantity' => $quantity,
            ],
            now()->addHour(),
        );

        return new SupplierReserveResponse($outcome !== 'fail', $reference);
    }

    /**
     * @param string $reference
     * @return SupplierStatusResponse
     */
    private function fakeStatus(string $reference): SupplierStatusResponse
    {
        $payload = Cache::get($this->cacheKey($reference));

        if (! is_array($payload)) {
            return new SupplierStatusResponse(SupplierReservationStatus::Failed, $reference);
        }

        $statusValue = $payload['status'] ?? $payload['outcome'] ?? 'fail';

        if (! is_string($statusValue)) {
            $statusValue = 'fail';
        }

        $status = $this->mapStatus($statusValue);

        return new SupplierStatusResponse($status, $reference);
    }

    /**
     * @param string $status
     * @return SupplierReservationStatus
     */
    private function mapStatus(string $status): SupplierReservationStatus
    {
        return match ($status) {
            'ok' => SupplierReservationStatus::Ok,
            'delayed' => SupplierReservationStatus::Delayed,
            default => SupplierReservationStatus::Failed,
        };
    }

    /**
     * @param string $reference
     * @return string
     */
    private function cacheKey(string $reference): string
    {
        return "supplier:{$reference}";
    }

    /**
     * @return bool
     */
    private function isFake(): bool
    {
        return (bool) config('services.supplier.fake', true);
    }

    /**
     * @return string
     */
    private function resolveOutcome(): string
    {
        $outcome = config('services.supplier.fake_outcome', 'ok');

        return is_string($outcome) ? $outcome : 'ok';
    }

    /**
     * @return int
     */
    private function resolveTimeout(): int
    {
        $timeout = config('services.supplier.timeout', 5);

        return is_numeric($timeout) ? (int) $timeout : 5;
    }

    /**
     * @return string
     */
    private function resolveBaseUrl(): string
    {
        $baseUrl = config('services.supplier.base_url', config('app.url'));

        return is_string($baseUrl) ? $baseUrl : '';
    }

    /**
     * @return PendingRequest
     */
    private function client(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout($this->resolveTimeout())
            ->baseUrl($this->resolveBaseUrl());
    }
}
