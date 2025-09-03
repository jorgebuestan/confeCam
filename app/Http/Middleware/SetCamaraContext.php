<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

class SetCamaraContext
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $reg  = app(PermissionRegistrar::class);

        // Invitado: no fijamos team y seguimos (evita 403 en login/assets)
        if (!$user) {
            $reg->setPermissionsTeamId(null);
            return $next($request);
        }

        // Superadmin => team global (null)
        if ($user->hasRole('Superadministrador')) {
            $reg->setPermissionsTeamId(null);

            // ⚠️ muy importante: resetear roles precargados fuera de scope
            $user->unsetRelation('roles');
            // (opcional) precargar en scope global si te sirve:
            // $user->load('roles.permissions');

            return $next($request);
        }

        // Resto: requiere camara_id
        if (!$user->camara_id) {
            abort(403, 'Usuario sin cámara asignada.');
        }

        // Fija el team = cámara activa
        $reg->setPermissionsTeamId($user->camara_id);

        // ⚠️ resetear cualquier relación 'roles' cargada en otro scope
        $user->unsetRelation('roles');
        // (opcional) precargar en el scope correcto para que ya quede listo:
        $user->load('roles.permissions');

        return $next($request);
    }
}
