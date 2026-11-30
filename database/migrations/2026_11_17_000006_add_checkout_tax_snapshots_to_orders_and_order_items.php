<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->decimal('tax_amount', 12, 2)->default('0.00');
            $table->boolean('tax_shipping')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->decimal('tax_rate', 5, 2)->default('0.00');
            $table->decimal('tax_amount', 12, 2)->default('0.00');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['tax_rate', 'tax_amount']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['commission_rate', 'tax_rate', 'tax_amount', 'tax_shipping']);
        });
    }
};
