<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Events\OrderCreated;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Handle order creation and retrieval endpoints.
 */
class OrderController extends Controller
{
    /**
     * Create a new order and dispatch reservation processing.
     *
     * @param StoreOrderRequest $request
     * @return JsonResponse
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = DB::transaction(function () use ($request): Order {
            $data = $request->validated();
            $quantity = $data['quantity'] ?? $data['qty'];

            $order = Order::create([
                'sku' => $data['sku'],
                'quantity' => $quantity,
                'status' => OrderStatus::Pending,
            ]);

            OrderCreated::dispatch($order);

            return $order;
        });

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Return a single order resource.
     *
     * @param Order $order
     * @return JsonResponse
     */
    public function show(Order $order): JsonResponse
    {
        return (new OrderResource($order))
            ->response();
    }
}
