<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'postal_code')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('postal_code', 20)->nullable()->after('location');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'postal_code')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('postal_code');
            });
        }
    }
};
