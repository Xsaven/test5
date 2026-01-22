<?php

use App\Http\Controllers\InventoryMovementController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SupplierController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', fn (Request $request) => $request->user())->middleware('auth:sanctum');

Route::post('/order', [OrderController::class, 'store']);
Route::get('/orders/{order}', [OrderController::class, 'show']);
Route::get('/inventory/{sku}/movements', [InventoryMovementController::class, 'index']);
Route::post('/supplier/reserve', [SupplierController::class, 'reserve']);
Route::get('/supplier/status/{reference}', [SupplierController::class, 'status']);
