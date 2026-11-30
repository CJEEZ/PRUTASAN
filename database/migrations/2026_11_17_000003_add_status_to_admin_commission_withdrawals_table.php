<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_commission_withdrawals', function (Blueprint $table): void {
            $table->string('status')->default('paid')->after('amount');
            $table->timestamp('processed_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('admin_commission_withdrawals')
            ->whereNull('processed_at')
            ->update(['processed_at' => DB::raw('created_at')]);

        Schema::table('admin_commission_withdrawals', function (Blueprint $table): void {
            $table->dropColumn('status');
            $table->timestamp('processed_at')->nullable(false)->change();
        });
    }
};
