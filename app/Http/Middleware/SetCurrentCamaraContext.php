<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

class SetCurrentCamaraContext
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            app(PermissionRegistrar::class)
                ->setPermissionsTeamId((int) ($user->camara_id ?? 0) ?: null);

            // Útil si quieres mostrar la cámara activa en Blade
            view()->share('camaraContextId', (int) ($user->camara_id ?? 0) ?: null);
        }
        return $next($request);
    }
}
