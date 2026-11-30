<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_homepage_shows_the_landing_page_and_top_ordered_products(): void
    {
        $category = Category::firstOrCreate(
            ['slug' => 'tropical'],
            ['name' => 'Tropical'],
        );
        $mostOrdered = $this->createProductWithOrderItems($category, 'Victoria Mango', 12);
        $secondMostOrdered = $this->createProductWithOrderItems($category, 'Sweet Banana', 5);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Good food starts with')
            ->assertSee('Top orders from local farms')
            ->assertSee('Meet the farmers behind every harvest.')
            ->assertSee('From the people who grow it to the hands that pack it')
            ->assertSee('images/landing/farm-growers.jpg')
            ->assertSee('images/landing/community-partners.jpg')
            ->assertSee('images/landing/fruitexpress-community.jpg')
            ->assertSee('images/landing/harvest-packing.jpg')
            ->assertSee('images/landing/delivery-preparation.jpg')
            ->assertSee('data-gallery-image=', false)
            ->assertSee('data-gallery-alt=', false)
            ->assertSee('id="community-photo-viewer"', false)
            ->assertSee('data-gallery-close', false)
            ->assertSee('viewer.showModal()', false)
            ->assertSee("document.readyState === 'loading'", false)
            ->assertDontSee('Farmer photo coming soon')
            ->assertSee(route('catalog.index'))
            ->assertDontSee('id="header-notification-toggle"', false)
            ->assertDontSee('id="open-cart-sidebar"', false)
            ->assertDontSee('id="cart-sidebar"', false)
            ->assertSeeInOrder([$mostOrdered->name, $secondMostOrdered->name])
            ->assertSee('12 ordered')
            ->assertSee('5 ordered');
    }

    public function test_signed_in_customer_homepage_redirects_to_the_existing_dashboard(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertRedirect(route('dashboard'));
    }

    private function createProductWithOrderItems(Category $category, string $name, int $quantity): Product
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::create([
            'name' => $name,
            'price' => 100,
            'stock' => 20,
            'description' => 'Fresh local fruit',
            'category_id' => $category->id,
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORDER-'.strtoupper(uniqid()),
            'status' => 'confirmed',
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'subtotal' => $quantity * 100,
            'shipping' => 0,
            'total' => $quantity * 100,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'price' => 100,
            'subtotal' => $quantity * 100,
        ]);

        return $product;
    }
}
