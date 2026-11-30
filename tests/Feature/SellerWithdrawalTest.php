<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_can_request_up_to_the_available_after_tax_and_commission_balance(): void
    {
        [$seller, $bankAccount] = $this->createSellerWithBankAccount();
        $this->createSale($seller, 'delivered', 'paid', 100);
        $this->createSale($seller, 'pending', 'paid', 500);
        $this->createSale($seller, 'delivered', 'pending', 500);

        $this->actingAs($seller)
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSee('Available to withdraw')
            ->assertSee('₱88.24')
            ->assertSee('Request withdrawal');

        $this->actingAs($seller)
            ->post(route('seller.withdraw'), [
                'amount' => '20.00',
                'payment_method_id' => $bankAccount->id,
            ])
            ->assertRedirect(route('seller.dashboard'))
            ->assertSessionHas('success');

        $withdrawal = Withdrawal::firstOrFail();
        $this->assertSame('20.00', $withdrawal->amount);
        $this->assertSame('pending', $withdrawal->status);
        $this->assertSame('Farm Bank', $withdrawal->bank_name);
        $this->assertSame('123456789012', $withdrawal->account_number);
        $this->assertNotSame(
            '123456789012',
            \DB::table('withdrawals')->where('id', $withdrawal->id)->value('account_number')
        );

        $this->actingAs($seller)
            ->from(route('seller.dashboard'))
            ->post(route('seller.withdraw'), [
                'amount' => '70.01',
                'payment_method_id' => $bankAccount->id,
            ])
            ->assertRedirect(route('seller.dashboard'))
            ->assertSessionHasErrors('amount');

        $this->assertSame(1, Withdrawal::count());
    }

    public function test_seller_cannot_withdraw_to_another_sellers_bank_account(): void
    {
        [$seller] = $this->createSellerWithBankAccount();
        [, $otherSellerBankAccount] = $this->createSellerWithBankAccount();
        $this->createSale($seller, 'delivered', 'paid', 100);

        $this->actingAs($seller)
            ->post(route('seller.withdraw'), [
                'amount' => '10.00',
                'payment_method_id' => $otherSellerBankAccount->id,
            ])
            ->assertSessionHasErrors('payment_method_id');

        $this->assertDatabaseCount('withdrawals', 0);
    }

    public function test_seller_can_request_withdrawal_to_a_configured_gcash_account(): void
    {
        $seller = $this->createSeller();
        $gcashAccount = PaymentMethod::create([
            'user_id' => $seller->id,
            'type' => 'card',
            'card_type' => 'gcash',
            'card_holder_name' => 'Test Seller',
            'card_number' => '**** **** **** 6789',
            'card_last_four' => '6789',
            'payout_account_number' => '09123456789',
        ]);
        $this->createSale($seller, 'delivered', 'paid', 100);

        $this->actingAs($seller)
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSee('GCash — Test Seller')
            ->assertSee('6789');

        $this->actingAs($seller)
            ->post(route('seller.withdraw'), [
                'amount' => '30.00',
                'payment_method_id' => $gcashAccount->id,
            ])
            ->assertRedirect(route('seller.dashboard'))
            ->assertSessionHas('success');

        $withdrawal = Withdrawal::firstOrFail();
        $this->assertSame('GCash', $withdrawal->bank_name);
        $this->assertSame('Test Seller', $withdrawal->account_name);
        $this->assertSame('09123456789', $withdrawal->account_number);
        $this->assertNotSame(
            '09123456789',
            \DB::table('withdrawals')->where('id', $withdrawal->id)->value('account_number')
        );
    }

    public function test_legacy_masked_gcash_account_cannot_be_used_for_withdrawals(): void
    {
        $seller = $this->createSeller();
        $legacyGcashAccount = PaymentMethod::create([
            'user_id' => $seller->id,
            'type' => 'card',
            'card_type' => 'gcash',
            'card_holder_name' => 'Test Seller',
            'card_number' => '**** **** **** 5725',
            'card_last_four' => '5725',
        ]);
        $this->createSale($seller, 'delivered', 'paid', 100);

        $this->actingAs($seller)
            ->from(route('seller.dashboard'))
            ->post(route('seller.withdraw'), [
                'amount' => '10.00',
                'payment_method_id' => $legacyGcashAccount->id,
            ])
            ->assertRedirect(route('seller.dashboard'))
            ->assertSessionHasErrors('payment_method_id');

        $this->assertDatabaseCount('withdrawals', 0);
    }

    public function test_seller_gcash_number_is_encrypted_and_saved_for_withdrawals(): void
    {
        $seller = $this->createSeller();

        $this->actingAs($seller)
            ->post(route('payment-methods.store'), [
                'type' => 'card',
                'card_type' => 'gcash',
                'card_holder_name' => 'Test Seller',
                'card_number' => '09123456789',
            ])
            ->assertRedirect(route('seller.bank_accounts'))
            ->assertSessionHas('success');

        $gcashAccount = PaymentMethod::where('user_id', $seller->id)->firstOrFail();
        $this->assertSame('**** **** **** 6789', $gcashAccount->card_number);
        $this->assertSame('09123456789', $gcashAccount->payout_account_number);
        $this->assertArrayNotHasKey('payout_account_number', $gcashAccount->toArray());
        $this->assertNotSame(
            '09123456789',
            \DB::table('payment_methods')->where('id', $gcashAccount->id)->value('payout_account_number')
        );
    }

    public function test_admin_can_mark_a_pending_request_paid_only_once(): void
    {
        [$seller] = $this->createSellerWithBankAccount();
        $this->createSale($seller, 'delivered', 'paid', 100);
        $admin = User::factory()->create(['role' => 'admin']);
        $withdrawal = Withdrawal::create([
            'seller_id' => $seller->id,
            'amount' => '25.00',
            'bank_name' => 'Farm Bank',
            'account_name' => 'Test Seller',
            'account_number' => '123456789012',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.financial.withdrawals.update', $withdrawal), [
                'status' => 'paid',
                'reference' => 'BANK-TRANSFER-1001',
                'admin_note' => 'Transferred to seller bank account.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('withdrawals', [
            'id' => $withdrawal->id,
            'status' => 'paid',
            'reference' => 'BANK-TRANSFER-1001',
            'admin_id' => $admin->id,
        ]);
        $this->assertNotNull($withdrawal->fresh()->processed_at);

        $this->actingAs($admin)
            ->patch(route('admin.financial.withdrawals.update', $withdrawal), [
                'status' => 'rejected',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('paid', $withdrawal->fresh()->status);
    }

    private function createSellerWithBankAccount(): array
    {
        $seller = $this->createSeller();
        $bankAccount = PaymentMethod::create([
            'user_id' => $seller->id,
            'type' => 'bank',
            'bank_name' => 'Farm Bank',
            'account_name' => 'Test Seller',
            'account_number' => '123456789012',
        ]);

        return [$seller, $bankAccount];
    }

    private function createSeller(): User
    {
        return User::factory()->create([
            'name' => 'Test Seller',
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
    }

    private function createSale(User $seller, string $status, string $paymentStatus, float $amount): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create([
            'name' => 'Produce ' . uniqid(),
            'slug' => 'produce-' . uniqid(),
        ]);
        $product = Product::create([
            'name' => 'Mango',
            'price' => $amount,
            'stock' => 5,
            'description' => 'Fresh mango',
            'category_id' => $category->id,
            'seller_id' => $seller->id,
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORDER-' . strtoupper(uniqid()),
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
