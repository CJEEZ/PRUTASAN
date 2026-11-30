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

class SellerSalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_can_download_a_date_filtered_report_only_for_their_products(): void
    {
        $seller = User::factory()->create([
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
        $otherSeller = User::factory()->create([
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create([
            'name' => 'Report Produce',
            'slug' => 'report-produce',
        ]);
        $sellerProduct = Product::create([
            'name' => 'Seller Mango',
            'price' => 100,
            'unit' => 'kg',
            'stock' => 5,
            'category_id' => $category->id,
            'seller_id' => $seller->id,
        ]);
        $otherSellerProduct = Product::create([
            'name' => 'Other Seller Banana',
            'price' => 50,
            'unit' => 'dozen',
            'stock' => 5,
            'category_id' => $category->id,
            'seller_id' => $otherSeller->id,
        ]);

        $inRangeOrder = $this->createOrder($customer, 'REPORT-IN-RANGE', 'pending', Carbon::today()->setTime(12, 0));
        $this->createOrderItem($inRangeOrder, $sellerProduct, 2);
        $this->createOrderItem($inRangeOrder, $otherSellerProduct, 1);

        $outOfRangeOrder = $this->createOrder($customer, 'REPORT-OUT-OF-RANGE', 'pending', Carbon::today()->subMonths(2));
        $this->createOrderItem($outOfRangeOrder, $sellerProduct, 1);

        $startDate = Carbon::today()->startOfMonth()->format('Y-m-d');
        $endDate = Carbon::today()->format('Y-m-d');

        $response = $this->actingAs($seller)
            ->get(route('seller.reports.sales', [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader(
                'content-disposition',
                'attachment; filename=seller-sales-' . $startDate . '-to-' . $endDate . '.csv'
            );

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Seller Mango', $csv);
        $this->assertStringNotContainsString('Other Seller Banana', $csv);
        $this->assertStringNotContainsString('REPORT-OUT-OF-RANGE', $csv);
        $this->assertStringContainsString('Seller Commission (PHP)', $csv);
    }

    public function test_report_requires_a_valid_non_future_date_range(): void
    {
        $seller = User::factory()->create([
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);

        $this->actingAs($seller)
            ->get(route('seller.reports.sales', [
                'start_date' => Carbon::tomorrow()->format('Y-m-d'),
                'end_date' => Carbon::today()->format('Y-m-d'),
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors(['start_date', 'end_date']);
    }

    private function createOrder(User $customer, string $number, string $status, Carbon $createdAt): Order
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => $number,
            'status' => $status,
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
