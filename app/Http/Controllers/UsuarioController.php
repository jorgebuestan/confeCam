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
            'email'    => 'required|email|unique:users,email',
            'username' => [
                'required',
                'unique:users,username',
                'regex:/^\d{13}$/', // ← EXACTAMENTE 13 dígitos
            ],
            'password' => 'required|min:6|confirmed',
            'rol'      => 'required|exists:roles,name',
        ], [
            'username.regex'   => 'El usuario debe ser el RUC: exactamente 13 dígitos numéricos.',
            'username.unique'  => 'Este RUC ya está registrado como usuario.',
            'username.required' => 'El RUC es obligatorio.',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'username' => $request->username, // ya validado
            'estado'   => 1,
            'password' => bcrypt($request->password),
        ]);

        $user->assignRole($request->rol);

        return response()->json(['success' => true, 'message' => 'Usuario creado correctamente.']);
    }


    public function update(Request $request, $id)
    {
        // Reglas base
        $rules = [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $id,
            'username' => [
                'required',
                'regex:/^\d{13}$/',          // ← exactamente 13 dígitos
                'unique:users,username,' . $id,
            ],
            'rol'      => 'required|exists:roles,name',
        ];

        $messages = [
            'username.regex'  => 'El usuario debe ser el RUC: exactamente 13 dígitos.',
            'username.unique' => 'Este RUC ya está registrado.',
        ];

        // Si viene password, agrega validación de password
        if ($request->filled('password')) {
            $rules['password'] = 'min:6|confirmed';
        }

        $validated = $request->validate($rules, $messages);

        $user = User::findOrFail($id);

        // Actualiza campos
        $user->name     = $validated['name'];
        $user->email    = $validated['email'];
        $user->username = $validated['username'];

        if (!empty($validated['password'])) {
            $user->password = bcrypt($validated['password']);
        }

        $user->save();

        // Asignar/sincronizar rol
        $user->syncRoles([$validated['rol']]);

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
