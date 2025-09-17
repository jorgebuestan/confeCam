<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SocioObligacion;

class SocioObligacionPolicy
{
    public function before(User $user, $ability)
    {
        // Superadministrador todo acceso
        if ($user->hasRole('Superadministrador')) {
            return true;
        }
        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('Socios - Obligaciones - Ver');
    }

    public function view(User $user, SocioObligacion $model): bool
    {
        return $user->can('Socios - Obligaciones - Ver');
    }

    public function create(User $user): bool
    {
        return $user->can('Socios - Obligaciones - Crear');
    }

    public function update(User $user, SocioObligacion $model): bool
    {
        return $user->can('Socios - Obligaciones - Editar');
    }

    public function delete(User $user, SocioObligacion $model): bool
    {
        return $user->can('Socios - Obligaciones - Eliminar');
    }
}
