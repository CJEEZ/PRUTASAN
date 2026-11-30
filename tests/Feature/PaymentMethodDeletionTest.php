<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_can_delete_their_payment_method(): void
    {
        $seller = User::factory()->create([
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
        $paymentMethod = PaymentMethod::create([
            'user_id' => $seller->id,
            'type' => 'card',
            'card_type' => 'gcash',
            'card_holder_name' => 'Test Seller',
            'card_number' => '**** **** **** 6789',
            'card_last_four' => '6789',
        ]);

        $this->actingAs($seller)
            ->delete(route('payment-methods.destroy', $paymentMethod))
            ->assertRedirect(route('seller.bank_accounts'))
            ->assertSessionHas('success', 'GCash ending in 6789 was deleted.');

        $this->assertDatabaseMissing('payment_methods', ['id' => $paymentMethod->id]);
    }
}
