<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->decimal('driver_commission_distance_km', 8, 3)->nullable();
            $table->decimal('driver_commission_rate_per_km', 8, 2)->nullable();
            $table->decimal('driver_commission_amount', 10, 2)->nullable();
            $table->timestamp('driver_commission_earned_at')->nullable();
            $table->timestamp('driver_commission_paid_at')->nullable();
            $table->foreignId('driver_commission_paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('driver_commission_payment_reference', 120)->nullable();
            $table->index(['driver_commission_paid_at', 'driver_commission_earned_at'], 'shipments_driver_commission_payout_index');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropForeign(['driver_commission_paid_by']);
            $table->dropIndex('shipments_driver_commission_payout_index');
            $table->dropColumn([
                'driver_commission_distance_km',
                'driver_commission_rate_per_km',
                'driver_commission_amount',
                'driver_commission_earned_at',
                'driver_commission_paid_at',
                'driver_commission_paid_by',
                'driver_commission_payment_reference',
            ]);
        });
    }
};
