<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerApplicationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_visiting_application_page_does_not_add_user_to_admin_applicant_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $visitor = User::factory()->create([
            'name' => 'Seller Who Only Visited',
            'role' => 'seller',
            'seller_status' => null,
            'seller_request_date' => null,
        ]);
        $applicant = User::factory()->create([
            'name' => 'Seller Who Applied',
            'role' => 'seller',
            'seller_status' => 'pending',
            'seller_request_date' => now(),
            'shop_name' => 'Applied Shop',
        ]);

        $this->actingAs($visitor)
            ->get(route('seller.approval.show'))
            ->assertOk();

        $this->assertNull($visitor->fresh()->seller_request_date);

        $this->actingAs($admin)
            ->get(route('admin.sellers.index'))
            ->assertOk()
            ->assertSee('Seller Who Applied')
            ->assertDontSee('Seller Who Only Visited');
    }

    public function test_seller_application_waits_for_admin_approval_before_dashboard_access(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create([
            'role' => 'seller',
            'seller_status' => null,
            'seller_rejection_reason' => 'Previous application was rejected.',
            'seller_request_date' => null,
            'is_approved' => false,
        ]);

        $this->actingAs($seller)
            ->post(route('seller.approval.store'), [
                'shop_name' => 'Fresh Produce Shop',
                'business_type' => 'fruits',
                'shop_description' => 'Fresh local produce.',
                'permit_letter' => UploadedFile::fake()->create('permit.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('seller.approval.show'))
            ->assertSessionHas(
                'success',
                'Your seller application has been submitted and is waiting for admin approval.'
            );

        $seller->refresh();

        $this->assertSame('pending', $seller->seller_status);
        $this->assertFalse((bool) $seller->is_approved);
        $this->assertNull($seller->seller_rejection_reason);
        $this->assertNotNull($seller->seller_request_date);
        Storage::disk('public')->assertExists($seller->permit_letter_path);

        $this->actingAs($seller)
            ->get(route('seller.approval.show'))
            ->assertOk()
            ->assertSee('Request Pending')
            ->assertSee('under review')
            ->assertDontSee('Submit for Admin Approval');

        $this->actingAs($seller)
            ->get(route('seller.dashboard'))
            ->assertRedirect(route('seller.approval.show'));

        $this->actingAs($seller)
            ->post(route('seller.approval.store'), [
                'shop_name' => 'Changed While Pending',
                'business_type' => 'vegetables',
                'shop_description' => 'This duplicate should not replace the submitted application.',
            ])
            ->assertRedirect(route('seller.approval.show'))
            ->assertSessionHas(
                'warning',
                'Your seller application is already waiting for admin approval.'
            );

        $this->assertSame('Fresh Produce Shop', $seller->fresh()->shop_name);

        $this->actingAs($admin)
            ->get(route('admin.sellers.index'))
            ->assertOk()
            ->assertSee($seller->name)
            ->assertSee('Pending');

        $this->actingAs($admin)
            ->patch(route('admin.sellers.approve', $seller))
            ->assertRedirect(route('admin.sellers.show', $seller));

        $seller->refresh();
        $this->assertSame('approved', $seller->seller_status);
        $this->assertTrue((bool) $seller->is_approved);

        $this->actingAs($seller)
            ->get(route('seller.dashboard'))
            ->assertOk();
    }
}
