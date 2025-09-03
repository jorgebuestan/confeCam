<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait ScopesByCamara
{

    public function scopeVisibleByCamara(Builder $q, string $column = 'camara_id'): Builder
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */

        $u = auth()->user();
        if (!$u) return $q->whereRaw('1=0');

        // Superadmin o quien tenga “ver todas” NO se filtra por camara
        if ($u->hasRole('Superadministrador') || $u->hasPermissionTo('Camaras - Modulo - Ver Todas')) {
            return $q;
        }

        return $q->where($this->getTable() . '.' . $column, $u->camara_id);
    }
}
