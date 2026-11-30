<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_applications', function (Blueprint $table): void {
            $table->string('vehicle_type', 30)->nullable()->after('license_serial_number');
        });
    }

    public function down(): void
    {
        Schema::table('driver_applications', function (Blueprint $table): void {
            $table->dropColumn('vehicle_type');
        });
    }
};
