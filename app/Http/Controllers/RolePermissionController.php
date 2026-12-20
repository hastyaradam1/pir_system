<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionController extends Controller
{
    /**
     * ROLES CRUD
     */
    public function roles()
    {
        $roles = Role::with('permissions')->get();

        return Inertia::render('Role/Index', compact('roles'));
    }

    public function createRole()
    {
        $permissions = Permission::latest()->get();

        return Inertia::render('Role/Create', compact('permissions'));
    }

    public function storeRole(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255|unique:roles'
        ]);

        $role = Role::create(['name' => $request->name]);
        $role->givePermissionTo($request->selectedpermissions);

        return redirect()->route('roles-permissions')->with('success', 'ڕۆڵەکە بە سەرکەوتوویی دروستکرا!');
    }

    public function editRole($id)
    {
        $role = Role::with('permissions')->find($id);
        $permissions = Permission::latest()->get();

        return Inertia::render('Role/Edit', compact('role', 'permissions'));
    }

    public function updateRole(Request $request, $id)
    {
        $request->validate(
            [
                'name'    => 'required|string|max:255|unique:roles,name,' . $id
            ],
            [
                'name.required' => 'ناوی ڕۆڵ پێویستە.',
                'name.unique' => 'ئەم ناوە پێشتر بەکارهاتووە.',
                'name.string' => 'ناوی ڕۆڵ دەبێت دەق بێت.',
            ]
        );

        $role = Role::findById($id);
        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->selectedpermissions);

        return redirect()->route('roles-permissions')->with('success', 'ڕۆڵەکە بە سەرکەوتوویی نوێکرایەوە!');
    }



public function destroyRole($id)
{
    $role = Role::findOrFail($id);

    if ($role->name === 'Admin') {
        return redirect()->route('roles-permissions')
            ->with('error', 'ناتوانرێت ڕۆڵی ئادمین بسڕدرێتەوە');
    }

    if ($role->users()->count() > 0) {
        return redirect()->route('roles-permissions')
            ->with('error', 'ئەم ڕۆڵە هەژماری هەیە و ناتوانرێت بسڕدرێتەوە');
    }

    $role->delete();

     return redirect()->route('roles-permissions')->with('success', 'ڕۆڵەکە بە سەرکەوتوویی سڕایەوە');
}





    /**
     * PERMISSIONS CRUD
     */
    public function createPermission()
    {
        $roles = Role::latest()->get();
        $permissions = Permission::latest()->get();

        return Inertia::render('Permission/Create', compact('roles', 'permissions'));
    }

    public function storePermission(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255|unique:permissions'
        ]);

        $permission = Permission::create(['name' => $request->name]);
        $permission->assignRole($request->selectedroles);

        $roles = Role::latest()->get();
        $permissions = Permission::latest()->get();

        return Inertia::render('Permission/Create', compact('roles', 'permissions'));
    }

    public function editPermission($id)
    {
        $permission = Permission::with('roles')->find($id);
        $roles = Role::latest()->get();

        return Inertia::render('Permission/Edit', compact('roles', 'permission'));
    }

    public function updatePermission(Request $request, $id)
    {
        $request->validate([
            'name'    => 'required|string|max:255|unique:permissions,name,' . $id
        ]);

        $permission = Permission::findById($id);
        $permission->update(['name' => $request->name]);
        $permission->syncRoles($request->selectedroles);

        return redirect()->route('roles-permissions');
    }

    public function destroyPermission($id)
    {
        $permission = Permission::findOrFail($id);
        $permission->delete();

        return redirect()->route('permission.create');
    }
}
