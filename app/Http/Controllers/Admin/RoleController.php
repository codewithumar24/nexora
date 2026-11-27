<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', [
            'roles'       => Role::withCount('users', 'permissions')->assignable()->get(),
            'permissions' => Permission::grouped(),
        ]);
    }

    public function create()
    {
        return view('admin.roles.create', ['permissions' => Permission::grouped()]);
    }

    public function store(RoleRequest $request)
    {
        $role = Role::create($request->safe()->except('permissions'));
        $role->permissions()->sync($request->input('permissions', []));

        if ($request->boolean('is_default')) {
            Role::whereKeyNot($role->id)->update(['is_default' => false]);
        }

        return $this->done('admin.roles.index', __('admin.role_created', ['name' => $role->name]));
    }

    public function edit(Role $role)
    {
        return view('admin.roles.edit', [
            'role'        => $role->load('permissions'),
            'permissions' => Permission::grouped(),
            'users'       => $role->users()->limit(12)->get(),
        ]);
    }

    public function update(RoleRequest $request, Role $role)
    {
        abort_if($role->is_system && $request->input('slug') !== $role->slug, 422, __('admin.system_role_slug_locked'));

        $role->update($request->safe()->except('permissions'));
        $role->permissions()->sync($request->input('permissions', []));

        if ($request->boolean('is_default')) {
            Role::whereKeyNot($role->id)->update(['is_default' => false]);
        }

        // Anyone holding this role needs their cached permission set rebuilt.
        $role->users->each->flushPermissionCache();

        return $this->done('admin.roles.index', __('admin.role_updated'));
    }

    public function destroy(Role $role)
    {
        abort_if($role->is_system, 422, __('admin.system_role_locked'));
        abort_if($role->users()->exists(), 422, __('admin.role_in_use'));

        $role->delete();

        return $this->done('admin.roles.index', __('admin.role_deleted'));
    }

    /* ---------------- Permissions catalogue ---------------- */

    public function permissions()
    {
        return view('admin.roles.permissions', ['groups' => Permission::grouped()]);
    }

    public function storePermission(Request $request)
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:80'],
            'slug'         => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_.-]+$/', 'unique:permissions,slug'],
            'group'        => ['required', 'string', 'max:48'],
            'description'  => ['nullable', 'string', 'max:255'],
            'is_dangerous' => ['nullable', 'boolean'],
        ]);

        Permission::create($data);

        return back()->with('success', __('admin.permission_created'));
    }

    public function destroyPermission(Permission $permission)
    {
        abort_if($permission->roles()->exists(), 422, __('admin.permission_in_use'));

        $permission->delete();

        return back()->with('success', __('admin.permission_deleted'));
    }
}
