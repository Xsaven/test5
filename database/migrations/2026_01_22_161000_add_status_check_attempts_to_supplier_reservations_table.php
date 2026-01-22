<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('supplier_reservations', function (Blueprint $table) {
            $table->unsignedTinyInteger('status_check_attempts')->default(0)->after('supplier_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('supplier_reservations', function (Blueprint $table) {
            $table->dropColumn('status_check_attempts');
        });
    }
};
