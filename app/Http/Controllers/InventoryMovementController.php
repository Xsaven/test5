<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\IndexInventoryMovementsRequest;
use App\Http\Resources\InventoryMovementResource;
use App\Models\InventoryMovement;
use Illuminate\Http\JsonResponse;

/**
 * Handle inventory movement history retrieval.
 */
class InventoryMovementController extends Controller
{
    /**
     * Return paginated inventory movements for a given SKU.
     *
     * @param IndexInventoryMovementsRequest $request
     * @param string $sku
     * @return JsonResponse
     */
    public function index(IndexInventoryMovementsRequest $request, string $sku): JsonResponse
    {
        $movements = InventoryMovement::query()
            ->where('sku', $sku)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($request->perPage());

        return InventoryMovementResource::collection($movements)
            ->response();
    }
}
