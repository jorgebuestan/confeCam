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

        // Superadmin: acceso global (sin team scope)
        if ($user && $user->hasRole('Superadministrador')) {
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);
            return $next($request);
        }

        // Admin/Operador/etc.: fijar cámara desde users.id_camara
        $camaraId = $user?->camara_id;

        if (!$camaraId) {
            // Seguridad: nadie debería operar sin cámara asignada
            abort(403, 'Usuario sin cámara asignada.');
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($camaraId);

        return $next($request);
    }
}
