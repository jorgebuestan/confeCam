<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Camara;

class CamaraPolicy
{
    /**
     * Superadministrador pasa todo sin evaluar el resto.
     */
    public function before(User $u, string $ability): ?bool
    {
        if ($u->hasRole('Superadministrador')) {
            return true;
        }
        return null;
    }

    /**
     * Evita problemas cuando camara_id es null.
     */
    protected function mismaCamara(User $u, Camara $c): bool
    {
        return (int)($u->camara_id ?? -1) === (int)$c->id;
    }

    public function viewAny(User $u): bool
    {
        return $u->can('Camaras - Modulo - Ver');
    }

    public function view(User $u, Camara $c): bool
    {
        // Puede ver cualquier cámara si tiene "Ver Todas" + permiso de ver
        if ($u->hasPermissionTo('Camaras - Modulo - Ver Todas')) {
            return $u->can('Camaras - Mantenimientos - Ver');
        }

        // Caso base: su propia cámara (o permiso team-aware explícito)
        return $u->can('Camaras - Mantenimientos - Ver', $c)
            || ($u->can('Camaras - Mantenimientos - Ver') && $this->mismaCamara($u, $c));
    }

    public function create(User $u): bool
    {
        return $u->can('Camaras - Mantenimientos - Crear');
    }

    public function update(User $u, Camara $c): bool
    {
        // Team-aware para esa cámara, o su misma cámara con permiso normal
        return $u->hasPermissionTo('Camaras - Mantenimientos - Editar', $c)
            || ($u->can('Camaras - Mantenimientos - Editar') && $this->mismaCamara($u, $c));
    }

    /**
     * Afiliar/Desafiliar
     */
    public function affiliate(User $u, Camara $c): bool
    {
        // 1) Permiso scoped a ESA cámara (teams por camara_id)
        if ($u->hasPermissionTo('Camaras - Mantenimientos - Afiliar_Desafiliar', $c)) {
            return true;
        }

        // 2) Si puede ver todas, permitir actuar en cualquier cámara si tiene el permiso
        if (
            $u->hasPermissionTo('Camaras - Modulo - Ver Todas')
            && $u->hasPermissionTo('Camaras - Mantenimientos - Afiliar_Desafiliar')
        ) {
            return true;
        }

        // 3) Caso base: su propia cámara con el permiso
        return $u->hasPermissionTo('Camaras - Mantenimientos - Afiliar_Desafiliar')
            && $this->mismaCamara($u, $c);
    }

    public function accessFiles(User $u, Camara $c): bool
    {
        if ($u->hasPermissionTo('Camaras - Modulo - Ver Todas')) {
            return $u->hasPermissionTo('Camaras - Mantenimientos - Acceder_Archivos');
        }

        return $u->hasPermissionTo('Camaras - Mantenimientos - Acceder_Archivos', $c)
            || ($u->hasPermissionTo('Camaras - Mantenimientos - Acceder_Archivos') && $this->mismaCamara($u, $c));
    }
}
