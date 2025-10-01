<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\UserStoreRequest2;
use App\Http\Requests\UserUpdateRequest;
use App\Models\LogActivity;
use App\Models\Camara;

class UsuarioController extends Controller
{

    public function index()
    {
        // Policy (UserPolicy@viewAny)
        $this->authorize('viewAny', \App\Models\User::class);

        $actor      = request()->user();
        $isSuper    = $actor->hasRole('Superadministrador');
        $canSeeAll  = $isSuper || $actor->hasPermissionTo('Camaras - Modulo - Ver Todas');
        $currentRole = $actor->getRoleNames()->first();
        $user = $actor; // para simplificar la vista

        // Cámara seleccionada desde el select (solo si puede ver todas)
        $selectedCamaraId = $canSeeAll ? (int) request('camara_id', 0) : (int) ($actor->camara_id ?? 0);

        // 1) Usuarios (excluye Superadmin). OJO: NO precargar 'roles' aquí.
        $usuariosQuery = \App\Models\User::query()
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Superadministrador']);
            });

        if ($canSeeAll) {
            // Si puede ver todas, aplica filtro si seleccionó una cámara específica (>0)
            if ($selectedCamaraId > 0) {
                $usuariosQuery->where('camara_id', $selectedCamaraId);
            }
        } else {
            // Si NO puede ver todas, siempre su cámara
            $usuariosQuery->where('camara_id', $actor->camara_id);
        }

        $usuarios = $usuariosQuery->get();

        // 2) Calcular roles visibles por usuario según SU cámara (para los badges)
        $pr = app(\Spatie\Permission\PermissionRegistrar::class);
        $originalTeam = $pr->getPermissionsTeamId();

        foreach ($usuarios as $u) {
            $pr->setPermissionsTeamId($u->camara_id); // team = camara del usuario listado
            $u->unsetRelation('roles');               // reset por si acaso
            $u->setAttribute('display_roles', $u->getRoleNames());
        }

        // Restaurar team del request
        $pr->setPermissionsTeamId($originalTeam);

        // 3) Roles para el selector (excluye Superadmin)
        $rolesQuery = Role::query()->whereNotIn('name', ['Superadministrador']);
        if (!$isSuper) {
            $actorMinLevel = $actor->roles()->min('level') ?? 100;
            $rolesQuery->where('level', '>', $actorMinLevel);
        }
        $roles = $rolesQuery->orderBy('level')->pluck('name');

        // 4) Cámaras para el select (solo si puede ver todas)
        $camaras = $canSeeAll
            ? \App\Models\Camara::select('id', 'razon_social')->orderBy('razon_social')->get()
            : collect();

        // Cámara del actor (para mostrar info adicional si quieres)
        $camara = $actor->camara;

        return view('usuarios.index', [
            'usuarios'          => $usuarios,
            'roles'             => $roles,
            'camaras'           => $camaras,
            'camara'            => $camara,
            'canSeeAll'         => $canSeeAll,
            'selectedCamaraId'  => $selectedCamaraId,
            'isSuper'           => $isSuper,
            'currentRole'       => $currentRole,
            'user'              => $user,
        ]);
    }


    public function store(UserStoreRequest2 $request)
    {
        // Policy (UserPolicy@create)
        $this->authorize('create', User::class);

        $actor     = $request->user();
        $isSuper   = $actor->hasRole('Superadministrador');
        $rol       = (string) $request->input('rol', '');
        $isConsultor = strcasecmp($rol, 'Consultor') === 0;

        // Cámara de destino:
        // - Superadmin: puede elegirla desde el formulario
        // - No superadmin: la suya propia
        $rawCamaraId = $isSuper ? $request->input('camara_id') : $actor->camara_id;

        // Si NO es superadmin, debe tener cámara sí o sí
        if (!$isSuper && empty($rawCamaraId)) {
            return response()->json([
                'success' => false,
                'message' => 'Su usuario no tiene cámara asignada; no puede crear usuarios.'
            ], 403);
        }

        // Si ES superadmin y NO es “Consultor”, la cámara es obligatoria
        if ($isSuper && !$isConsultor && empty($rawCamaraId)) {
            return response()->json([
                'success' => false,
                'message' => 'Debe seleccionar una cámara para este rol.'
            ], 422);
        }

        // Caso relajado: Superadmin + Consultor + sin cámara => camara_id = null (team global)
        $destCamaraId = ($isSuper && $isConsultor && empty($rawCamaraId))
            ? null
            : (int) $rawCamaraId;

        try {
            $user = DB::transaction(function () use ($request, $destCamaraId, $rol) {
                $user = User::create([
                    'name'      => $request->name,
                    'email'     => $request->email,
                    'username'  => $request->username,   // cédula (validada en FormRequest)
                    'estado'    => 1,
                    'password'  => Hash::make($request->password),
                    'camara_id' => $destCamaraId,        // puede ser null en el caso relajado
                ]);

                // Asignar rol en el "team" correcto (Spatie Teams)
                $pr   = app(PermissionRegistrar::class);
                $prev = $pr->getPermissionsTeamId();
                $pr->setPermissionsTeamId($destCamaraId); // null => team global
                $user->syncRoles([$rol]);
                $pr->setPermissionsTeamId($prev);

                return $user;
            });

            return response()->json([
                'success'   => true,
                'message'   => 'Usuario creado correctamente.',
                'id'        => $user->id,
                'camara_id' => $user->camara_id,  // null en el caso relajado
                'rol'       => $rol,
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

    /*public function update(UserUpdateRequest $request, User $user)
    {
        // Policy (UserPolicy@update) — valida permiso + pertenencia a la misma cámara
        $this->authorize('update', $user);

        $actor   = $request->user();
        $isSuper = $actor->hasRole('Superadministrador');

        // Solo Superadmin mueve de cámara
        $destCamaraId = $isSuper ? (int) $request->camara_id : (int) ($user->camara_id ?? 0);

        $user->fill([
            'name'       => $request->name,
            'email'      => $request->email,
            'username'   => $request->username, // cédula
            'camara_id'  => $destCamaraId,
        ]);


        $user->save();

        if ($request->filled('rol')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($destCamaraId);
            $user->syncRoles([$request->rol]);
        }

        return response()->json(['ok' => true]);
    }*/

    /*public function update(UserUpdateRequest $request, User $user)
    {
        // Policy (UserPolicy@update)
        $this->authorize('update', $user);

        $actor   = $request->user();
        $isSuper = $actor->hasRole('Superadministrador');

        // Rol actual del usuario (en su team actual) para decidir si se requiere cámara
        $pr   = app(PermissionRegistrar::class);
        $prev = $pr->getPermissionsTeamId();
        $pr->setPermissionsTeamId($user->camara_id);
        $currentRole = $user->getRoleNames()->first();
        $pr->setPermissionsTeamId($prev);

        // Rol final (si no envían "rol", usamos el actual)
        $finalRole = $request->filled('rol') ? $request->rol : ($currentRole ?? null);

        // Resolver camara_id destino según reglas
        if ($isSuper) {
            if ($request->filled('camara_id') && $request->camara_id !== '-1') {
                // Superadmin envió cámara válida
                $destCamaraId = (int) $request->camara_id;
            } else {
                // No envió (o '-1'): si el rol final es CONSULTOR => null; si no, conserva la actual
                $destCamaraId = ($finalRole === 'Consultor') ? null : $user->camara_id;
            }
        } else {
            // No-superadmin no puede cambiar de cámara
            $destCamaraId = $user->camara_id;
        }

        $user->fill([
            'name'      => $request->name,
            'email'     => $request->email,
            'username'  => $request->username, // cédula
            'camara_id' => $destCamaraId,      // puede ser null si Consultor
        ]);

        // Si permites cambio de clave en update (opcional)
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        // Reasignar rol solo si lo enviaron
        if ($request->filled('rol')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($destCamaraId); // null si consultor sin cámara
            $user->syncRoles([$request->rol]);
        }

        return response()->json(['ok' => true]);
    }*/

    public function update(UserUpdateRequest $request, User $user)
    {
        // Policy
        $this->authorize('update', $user);

        $actor   = $request->user();
        $isSuper = $actor->hasRole('Superadministrador');

        // Rol actual del usuario (probar primero en su team; si no hay, probar global/null)
        $pr   = app(PermissionRegistrar::class);
        $prev = $pr->getPermissionsTeamId();

        $pr->setPermissionsTeamId($user->camara_id);
        $currentRole = $user->getRoleNames()->first();

        if (!$currentRole) {
            // fallback por si su rol es global
            $pr->setPermissionsTeamId(null);
            $currentRole = $user->getRoleNames()->first();
        }

        // restaurar team previo del request
        $pr->setPermissionsTeamId($prev);

        // Rol final (si no envían "rol", usamos el actual)
        $finalRole = $request->filled('rol') ? $request->rol : ($currentRole ?? null);

        // Resolver camara_id destino
        if ($isSuper) {
            if ($request->filled('camara_id') && $request->camara_id !== '-1') {
                // Superadmin envió cámara válida
                $destCamaraId = (int) $request->camara_id;
            } else {
                // No envió (o '-1'): si el rol final es Consultor => null; si no, conserva la actual
                $destCamaraId = ($finalRole === 'Consultor') ? null : $user->camara_id;
            }
        } else {
            // No-superadmin no puede cambiar cámara
            $destCamaraId = $user->camara_id;
        }

        // Datos base
        $user->fill([
            'name'      => $request->name,
            'email'     => $request->email,
            'username'  => $request->username, // cédula
            'camara_id' => $destCamaraId,      // puede ser null (Consultor sin cámara)
        ]);


        $user->save();

        // Reasignar rol solo si lo enviaron
        if ($request->filled('rol')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($destCamaraId); // null => rol global
            $user->syncRoles([$request->rol]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Usuario actualizado correctamente.'
        ]);
    }

    public function destroy($id)
    {
        $usuario = User::findOrFail($id);

        // Policy (UserPolicy@delete) — permiso + pertenencia / Superadmin
        $this->authorize('delete', $usuario);

        // (opcional) impedir auto-eliminación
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

    public function logs(User $user)
    {

        $table = (new User)->getTable();

        $logIns = LogActivity::with('user')
            ->where('record_id', $user->id)
            ->where('table_name', $table)
            ->where('action', 'insert')
            ->orderBy('created_at')
            ->get()
            ->map(fn($log) => [
                'created_at' => optional($log->created_at)->toIso8601String(), // con TZ
                'user_id'    => $log->user_id,
                'user'       => [
                    'name'     => optional($log->user)->name,
                    'email'    => optional($log->user)->email,
                    'username' => optional($log->user)->username,
                ],
            ]);

        $logUpd = LogActivity::with('user')
            ->where('record_id', $user->id)
            ->where('table_name', $table)
            ->where('action', 'update')
            ->orderBy('created_at')
            ->get()
            ->map(fn($log) => [
                'created_at' => optional($log->created_at)->toIso8601String(),
                'user_id'    => $log->user_id,
                'user'       => [
                    'name'     => optional($log->user)->name,
                    'email'    => optional($log->user)->email,
                    'username' => optional($log->user)->username,
                ],
            ]);

        return response()->json([
            'ok' => true,
            'camara_log' => [
                'insert' => $logIns[0] ?? null,
                'update' => $logUpd ?? [],
            ],
        ]);
    }
}
