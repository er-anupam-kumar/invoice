<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MaintenanceConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_the_maintenance_console(): void
    {
        $this->get(route('super.maintenance.index'))
            ->assertRedirect(route('login'));

        $this->post(route('super.maintenance.run'), ['operation' => 'clear_optimized_cache'])
            ->assertRedirect(route('login'));
    }

    public function test_super_admin_can_view_only_allowlisted_maintenance_actions(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)
            ->get(route('super.maintenance.index'))
            ->assertOk()
            ->assertSee('Server maintenance')
            ->assertSee('php artisan migrate:status')
            ->assertSee('php artisan optimize:clear')
            ->assertSee('php artisan migrate --force')
            ->assertDontSee('name="command"', false);
    }

    public function test_non_super_admin_cannot_view_or_run_maintenance_actions(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Vendor Owner', 'web'));
        Artisan::shouldReceive('call')->never();

        $this->actingAs($user)
            ->get(route('super.maintenance.index'))
            ->assertForbidden();

        $this->post(route('super.maintenance.run'), ['operation' => 'clear_optimized_cache'])
            ->assertForbidden();
    }

    public function test_super_admin_can_run_the_allowlisted_cache_clear_action(): void
    {
        $admin = $this->createSuperAdmin();
        Artisan::shouldReceive('call')
            ->once()
            ->with('optimize:clear', [])
            ->andReturn(0);
        Artisan::shouldReceive('output')
            ->once()
            ->andReturn('Caches cleared.');

        $this->actingAs($admin)
            ->post(route('super.maintenance.run'), ['operation' => 'clear_optimized_cache'])
            ->assertRedirect(route('super.maintenance.index'))
            ->assertSessionHas('success', 'Clear application caches completed.')
            ->assertSessionHas('maintenance_output', 'Caches cleared.');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->getKey(),
            'action' => 'superadmin.maintenance.executed',
        ]);
    }

    public function test_arbitrary_commands_are_rejected(): void
    {
        $admin = $this->createSuperAdmin();
        Artisan::shouldReceive('call')->never();

        $this->actingAs($admin)
            ->from(route('super.maintenance.index'))
            ->post(route('super.maintenance.run'), ['operation' => 'whoami'])
            ->assertRedirect(route('super.maintenance.index'))
            ->assertSessionHasErrors('operation');
    }

    public function test_migrations_require_confirmation_before_execution(): void
    {
        $admin = $this->createSuperAdmin();
        Artisan::shouldReceive('call')->never();

        $this->actingAs($admin)
            ->from(route('super.maintenance.index'))
            ->post(route('super.maintenance.run'), ['operation' => 'run_migrations'])
            ->assertRedirect(route('super.maintenance.index'))
            ->assertSessionHasErrors('confirm_migrations');
    }

    public function test_super_admin_can_run_confirmed_migrations_with_force_enabled(): void
    {
        $admin = $this->createSuperAdmin();
        Artisan::shouldReceive('call')
            ->once()
            ->with('migrate', ['--force' => true])
            ->andReturn(0);
        Artisan::shouldReceive('output')
            ->once()
            ->andReturn('Nothing to migrate.');

        $this->actingAs($admin)
            ->post(route('super.maintenance.run'), [
                'operation' => 'run_migrations',
                'confirm_migrations' => '1',
            ])
            ->assertRedirect(route('super.maintenance.index'))
            ->assertSessionHas('success', 'Run pending migrations completed.');
    }

    private function createSuperAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Super Admin', 'web'));

        return $admin;
    }
}
