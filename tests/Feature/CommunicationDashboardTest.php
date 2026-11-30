<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Inquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CommunicationDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_header_has_notification_bell_and_unread_indicator(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->followingRedirects()->get('/');

        $response->assertStatus(200);
        $response->assertSee('Start Selling');
        $response->assertSee('aria-label="Notifications"', false);
        $response->assertSee('id="header-notification-panel"', false);
        $response->assertSee("onsubmit=\"return confirm('Are you sure you want to log out?');\"", false);
    }

    public function test_admin_header_has_notification_bell_and_unread_badge(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        \App\Models\Notification::create([
            'user_id' => $admin->id,
            'type' => 'order_update',
            'title' => 'New order activity',
            'message' => 'A customer placed a fresh order.',
            'is_read' => false,
        ]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('aria-label="Notifications"', false);
        $response->assertSee('id="admin-notification-toggle"', false);
        $response->assertSee('id="admin-notification-badge"', false);
        $response->assertSee('Mark all read');
        $response->assertSee("onsubmit=\"return confirm('Are you sure you want to log out?');\"", false);
    }

    public function test_customer_profile_shows_messages_section(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get('/profile/notifications');

        $response->assertStatus(200);
        $response->assertSee('Messages');
        $response->assertSee('Your message inbox will show active conversations here.');
        $response->assertDontSee('Send a message to the farm team');
        $response->assertSee('bg-gradient-to-br from-emerald-50 via-slate-50 to-orange-50', false);
        $response->assertSee('bg-white', false);
        $response->assertDontSee('bg-[#07170f]', false);
    }

    public function test_customer_messages_show_unread_incoming_count_per_contact(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Clarence Admin']);
        $conversation = Conversation::create([
            'user_id_1' => min($customer->id, $admin->id),
            'user_id_2' => max($customer->id, $admin->id),
            'thread_key' => 'users:' . min($customer->id, $admin->id) . ':' . max($customer->id, $admin->id),
            'subject' => 'Customer support',
            'target_role' => 'customer',
            'last_message_at' => now(),
        ]);

        foreach ([
            [$admin, $customer, false, 'Unread from admin'],
            [$admin, $customer, true, 'Read from admin'],
            [$customer, $admin, false, 'Unread from customer'],
        ] as [$sender, $recipient, $isRead, $message]) {
            Inquiry::create([
                'conversation_id' => $conversation->id,
                'user_id' => $sender->id,
                'sender_id' => $sender->id,
                'recipient_id' => $recipient->id,
                'name' => $sender->name,
                'email' => $sender->email,
                'recipient_email' => $recipient->email,
                'subject' => 'Customer support',
                'category' => 'general',
                'target_role' => $recipient->role,
                'priority' => 'normal',
                'message' => $message,
                'is_read' => $isRead,
                'status' => 'pending',
                'thread_key' => $conversation->thread_key,
            ]);
        }

        $response = $this->actingAs($customer)->get('/profile/notifications');

        $response->assertOk()
            ->assertSee('Clarence Admin')
            ->assertSee('aria-label="1 unread messages"', false);
    }

    public function test_customer_profile_dashboard_uses_light_responsive_order_cards(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get(route('profile.show'));

        $response->assertOk()
            ->assertSee('Customer Dashboard')
            ->assertSee('purchase-filter', false)
            ->assertSee('xl:hidden', false)
            ->assertSee('border border-slate-200 bg-white', false)
            ->assertDontSee('bg-[#0d2f1b]', false);
    }

    public function test_customer_dashboard_shows_unread_message_and_order_update_counts(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);

        foreach ([
            [$user, 'message'],
            [$user, 'order_update'],
            [$otherUser, 'message'],
        ] as [$recipient, $type]) {
            \App\Models\Notification::create([
                'user_id' => $recipient->id,
                'type' => $type,
                'title' => 'Dashboard notification',
                'message' => 'Notification content',
                'is_read' => false,
            ]);
        }

        $response = $this->actingAs($user)->get(route('profile.show'));

        $response->assertOk()
            ->assertSee('aria-label="1 unread messages"', false)
            ->assertSee('data-profile-message-counter', false)
            ->assertSee('aria-label="1 unread order updates"', false);
    }

    public function test_seller_messages_page_shows_messages_section(): void
    {
        $user = User::factory()->create(['role' => 'seller', 'seller_status' => 'approved']);

        $response = $this->actingAs($user)->get('/seller/messages');

        $response->assertStatus(200);
        $response->assertSee('Messages');
        $response->assertSee('Inbox');
        $response->assertSee('No conversations yet');
    }

    public function test_seller_navigation_shows_unread_message_and_shipment_counts(): void
    {
        $seller = User::factory()->create(['role' => 'seller', 'seller_status' => 'approved']);

        foreach (['message', 'order_update'] as $type) {
            \App\Models\Notification::create([
                'user_id' => $seller->id,
                'type' => $type,
                'title' => 'Seller notification',
                'message' => 'Notification content',
                'is_read' => false,
            ]);
        }

        $response = $this->actingAs($seller)->get('/seller/messages');

        $response->assertOk()
            ->assertSee('aria-label="1 unread messages"', false)
            ->assertSee('aria-label="1 unread shipment updates"', false);
    }

    public function test_seller_messages_page_uses_uploaded_profile_photo(): void
    {
        $user = User::factory()->create([
            'role' => 'seller',
            'seller_status' => 'approved',
            'name' => 'Seller Photo User',
            'profile_photo_path' => 'profile_photos/seller-profile.png',
        ]);

        $response = $this->actingAs($user)->get('/seller/messages');

        $response->assertStatus(200);
        $response->assertSee('storage/profile_photos/seller-profile.png');
    }

    public function test_admin_dashboard_has_messages_category(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('/admin/messages');
        $response->assertDontSee('Send a message and review recent communications');
    }

    public function test_admin_profile_page_loads_with_admin_specific_content(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'System Admin',
            'email' => 'admin.profile@example.com',
        ]);

        $response = $this->actingAs($admin)->get('/admin/profile');

        $response->assertStatus(200);
        $response->assertSee('System Admin');
        $response->assertSee('Admin Profile');
        $response->assertSee('Platform Overview');
        $response->assertSee('Change password');
    }

    public function test_admin_profile_can_upload_profile_photo(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'System Admin',
            'email' => 'admin.photo@example.com',
        ]);

        $response = $this->actingAs($admin)->post('/admin/profile', [
            'name' => 'System Admin',
            'email' => 'admin.photo@example.com',
            'profile_photo' => UploadedFile::fake()->create('admin-avatar.png', 100, 'image/png'),
        ]);

        $response->assertRedirect(route('admin.profile'));
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'email' => 'admin.photo@example.com',
        ]);
        $admin->refresh();
        $this->assertNotNull($admin->profile_photo_path);
    }

    public function test_admin_messages_page_lists_newly_created_registered_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin User', 'email' => 'admin@example.com']);
        $newCustomer = User::factory()->create(['role' => 'customer', 'name' => 'New Customer', 'email' => 'newcustomer@example.com']);

        $response = $this->actingAs($admin)->get('/admin/messages');

        $response->assertStatus(200);
        $response->assertSee('New Customer');
        $response->assertSee('customer');
    }

    public function test_admin_delete_conversation_removes_only_the_thread_not_the_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin User', 'email' => 'admin@example.com']);
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Delete Me Customer', 'email' => 'delete-me@example.com']);

        $conversation = Conversation::create([
            'user_id_1' => $admin->id,
            'user_id_2' => $customer->id,
            'thread_key' => 'users:' . min($admin->id, $customer->id) . ':' . max($admin->id, $customer->id),
            'subject' => 'Customer support',
            'target_role' => 'customer',
            'last_message_at' => now(),
        ]);

        Inquiry::create([
            'conversation_id' => $conversation->id,
            'user_id' => $admin->id,
            'sender_id' => $admin->id,
            'recipient_id' => $customer->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'recipient_email' => $customer->email,
            'subject' => 'Customer support',
            'category' => 'general',
            'target_role' => 'customer',
            'priority' => 'normal',
            'message' => 'Hello from admin',
            'is_read' => true,
            'status' => 'pending',
            'thread_key' => 'users:' . min($admin->id, $customer->id) . ':' . max($admin->id, $customer->id),
        ]);

        $this->actingAs($admin)->delete('/inquiries/conversations/' . $conversation->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
        $this->assertDatabaseMissing('inquiries', ['conversation_id' => $conversation->id]);

        $response = $this->actingAs($admin)->get('/admin/messages');
        $response->assertStatus(200);
        $response->assertSee('Delete Me Customer');
    }

    public function test_chat_message_is_saved_for_the_recipient(): void
    {
        $sender = User::factory()->create(['role' => 'user', 'name' => 'Jane Customer', 'email' => 'jane@example.com']);
        $recipient = User::factory()->create(['role' => 'seller', 'name' => 'Seller One', 'email' => 'seller@example.com']);

        $response = $this->actingAs($sender)->post('/inquiries', [
            'message' => 'Hello seller, can you confirm my order?',
            'recipient_email' => $recipient->email,
            'recipient_name' => $recipient->name,
            'recipient_role' => 'seller',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('inquiries', [
            'user_id' => $sender->id,
            'email' => $sender->email,
            'target_role' => 'seller',
            'message' => 'Hello seller, can you confirm my order?',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $recipient->id,
            'type' => 'message',
            'title' => 'New message from ' . $sender->name,
            'message' => 'Hello seller, can you confirm my order?',
        ]);

        $this->actingAs($recipient)
            ->getJson(route('inquiries.contacts.messages', ['contact' => $sender->id]))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.direction', 'incoming')
            ->assertJsonPath('messages.0.text', 'Hello seller, can you confirm my order?');

        $unrelatedUser = User::factory()->create(['role' => 'customer']);
        $this->actingAs($unrelatedUser)
            ->getJson(route('inquiries.contacts.messages', ['contact' => $sender->id]))
            ->assertOk()
            ->assertJsonCount(0, 'messages');
    }

    public function test_inbox_updates_show_the_total_messages_sent_by_each_contact(): void
    {
        $sender = User::factory()->create(['role' => 'customer']);
        $recipient = User::factory()->create(['role' => 'seller']);

        foreach (['First message', 'Second message'] as $message) {
            $this->actingAs($sender)->postJson(route('inquiries.store'), [
                'message' => $message,
                'recipient_id' => $recipient->id,
                'recipient_name' => $recipient->name,
                'recipient_role' => 'seller',
            ])->assertOk();
        }

        $this->actingAs($recipient)
            ->getJson(route('inquiries.inbox.updates'))
            ->assertOk()
            ->assertJsonPath('updates.' . $sender->id . '.message_count', 2)
            ->assertJsonPath('updates.' . $sender->id . '.contact.name', $sender->name);

        Inquiry::query()
            ->where('sender_id', $sender->id)
            ->where('recipient_id', $recipient->id)
            ->update(['is_read' => true]);

        $this->getJson(route('inquiries.inbox.updates'))
            ->assertOk()
            ->assertJsonPath('updates.' . $sender->id . '.message_count', 2);

        $this->assertDatabaseHas('inquiries', [
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'is_read' => true,
        ]);
    }

    public function test_arindo_inquiry_shows_its_listing_details_and_photos_to_customer_and_seller(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $seller = User::factory()->create(['role' => 'seller', 'seller_status' => 'approved']);
        $category = Category::create(['name' => 'Arindo', 'slug' => 'arindo-inquiry']);
        $property = Product::create([
            'name' => 'Mango Grove',
            'description' => 'A productive farm near Victoria.',
            'price' => 250000,
            'stock' => 1,
            'unit' => 'property',
            'category_id' => $category->id,
            'seller_id' => $seller->id,
            'image_url' => 'https://fruitexpress.test/storage/arindo/mango-grove.jpg',
            'is_arindo' => true,
            'arindo_status' => 'available_for_arindo',
            'loan_amount' => 100000,
            'term_years' => 5,
            'location' => 'Victoria, Oriental Mindoro',
            'postal_code' => '5205',
            'map_location' => '13.1770, 121.2780',
            'crop_yield_description' => 'Mango trees with an annual harvest.',
            'land_photo_urls' => ['https://fruitexpress.test/storage/arindo/mango-grove-land.jpg'],
            'soil_report_url' => 'https://fruitexpress.test/storage/arindo/soil-report.pdf',
            'legal_document_url' => 'https://fruitexpress.test/storage/arindo/title.pdf',
        ]);

        $this->actingAs($customer)
            ->get(route('profile.notifications', ['recipient_id' => $seller->id, 'product_id' => $property->id]))
            ->assertOk()
            ->assertSee('Mango Grove')
            ->assertSee('name="product_id" value="' . $property->id . '"', false);

        $this->postJson(route('inquiries.store'), [
            'message' => 'I am interested in this property.',
            'recipient_id' => $seller->id,
            'recipient_name' => $seller->name,
            'recipient_role' => 'seller',
            'product_id' => $property->id,
        ])
            ->assertOk()
            ->assertJsonPath('auto_reply.is_auto_reply', true)
            ->assertJsonPath('auto_reply.direction', 'incoming')
            ->assertJsonPath('arindo.name', 'Mango Grove')
            ->assertJsonPath('auto_reply.text', 'Hi ' . $customer->name . ', thanks for your interest in Mango Grove. This automatic acknowledgment confirms your message reached ' . ($seller->shop_name ?: $seller->name) . '. The seller will reply when available.');

        $this->get(route('profile.notifications', ['recipient_id' => $seller->id]))
            ->assertOk()
            ->assertSee('mango-grove-land.jpg')
            ->assertSee('soil-report.pdf');

        $this->postJson(route('inquiries.store'), [
            'message' => 'Could you share more details?',
            'recipient_id' => $seller->id,
            'recipient_name' => $seller->name,
            'recipient_role' => 'seller',
            'product_id' => $property->id,
        ])
            ->assertOk()
            ->assertJsonPath('auto_reply', null);

        $inquiry = Inquiry::where('sender_id', $customer->id)->firstOrFail();
        $this->assertSame($property->id, $inquiry->product_id);
        $this->assertSame(1, Inquiry::where('conversation_id', $inquiry->conversation_id)
            ->where('category', Inquiry::CATEGORY_ARINDO_AUTO_REPLY)
            ->where('product_id', $property->id)
            ->count());

        $this->actingAs($seller)
            ->get('/seller/messages')
            ->assertOk()
            ->assertSee('Automatic reply')
            ->assertSee('Mango Grove')
            ->assertSee('mango-grove.jpg')
            ->assertSee('Victoria, Oriental Mindoro')
            ->assertSee('Mango trees with an annual harvest.')
            ->assertSee('mango-grove-land.jpg')
            ->assertSee('soil-report.pdf')
            ->assertSee('title.pdf');

        $this->getJson(route('inquiries.contacts.messages', ['contact' => $customer->id]))
            ->assertOk()
            ->assertJsonPath('messages.0.arindo.name', 'Mango Grove')
            ->assertJsonPath('messages.0.arindo.location', 'Victoria, Oriental Mindoro')
            ->assertJsonPath('messages.0.arindo.land_photos.0', 'https://fruitexpress.test/storage/arindo/mango-grove-land.jpg')
            ->assertJsonPath('messages.1.is_auto_reply', true)
            ->assertJsonPath('messages.1.arindo', null);

        $this->actingAs($customer)
            ->getJson(route('inquiries.contacts.messages', ['contact' => $seller->id]))
            ->assertOk()
            ->assertJsonPath('messages.0.arindo.name', 'Mango Grove')
            ->assertJsonPath('messages.0.arindo.location', 'Victoria, Oriental Mindoro')
            ->assertJsonPath('messages.0.arindo.soil_report_url', 'https://fruitexpress.test/storage/arindo/soil-report.pdf')
            ->assertJsonPath('messages.1.is_auto_reply', true);

        $unrelatedCustomer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($unrelatedCustomer)
            ->getJson(route('inquiries.contacts.messages', ['contact' => $seller->id]))
            ->assertOk()
            ->assertJsonCount(0, 'messages');
    }

    public function test_arindo_inquiry_cannot_be_sent_to_another_seller(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $seller = User::factory()->create(['role' => 'seller', 'seller_status' => 'approved']);
        $otherSeller = User::factory()->create(['role' => 'seller', 'seller_status' => 'approved']);
        $category = Category::create(['name' => 'Arindo', 'slug' => 'arindo-inquiry-owner-check']);
        $property = Product::create([
            'name' => 'Private Listing',
            'price' => 250000,
            'stock' => 1,
            'category_id' => $category->id,
            'seller_id' => $seller->id,
            'is_arindo' => true,
        ]);

        $this->actingAs($customer)
            ->from('/profile/notifications')
            ->post(route('inquiries.store'), [
                'message' => 'Please send me details.',
                'recipient_id' => $otherSeller->id,
                'recipient_role' => 'seller',
                'product_id' => $property->id,
            ])
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseMissing('inquiries', ['product_id' => $property->id]);
    }

    public function test_role_based_messages_are_kept_separate_per_user(): void
    {
        $customerOne = User::factory()->create(['role' => 'customer', 'name' => 'Customer One', 'email' => 'customer1@example.com']);
        $customerTwo = User::factory()->create(['role' => 'customer', 'name' => 'Customer Two', 'email' => 'customer2@example.com']);

        $this->actingAs($customerOne)->post('/inquiries', [
            'message' => 'Support for customer one',
            'recipient_name' => 'Support team',
            'recipient_email' => 'support@fruitexpress.com',
            'recipient_role' => 'support',
        ])->assertRedirect();

        $this->actingAs($customerTwo)->post('/inquiries', [
            'message' => 'Support for customer two',
            'recipient_name' => 'Support team',
            'recipient_email' => 'support@fruitexpress.com',
            'recipient_role' => 'support',
        ])->assertRedirect();

        $this->assertSame(2, Conversation::where('target_role', 'support')->count());
        $this->assertSame(2, Inquiry::where('target_role', 'support')->count());
    }

    public function test_different_admin_contacts_do_not_share_the_same_role_thread(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Customer One', 'email' => 'customer@example.com']);

        $this->actingAs($customer)->post('/inquiries', [
            'message' => 'Message to admin alpha',
            'recipient_name' => 'Admin Alpha',
            'recipient_role' => 'admin',
        ])->assertRedirect();

        $this->actingAs($customer)->post('/inquiries', [
            'message' => 'Message to admin beta',
            'recipient_name' => 'Admin Beta',
            'recipient_role' => 'admin',
        ])->assertRedirect();

        $this->assertSame(2, Conversation::where('target_role', 'admin')->count());
        $this->assertSame(2, Inquiry::where('target_role', 'admin')->count());
    }
}
