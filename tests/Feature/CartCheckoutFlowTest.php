<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ShippingFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class CartCheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_an_in_stock_dashboard_product_and_see_it_at_checkout(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Cart Fruits', 'slug' => 'cart-fruits']);
        $product = Product::create([
            'name' => 'Checkout Mango',
            'price' => 125,
            'stock' => 4,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product))
            ->assertRedirect();

        $this->assertSame([$product->id => 1], session('shopping_cart'));

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Checkout Mango')
            ->assertDontSee('Shipping option')
            ->assertDontSee('Local Van')
            ->assertDontSee('Farm Pickup')
            ->assertDontSee('id="open-cart-sidebar"', false)
            ->assertSee('name="shipping_method" value="in_house_rider"', false)
            ->assertSee('5200')
            ->assertSee('Calapan City')
            ->assertDontSee('Loading postal codes...')
            ->assertSee('₱125.00')
            ->assertSee('Tax included (2.00%):')
            ->assertSee('₱3.43')
            ->assertSee('₱175.00');
    }

    public function test_cart_items_remain_available_after_logout(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Persistent Cart Fruits', 'slug' => 'persistent-cart-fruits']);
        $product = Product::create([
            'name' => 'Persistent Cart Mango',
            'price' => 125,
            'stock' => 4,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product))
            ->assertRedirect()
            ->assertSessionHas('shopping_cart', [$product->id => 1]);

        $this->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('shopping_cart', [$product->id => 1]);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('Persistent Cart Mango');
    }

    public function test_configured_shipping_fee_is_used_in_cart_and_checkout_summaries(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Shipping Fee Fruits', 'slug' => 'shipping-fee-fruits']);
        $product = Product::create([
            'name' => 'Shipping Fee Mango',
            'price' => 125,
            'stock' => 4,
            'category_id' => $category->id,
        ]);
        app(ShippingFee::class)->saveAmount(75);
        Session::put('shopping_cart', [$product->id => 1]);

        $this->actingAs($customer)
            ->get(route('cart.show'))
            ->assertOk()
            ->assertSee('₱75.00')
            ->assertSee('₱200.00');

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Shipping:')
            ->assertSee('₱200.00');

        $this->getJson(route('cart.api.items'))
            ->assertOk()
            ->assertJsonPath('shipping', 75);
    }

    public function test_customer_cannot_add_an_out_of_stock_product_to_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Unavailable Fruits', 'slug' => 'unavailable-fruits']);
        $product = Product::create([
            'name' => 'Unavailable Mango',
            'price' => 125,
            'stock' => 0,
            'description' => 'Out of stock',
            'category_id' => $category->id,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame([], session('shopping_cart', []));
    }

    public function test_checkout_shows_automatic_sms_notice_without_a_consent_checkbox(): void
    {
        config()->set('services.iprog_sms.api_token', 'test-api-token');
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'SMS Checkout Fruits', 'slug' => 'sms-checkout-fruits']);
        $product = Product::create([
            'name' => 'SMS Checkout Mango',
            'price' => 125,
            'stock' => 4,
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 1]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Order confirmations, payment changes, and status or delivery updates will be sent by SMS')
            ->assertDontSee('name="sms_notifications"', false)
            ->assertSee('type="tel"', false);
    }

    public function test_checkout_explains_sms_is_unavailable_without_provider_configuration(): void
    {
        config()->set('services.iprog_sms.api_token', null);
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'No SMS Fruits', 'slug' => 'no-sms-fruits']);
        $product = Product::create([
            'name' => 'No SMS Mango',
            'price' => 125,
            'stock' => 4,
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 1]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('SMS updates are temporarily unavailable.')
            ->assertSee('The phone number will still be used for delivery coordination.')
            ->assertDontSee('name="sms_notifications"', false);
    }

    public function test_ajax_add_to_cart_returns_updated_quantity_without_redirecting(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Ajax Add Fruits', 'slug' => 'ajax-add-fruits']);
        $product = Product::create([
            'name' => 'Ajax Add Mango',
            'price' => 125,
            'stock' => 4,
            'category_id' => $category->id,
        ]);

        $this->actingAs($customer)
            ->postJson(route('cart.add', $product), ['quantity' => 2])
            ->assertOk()
            ->assertJson([
                'message' => 'Item added to cart successfully!',
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        $this->assertSame([$product->id => 2], session('shopping_cart'));
    }

    public function test_ajax_add_to_cart_returns_stock_error_without_changing_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Ajax Limited Fruits', 'slug' => 'ajax-limited-fruits']);
        $product = Product::create([
            'name' => 'Limited Ajax Mango',
            'price' => 125,
            'stock' => 1,
            'category_id' => $category->id,
        ]);

        $this->actingAs($customer)
            ->postJson(route('cart.add', $product), ['quantity' => 2])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Only 1 item(s) left in stock.']);

        $this->assertSame([], session('shopping_cart', []));
    }

    public function test_quantity_update_persists_to_cart_and_cannot_exceed_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Quantity Fruits', 'slug' => 'quantity-fruits']);
        $product = Product::create([
            'name' => 'Quantity Mango',
            'price' => 125,
            'stock' => 4,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 1]);

        $this->actingAs($customer)
            ->put(route('cart.update', $product), ['quantity' => 3])
            ->assertRedirect();

        $this->assertSame(3, session('shopping_cart')[$product->id]);
        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('₱375.00');

        $this->put(route('cart.update', $product), ['quantity' => 5])
            ->assertRedirect()
            ->assertSessionHas('error', 'Only 4 item(s) left in stock.');

        $this->assertSame(3, session('shopping_cart')[$product->id]);
    }

    public function test_ajax_quantity_update_returns_recalculated_cart_totals(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Ajax Fruits', 'slug' => 'ajax-fruits']);
        $product = Product::create([
            'name' => 'Ajax Mango',
            'price' => 125,
            'stock' => 4,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 1]);

        $this->actingAs($customer)
            ->putJson(route('cart.update', $product), ['quantity' => 3])
            ->assertOk()
            ->assertJson([
                'product_id' => $product->id,
                'quantity' => 3,
                'item_subtotal' => 375,
                'subtotal' => 375,
                'shipping' => 50,
                'total' => 425,
                'count' => 3,
            ]);

        $this->assertSame(3, session('shopping_cart')[$product->id]);
    }

    public function test_ajax_quantity_update_reports_stock_limit_without_updating_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Limited Fruits', 'slug' => 'limited-fruits']);
        $product = Product::create([
            'name' => 'Limited Mango',
            'price' => 125,
            'stock' => 2,
            'description' => 'Limited mango',
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 1]);

        $this->actingAs($customer)
            ->putJson(route('cart.update', $product), ['quantity' => 3])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Only 2 item(s) left in stock.']);

        $this->assertSame(1, session('shopping_cart')[$product->id]);
    }

    public function test_cart_sidebar_items_include_stock_limits_for_quantity_controls(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Sidebar Fruits', 'slug' => 'sidebar-fruits']);
        $product = Product::create([
            'name' => 'Sidebar Mango',
            'price' => 125,
            'stock' => 4,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
        ]);
        Session::put('shopping_cart', [$product->id => 2]);

        $this->actingAs($customer)
            ->getJson(route('cart.api.items'))
            ->assertOk()
            ->assertJsonPath('items.0.id', $product->id)
            ->assertJsonPath('items.0.quantity', 2)
            ->assertJsonPath('items.0.stock', 4);
    }

    public function test_demo_product_seeder_sets_initial_stock_without_restocking_existing_items(): void
    {
        $this->seed(\Database\Seeders\ProductSeeder::class);

        $product = Product::where('name', 'Premium Carabao Mango')->firstOrFail();
        $this->assertSame(25, $product->stock);

        $product->update(['stock' => 0]);
        $this->seed(\Database\Seeders\ProductSeeder::class);

        $this->assertSame(0, $product->fresh()->stock);
    }
}
