<?php

namespace Tests\Unit;

use App\Services\ShippingFee;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ShippingFeeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('system_settings');
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value');
            $table->timestamps();
        });
    }

    public function test_it_uses_the_default_fee_and_persists_admin_changes(): void
    {
        config()->set('shipping.default_fee', 50);
        $shippingFee = new ShippingFee();

        $this->assertSame(50.0, $shippingFee->amount());

        $shippingFee->saveAmount(75.5);

        $this->assertSame(75.5, $shippingFee->amount());
        $this->assertDatabaseHas('system_settings', [
            'key' => 'shipping_fee',
            'value' => '75.50',
        ]);
    }
}
