<?php

namespace App\Http\Controllers;


use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use App\Models\{Entidad, Pais, Provincia, Canton, TipoEntidad, TiempoPresentacion, TipoPresentacion};

class ObligacionesLegalesController extends Controller
{
    public function indexUnified_Original()
    {
        $canViewEntidades    = Gate::allows('Obligaciones Legales - Entidades - Ver');
        $canViewObligaciones = Gate::allows('Obligaciones Legales - Obligaciones por Entidad - Ver');

        // Si no puede ver nada, 403 global
        if (!$canViewEntidades && !$canViewObligaciones) {
            return view('not_authorized');
            //abort(403);
        }

        $requested = request('tab', 'entidades');

        if ($requested === 'entidades' && !$canViewEntidades) {
            $activeTab = 'obligaciones';
        } elseif ($requested === 'obligaciones' && !$canViewObligaciones) {
            $activeTab = 'entidades';
        } else {
            $activeTab = $requested;
        }

        // ====== Datos del tab ENTIDADES (venían de maestro_entidades) ======
        // Si el usuario no puede ver Entidades, igual puedes pasar colecciones vacías.
        $paises       = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias   = Provincia::where('id_pais', 57)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $cantones     = Canton::where('id_pais', 57)->where('id_provincia', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $tipo_entidad = TipoEntidad::pluck('descripcion', 'id');

        // (opcionales) defaults como en tu método original
        if ($provinciaDefault = Provincia::find(1)) $provincias->put($provinciaDefault->id, $provinciaDefault->nombre);
        if ($cantonDefault    = Canton::find(1))    $cantones->put($cantonDefault->id,    $cantonDefault->nombre);

        // Permisos para botoneras del tab ENTIDADES
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();
        $canCrear     = $u->can('Obligaciones Legales - Entidades - Crear');
        $canEditar    = $u->can('Obligaciones Legales - Entidades - Editar');
        $canEliminar  = $u->can('Obligaciones Legales - Entidades - Eliminar');

        // ====== Datos del tab OBLIGACIONES (venían de entidades_obligaciones) ======
        $tiempo_presentacion = TiempoPresentacion::pluck('descripcion', 'id');
        $tipo_presentacion   = TipoPresentacion::pluck('descripcion', 'id');
        $entidades           = Entidad::pluck('entidad', 'id');

        // Renderiza la vista unificada (el blade que ya te pasé)
        return view('administrador.entidades.entidades_y_obligaciones', compact(
            'canViewEntidades',
            'canViewObligaciones',
            'activeTab',
            'paises',
            'provincias',
            'cantones',
            'tipo_entidad',
            'canCrear',
            'canEditar',
            'canEliminar',
            'entidades',
            'tiempo_presentacion',
            'tipo_presentacion'
        ));
    }

    public function indexUnified()
    {
        $canViewEntidades        = Gate::allows('Obligaciones Legales - Entidades - Ver');
        $canViewObligacionesMto  = Gate::allows('Obligaciones Legales - Obligaciones - Ver'); // mantenimiento
        $canViewObligaciones     = Gate::allows('Obligaciones Legales - Obligaciones por Entidad - Ver');

        if (!$canViewEntidades && !$canViewObligacionesMto && !$canViewObligaciones) {
            return view('not_authorized');
        }

        // Orden de preferencia: entidades -> obligaciones_mto -> obligaciones por entidad
        $defaultTab = $canViewEntidades ? 'entidades' : ($canViewObligacionesMto ? 'obligaciones_mto' : 'obligaciones');
        $requested  = request('tab', $defaultTab);

        $activeTab = match ($requested) {
            'entidades'        => $canViewEntidades       ? 'entidades'       : $defaultTab,
            'obligaciones_mto' => $canViewObligacionesMto ? 'obligaciones_mto' : $defaultTab,
            'obligaciones'     => $canViewObligaciones    ? 'obligaciones'    : $defaultTab,
            default            => $defaultTab,
        };

        // ===== ENTIDADES =====
        $paises       = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias   = Provincia::where('id_pais', 57)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $cantones     = Canton::where('id_pais', 57)->where('id_provincia', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $tipo_entidad = TipoEntidad::pluck('descripcion', 'id');

        if ($provinciaDefault = Provincia::find(1)) $provincias->put($provinciaDefault->id, $provinciaDefault->nombre);
        if ($cantonDefault    = Canton::find(1))    $cantones->put($cantonDefault->id,    $cantonDefault->nombre);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();

        // Permisos de ENTIDADES (mantén estos nombres porque tu JS los usa)
        $canCrear    = $u->can('Obligaciones Legales - Entidades - Crear');
        $canEditar   = $u->can('Obligaciones Legales - Entidades - Editar');
        $canEliminar = $u->can('Obligaciones Legales - Entidades - Eliminar');

        // ===== OBLIGACIONES POR ENTIDAD =====
        $tiempo_presentacion = TiempoPresentacion::pluck('descripcion', 'id');
        $tipo_presentacion   = TipoPresentacion::pluck('descripcion', 'id');
        // El select de entidades ahora lo llenas por AJAX, así que no necesitas pluck aquí.

        return view('administrador.entidades.entidades_y_obligaciones', compact(
            'canViewEntidades',
            'canViewObligacionesMto',   // <- visibilidad de la pestaña Mantenimiento
            'canViewObligaciones',
            'activeTab',

            // ENTIDADES
            'paises',
            'provincias',
            'cantones',
            'tipo_entidad',
            'canCrear',
            'canEditar',
            'canEliminar',

            // OBLIGACIONES POR ENTIDAD (usa estos catálogos en modales)
            'tiempo_presentacion',
            'tipo_presentacion',

            
        ));
    }
}
