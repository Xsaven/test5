<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryMovementType: string
{
    case Reserve = 'reserve';
    case Restock = 'restock';
}
