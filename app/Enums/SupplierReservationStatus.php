<?php

declare(strict_types=1);

namespace App\Enums;

enum SupplierReservationStatus: string
{
    case Requested = 'requested';
    case Accepted = 'accepted';
    case Ok = 'ok';
    case Delayed = 'delayed';
    case Failed = 'failed';
}
