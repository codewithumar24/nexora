<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CoreSeeder::class);
    }

    protected function userWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', $slug)->first());

        return $user->fresh();
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_a_customer_cannot_open_the_console(): void
    {
        $this->actingAs($this->userWithRole('analyst'))
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_an_administrator_can_open_the_console(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_support_cannot_reach_billing(): void
    {
        $this->actingAs($this->userWithRole('support'))
            ->get(route('admin.billing.overview'))
            ->assertForbidden();
    }

    public function test_finance_can_reach_billing(): void
    {
        $this->actingAs($this->userWithRole('finance'))
            ->get(route('admin.billing.overview'))
            ->assertOk();
    }

    public function test_only_role_managers_can_edit_roles(): void
    {
        $this->actingAs($this->userWithRole('editor'))
            ->get(route('admin.roles.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('super-admin'))
            ->get(route('admin.roles.index'))
            ->assertOk();
    }

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        $admin = $this->userWithRole('super-admin');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertStatus(422);

        $this->assertNotSoftDeleted($admin);
    }
}
