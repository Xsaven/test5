<?php

use App\Enums\SupplierReservationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('supplier_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('sku')->index();
            $table->unsignedInteger('quantity');
            $table->enum('status', array_map(
                static fn (SupplierReservationStatus $status): string => $status->value,
                SupplierReservationStatus::cases()
            ));
            $table->string('supplier_reference')->nullable()->index();
            $table->timestamps();
            $table->unique('order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_reservations');
    }
};
