<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\SupplierReservation;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $sufficientSku = 'SKU-100';
        $insufficientSku = 'SKU-200';
        $supplierFlowSku = 'SKU-300';

        Inventory::factory()
            ->withSku($sufficientSku)
            ->sufficientStock(50)
            ->create();

        $sufficientOrder = Order::factory()
            ->withSku($sufficientSku)
            ->withQuantity(10)
            ->reserved()
            ->create();

        InventoryMovement::factory()
            ->withSku($sufficientSku)
            ->reserve()
            ->withQuantityDelta(-10)
            ->forOrder($sufficientOrder)
            ->create();

        Inventory::factory()
            ->withSku($insufficientSku)
            ->insufficientStock(2)
            ->create();

        $awaitingOrder = Order::factory()
            ->withSku($insufficientSku)
            ->withQuantity(10)
            ->awaitingRestock()
            ->create();

        SupplierReservation::factory()
            ->forOrder($awaitingOrder)
            ->withSku($insufficientSku)
            ->requested()
            ->create();

        Inventory::factory()
            ->withSku($supplierFlowSku)
            ->withQuantity(0)
            ->create();

        $supplierFlowOrder = Order::factory()
            ->withSku($supplierFlowSku)
            ->withQuantity(10)
            ->reserved()
            ->create();

        SupplierReservation::factory()
            ->forOrder($supplierFlowOrder)
            ->withSku($supplierFlowSku)
            ->ok()
            ->create();

        InventoryMovement::factory()
            ->withSku($supplierFlowSku)
            ->restock()
            ->withQuantityDelta(10)
            ->create();

        InventoryMovement::factory()
            ->withSku($supplierFlowSku)
            ->reserve()
            ->withQuantityDelta(-10)
            ->forOrder($supplierFlowOrder)
            ->create();
    }
}
