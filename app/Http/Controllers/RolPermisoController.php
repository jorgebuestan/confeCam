<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolPermisoController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->get();
        $permisos = Permission::all();

        return view('roles.index', compact('roles', 'permisos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'    => 'required|string|unique:roles,name',
            'permisos'  => 'nullable|array',
            'permisos.*' => 'exists:permissions,name',
        ]);

        $rol = Role::create(['name' => $request->nombre]);

        if ($request->has('permisos')) {
            $rol->syncPermissions($request->permisos);
        }

        return response()->json(['success' => true, 'message' => 'Rol creado correctamente.']);
    }

    public function update(Request $request, $id)
    {
        $rol = Role::findOrFail($id);

        $request->validate([
            'nombre'    => 'required|string|unique:roles,name,' . $id,
        ]);

        $rol->name = $request->nombre;
        $rol->save();

        return response()->json(['success' => true, 'message' => 'Rol actualizado correctamente.']);
    }

    public function asignarPermisos(Request $request, $id)
    {
        $rol = Role::findOrFail($id);

        $request->validate([
            'permisos'  => 'nullable|array',
            'permisos.*' => 'exists:permissions,name',
        ]);

        $rol->syncPermissions($request->permisos);

        return response()->json(['success' => true, 'message' => 'Permisos asignados correctamente.']);
    }

    public function destroy($id)
    {
        $rol = Role::findOrFail($id);
        $rol->delete();

        return response()->json(['success' => true, 'message' => 'Rol eliminado correctamente.']);
    }
}
