<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\PlatformCommissionBalance;
use App\Services\SellerWithdrawalBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCommissionRateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_rate_and_order_lines_keep_the_rate_used_when_they_were_created(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller']);
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create([
            'name' => 'Commission Produce',
            'slug' => 'commission-produce-' . uniqid(),
        ]);
        $product = Product::create([
            'name' => 'Mangoes',
            'price' => 100,
            'unit' => 'kg',
            'stock' => 10,
            'description' => 'Fresh mangoes',
            'category_id' => $category->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), ['seller_commission' => '12.50'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('value="12.50"', false)
            ->assertSee('unit price × quantity');

        $firstOrder = $this->createEligibleOrder($customer, 'COMMISSION-1001');
        $firstItem = OrderItem::create([
            'order_id' => $firstOrder->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 60,
            'subtotal' => 120,
        ]);

        $this->assertSame('12.50', $firstItem->commission_rate);
        $this->assertSame('2.35', $firstItem->tax_amount);
        $this->assertSame('14.71', $firstItem->commission_amount);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), ['seller_commission' => '20'])
            ->assertSessionHas('success');

        $secondOrder = $this->createEligibleOrder($customer, 'COMMISSION-1002');
        OrderItem::create([
            'order_id' => $secondOrder->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 100,
            'subtotal' => 100,
        ]);

        $this->assertSame('12.50', $firstItem->fresh()->commission_rate);
        $this->assertSame('14.71', $firstItem->fresh()->commission_amount);
        $this->assertSame(3432, app(PlatformCommissionBalance::class)->eligibleCommissionInCents());
        $this->assertSame(18137, app(SellerWithdrawalBalance::class)->availableInCents($seller->id));
    }

    public function test_commission_rate_must_be_between_zero_and_one_hundred_percent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->post(route('admin.settings.update'), ['seller_commission' => '100.01'])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('seller_commission');
    }

    private function createEligibleOrder(User $customer, string $orderNumber): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'order_number' => $orderNumber,
            'status' => 'delivered',
            'payment_status' => 'paid',
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Test City',
            'province' => 'Test Province',
            'postal_code' => '1000',
            'subtotal' => 120,
            'shipping' => 0,
            'total' => 120,
        ]);
    }
}
