<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_summaries_and_export_date_filtered_orders_as_safe_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $inRange = $this->createOrder($customer, '=2+2', Carbon::today()->setTime(12, 0));
        $this->createOrder($customer, 'OUT-OF-RANGE', Carbon::today()->subMonths(2));
        $filters = [
            'start_date' => Carbon::today()->startOfMonth()->format('Y-m-d'),
            'end_date' => Carbon::today()->format('Y-m-d'),
        ];

        $this->actingAs($admin)
            ->get(route('admin.reports.index', $filters))
            ->assertOk()
            ->assertSee('Admin Reports')
            ->assertSee('Orders')
            ->assertSee(route('admin.orders.index'))
            ->assertSee('Download PDF')
            ->assertSee(route('admin.reports.pdf', ['dataset' => 'orders'] + $filters))
            ->assertSee(route('admin.reports.export', ['dataset' => 'orders'] + $filters));

        $csv = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['dataset' => 'orders'] + $filters))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringNotContainsString('OUT-OF-RANGE', $csv);
        $this->assertStringContainsString($inRange->order_number, $csv);

        $pdf = $this->actingAs($admin)
            ->get(route('admin.reports.pdf', ['dataset' => 'orders'] + $filters))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->getContent();

        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->actingAs($admin)
            ->get(route('admin.reports.print', ['dataset' => 'orders'] + $filters))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_non_admin_cannot_access_admin_reports_and_unknown_datasets_are_not_exported(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($seller)
            ->get(route('admin.reports.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.reports.export', ['dataset' => 'not-a-report']))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.reports.pdf', ['dataset' => 'not-a-report']))
            ->assertNotFound();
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
            'subtotal' => 100,
            'shipping' => 50,
            'total' => 150,
        ]);
        $order->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $order;
    }
}
