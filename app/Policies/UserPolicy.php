<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    protected function mismaCamara(User $actor, ?int $targetCamaraId): bool
    {
        return (int)($actor->camara_id ?? 0) === (int)($targetCamaraId ?? -1);
    }

    public function viewAny(User $actor): bool
    {
        return $actor->hasRole('Superadministrador')
            || $actor->can('Administrar Usuarios - Usuarios - Ver');
    }

    public function view(User $actor, User $target): bool
    {
        if ($actor->hasRole('Superadministrador')) return true;

        // Ver TODAS las cámaras si tiene el bypass + permiso de ver
        if (
            $actor->hasPermissionTo('Camaras - Modulo - Ver Todas') &&
            $actor->can('Administrar Usuarios - Usuarios - Ver')
        ) {
            return true;
        }

        // Si no, permiso + MISMA cámara
        return $actor->can('Administrar Usuarios - Usuarios - Ver')
            && $this->mismaCamara($actor, $target->camara_id);
    }

    public function create(User $actor): bool
    {
        return $actor->hasRole('Superadministrador')
            || $actor->can('Administrar Usuarios - Usuarios - Crear');
    }

    public function update(User $actor, User $target): bool
    {
        if ($actor->hasRole('Superadministrador')) return true;

        return $actor->can('Administrar Usuarios - Usuarios - Editar')
            && $this->mismaCamara($actor, $target->camara_id);
    }

    public function delete(User $actor, User $target): bool
    {
        if ($actor->hasRole('Superadministrador')) return true;

        return $actor->can('Administrar Usuarios - Usuarios - Eliminar')
            && $this->mismaCamara($actor, $target->camara_id);
    }
}
