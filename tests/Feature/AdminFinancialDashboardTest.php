<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFinancialDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_dashboard_displays_real_revenue_chart_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        Order::create([
            'user_id' => $customer->id,
            'order_number' => 'FINANCE-1001',
            'status' => 'delivered',
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Test City',
            'province' => 'Test Province',
            'postal_code' => '1000',
            'subtotal' => 100,
            'shipping' => 20,
            'total' => 120,
            'created_at' => now(),
        ]);

        $chartData = array_fill(0, 12, 0);
        $chartData[now()->month - 1] = 120;

        $this->actingAs($admin)
            ->get(route('admin.financial.index'))
            ->assertOk()
            ->assertSee('Financial performance')
            ->assertSee('Monthly revenue')
            ->assertSee('Revenue distribution')
            ->assertSee('₱120.00')
            ->assertSee('data: ' . json_encode($chartData), false);
    }
}
