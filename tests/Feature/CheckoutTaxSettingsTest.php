<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SalesTax;
use App\Services\ShippingFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTaxSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_checkout_tax_rate_and_shipping_taxability(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'seller_commission' => '10',
                'customer_tax_rate' => '2.50',
                'tax_shipping' => '0',
                'shipping_fee' => '75.50',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(2.5, app(SalesTax::class)->percentage());
        $this->assertFalse(app(SalesTax::class)->shippingIsTaxable());
        $this->assertSame(75.5, app(ShippingFee::class)->amount());
        $this->assertDatabaseHas('system_settings', [
            'key' => 'customer_tax_rate',
            'value' => '2.50',
        ]);
        $this->assertDatabaseHas('system_settings', [
            'key' => 'tax_shipping',
            'value' => '0',
        ]);
        $this->assertDatabaseHas('system_settings', [
            'key' => 'shipping_fee',
            'value' => '75.50',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Customer Tax Rate (%)')
            ->assertSee('Shipping Fee (PHP per order)')
            ->assertSee('value="2.50"', false)
            ->assertSee('name="shipping_fee"', false)
            ->assertSee('value="75.50"', false);
    }

    public function test_tax_rate_must_be_between_zero_and_one_hundred_percent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->post(route('admin.settings.update'), [
                'seller_commission' => '10',
                'customer_tax_rate' => '100.01',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('customer_tax_rate');
    }

    public function test_admin_settings_maintenance_checkbox_submits_a_valid_boolean(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('name="maintenance_mode" id="maintenance_mode" value="1"', false);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'seller_commission' => '10',
                'maintenance_mode' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    public function test_shipping_fee_cannot_be_negative(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->post(route('admin.settings.update'), [
                'seller_commission' => '10',
                'shipping_fee' => '-0.01',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('shipping_fee');
    }
}
