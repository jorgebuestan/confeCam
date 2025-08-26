<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\UserStoreRequest;
use App\Models\Camara;

class UsuarioController extends Controller
{
    /*public function index()
    {
        $usuarios = User::whereDoesntHave('roles', function ($query) {
            $query->whereIn('name', ['Superadministrador', 'Administrador']);
        })->with('roles')->get();
        // Obtener roles excluyendo Superadministrador y Administrador
        $roles = Role::whereNotIn('name', ['Superadministrador', 'Administrador'])->pluck('name', 'name');

        //$roles = Role::all();

        return view('usuarios.index', compact('usuarios', 'roles'));
    }*/


    /*public function store(Request $request)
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
    }*/

    public function index()
    {
        $actor   = request()->user();
        $isSuper = $actor->hasRole('Superadministrador');

        // 1) Listado de usuarios EXCLUYENDO Superadmin/Admin
        $usuariosQuery = User::query()
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Superadministrador', 'Administrador']);
            })
            ->with('roles');

        // Si no tienes aún scope global por cámara, filtra aquí para Admin
        if (!$isSuper) {
            $usuariosQuery->where('camara_id', $actor->camara_id);
        }

        $usuarios = $usuariosQuery->get();

        // 2) Roles para el selector (EXCLUYENDO Superadmin/Admin)
        $rolesQuery = Role::query()
            ->whereNotIn('name', ['Superadministrador']);

        // Para Admin: solo roles con level > su nivel (jerarquía opción C)
        if (!$isSuper) {
            $actorMinLevel = Role::whereIn('name', $actor->getRoleNames())->min('level') ?? 100;
            $rolesQuery->where('level', '>', $actorMinLevel);
        }

        // Si prefieres clave=>valor, usa pluck('name','name') y ajusta el Blade
        $roles = $rolesQuery->orderBy('level')->pluck('name');

        // 3) Variables para el modal
        $camaras = $isSuper
            ? Camara::select('id', 'razon_social')->orderBy('razon_social')->get()
            : collect(); // Admin no ve selector de cámara

        $camara = $actor->camara; // relación en User: camara()

        return view('usuarios.index', compact('usuarios', 'roles', 'camaras', 'camara'));
    }

    public function store(UserStoreRequest $request)
    {
        $actor   = $request->user();
        $isSuper = $actor->hasRole('Superadministrador');

        // Cámara destino: Superadmin la elige, Admin usa la suya (no hay selector)
        $camaraId = $isSuper
            ? (int) $request->input('camara_id')
            : (int) $actor->camara_id;

        if (!$isSuper && !$camaraId) {
            return response()->json([
                'success' => false,
                'message' => 'Su usuario no tiene cámara asignada; no puede crear usuarios.'
            ], 403);
        }

        try {
            $user = DB::transaction(function () use ($request, $camaraId) {
                $user = User::create([
                    'name'      => $request->name,
                    'email'     => $request->email,
                    'username'  => $request->username,  // RUC: ya validado
                    'estado'    => 1,
                    'password'  => Hash::make($request->password),
                    'camara_id' => $camaraId,
                ]);

                // Asignar el rol con "team" = camara_id
                app(PermissionRegistrar::class)->setPermissionsTeamId($camaraId);
                $user->assignRole($request->rol);

                return $user;
            });

            return response()->json([
                'success'   => true,
                'message'   => 'Usuario creado correctamente.',
                'id'        => $user->id,
                'camara_id' => $user->camara_id,
                'rol'       => $request->rol,
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el usuario.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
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
