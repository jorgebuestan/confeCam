<?php

namespace App\Policies;

use App\Models\User;
use App\Models\EstablecimientoSocio;

class EstablecimientoSocioPolicy
{
    public function before(User $user)
    {
        if ($user->hasRole('Superadministrador')) return true;
        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('Socios - Establecimientos - Ver');
    }

    public function view(User $user, EstablecimientoSocio $model): bool
    {
        // Si puede ver todas las cámaras, solo valida permiso del módulo
        if ($user->can('Camaras - Modulo - Ver Todas')) {
            return $user->can('Socios - Establecimientos - Ver');
        }
        // Como la tabla no tiene camara_id, validación fina se hace por join en controlador
        return $user->can('Socios - Establecimientos - Ver');
    }

    public function create(User $user): bool
    {
        return $user->can('Socios - Establecimientos - Crear');
    }

    public function update(User $user, EstablecimientoSocio $model): bool
    {
        if ($user->can('Camaras - Modulo - Ver Todas')) {
            return $user->can('Socios - Establecimientos - Editar');
        }
        return $user->can('Socios - Establecimientos - Editar');
    }

    public function delete(User $user, EstablecimientoSocio $model): bool
    {
        if ($user->can('Camaras - Modulo - Ver Todas')) {
            return $user->can('Socios - Establecimientos - Eliminar');
        }
        return $user->can('Socios - Establecimientos - Eliminar');
    }
}
