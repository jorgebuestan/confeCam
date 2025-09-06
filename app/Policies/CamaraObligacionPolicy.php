<?php

namespace App\Policies;

use App\Models\User;
use App\Models\CamaraObligacion;

class CamaraObligacionPolicy
{
    // Superadmin o “Ver Todas” siempre pasan
    public function before(User $user): ?bool
    {
        if ($user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas')) {
            return true;
        }
        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('Camaras - Obligaciones - Ver')
            || $user->can('Camaras - Obligaciones - Editar');
    }

    public function view(User $user, CamaraObligacion $row): bool
    {
        if (!($user->can('Camaras - Obligaciones - Ver') || $user->can('Camaras - Obligaciones - Editar'))) {
            return false;
        }
        return (int)$user->camara_id === (int)$row->id_camara;
    }

    public function create(User $user, int $camaraId): bool
    {
        if (!$user->can('Camaras - Obligaciones - Crear')) return false;
        return (int)$user->camara_id === (int)$camaraId;
    }

    public function update(User $user, CamaraObligacion $row): bool
    {
        if (!$user->can('Camaras - Obligaciones - Editar')) return false;
        return (int)$user->camara_id === (int)$row->id_camara;
    }

    public function delete(User $user, CamaraObligacion $row): bool
    {
        if (!$user->can('Camaras - Obligaciones - Eliminar')) return false;
        return (int)$user->camara_id === (int)$row->id_camara;
    }
}
