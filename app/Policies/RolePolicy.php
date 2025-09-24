<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Auth\Access\Response;

class RolePolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('Superadministrador') ? true : null;
    }

    protected function currentUserLevel(User $user): int
    {
        // Menor número = mayor jerarquía (ej: 0 < 5 < 10 < 15)
        return (int) ($user->roles()->min('level') ?? PHP_INT_MAX);
    }

    public function update(User $user, Role $role): Response
    {
        if ($user->hasRole($role->name)) {
            return Response::deny('No puedes editar tu propio rol.');
        }

        $my   = $this->currentUserLevel($user);
        $dest = (int) ($role->level ?? PHP_INT_MAX);

        return ($dest > $my)
            ? Response::allow()
            : Response::deny('Solo puedes editar roles de menor jerarquía que la tuya.');
    }

    public function delete(User $user, Role $role): Response
    {
        if ($user->hasRole($role->name)) {
            return Response::deny('No puedes eliminar tu propio rol.');
        }

        $my   = $this->currentUserLevel($user);
        $dest = (int) ($role->level ?? PHP_INT_MAX);

        return ($dest > $my)
            ? Response::allow()
            : Response::deny('Solo puedes eliminar roles de menor jerarquía que la tuya.');
    }
}
