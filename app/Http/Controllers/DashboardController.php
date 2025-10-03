<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Camara;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u*/
        $u  = Auth::user();
        $pr = app(PermissionRegistrar::class);

        $teamId   = $pr->getPermissionsTeamId(); // null => global
        $isGlobal = $u->hasRole('Superadministrador')
            || $u->can('Camaras - Modulo - Ver Todas')
            || is_null($teamId);

        $camaraNombre = $isGlobal
            ? 'Usuario Global (todas las cámaras)'
            : optional(Camara::find($teamId) ?? $u?->camara)->razon_social ?? '—';


        // === Segmentadores (GET) ===
        $from = $request->input('date_from'); // formato: YYYY-MM-DD (sencillo)
        $to   = $request->input('date_to');   // formato: YYYY-MM-DD
        $camaraSelect = $isGlobal ? $request->input('camara_id') : null;
        $forceCamaraId = ($isGlobal && $camaraSelect) ? (int)$camaraSelect : null;

        // --- nuevo: selector de socio ---
        $selectedSocioId = $request->input('socio_id');
        $selectedSocioText = null;

        if ($selectedSocioId) {
            $selectedSocioText = DB::table('socios')->where('id', $selectedSocioId)->value('razon_social');
        }

        $applyDate = function (\Illuminate\Database\Query\Builder $q, string $alias) use ($from, $to) {
            $col = ($alias ? $alias . '.' : '') . 'created_at';
            if ($from) $q->whereDate($col, '>=', $from);
            if ($to)   $q->whereDate($col, '<=', $to);
            return $q;
        };

        // =========================
        // (1) Socios Activos
        // =========================
        $sociosQ = DB::table('socios as s')->where('s.estado', 1);
        $applyDate($sociosQ, 's');

        if ($forceCamaraId) {
            $sociosQ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
                ->where('cs.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $sociosQ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
                ->where('cs.id_camara', $teamId);
        }

        $totalSociosActivos = (int) $sociosQ->distinct('s.id')->count('s.id');

        // =========================
        // () Socios Por Camara
        // =========================

        if ($isGlobal && !$forceCamaraId) {
            // Pivot camaras_socios => conteo de socios por cámara (DISTINCT socio)
            $sociosPorCamaraQ = DB::table('camaras_socios as cs')
                ->join('camaras as c', 'c.id', '=', 'cs.id_camara')
                ->join('socios as s', 's.id', '=', 'cs.id_socio')
                ->select('c.id as camara_id', 'c.razon_social', DB::raw('COUNT(DISTINCT s.id) as total'))
                ->groupBy('c.id', 'c.razon_social')
                ->orderByDesc('total');
            // si quieres aplicar fecha de alta de socio:
            $applyDate($sociosPorCamaraQ, 's');
            $sociosPorCamara = $sociosPorCamaraQ->get();
            $totalSociosCamaraActual = null;
        } else {
            $targetCam = $forceCamaraId ?: $teamId;
            $sociosCamQ = DB::table('camaras_socios as cs')
                ->join('socios as s', 's.id', '=', 'cs.id_socio')
                ->where('cs.id_camara', $targetCam);
            $applyDate($sociosCamQ, 's');
            $totalSociosCamaraActual = (int) $sociosCamQ->distinct('s.id')->count('s.id');
            $sociosPorCamara = collect();
        }

        // =========================================
        // () Selector de Socio + Metricas del Socio
        // =========================================

        $sociosOptionsQ = DB::table('socios as s')->select('s.id', 's.razon_social')->orderBy('s.razon_social');
        if ($forceCamaraId) {
            $sociosOptionsQ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')->where('cs.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $sociosOptionsQ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')->where('cs.id_camara', $teamId);
        }
        $sociosOptions = $sociosOptionsQ->get();


        $selectedSocioEstCount = null;
        $selectedSocioAdhCount = null;

        if ($selectedSocioId) {
            // Establecimientos del socio (tabla: establecimientos_socios)
            $estSocioQ = DB::table('establecimientos_socios as es')
                ->where('es.id_socio', $selectedSocioId);
            $applyDate($estSocioQ, 'es');
            $selectedSocioEstCount = (int) $estSocioQ->count();

            // Adherentes del socio (pivot: socios_adherentes)
            $adhSocioQ = DB::table('socios_adherentes as sa')
                ->where('sa.id_socio', $selectedSocioId);
            $applyDate($adhSocioQ, 'sa'); // si pivot tiene timestamps
            $selectedSocioAdhCount = (int) $adhSocioQ->distinct('sa.id_adherente')->count('sa.id_adherente');
        }


        // ===================================
        //     Usuarios por Rol (Spatie)
        //====================================

        $usuariosPorRolQ = DB::table('model_has_roles as mr')
            ->join('roles as r', 'r.id', '=', 'mr.role_id')
            ->join('users as u', 'u.id', '=', 'mr.model_id')
            ->where('mr.model_type', \App\Models\User::class)
            ->select('r.name as rol', DB::raw('COUNT(*) as total'))
            ->groupBy('r.name');

        if ($isGlobal) {
            if (!empty($forceCamaraId)) {
                // superadmin filtró por una cámara específica
                $usuariosPorRolQ->where(function ($w) use ($forceCamaraId) {
                    // Sólo esa cámara (NO incluimos los globales)
                    $w->where('mr.camara_id', $forceCamaraId);
                });
            } else {
                // global sin filtro: mostramos todos (incluye globales y todas las cámaras)
                // si quieres excluir globales aquí, descomenta:
                // $usuariosPorRolQ->whereNotNull('mr.camara_id');
            }
        } else {
            // usuario NO global: ver solo su cámara
            $usuariosPorRolQ->where('mr.camara_id', $teamId);
        }

        $usuariosPorRol = $usuariosPorRolQ->get();



        // =========================
        // (2) Establecimientos por Cámara
        // =========================
        if ($isGlobal && !$forceCamaraId) {
            $estPorCamara = DB::table('establecimientos as e')
                ->join('camaras as c', 'c.id', '=', 'e.id_camara')
                ->select('c.id as camara_id', 'c.razon_social', DB::raw('COUNT(*) as total'))
                ->groupBy('c.id', 'c.razon_social')
                ->orderByDesc('total');
            $applyDate($estPorCamara, 'e');
            $estPorCamara = $estPorCamara->get();

            $totalEstablecimientosCamaraActual = null;
        } else {
            $targetCam = $forceCamaraId ?: $teamId;
            $eCamQ = DB::table('establecimientos as e')->where('e.id_camara', $targetCam);
            $applyDate($eCamQ, 'e');
            $totalEstablecimientosCamaraActual = (int) $eCamQ->count();

            $estPorCamara = collect(); // vacío si no es global puro
        }

        // =========================
        // (3) Establecimientos por Socio (TOP 10) + total
        // =========================
        $estXSocioQ = DB::table('establecimientos_socios as es')
            ->join('socios as s', 's.id', '=', 'es.id_socio')
            ->select('s.id as socio_id', 's.razon_social', DB::raw('COUNT(es.id) as total'))
            ->groupBy('s.id', 's.razon_social');

        $applyDate($estXSocioQ, 'es');

        if ($forceCamaraId) {
            $estXSocioQ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
                ->where('cs.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $estXSocioQ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
                ->where('cs.id_camara', $teamId);
        }
        $establecimientosPorSocioTop = $estXSocioQ->orderByDesc('total')->limit(10)->get();

        $totalEstablecimientosQ = DB::table('establecimientos_socios as es2');
        $applyDate($totalEstablecimientosQ, 'es2');
        if ($forceCamaraId) {
            $totalEstablecimientosQ
                ->join('socios as s2', 's2.id', '=', 'es2.id_socio')
                ->join('camaras_socios as cs2', 'cs2.id_socio', '=', 's2.id')
                ->where('cs2.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $totalEstablecimientosQ
                ->join('socios as s2', 's2.id', '=', 'es2.id_socio')
                ->join('camaras_socios as cs2', 'cs2.id_socio', '=', 's2.id')
                ->where('cs2.id_camara', $teamId);
        }
        $totalEstablecimientos = (int) $totalEstablecimientosQ->count();


        // =========================
        // (4) Cantidad de Cámaras + nombres visibles
        // =========================
        if ($isGlobal) {
            $camarasVisibles = DB::table('camaras as c')
                ->select('c.id', 'c.razon_social')
                ->orderBy('c.razon_social')
                ->get();
        } else {
            $cam = DB::table('camaras as c')->select('c.id', 'c.razon_social')->where('c.id', $teamId)->first();
            $camarasVisibles = collect($cam ? [$cam] : []);
        }
        $cantidadCamarasVisibles = $camarasVisibles->count();

        // =========================
        // (5) Adherentes de Socios (pivot: socios_adherentes)
        // =========================
        $adherentesQ = DB::table('socios_adherentes as sa');
        $applyDate($adherentesQ, 'sa'); // si tu pivot tiene created_at (si no, quítalo)

        if ($forceCamaraId) {
            $adherentesQ->join('camaras_socios as cs3', 'cs3.id_socio', '=', 'sa.id_socio')
                ->where('cs3.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $adherentesQ->join('camaras_socios as cs3', 'cs3.id_socio', '=', 'sa.id_socio')
                ->where('cs3.id_camara', $teamId);
        }
        $totalAdherentes = (int) $adherentesQ->distinct('sa.id_adherente')->count('sa.id_adherente');


        // =========================
        // (6) Usuarios visibles
        // =========================
        $qUsers = DB::table('users as u');
        $applyDate($qUsers, 'u'); // solo si te interesa filtrar por fecha de creación

        if ($forceCamaraId && Schema::hasColumn('users', 'camara_id')) {
            $qUsers->where('u.camara_id', $forceCamaraId);
        } elseif (!$isGlobal && Schema::hasColumn('users', 'camara_id')) {
            $qUsers->where('u.camara_id', $teamId);
        }
        $usuariosVisibles = (int) $qUsers->count();


        // =========================
        // (7) Solicitudes de socios por estado
        // =========================
        // Tabla: solicitudes_de_socios (sds) con sds.camara_id
        // Join:  estados_formulario_socio (efs) para mostrar efs.descripcion
        $solQ = DB::table('solicitudes_de_socios as sds')
            ->join('estados_formulario_socio as efs', 'efs.id', '=', 'sds.id_estado_formulario')
            ->select('efs.descripcion as estado', DB::raw('COUNT(*) as total'))
            ->groupBy('efs.descripcion');

        $applyDate($solQ, 'sds');

        if ($forceCamaraId) {
            $solQ->where('sds.camara_id', $forceCamaraId);
        } elseif (!$isGlobal) {
            $solQ->where('sds.camara_id', $teamId);
        }
        $solicitudesPorEstado = $solQ->pluck('total', 'estado');


        // =========================
        // Últimos 5 socios (tabla rápida)
        // =========================
        $ultSociosQ = DB::table('socios as s')->where('s.estado', 1)->orderByDesc('s.created_at')->limit(5);
        $applyDate($ultSociosQ, 's');
        if ($forceCamaraId) {
            $ultSociosQ->join('camaras_socios as cs4', 'cs4.id_socio', '=', 's.id')->where('cs4.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $ultSociosQ->join('camaras_socios as cs4', 'cs4.id_socio', '=', 's.id')->where('cs4.id_camara', $teamId);
        }
        $ultimosSocios = $ultSociosQ->select('s.id', 's.razon_social', 's.created_at')->get();


        return view('dashboard.index', compact(
            'camaraNombre',
            'isGlobal',

            // 1
            'totalSociosActivos',

            // 2
            'estPorCamara',
            'totalEstablecimientosCamaraActual',

            // 3
            'establecimientosPorSocioTop',
            'totalEstablecimientos',

            // 4
            'camarasVisibles',
            'cantidadCamarasVisibles',

            // 5
            'totalAdherentes',

            // 6
            'usuariosVisibles',

            // 7
            'solicitudesPorEstado',

            // extra
            'ultimosSocios',

            'sociosPorCamara',
            'totalSociosCamaraActual',
            'sociosOptions',
            'selectedSocioId',
            'selectedSocioText',
            'selectedSocioEstCount',
            'selectedSocioAdhCount',
            'usuariosPorRol',
        ));
    }


    public function sociosByCamara(Request $request)
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u  = Auth::user();
        $pr = app(\Spatie\Permission\PermissionRegistrar::class);

        $teamId   = $pr->getPermissionsTeamId(); // null => global
        $isGlobal = $u->hasRole('Superadministrador')
            || $u->can('Camaras - Modulo - Ver Todas')
            || is_null($teamId);

        $camaraId = $request->integer('camara_id') ?: null; // del select
        $term     = trim($request->input('q', ''));

        // Si NO es global, forzamos su cámara (ignoramos camara_id de la petición)
        if (!$isGlobal) {
            $camaraId = $teamId;
        }

        $q = DB::table('socios as s')
            ->select('s.id', 's.razon_social')
            ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id');

        if ($camaraId) {
            $q->where('cs.id_camara', $camaraId);
        }

        if ($term !== '') {
            $q->where('s.razon_social', 'like', '%' . $term . '%');
        }

        $q->orderBy('s.razon_social')->limit(30);

        $rows = $q->get()->map(fn($r) => ['id' => $r->id, 'text' => $r->razon_social])->values();

        return response()->json(['results' => $rows]);
    }


    public function dataCamarasRegistradas(Request $request)
    {
         /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u  = auth()->user();
        $pr = app(PermissionRegistrar::class);

        $teamId   = $pr->getPermissionsTeamId(); // null => global
        $isGlobal = $u->hasRole('Superadministrador')
            || $u->can('Camaras - Modulo - Ver Todas')
            || is_null($teamId);

        $year  = (int)($request->input('year') ?: date('Y'));
        $month = (int)$request->input('month'); // 1..12 (requerido en este gráfico)

        if ($month < 1 || $month > 12) {
            return response()->json(['labels' => [], 'values' => [], 'camaraIds' => []]);
        }

        // Si no es global, forzamos su cámara (y devolvemos solo su barra)
        if (!$isGlobal) {
            $rows = DB::table('camaras as c')
                ->select('c.id as camara_id', 'c.razon_social', DB::raw('COUNT(c.id) as total'))
                ->whereYear('c.created_at', $year)
                ->whereMonth('c.created_at', $month)
                ->where('c.id', $teamId)
                ->groupBy('c.id', 'c.razon_social')
                ->get();
        } else {
            // Global: todas las cámaras creadas ese mes/año, agrupadas por cámara
            $rows = DB::table('camaras as c')
                ->select('c.id as camara_id', 'c.razon_social', DB::raw('COUNT(c.id) as total'))
                ->whereYear('c.created_at', $year)
                ->whereMonth('c.created_at', $month)
                ->groupBy('c.id', 'c.razon_social')
                ->orderBy('total', 'desc')
                ->get();
        }

        return response()->json([
            'labels'    => $rows->pluck('razon_social'),
            'values'    => $rows->pluck('total')->map(fn($v) => (int)$v),
            'camaraIds' => $rows->pluck('camara_id')->map(fn($v) => (int)$v),
        ]);
    }

    public function dataSociosRegistrados(Request $request)
    {
         /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u  = auth()->user();
        $pr = app(PermissionRegistrar::class);

        $teamId   = $pr->getPermissionsTeamId(); // null => global
        $isGlobal = $u->hasRole('Superadministrador')
            || $u->can('Camaras - Modulo - Ver Todas')
            || is_null($teamId);

        $year     = (int)($request->input('year') ?: date('Y'));
        $camaraId = (int)$request->input('camara_id');

        // Seguridad: si no es global, forza su cámara
        if (!$isGlobal) {
            $camaraId = (int)$teamId;
        }
        if (!$camaraId) {
            return response()->json(['labels' => [], 'values' => []]);
        }

        // Conteo por mes (Ene..Dic) de socios registrados en esa cámara y año
        // Usamos pivot camaras_socios (id_camara, id_socio) + socios.created_at
        $base = DB::table('socios as s')
            ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
            ->where('cs.id_camara', $camaraId)
            ->whereYear('s.created_at', $year)
            ->select(DB::raw('MONTH(s.created_at) as m'), DB::raw('COUNT(s.id) as total'))
            ->groupBy(DB::raw('MONTH(s.created_at)'))
            ->pluck('total', 'm'); // [mes => total]

        // Normalizamos a 12 meses
        $labelsES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $values   = [];
        for ($i = 1; $i <= 12; $i++) {
            $values[] = (int)($base[$i] ?? 0);
        }

        return response()->json([
            'labels' => $labelsES,
            'values' => $values,
        ]);
    }
}
