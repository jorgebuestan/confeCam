<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Socio;
use Illuminate\Support\Facades\DB;
use App\Models\DocumentoSocio;

class SocioPolicy
{
    // Superadmin pasa todo
    public function before(User $user, string $ability)
    {
        if ($user->hasRole('Superadministrador')) {
            return true;
        }
        return null;
    }

    // Listado (submódulo mantenimiento)
    public function viewAny(User $user): bool
    {
        return $user->can('Socios - Mantenimiento - Ver');
    }

    // Ver un socio puntual (debe estar vinculado a alguna cámara accesible)
    public function view(User $user, Socio $socio): bool
    {
        if (!$user->can('Socios - Mantenimiento - Ver')) return false;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $this->intersectaConCamarasDelUsuario($user, $socio);
    }

    public function create(User $user): bool
    {
        return $user->can('Socios - Mantenimiento - Crear');
    }

    // Crear en una cámara concreta
    public function createInCamara(User $user, int $idCamara): bool
    {
        return $this->create($user) && (
            $user->can('Camaras - Modulo - Ver Todas') ||
            $this->puedeAccederCamara($user, $idCamara)
        );
    }

    public function update(User $user, Socio $socio): bool
    {
        if (!$user->can('Socios - Mantenimiento - Editar')) return false;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $this->intersectaConCamarasDelUsuario($user, $socio);
    }

    public function delete(User $user, Socio $socio): bool
    {
        if (!$user->can('Socios - Mantenimiento - Eliminar')) return false;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $this->intersectaConCamarasDelUsuario($user, $socio);
    }

    public function deleteInCamara(User $user, int $idCamara): bool
    {
        // Debe tener permiso de eliminar
        if (!$user->can('Socios - Mantenimiento - Eliminar')) {
            return false;
        }

        // Superadmin o puede ver todas -> permitido
        if ($user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas')) {
            return true;
        }

        // Caso normal: solo su cámara
        return (int)($user->camara_id ?? 0) === (int)$idCamara;
    }

    public function accessFiles(User $user, Socio $socio): bool
    {
        if (!$user->can('Socios - Mantenimiento - Acceder_Archivos')) return false;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $this->intersectaConCamarasDelUsuario($user, $socio);
    }

    // Para endpoints que reciben id_camara (listados/filters)
    public function viewByCamaraId(User $user, int $idCamara): bool
    {
        return $this->viewAny($user) && (
            $user->can('Camaras - Modulo - Ver Todas') ||
            $this->puedeAccederCamara($user, $idCamara)
        );
    }

    /**
     * Eliminar (soft) un archivo de un socio.
     * Requisitos:
     *  - Permisos: Acceder_Archivos y Eliminar
     *  - Y pertenecer a una cámara accesible, salvo Superadmin / Ver Todas.
     */
    public function deleteFile(User $user, DocumentoSocio $doc): bool
    {
        // Permisos específicos del submódulo
        if (!$user->can('Socios - Mantenimiento - Acceder_Archivos')) return false;
        if (!$user->can('Socios - Mantenimiento - Eliminar')) return false;

        // Superadmin o permiso de ver todas las cámaras => OK
        if ($user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas')) {
            return true;
        }

        // Cámaras del usuario
        $accesibles = $this->userCamaraIds($user);
        if ($accesibles->isEmpty()) return false;

        // ¿El socio (dueño del documento) está en alguna cámara accesible?
        return DB::table('camaras_socios')
            ->where('id_socio', $doc->id_socio)
            ->whereIn('id_camara', $accesibles->all())
            ->exists();
    }


    /* ----------------- Helpers ----------------- */

    private function intersectaConCamarasDelUsuario(User $user, Socio $socio): bool
    {
        $camarasSocio = DB::table('camaras_socios')
            ->where('id_socio', $socio->id)
            ->pluck('id_camara')->map(fn($v) => (int)$v)->all();

        if (empty($camarasSocio)) return false;

        $camarasUser = $this->userCamaraIds($user)->all();
        return count(array_intersect($camarasSocio, $camarasUser)) > 0;
    }

    private function puedeAccederCamara(User $user, ?int $idCamara): bool
    {
        if (!$idCamara) return false;
        return $this->userCamaraIds($user)->contains((int)$idCamara);
    }

    /** @return \Illuminate\Support\Collection<int,int> */
    private function userCamaraIds(User $user)
    {
        $ids = collect();
        if (!empty($user->camara_id)) {
            $ids->push((int)$user->camara_id);
        }
        if (!empty($user->id_camara)) {
            $ids->push((int)$user->id_camara);
        }
        if (method_exists($user, 'camaras')) {
            $ids = $ids->merge($user->camaras()->pluck('camaras.id'));
        }
        return $ids->unique()->filter()->values();
    }
}
