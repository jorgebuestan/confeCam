<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = User::whereDoesntHave('roles', function ($query) {
            $query->whereIn('name', ['Superadministrador', 'Administrador']);
        })->with('roles')->get();
        // Obtener roles excluyendo Superadministrador y Administrador
        $roles = Role::whereNotIn('name', ['Superadministrador', 'Administrador'])->pluck('name', 'name');

        //$roles = Role::all();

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

        // Actualizar datos básicos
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

        // Asignar nuevo rol
        $user->syncRoles([$request->rol]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado correctamente.'
        ]);
    }


    public function destroy($id)
    {
        $usuario = User::findOrFail($id);

        // Opción: impedir autoeliminación (si aún deseas mantener eso)
        if (auth()->id() === $usuario->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar tu propio usuario mientras estás autenticado.'
            ], 403);
        }

        $usuario->delete();

        return response()->json([
            'success' => true,
            'message' => 'Usuario eliminado correctamente.'
        ]);
    }
}
