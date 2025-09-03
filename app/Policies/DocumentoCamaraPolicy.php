<?php
// app/Policies/DocumentoCamaraPolicy.php
//Recuerda que DocumentoCamara tiene el campo id_camara 
namespace App\Policies;

use App\Models\User;
use App\Models\Camara;
use App\Models\DocumentoCamara;

class DocumentoCamaraPolicy
{
    public function viewAny(User $user, Camara $camara): bool
    {
        if ($user->hasRole('Superadministrador')) return true;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $user->camara_id === $camara->id
            && $user->can('Camaras - Archivos Camaras - Ver'); // o Acceder_Archivos
    }

    public function create(User $user, Camara $camara): bool
    {
        if ($user->hasRole('Superadministrador')) return true;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $user->camara_id === $camara->id
            && $user->can('Camaras - Archivos Camaras - Agregar');
    }

    public function delete(User $user, DocumentoCamara $doc): bool
    {
        if ($user->hasRole('Superadministrador')) return true;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $user->camara_id === $doc->id_camara
            && $user->can('Camaras - Archivos Camaras - Eliminar');
    }

    public function update(User $user, DocumentoCamara $doc): bool
    {
        if ($user->hasRole('Superadministrador')) return true;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $user->camara_id === $doc->id_camara
            && $user->can('Camaras - Archivos Camaras - Agregar'); // o Editar si defines uno
    }

    public function view(User $user, DocumentoCamara $doc): bool
    {
        if ($user->hasRole('Superadministrador')) return true;
        if ($user->can('Camaras - Modulo - Ver Todas')) return true;

        return $user->camara_id === $doc->id_camara
            && $user->can('Camaras - Archivos Camaras - Ver'); // o Acceder_Archivos
    }
}
