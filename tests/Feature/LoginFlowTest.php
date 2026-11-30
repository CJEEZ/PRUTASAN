<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_registration_pages_share_the_auth_design(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('auth-glass-card', false)
            ->assertSee('rgba(255, 255, 255, 0.72)', false)
            ->assertSee('perspective(1000px)', false)
            ->assertSee('video/hero-fruits.mp4')
            ->assertSee('autoplay', false)
            ->assertSee('loop', false)
            ->assertSee('muted', false)
            ->assertSee('playsinline', false)
            ->assertDontSee('poster=', false)
            ->assertDontSee('auth-road-background.jpg')
            ->assertSeeInOrder([
                '<nav class="mobile-bottom-nav md:hidden">',
                'href="'.route('home').'"',
                'href="'.route('catalog.index').'"',
                'href="'.route('login').'"',
                '<span>Log in</span>',
                '</nav>',
            ], false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('auth-glass-card', false)
            ->assertSee('rgba(255, 255, 255, 0.72)', false)
            ->assertSee('perspective(1000px)', false)
            ->assertSee('video/hero-fruits.mp4')
            ->assertSee('autoplay', false)
            ->assertSee('loop', false)
            ->assertSee('muted', false)
            ->assertSee('playsinline', false)
            ->assertDontSee('poster=', false)
            ->assertDontSee('auth-road-background.jpg')
            ->assertSee('Create Customer Account')
            ->assertSee('Create Driver Account');
    }

    public function test_customer_registration_logs_in_and_redirects_to_the_dashboard(): void
    {
        $this->withoutMiddleware();

        $response = $this->post('/register', [
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'customer',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'customer@example.com',
            'role' => 'customer',
        ]);
    }

    public function test_driver_registration_shows_success_message_without_logging_in(): void
    {
        $this->withoutMiddleware();

        $response = $this->post('/register', [
            'name' => 'Driver User',
            'email' => 'driver@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'driver',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHas('signup_success', 'Your driver account has been created. Please log in with your email and password.');
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'driver@example.com',
            'role' => 'driver',
        ]);
    }

    public function test_user_can_login_and_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'clarencejohn@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_login_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@fruitexpress.com',
            'password' => Hash::make('admin123456'),
            'role' => 'admin',
        ]);

        $response = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'admin123456',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_only_canonical_admin_email_can_login_as_admin(): void
    {
        $otherAdmin = User::factory()->create([
            'email' => 'otheradmin@example.com',
            'password' => Hash::make('admin123456'),
            'role' => 'admin',
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => $otherAdmin->email,
            'password' => 'admin123456',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('admin');
        $this->assertGuest();

        $canonicalAdmin = User::factory()->create([
            'email' => 'admin@fruitexpress.com',
            'password' => Hash::make('admin123456'),
            'role' => 'admin',
        ]);

        $loginResponse = $this->from('/admin/login')->post('/admin/login', [
            'email' => $canonicalAdmin->email,
            'password' => 'admin123456',
        ]);

        $loginResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($canonicalAdmin);
    }
}
