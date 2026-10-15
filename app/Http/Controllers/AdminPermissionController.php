<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPermissionController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);

        return view('admin.permissions.index', [
            'roles' => Role::with('permissions')->orderBy('label')->get(),
            'permissions' => Permission::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Role $role, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        $data = $request->validate(['permissions' => ['sometimes', 'array'], 'permissions.*' => ['integer', 'exists:permissions,id']]);
        $role->permissions()->sync($data['permissions'] ?? []);
        $audit->log($request, 'role.permissions.updated', $role, ['permission_ids' => $data['permissions'] ?? []]);

        return back()->with('success', 'Permissions updated for '.$role->label.'.');
    }
}
