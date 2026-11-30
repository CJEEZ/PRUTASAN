<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_real_monthly_order_comparisons_and_six_month_chart_data(): void
    {
        $this->travelTo(Carbon::parse('2026-11-24 12:00:00'));

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->createOrder($customer, 'ANALYTICS-PREVIOUS', '2026-10-12 12:00:00', 100);
        $this->createOrder($customer, 'ANALYTICS-CURRENT-1', '2026-11-05 12:00:00', 75);
        $this->createOrder($customer, 'ANALYTICS-CURRENT-2', '2026-11-15 18:00:00', 125);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Monthly order value')
            ->assertSee('Monthly orders')
            ->assertSee('Nov 16, 2026')
            ->assertSee('2 this month · +100.0% vs same period last month')
            ->assertSee('₱200.00 this month · +100.0% vs same period last month')
            ->assertSee('const orderValues = [0,0,0,0,100,200];', false)
            ->assertSee('const orderCounts = [0,0,0,0,1,2];', false)
            ->assertDontSee('+12% from last month')
            ->assertDontSee('+8% from last month');
    }

    private function createOrder(User $customer, string $number, string $createdAt, int $total): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'order_number' => $number,
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Victoria',
            'province' => 'Oriental Mindoro',
            'postal_code' => '5205',
            'subtotal' => $total,
            'shipping' => 0,
            'total' => $total,
            'created_at' => Carbon::parse($createdAt),
        ]);
    }
}
