<?php

namespace App\Policies;

use App\Models\SolicitudSocio;
use App\Models\User;

class SolicitudSocioPolicy
{
    public function before(User $user, $ability)
    {
        if ($user->hasRole('Superadministrador')) return true;
    }

    private function canSeeAll(User $user): bool
    {
        return $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');
    }

    public function viewAny(User $user): bool
    {
        return $this->canSeeAll($user) || $user->can('Socios - Solicitudes - Ver');
    }

    public function view(User $user, SolicitudSocio $s): bool
    {
        // Si no tienes relación con camaras, deja solo el permiso
        return $this->canSeeAll($user) || $user->can('Socios - Solicitudes - Ver');
    }

    public function create(User $user): bool
    {
        return $this->canSeeAll($user) || $user->can('Socios - Solicitudes - Agregar');
    }

    public function update(User $user, SolicitudSocio $s)
    {
        return $this->canSeeAll($user) || $user->can('Socios - Solicitudes - Agregar');
    }

    public function approve(User $user, SolicitudSocio $s): bool
    {
        return $this->canSeeAll($user) || $user->can('Socios - Solicitudes - Aprobar');
    }

    public function reject(User $user, SolicitudSocio $s): bool
    {
        return $this->canSeeAll($user) || $user->can('Socios - Solicitudes - Rechazar');
    }

    public function delete(User $user, SolicitudSocio $s): bool
    {
        return $this->canSeeAll($user) || $user->can('Socios - Solicitudes - Eliminar');
    }
}
