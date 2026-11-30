<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_expose_search_engine_metadata(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta name="robots" content="index,follow"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('<meta property="og:image" content="' . asset('ORNOSFARM_LOGOS.png') . '">', false)
            ->assertSee('<meta property="og:image:alt"', false)
            ->assertSee('<link rel="icon" type="image/png" href="' . asset('ORNOSFARM_LOGOS.png') . '">', false)
            ->assertSee('application/ld+json', false);
    }

    public function test_private_pages_are_not_indexed(): void
    {
        $response = $this->get(route('tracking.search'));

        $response->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow"', false);
    }

    public function test_robots_and_sitemap_are_available(): void
    {
        $this->get(route('seo.robots'))
            ->assertOk()
            ->assertSee('Sitemap: ' . route('seo.sitemap'), false);

        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset', false)
            ->assertSee(route('home'), false);
    }
}
