<?php

// app/Policies/CamaraPolicy.php
namespace App\Policies;

use App\Models\User;
use App\Models\Camara;

class CamaraPolicy
{
    protected function mismaCamara(User $u, Camara $c): bool
    {
        return (int)($u->camara_id ?? 0) === (int)$c->id;
    }

    public function viewAny(User $u): bool
    {
        return $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver');
    }

    public function view(User $u, Camara $c): bool
    {
        if ($u->hasRole('Superadministrador')) return true;

        // Consultar cualquier cámara si tiene “Ver Todas” + puede ver mantenimientos
        if ($u->hasPermissionTo('Camaras - Modulo - Ver Todas') && $u->can('Camaras - Mantenimientos - Ver')) {
            return true;
        }

        // Si no, sólo su cámara y con permiso de ver
        return $u->can('Camaras - Mantenimientos - Ver') && $this->mismaCamara($u, $c);
    }

    public function create(User $u): bool
    {
        return $u->hasRole('Superadministrador') || $u->can('Camaras - Mantenimientos - Crear');
    }

    public function update(User $u, Camara $c): bool
    {
        if ($u->hasRole('Superadministrador')) return true;
        // Editar sólo su propia cámara
        return $u->can('Camaras - Mantenimientos - Editar') && $this->mismaCamara($u, $c);
    }

    // Afiliar/Desafiliar (acción específica de tu seeder)
    public function affiliate(User $u, Camara $c): bool
    {
        if ($u->hasRole('Superadministrador')) return true;
        return $u->can('Camaras - Mantenimientos - Afiliar_Desafiliar') && $this->mismaCamara($u, $c);
    }

    // Acceso al área de archivos (gateway general del submódulo)
    public function accessFiles(User $u, Camara $c): bool
    {
        if ($u->hasRole('Superadministrador')) return true;
        return $u->can('Camaras - Mantenimientos - Acceder_Archivos') && $this->mismaCamara($u, $c);
    }
}
