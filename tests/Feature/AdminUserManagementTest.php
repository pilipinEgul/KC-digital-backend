<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['superadmin', 'admin', 'employee'] as $r) {
            Role::findOrCreate($r, 'web');
        }
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_admin_can_list_users(): void
    {
        $this->signIn('admin');
        User::factory()->count(3)->create();

        $this->getJson('/api/v1/admin/users')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'role', 'is_active']]]);
    }

    public function test_employee_cannot_list_users(): void
    {
        $this->signIn('employee');
        $this->getJson('/api/v1/admin/users')->assertStatus(403);
    }

    public function test_guest_cannot_list_users(): void
    {
        $this->getJson('/api/v1/admin/users')->assertStatus(401);
    }

    public function test_admin_can_create_a_user_with_a_role(): void
    {
        $this->signIn('admin');

        $res = $this->postJson('/api/v1/admin/users', [
            'name' => 'New Hire',
            'email' => 'new.hire@kc.example',
            'password' => 'password123',
            'role' => 'employee',
        ]);

        $res->assertStatus(201)->assertJsonPath('data.role', 'employee');
        $this->assertDatabaseHas('users', ['email' => 'new.hire@kc.example']);
    }

    public function test_admin_can_update_role_and_status(): void
    {
        $this->signIn('admin');
        $target = User::factory()->create();
        $target->assignRole('employee');

        $this->patchJson("/api/v1/admin/users/{$target->id}", [
            'role' => 'admin',
            'is_active' => false,
        ])->assertStatus(200)->assertJsonPath('data.role', 'admin')->assertJsonPath('data.is_active', false);
    }

    public function test_admin_can_delete_a_user_but_not_self(): void
    {
        $admin = $this->signIn('admin');
        $target = User::factory()->create();

        $this->deleteJson("/api/v1/admin/users/{$target->id}")->assertStatus(204);
        $this->assertSoftDeleted('users', ['id' => $target->id]);

        $this->deleteJson("/api/v1/admin/users/{$admin->id}")->assertStatus(422);
    }
}
