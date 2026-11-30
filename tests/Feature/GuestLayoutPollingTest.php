<?php

namespace Tests\Feature;

use Tests\TestCase;

class GuestLayoutPollingTest extends TestCase
{
    public function test_guest_login_page_disables_authenticated_and_cart_polling(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('const canLoadNotifications = false;', false)
            ->assertSee('if (canLoadNotifications)', false)
            ->assertSee('function cartSidebarReady()', false)
            ->assertSee('if (!cartSidebarReady()) return;', false)
            ->assertDontSee('id="open-cart-sidebar"', false);
    }
}
