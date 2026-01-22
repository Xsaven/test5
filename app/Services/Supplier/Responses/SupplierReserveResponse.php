<?php

declare(strict_types=1);

namespace App\Services\Supplier\Responses;

/**
 * Data transfer object for supplier reservation responses.
 *
 * @property bool $accepted
 * @property string|null $reference
 */
final readonly class SupplierReserveResponse
{
    public function __construct(
        public bool $accepted,
        public ?string $reference,
    ) {
    }
}
