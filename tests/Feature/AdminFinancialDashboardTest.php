<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Models\Withdrawal;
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

    public function test_admin_sidebar_shows_seller_application_and_pending_order_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'role' => 'seller',
            'seller_request_date' => now(),
            'seller_status' => 'approved',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);

        Order::create([
            'user_id' => $customer->id,
            'order_number' => 'NAV-1001',
            'status' => 'pending',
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
        ]);

        $this->actingAs($admin)
            ->get(route('admin.financial.index'))
            ->assertOk()
            ->assertSee('aria-label="1 seller applications"', false)
            ->assertSee('aria-label="1 pending orders"', false);
    }

    public function test_admin_dashboard_links_to_pending_seller_withdrawals(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller']);

        Withdrawal::create([
            'seller_id' => $seller->id,
            'amount' => 150,
            'bank_name' => 'Test Bank',
            'account_name' => $seller->name,
            'account_number' => '1234567890',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Seller Withdrawals')
            ->assertSee('1 pending')
            ->assertSee(route('admin.financial.index') . '#withdrawals', false);
    }
}
