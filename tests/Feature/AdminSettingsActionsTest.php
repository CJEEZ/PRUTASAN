<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminSettingsActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_page_shows_working_action_forms(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(route('admin.settings.clear-cache'), false)
            ->assertSee(route('admin.settings.optimize-database'), false)
            ->assertSee(route('admin.settings.export-database'), false);
    }

    public function test_admin_can_clear_application_cache(): void
    {
        Artisan::shouldReceive('call')
            ->once()
            ->with('optimize:clear')
            ->andReturn(0);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.settings.clear-cache'))
            ->assertRedirect()
            ->assertSessionHas('success', 'Application cache cleared successfully.');
    }

    public function test_admin_can_optimize_the_sqlite_database(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.settings.optimize-database'))
            ->assertRedirect()
            ->assertSessionHas('success', 'Database optimization completed successfully.');
    }

    public function test_admin_can_download_a_sqlite_database_export(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->post(route('admin.settings.export-database'))
            ->assertOk()
            ->assertHeader('content-type', 'application/sql; charset=UTF-8')
            ->assertHeader('content-disposition');

        $dump = $response->streamedContent();
        $this->assertStringContainsString('CREATE TABLE "users"', $dump);
        $this->assertStringContainsString('INSERT INTO "users"', $dump);
    }
}
