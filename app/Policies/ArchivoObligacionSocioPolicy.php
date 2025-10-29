<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ArchivoObligacionSocio;

class ArchivoObligacionSocioPolicy
{
    // Superadmin: acceso total
    public function before(User $user, $ability)
    {
        if ($user->hasRole('Superadministrador')) {
            return true;
        }
        return null;
    }

    // Listar/ver filas en la tabla
    public function viewAny(User $user): bool
    {
        return true; // o ajusta si luego agregas permiso de “Ver”
    }

    public function view(User $user, ArchivoObligacionSocio $archivo): bool
    {
        return true; // o revisa pertenencia del socio/cámara si es necesario
    }

    // Subir (cuando NO hay archivo previo) o Guardar
    public function create(User $user): bool
    {
        return $user->can('Socios - Archivos Obligaciones - Subir')
            || $user->can('Socios - Archivos Obligaciones - Guardar');
    }

    // Reemplazar/Guardar (cuando SÍ hay archivo previo)
    public function update(User $user, ArchivoObligacionSocio $archivo): bool
    {
        return $user->can('Socios - Archivos Obligaciones - Reemplazar')
            || $user->can('Socios - Archivos Obligaciones - Guardar');
    }

    // Eliminar
    public function delete(User $user, ArchivoObligacionSocio $archivo): bool
    {
        return $user->can('Socios - Archivos Obligaciones - Eliminar');
    }

    public function viewByCamaraId(User $user, int $idCamara): bool
    {
        if ($user->can('Camaras - Modulo - Ver Todas')) {
            return true;
        }
        return (int)($user->camara_id ?? 0) === (int)$idCamara;
    }
}
