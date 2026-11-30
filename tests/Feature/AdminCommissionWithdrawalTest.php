<?php

namespace Tests\Feature;

use App\Models\AdminCommissionWithdrawal;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\PlatformCommissionBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCommissionWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_request_a_withdrawal_from_available_platform_commission(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller']);
        $account = $this->createAdminBankAccount($admin);

        $this->createSale($seller, 'delivered', 'paid', 1000);
        $this->createSale($seller, 'delivered', 'pending', 500);
        $this->createSale($seller, 'pending', 'paid', 500);

        $this->assertSame(9804, app(PlatformCommissionBalance::class)->availableInCents());

        $this->actingAs($admin)
            ->get(route('admin.financial.index'))
            ->assertOk()
            ->assertSee('Your platform commission')
            ->assertSee('Request withdrawal')
            ->assertSee('₱98.04');

        $this->actingAs($admin)
            ->post(route('admin.financial.commission-withdrawals.store'), [
                'amount' => '30.00',
                'payment_method_id' => $account->id,
            ])
            ->assertRedirect(route('admin.financial.index') . '#admin-commission')
            ->assertSessionHas('success');

        $payout = AdminCommissionWithdrawal::firstOrFail();
        $this->assertSame('30.00', $payout->amount);
        $this->assertSame('pending', $payout->status);
        $this->assertSame('123456789012', $payout->account_number);
        $this->assertNotSame(
            '123456789012',
            DB::table('admin_commission_withdrawals')->where('id', $payout->id)->value('account_number')
        );
        $this->assertSame(6804, app(PlatformCommissionBalance::class)->availableInCents());

        $this->actingAs($admin)
            ->patch(route('admin.financial.commission-withdrawals.review', $payout), [
                'status' => 'paid',
                'reference' => 'ADMIN-TRANSFER-1001',
            ])
            ->assertRedirect(route('admin.financial.index') . '#admin-commission')
            ->assertSessionHas('success');

        $this->assertSame('paid', $payout->fresh()->status);
        $this->assertSame('ADMIN-TRANSFER-1001', $payout->fresh()->reference);
        $this->assertSame(6804, app(PlatformCommissionBalance::class)->availableInCents());
    }

    public function test_admin_cannot_request_more_than_available_or_use_another_admins_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller']);
        $account = $this->createAdminBankAccount($admin);
        $otherAdminsAccount = $this->createAdminBankAccount($otherAdmin);
        $this->createSale($seller, 'delivered', 'paid', 1000);

        $this->actingAs($admin)
            ->from(route('admin.financial.index'))
            ->post(route('admin.financial.commission-withdrawals.store'), [
                'amount' => '100.01',
                'payment_method_id' => $account->id,
            ])
            ->assertRedirect(route('admin.financial.index'))
            ->assertSessionHasErrors('amount');

        $this->actingAs($admin)
            ->from(route('admin.financial.index'))
            ->post(route('admin.financial.commission-withdrawals.store'), [
                'amount' => '20.00',
                'payment_method_id' => $otherAdminsAccount->id,
            ])
            ->assertRedirect(route('admin.financial.index'))
            ->assertSessionHasErrors('payment_method_id');

        $this->assertDatabaseCount('admin_commission_withdrawals', 0);
    }

    public function test_rejected_admin_withdrawal_releases_the_committed_commission(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller']);
        $account = $this->createAdminBankAccount($admin);
        $this->createSale($seller, 'delivered', 'paid', 1000);

        $this->actingAs($admin)
            ->post(route('admin.financial.commission-withdrawals.store'), [
                'amount' => '40.00',
                'payment_method_id' => $account->id,
            ])
            ->assertSessionHas('success');

        $withdrawal = AdminCommissionWithdrawal::firstOrFail();
        $this->assertSame(5804, app(PlatformCommissionBalance::class)->availableInCents());

        $this->actingAs($admin)
            ->patch(route('admin.financial.commission-withdrawals.review', $withdrawal), [
                'status' => 'rejected',
                'admin_note' => 'Please update payout account.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('rejected', $withdrawal->fresh()->status);
        $this->assertSame(9804, app(PlatformCommissionBalance::class)->availableInCents());
    }

    public function test_admin_can_manage_a_gcash_payout_account_from_the_bank_cards_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.financial.bank-cards.store'), [
                'type' => 'card',
                'card_type' => 'gcash',
                'card_holder_name' => 'Platform Admin',
                'card_number' => '09123456789',
            ])
            ->assertRedirect(route('admin.financial.bank-cards', [], false))
            ->assertSessionHas('success');

        $gcashAccount = PaymentMethod::where('user_id', $admin->id)->firstOrFail();
        $this->assertSame('**** **** **** 6789', $gcashAccount->card_number);
        $this->assertSame('09123456789', $gcashAccount->payout_account_number);

        $this->actingAs($admin)
            ->get(route('admin.financial.bank-cards'))
            ->assertOk()
            ->assertSee('Bank &amp; Cards', false)
            ->assertSee('GCash')
            ->assertSee('6789');
    }

    public function test_admin_can_add_and_see_a_bank_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.financial.bank-cards.store'), [
                'type' => 'bank',
                'bank_name' => 'Admin Bank',
                'account_name' => 'Platform Admin',
                'account_number' => '123456789012',
            ])
            ->assertRedirect(route('admin.financial.bank-cards', [], false))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('admin.financial.bank-cards'))
            ->assertOk()
            ->assertSee('Admin Bank')
            ->assertSee('Platform Admin')
            ->assertSee('9012');
    }

    private function createAdminBankAccount(User $admin): PaymentMethod
    {
        return PaymentMethod::create([
            'user_id' => $admin->id,
            'type' => 'bank',
            'bank_name' => 'Admin Bank',
            'account_name' => 'Platform Admin',
            'account_number' => '123456789012',
        ]);
    }

    private function createSale(User $seller, string $status, string $paymentStatus, float $amount): void
    {
        $suffix = uniqid();
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create([
            'name' => 'Produce ' . $suffix,
            'slug' => 'produce-' . $suffix,
        ]);
        $product = Product::create([
            'name' => 'Mango ' . $suffix,
            'price' => $amount,
            'stock' => 5,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
            'seller_id' => $seller->id,
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORDER-' . strtoupper($suffix),
            'status' => $status,
            'payment_status' => $paymentStatus,
            'full_name' => $customer->name,
            'phone' => '09123456789',
            'street_address' => '1 Main Street',
            'barangay' => 'Central',
            'city' => 'Test City',
            'province' => 'Test Province',
            'postal_code' => '1000',
            'subtotal' => $amount,
            'shipping' => 0,
            'total' => $amount,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $amount,
            'subtotal' => $amount,
        ]);
    }
}
