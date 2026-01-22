<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SupplierReservationStatus;
use Database\Factories\SupplierReservationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property string $sku
 * @property int $quantity
 * @property SupplierReservationStatus $status
 * @property string|null $supplier_reference
 * @property int $status_check_attempts
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class SupplierReservation extends Model
{
    /**
     * @use HasFactory<SupplierReservationFactory>
     */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'sku',
        'quantity',
        'status',
        'supplier_reference',
        'status_check_attempts',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => SupplierReservationStatus::class,
        'quantity' => 'integer',
        'status_check_attempts' => 'integer',
    ];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
