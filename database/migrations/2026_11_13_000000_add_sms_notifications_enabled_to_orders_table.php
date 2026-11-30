<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'sms_notifications_enabled')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('sms_notifications_enabled')->default(false)->after('phone');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'sms_notifications_enabled')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('sms_notifications_enabled');
            });
        }
    }
};
