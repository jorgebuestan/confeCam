<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SocioAdherente;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\DB;

class SocioAdherentePolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('Superadministrador') ? true : null;
    }

    protected function canAllCameras(User $user): bool
    {
        return $user->can('Camaras - Modulo - Ver Todas');
    }

    protected function sameCamera(User $user, int $socioId): bool
    {
        if ($this->canAllCameras($user)) return true;
        $camaraId = (int)($user->camara_id ?? 0);
        if (!$camaraId) return false;

        return DB::table('camaras_socios')
            ->where('socio_id', $socioId)
            ->where('camara_id', $camaraId)
            ->where('estado', 1)
            ->exists();
    }

    // ====== ViewAny (listado/DataTable) ======
    public function viewAny(User $user): Response
    {
        return $user->can('Socios - Adherentes - Ver')
            ? Response::allow()
            : Response::deny('No tienes permiso para ver adherentes.');
    }

    // ====== View (si usas show/detalle) ======
    public function view(User $user, SocioAdherente $sa): Response
    {
        if (!$user->can('Socios - Adherentes - Ver')) {
            return Response::deny('No tienes permiso para ver adherentes.');
        }
        return $this->sameCamera($user, (int)$sa->id_socio)
            ? Response::allow()
            : Response::deny('No puedes ver adherentes de otra cámara.');
    }

    // ====== Crear (al crear Adherente + vínculo) ======
    public function create(User $user, ?int $socioId = null): Response
    {
        if (!$user->can('Socios - Adherentes - Crear')) {
            return Response::deny('No tienes permiso para crear adherentes.');
        }
        // Si no te pasan socio aún, permite continuar; valida luego en el controlador
        if (!$socioId) return Response::allow();

        return $this->sameCamera($user, $socioId)
            ? Response::allow()
            : Response::deny('No puedes crear adherentes para otra cámara.');
    }

    // ====== Editar (update) ======
    public function update(User $user, SocioAdherente $sa): Response
    {
        if (!$user->can('Socios - Adherentes - Editar')) {
            return Response::deny('No tienes permiso para editar adherentes.');
        }
        return $this->sameCamera($user, (int)$sa->id_socio)
            ? Response::allow()
            : Response::deny('No puedes editar adherentes de otra cámara.');
    }

    // ====== Eliminar (soft) ======
    public function delete(User $user, SocioAdherente $sa): Response
    {
        if (!$user->can('Socios - Adherentes - Eliminar')) {
            return Response::deny('No tienes permiso para eliminar adherentes.');
        }
        return $this->sameCamera($user, (int)$sa->id_socio)
            ? Response::allow()
            : Response::deny('No puedes eliminar adherentes de otra cámara.');
    }
}
