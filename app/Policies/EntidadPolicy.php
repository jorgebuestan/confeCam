<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Entidad;
use Illuminate\Auth\Access\Response;

class EntidadPolicy
{
    /** Ver listado / acceder al módulo */
    public function viewAny(User $user): bool
    {
        return $user->can('Obligaciones Legales - Entidades - Ver');
    }

    /** Ver detalle (modal/detalle) */
    public function view(User $user, Entidad $model): bool
    {
        return $user->can('Obligaciones Legales - Entidades - Ver');
    }

    /** Crear */
    public function create(User $user): bool
    {
        return $user->can('Obligaciones Legales - Entidades - Crear');
    }

    /** Editar */
    public function update(User $user, Entidad $model): bool
    {
        return $user->can('Obligaciones Legales - Entidades - Editar');
    }

    /** Eliminar (borrado lógico) */
    public function delete(User $user, Entidad $entidad): Response
    {
        return $user->can('Obligaciones Legales - Entidades - Eliminar')
            ? Response::allow()
            : Response::deny('No tienes permisos para eliminar entidades.');
    }

    // Si no usas restore/forceDelete, déjalas en false:
    public function restore(User $user, Entidad $model): bool
    {
        return false;
    }
    public function forceDelete(User $user, Entidad $model): bool
    {
        return false;
    }
}
