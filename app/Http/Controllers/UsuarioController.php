<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = User::with('roles')->get();
        $roles = Role::all();

        return view('usuarios.index', compact('usuarios', 'roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'username' => 'required|string|unique:users',
            'password' => 'required|min:6|confirmed',
            'rol'      => 'required|exists:roles,name',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'username' => $request->username,
            'estado'   => 1,
            'password' => bcrypt($request->password),
        ]);

        $user->assignRole($request->rol);

        return response()->json(['success' => true, 'message' => 'Usuario creado correctamente.']);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $id,
            'username' => 'required|string|unique:users,username,' . $id,
            'rol'      => 'required|exists:roles,name',
        ]);

        $user = User::findOrFail($id);
        $usuarioAutenticado = auth()->user();

        // Verificar si el usuario autenticado se está editando a sí mismo
        if ($usuarioAutenticado->id === $user->id) {
            // 1. Si es Superadministrador y quiere cambiar su rol
            if ($user->hasRole('Superadministrador') && $request->rol !== 'Superadministrador') {
                $superadmins = \Spatie\Permission\Models\Role::findByName('Superadministrador')
                    ->users()->count();

                if ($superadmins <= 1) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No puedes cambiar tu rol porque eres el único Superadministrador.'
                    ], 403);
                }
            }

            // 2. Si es Administrador y quiere cambiar a un rol que no sea Admin o Superadmin
            if (
                $user->hasRole('Administrador') &&
                !in_array($request->rol, ['Administrador', 'Superadministrador'])
            ) {
                $admins = \Spatie\Permission\Models\Role::findByName('Administrador')
                    ->users()->count();

                $superadmins = \Spatie\Permission\Models\Role::findByName('Superadministrador')
                    ->users()->count();

                if ($admins <= 1 && $superadmins === 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No puedes cambiar tu rol porque eres el único Administrador y no existen Superadministradores.'
                    ], 403);
                }
            }
        }

        // Actualización de datos
        $user->name     = $request->name;
        $user->email    = $request->email;
        $user->username = $request->username;

        if ($request->filled('password')) {
            $request->validate([
                'password' => 'min:6|confirmed',
            ]);
            $user->password = bcrypt($request->password);
        }

        $user->save();

        // Asignación de nuevo rol
        $user->syncRoles([$request->rol]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado correctamente.'
        ]);
    }


    public function destroy($id)
    {
        $usuario = User::findOrFail($id);
        $usuarioAutenticado = auth()->user();

        // Si el usuario que se quiere eliminar es el mismo que está autenticado
        if ($usuarioAutenticado->id === $usuario->id) {

            // Restricción para Superadministrador
            if ($usuario->hasRole('Superadministrador')) {
                $totalSuperadmins = User::role('Superadministrador')->count();

                if ($totalSuperadmins <= 1) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No puedes eliminarte siendo el único Superadministrador.'
                    ], 403);
                }
            }

            // Restricción para Administrador
            if ($usuario->hasRole('Administrador')) {
                $totalAdmins = User::role('Administrador')->count();
                $totalSuperadmins = User::role('Superadministrador')->count();

                if ($totalAdmins <= 1 && $totalSuperadmins === 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No puedes eliminarte siendo el único Administrador y sin Superadministradores.'
                    ], 403);
                }
            }
        }

        // Si pasa las validaciones, se puede eliminar
        $usuario->delete();

        return response()->json([
            'success' => true,
            'message' => 'Usuario eliminado correctamente.'
        ]);
    }
}
