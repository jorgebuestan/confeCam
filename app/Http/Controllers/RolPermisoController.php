<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\DB;

class RolPermisoController extends Controller
{

    public function index()
    {
        // Autorización: Ver Roles y Permisos
        abort_unless(request()->user()->can('Administrar Usuarios - Roles y Permisos - Ver'), 403);

        // Roles (guard web) con permisos ordenados
        $roles = Role::where('guard_name', 'web')
            ->with(['permissions' => fn($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        // Estructura por rol (y lista de IDs para el modal de edición)
        $rolesTree = $roles->map(function ($role) {
            $tree = [];

            foreach ($role->permissions as $perm) {
                [$mod, $sub, $acc] = array_pad(preg_split('/\s*-\s*/', $perm->name, 3), 3, null);
                $mod = $mod ?: 'Otros';
                $sub = $sub ?: 'General';
                $acc = $acc ?: 'Ver';
                $tree[$mod][$sub][] = $acc;
            }

            // Ordenar y normalizar
            ksort($tree, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($tree as $m => $subs) {
                ksort($subs, SORT_NATURAL | SORT_FLAG_CASE);
                foreach ($subs as $s => $acciones) {
                    $uniq = array_values(array_unique($acciones));
                    sort($uniq, SORT_NATURAL | SORT_FLAG_CASE);
                    $tree[$m][$s] = $uniq;
                }
            }

            return [
                'id'             => $role->id,
                'name'           => $role->name,
                'count'          => $role->permissions->count(),
                'tree'           => $tree,
                'permissions'    => $role->permissions->pluck('name')->values(),
                'permission_ids' => $role->permissions->pluck('id')->values(),
            ];
        });

        // Permisos del guard web (para que los IDs coincidan)
        $permissions = Permission::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        // Módulo → Submódulo → Acción (con ID y nombre completos)
        $permTree = [];
        foreach ($permissions as $perm) {
            [$mod, $sub, $acc] = array_pad(preg_split('/\s*-\s*/', $perm->name, 3), 3, null);
            $mod = $mod ?: 'Otros';
            $sub = $sub ?: 'General';
            $acc = $acc ?: 'Ver';

            $permTree[$mod][$sub][] = [
                'id'     => $perm->id,
                'name'   => $perm->name,
                'action' => $acc,
            ];
        }

        // Ordenar
        ksort($permTree, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($permTree as $m => &$subs) {
            ksort($subs, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($subs as $s => &$acciones) {
                usort($acciones, fn($a, $b) => strnatcmp($a['action'], $b['action']));
            }
        }

        return view('roles.index', compact('rolesTree', 'permTree'));
    }



    public function store(Request $request)
    {
        // Autorizaciones
        abort_unless($request->user()->can('Administrar Usuarios - Roles y Permisos - Crear'), 403);
        if ($request->filled('permissions')) {
            abort_unless($request->user()->can('Administrar Usuarios - Roles y Permisos - Asignar Permisos'), 403);
        }

        $request->validate([
            'name'          => ['required', 'string', 'max:150', 'unique:roles,name'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        try {
            DB::transaction(function () use ($request) {
                $name = trim($request->input('name'));
                $ids  = $request->input('permissions', []);

                // Si van a crear explícitamente "Superadministrador", exige que quien lo hace sea Superadmin.
                if (strcasecmp($name, 'Superadministrador') === 0) {
                    abort_unless($request->user()->hasRole('Superadministrador'), 403, 'Solo Superadministrador puede crear/editar este rol.');
                }

                $role = Role::create([
                    'name'       => $name,
                    'guard_name' => 'web',
                ]);

                if (!empty($ids)) {
                    $perms = Permission::whereIn('id', $ids)
                        ->where('guard_name', 'web')
                        ->get();

                    if ($perms->count() !== count($ids)) {
                        abort(422, 'Algunos permisos no existen o no pertenecen al guard web.');
                    }

                    $role->syncPermissions($perms);
                }
            });

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return response()->json(['success' => true, 'message' => 'Rol creado correctamente.']);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function update(Request $request, int $id)
    {
        // Autorizaciones
        abort_unless($request->user()->can('Administrar Usuarios - Roles y Permisos - Editar'), 403);
        if ($request->filled('permissions')) {
            abort_unless($request->user()->can('Administrar Usuarios - Roles y Permisos - Asignar Permisos'), 403);
        }

        // Trae el rol primero para poder autorizar sobre la instancia
        $role = Role::findOrFail($id);
        $this->authorize('update', $role);

        $request->validate([
            'name'          => ['required', 'string', 'max:150', "unique:roles,name,{$id}"],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        try {
            DB::transaction(function () use ($request, $role) {

                // Blindajes con el rol Superadministrador
                $isSuperRole = strcasecmp($role->name, 'Superadministrador') === 0;
                if ($isSuperRole && !$request->user()->hasRole('Superadministrador')) {
                    abort(403, 'Solo Superadministrador puede editar este rol.');
                }

                $newName = trim($request->input('name'));
                if ($isSuperRole && strcasecmp($newName, 'Superadministrador') !== 0) {
                    // Evita que renombren Superadministrador a otra cosa (si no quieres permitirlo)
                    abort(403, 'No puede renombrar el rol Superadministrador.');
                }

                $role->update(['name' => $newName]);

                $ids = $request->input('permissions', []);

                $perms = Permission::whereIn('id', $ids)
                    ->where('guard_name', 'web')
                    ->get();

                if (count($ids) && $perms->count() !== count($ids)) {
                    abort(422, 'Algunos permisos no existen o no pertenecen al guard web.');
                }

                $role->syncPermissions($perms);
            });

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return response()->json(['success' => true, 'message' => 'Rol actualizado correctamente.']);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function destroy(int $id)
    {
        // Autorización
        abort_unless(request()->user()->can('Administrar Usuarios - Roles y Permisos - Eliminar'), 403);

        $role = Role::findOrFail($id);
        $this->authorize('delete', $role);

        try {
            DB::transaction(function () use ($role) {

                // No permitir eliminar Superadministrador
                if (strcasecmp($role->name, 'Superadministrador') === 0) {
                    abort(403, 'No puede eliminar el rol Superadministrador.');
                }

                // Evitar eliminar roles asignados a usuarios
                $asignados = DB::table('model_has_roles')
                    ->where('role_id', $role->id)
                    ->count();

                if ($asignados > 0) {
                    abort(422, 'No puede eliminar un rol que está asignado a uno o más usuarios.');
                }

                $role->delete();
            });

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return response()->json([
                'success' => true,
                'message' => 'Rol eliminado correctamente.',
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el rol.',
            ], 500);
        }
    }
}
