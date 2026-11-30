<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->decimal('driver_commission_basis_amount', 12, 2)->nullable();
            $table->decimal('driver_commission_rate_percent', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn([
                'driver_commission_basis_amount',
                'driver_commission_rate_percent',
            ]);
        });
    }
};
