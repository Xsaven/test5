<?php

declare(strict_types=1);

namespace App\Services\Supplier\Responses;

use App\Enums\SupplierReservationStatus;

/**
 * Data transfer object for supplier status responses.
 *
 * @property SupplierReservationStatus $status
 * @property string $reference
 */
final readonly class SupplierStatusResponse
{
    public function __construct(
        public SupplierReservationStatus $status,
        public string $reference,
    ) {
    }
}
