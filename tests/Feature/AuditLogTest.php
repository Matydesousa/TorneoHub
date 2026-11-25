<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_actions_are_recorded_and_audit_screen_is_admin_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $organizer = User::factory()->create(['role' => 'organizer']);

        $this->actingAs($organizer)->get(route('admin.audit.index'))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.teams.store'), [
            'name' => 'Equipo Auditable',
            'short_name' => 'Auditable',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admin.teams.store',
        ]);

        $this->actingAs($admin)->get(route('admin.audit.index'))
            ->assertOk()
            ->assertSee('Creó un equipo');
        $this->assertGreaterThan(0, AuditLog::count());
    }
}
