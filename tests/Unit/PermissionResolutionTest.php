<?php

namespace Tests\Unit;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The resolution order is the most security-sensitive logic in the platform,
 * so it gets tested directly rather than only through HTTP.
 */
class PermissionResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CoreSeeder::class);
    }

    public function test_a_role_grants_its_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'support')->first());

        $this->assertTrue($user->can('support.reply'));
        $this->assertFalse($user->can('billing.refund'));
    }

    public function test_a_direct_grant_adds_a_permission_the_role_lacks(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'support')->first());

        $user->grantPermission('billing.refund');

        $this->assertTrue($user->fresh()->can('billing.refund'));
    }

    public function test_a_direct_denial_beats_the_role(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'finance')->first());

        $this->assertTrue($user->can('billing.refund'));

        $user->revokePermission('billing.refund');

        $this->assertFalse($user->fresh()->can('billing.refund'));
    }

    public function test_a_denial_survives_a_later_role_that_would_grant_it(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'support')->first());
        $user->revokePermission('billing.refund');

        $user->assignRole(Role::where('slug', 'finance')->first());

        $this->assertFalse($user->fresh()->can('billing.refund'));
    }

    public function test_super_admin_passes_every_check(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'super-admin')->first());

        $this->assertTrue($user->can('billing.refund'));
        $this->assertTrue($user->can('system.maintenance'));
        $this->assertTrue($user->can('a.permission.that.does.not.exist'));
    }

    public function test_wildcards_match_a_permission_group(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'finance')->first());

        $this->assertTrue($user->can('billing.*'));
        $this->assertFalse($user->can('content.*'));
    }

    public function test_authority_ranking_prevents_editing_upwards(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::where('slug', 'admin')->first());

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::where('slug', 'super-admin')->first());

        $analyst = User::factory()->create();
        $analyst->assignRole(Role::where('slug', 'analyst')->first());

        $this->assertTrue($admin->outranks($analyst));
        $this->assertFalse($admin->outranks($superAdmin));
    }
}
