<?php

namespace App\Policies;

use App\Models\Camara;
use App\Models\Establecimiento;
use App\Models\User;

class EstablecimientoPolicy
{
    /**
     * Listado (por cámara). Usamos el estilo "viewAny" con cámara opcional.
     * Se invoca como: authorize('viewAny', [Establecimiento::class, $camara?])
     */
    public function viewAny(User $user, ?Camara $camara = null): bool
    {
        // Superadmin o puede ver todas las cámaras
        if ($user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas')) {
            return true;
        }

        // Debe tener permiso de ver establecimientos…
        if (!$user->can('Camaras - Establecimientos - Ver')) {
            return false;
        }

        // …y si se especifica cámara, debe ser la suya
        if ($camara) {
            return (int)$user->camara_id === (int)$camara->id;
        }

        // Sin cámara explícita: permitido, pero el controlador debe forzar filtro a su cámara
        return true;
    }

    /** Ver un registro puntual */
    public function view(User $user, Establecimiento $establecimiento): bool
    {
        if ($user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas')) {
            return true;
        }

        return $user->can('Camaras - Establecimientos - Ver')
            && (int)$user->camara_id === (int)$establecimiento->id_camara;
    }

    /** Crear (por cámara) */
    public function create(User $user, Camara $camara): bool
    {
        if ($user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas')) {
            return true;
        }

        return $user->can('Camaras - Establecimientos - Crear')
            && (int)$user->camara_id === (int)$camara->id;
    }

    /** Editar */
    public function update(User $user, Establecimiento $establecimiento): bool
    {
        if ($user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas')) {
            return true;
        }

        return $user->can('Camaras - Establecimientos - Editar')
            && (int)$user->camara_id === (int)$establecimiento->id_camara;
    }

    /** Eliminar */
    public function delete(User $user, Establecimiento $establecimiento): bool
    {
        if ($user->hasRole('Superadministrador')) {
            return true;
        }

        // Debe tener permiso y pertenecer a la misma cámara
        return $user->can('Camaras - Establecimientos - Eliminar')
            && (int)$user->camara_id === (int)$establecimiento->id_camara;
    }
}
