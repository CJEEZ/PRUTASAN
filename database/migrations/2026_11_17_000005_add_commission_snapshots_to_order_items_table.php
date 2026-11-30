<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->decimal('commission_rate', 5, 2)->default('10.00')->after('subtotal');
            $table->decimal('commission_amount', 12, 2)->default('0.00')->after('commission_rate');
        });

        DB::table('order_items')->update([
            'commission_amount' => DB::raw('ROUND(subtotal * 0.10, 2)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['commission_rate', 'commission_amount']);
        });
    }
};
