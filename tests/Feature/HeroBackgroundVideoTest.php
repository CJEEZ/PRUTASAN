<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeroBackgroundVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_hero_uses_the_muted_fruit_video_with_a_fallback_image(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('video/hero-fruits.mp4')
            ->assertSee('hero-background-video')
            ->assertSee('bg-emerald-900/65')
            ->assertSee('bg-transparent')
            ->assertSee('border-0')
            ->assertSee('shadow-none')
            ->assertSee('autoplay', false)
            ->assertSee('loop', false)
            ->assertSee('muted', false)
            ->assertSee('playsinline', false)
            ->assertSee('Screenshot 2026-07-04 102403.png');
    }

    public function test_catalog_hero_uses_the_muted_fruit_video_with_a_fallback_image(): void
    {
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('video/hero-fruits.mp4')
            ->assertSee('hero-background-video')
            ->assertSee('bg-emerald-900/65')
            ->assertSee('bg-transparent')
            ->assertSee('border-0')
            ->assertSee('shadow-none')
            ->assertSee('autoplay', false)
            ->assertSee('loop', false)
            ->assertSee('muted', false)
            ->assertSee('playsinline', false)
            ->assertSee('Screenshot 2026-07-04 102403.png');
    }
}
