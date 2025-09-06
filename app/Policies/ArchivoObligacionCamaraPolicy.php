<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ArchivoObligacionCamara;

class ArchivoObligacionCamaraPolicy
{
    /**
     * Superadministrador puede todo.
     */
    public function before(User $user, $ability)
    {
        if ($user->hasRole('Superadministrador')) {
            return true;
        }
    }

    /**
     * Listar/vista del módulo.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('Camaras - Archivos Obligaciones - Ver');
    }

    /**
     * Ver un archivo puntual.
     */
    public function view(User $user, ArchivoObligacionCamara $archivo): bool
    {
        return $user->can('Camaras - Archivos Obligaciones - Ver')
            && ($user->can('Camaras - Modulo - Ver Todas')
                || $this->puedeAccederCamara($user, $archivo->id_camara));
    }

    /**
     * Autorizar por id de cámara (útil en endpoints tipo tabla/combos).
     * Uso: $this->authorize('viewByCamaraId', [ArchivoObligacionCamara::class, $id_camara]);
     */
    public function viewByCamaraId(User $user, int|string $camaraId): bool
    {
        return $user->can('Camaras - Archivos Obligaciones - Ver')
            && ($user->can('Camaras - Modulo - Ver Todas')
                || $this->puedeAccederCamara($user, $camaraId));
    }

    /**
     * Crear / subir archivo.
     */
    public function create(User $user): bool
    {
        return $user->can('Camaras - Archivos Obligaciones - Guardar');
    }

    /**
     * Actualizar / reemplazar archivo.
     */
    public function update(User $user, ArchivoObligacionCamara $archivo): bool
    {
        return $user->can('Camaras - Archivos Obligaciones - Guardar')
            && ($user->can('Camaras - Modulo - Ver Todas')
                || $this->puedeAccederCamara($user, $archivo->id_camara));
    }

    /**
     * Eliminar (soft delete) archivo.
     */
    public function delete(User $user, ArchivoObligacionCamara $archivo): bool
    {
        return $user->can('Camaras - Archivos Obligaciones - Eliminar')
            && ($user->can('Camaras - Modulo - Ver Todas')
                || $this->puedeAccederCamara($user, $archivo->id_camara));
    }

    /**
     * Restaurar (si usas SoftDeletes).
     */
    public function restore(User $user, ArchivoObligacionCamara $archivo): bool
    {
        return $user->can('Camaras - Archivos Obligaciones - Guardar')
            && ($user->can('Camaras - Modulo - Ver Todas')
                || $this->puedeAccederCamara($user, $archivo->id_camara));
    }

    public function forceDelete(User $user, ArchivoObligacionCamara $archivo): bool
    {
        return false;
    }

    /**
     * ---- Helpers ----
     */
    protected function puedeAccederCamara(User $user, $camaraId): bool
    {
        if (!$camaraId) return false;

        // Campo simple en User (ajusta al tuyo: id_camara/camara_id)
        foreach (['id_camara', 'camara_id'] as $campo) {
            if (isset($user->{$campo}) && $user->{$campo}) {
                return (int)$user->{$campo} === (int)$camaraId;
            }
        }

        // Relación many-to-many: $user->camaras()
        if (method_exists($user, 'camaras')) {
            return $user->camaras()->where('camaras.id', $camaraId)->exists();
        }

        return false;
    }
}
