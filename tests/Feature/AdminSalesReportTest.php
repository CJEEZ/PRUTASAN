<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_export_sales_for_all_sellers_or_one_seller(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller', 'name' => 'Report Seller One']);
        $otherSeller = User::factory()->create(['role' => 'seller', 'name' => 'Report Seller Two']);
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create([
            'name' => 'Admin Report Produce',
            'slug' => 'admin-report-produce',
        ]);
        $sellerProduct = Product::create([
            'name' => 'Admin Report Mango',
            'price' => 100,
            'unit' => 'kg',
            'stock' => 5,
            'category_id' => $category->id,
            'seller_id' => $seller->id,
        ]);
        $otherSellerProduct = Product::create([
            'name' => 'Admin Report Banana',
            'price' => 50,
            'unit' => 'dozen',
            'stock' => 5,
            'category_id' => $category->id,
            'seller_id' => $otherSeller->id,
        ]);

        $inRangeOrder = $this->createOrder($customer, 'ADMIN-REPORT-IN-RANGE', Carbon::today()->setTime(12, 0));
        $this->createOrderItem($inRangeOrder, $sellerProduct, 2);
        $this->createOrderItem($inRangeOrder, $otherSellerProduct, 1);
        $outOfRangeOrder = $this->createOrder($customer, 'ADMIN-REPORT-OUT-OF-RANGE', Carbon::today()->subMonths(2));
        $this->createOrderItem($outOfRangeOrder, $sellerProduct, 1);

        $filters = [
            'start_date' => Carbon::today()->startOfMonth()->format('Y-m-d'),
            'end_date' => Carbon::today()->format('Y-m-d'),
        ];

        $this->actingAs($admin)
            ->get(route('admin.financial.sales-report', $filters))
            ->assertOk()
            ->assertSee('Sales Report')
            ->assertSee('Report Seller One')
            ->assertSee('Report Seller Two')
            ->assertSee('Admin Report Mango')
            ->assertSee('Admin Report Banana');

        $allSellersCsv = $this->actingAs($admin)
            ->get(route('admin.financial.sales-report.export', $filters))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString('Report Seller One', $allSellersCsv);
        $this->assertStringContainsString('Report Seller Two', $allSellersCsv);
        $this->assertStringNotContainsString('ADMIN-REPORT-OUT-OF-RANGE', $allSellersCsv);

        $sellerCsv = $this->actingAs($admin)
            ->get(route('admin.financial.sales-report.export', $filters + ['seller_id' => $seller->id]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Admin Report Mango', $sellerCsv);
        $this->assertStringNotContainsString('Admin Report Banana', $sellerCsv);
    }

    public function test_non_admin_cannot_access_the_admin_sales_report(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);

        $this->actingAs($seller)
            ->get(route('admin.financial.sales-report'))
            ->assertForbidden();
    }

    private function createOrder(User $customer, string $number, Carbon $createdAt): Order
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => $number,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'subtotal' => 200,
            'shipping' => 50,
            'total' => 250,
        ]);

        $order->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $order;
    }

    private function createOrderItem(Order $order, Product $product, int $quantity): void
    {
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'price' => $product->price,
            'subtotal' => (float) $product->price * $quantity,
        ]);
    }
}
