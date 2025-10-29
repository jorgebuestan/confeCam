<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Obligacion;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class ObligacionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('Obligaciones Legales - Obligaciones - Ver');
    }

    public function view(User $user, Obligacion $obligacion): bool
    {
        return $user->can('Obligaciones Legales - Obligaciones - Ver');
    }

    public function create(User $user): bool
    {
        return $user->can('Obligaciones Legales - Obligaciones - Crear');
    }

    public function update(User $user, Obligacion $obligacion): bool
    {
        return $user->can('Obligaciones Legales - Obligaciones - Editar');
    }

    public function delete(User $user, Obligacion $obligacion): Response
    {
        return $user->can('Obligaciones Legales - Obligaciones - Eliminar')
            ? Response::allow()
            : Response::deny('No tienes permisos para eliminar obligaciones.');
    }

    public function restore(User $user, Obligacion $obligacion): bool
    {
        return false;
    }

    public function forceDelete(User $user, Obligacion $obligacion): bool
    {
        return false;
    }
}
