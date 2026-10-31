<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'shop_name')) {
                $table->string('shop_name', 100)->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'business_type')) {
                $table->string('business_type', 100)->nullable()->after('shop_name');
            }
            if (! Schema::hasColumn('users', 'shop_description')) {
                $table->text('shop_description')->nullable()->after('business_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'shop_description')) {
                $table->dropColumn('shop_description');
            }
            if (Schema::hasColumn('users', 'business_type')) {
                $table->dropColumn('business_type');
            }
            if (Schema::hasColumn('users', 'shop_name')) {
                $table->dropColumn('shop_name');
            }
        });
    }
};
