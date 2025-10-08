<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Models\Camara;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u  = Auth::user();
        $pr = app(PermissionRegistrar::class);

        $teamId   = $pr->getPermissionsTeamId(); // null => global
        $isGlobal = $u->hasRole('Superadministrador')
            || $u->can('Camaras - Modulo - Ver Todas')
            || is_null($teamId);

        $camaraNombre = $isGlobal
            ? 'Usuario Global (todas las cámaras)'
            : (optional(Camara::find($teamId) ?? $u?->camara)->razon_social ?? '—');

        // --- Filtros GET ---
        $from = $request->input('date_from'); // YYYY-MM-DD
        $to   = $request->input('date_to');   // YYYY-MM-DD
        $camaraSelect   = $isGlobal ? $request->input('camara_id') : null;
        $forceCamaraId  = ($isGlobal && $camaraSelect) ? (int)$camaraSelect : null;

        // Selector de socio
        $selectedSocioId   = $request->input('socio_id');
        $selectedSocioText = $selectedSocioId
            ? DB::table('socios')->where('id', $selectedSocioId)->value('razon_social')
            : null;

        // Helper para rango por created_at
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
        // (2) Socios Por Cámara / KPI local
        // =========================
        if ($isGlobal && !$forceCamaraId) {
            $sociosPorCamaraQ = DB::table('camaras_socios as cs')
                ->join('camaras as c', 'c.id', '=', 'cs.id_camara')
                ->join('socios as s', 's.id', '=', 'cs.id_socio')
                ->select('c.id as camara_id', 'c.razon_social', DB::raw('COUNT(DISTINCT s.id) as total'))
                ->groupBy('c.id', 'c.razon_social')
                ->orderByDesc('total');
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

        // =========================
        // (2.1) Selector de Socio + métricas del socio
        // =========================
        $sociosOptionsQ = DB::table('socios as s')
            ->select('s.id', 's.razon_social')
            ->orderBy('s.razon_social');

        if ($forceCamaraId) {
            $sociosOptionsQ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
                ->where('cs.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $sociosOptionsQ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
                ->where('cs.id_camara', $teamId);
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
            $applyDate($adhSocioQ, 'sa'); // si tu pivot tiene timestamps; si no, puedes quitar esta línea
            $selectedSocioAdhCount = (int) $adhSocioQ
                ->distinct('sa.id_adherente')
                ->count('sa.id_adherente');
        }


        // =========================
        // (3) Establecimientos por Cámara / KPI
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
            $estPorCamara = collect();
        }

        // =========================
        // (4) Establecimientos por Socio (TOP)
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
        // (5) Cámaras visibles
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
        // (6) Adherentes
        // =========================
        $adherentesQ = DB::table('socios_adherentes as sa');
        $applyDate($adherentesQ, 'sa');
        if ($forceCamaraId) {
            $adherentesQ->join('camaras_socios as cs3', 'cs3.id_socio', '=', 'sa.id_socio')
                ->where('cs3.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $adherentesQ->join('camaras_socios as cs3', 'cs3.id_socio', '=', 'sa.id_socio')
                ->where('cs3.id_camara', $teamId);
        }
        $totalAdherentes = (int) $adherentesQ->distinct('sa.id_adherente')->count('sa.id_adherente');

        // =========================
        // (7) Usuarios visibles
        // =========================
        $qUsers = DB::table('users as u');
        $applyDate($qUsers, 'u');
        if ($forceCamaraId && Schema::hasColumn('users', 'camara_id')) {
            $qUsers->where('u.camara_id', $forceCamaraId);
        } elseif (!$isGlobal && Schema::hasColumn('users', 'camara_id')) {
            $qUsers->where('u.camara_id', $teamId);
        }
        $usuariosVisibles = (int) $qUsers->count();

        // =========================
        // (8) Usuarios por Rol (Spatie)
        // =========================
        $usuariosPorRolQ = DB::table('model_has_roles as mr')
            ->join('roles as r', 'r.id', '=', 'mr.role_id')
            ->join('users as u', 'u.id', '=', 'mr.model_id')
            ->where('mr.model_type', \App\Models\User::class)
            ->select('r.name as rol', DB::raw('COUNT(*) as total'))
            ->groupBy('r.name');
        if ($isGlobal) {
            if (!empty($forceCamaraId)) {
                $usuariosPorRolQ->where('mr.camara_id', $forceCamaraId);
            }
        } else {
            $usuariosPorRolQ->where('mr.camara_id', $teamId);
        }
        $usuariosPorRol = $usuariosPorRolQ->get();

        // =========================
        // (9) Solicitudes por Estado
        // =========================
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
        // (10) Últimos 5 socios
        // =========================
        $ultSociosQ = DB::table('socios as s')->where('s.estado', 1)->orderByDesc('s.created_at')->limit(5);
        $applyDate($ultSociosQ, 's');
        if ($forceCamaraId) {
            $ultSociosQ->join('camaras_socios as cs4', 'cs4.id_socio', '=', 's.id')->where('cs4.id_camara', $forceCamaraId);
        } elseif (!$isGlobal) {
            $ultSociosQ->join('camaras_socios as cs4', 'cs4.id_socio', '=', 's.id')->where('cs4.id_camara', $teamId);
        }
        $ultimosSocios = $ultSociosQ->select('s.id', 's.razon_social', 's.created_at')->get();

        // =================
        //  (11) OBLIGACIONES
        // =================

        // A) CÁMARAS: siempre (según filtro/alcance)
        $obRowsCam   = $this->fetchObligacionesCam($request, $isGlobal, $teamId);
        $obBuiltCam  = $this->buildObligacionesResumenConCumplimientos($obRowsCam);
        $obligacionesResumen     = $obBuiltCam['resumen'];     // ['vencida','proxima','al_dia','cumplida']
        $topObligacionesVencidas = $obBuiltCam['topVencidas'];

        // B) SOCIO: solo si hay socio seleccionado
        $obligacionesResumenSocio     = ['vencida' => 0, 'proxima' => 0, 'al_dia' => 0, 'cumplida' => 0];
        $topObligacionesVencidasSocio = [];
        if ($selectedSocioId) {
            $obRowsSoc  = $this->fetchObligacionesSoc($request, $isGlobal, $teamId, (int)$selectedSocioId);
            $obBuiltSoc = $this->buildObligacionesResumenConCumplimientos($obRowsSoc);
            $obligacionesResumenSocio     = $obBuiltSoc['resumen'];
            $topObligacionesVencidasSocio = $obBuiltSoc['topVencidas'];
        }


        // =================
        // Render
        // =================
        return view('dashboard.index', compact(
            'camaraNombre',
            'isGlobal',
            'totalSociosActivos',
            'estPorCamara',
            'totalEstablecimientosCamaraActual',
            'establecimientosPorSocioTop',
            'totalEstablecimientos',
            'camarasVisibles',
            'cantidadCamarasVisibles',
            'totalAdherentes',
            'usuariosVisibles',
            'solicitudesPorEstado',
            'ultimosSocios',
            'sociosPorCamara',
            'totalSociosCamaraActual',
            'sociosOptions',
            'selectedSocioId',
            'selectedSocioText',
            'selectedSocioEstCount',
            'selectedSocioAdhCount',
            'usuariosPorRol',
            // Obligaciones – cámaras
            'obligacionesResumen',
            'topObligacionesVencidas',
            // Obligaciones – socio
            'obligacionesResumenSocio',
            'topObligacionesVencidasSocio'
        ));
    }

    public function sociosByCamara(Request $request)
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u  = Auth::user();
        $pr = app(PermissionRegistrar::class);

        $teamId   = $pr->getPermissionsTeamId(); // null => global
        $isGlobal = $u->hasRole('Superadministrador')
            || $u->can('Camaras - Modulo - Ver Todas')
            || is_null($teamId);

        $camaraId = $request->integer('camara_id') ?: null;
        $term     = trim($request->input('q', ''));

        if (!$isGlobal) {
            $camaraId = $teamId;
        }

        $q = DB::table('socios as s')
            ->select('s.id', 's.razon_social')
            ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id');

        if ($camaraId) $q->where('cs.id_camara', $camaraId);
        if ($term !== '') $q->where('s.razon_social', 'like', '%' . $term . '%');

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
        $month = (int)$request->input('month'); // 1..12

        if ($month < 1 || $month > 12) {
            return response()->json(['labels' => [], 'values' => [], 'camaraIds' => []]);
        }

        if (!$isGlobal) {
            $rows = DB::table('camaras as c')
                ->select('c.id as camara_id', 'c.razon_social', DB::raw('COUNT(c.id) as total'))
                ->whereYear('c.created_at', $year)
                ->whereMonth('c.created_at', $month)
                ->where('c.id', $teamId)
                ->groupBy('c.id', 'c.razon_social')
                ->get();
        } else {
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

        if (!$isGlobal) {
            $camaraId = (int)$teamId;
        }

        $q = DB::table('socios as s')
            ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
            ->join('camaras as c', 'c.id', '=', 'cs.id_camara')
            ->whereYear('s.created_at', $year)
            ->where('cs.estado', 1); // pivot activo

        if ($camaraId) {
            $base = (clone $q)
                ->where('cs.id_camara', $camaraId)
                ->selectRaw('MONTH(s.created_at) as m, COUNT(DISTINCT s.id) as total')
                ->groupBy(DB::raw('MONTH(s.created_at)'))
                ->pluck('total', 'm');

            $labelsES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            $values = [];
            for ($i = 1; $i <= 12; $i++) $values[] = (int)($base[$i] ?? 0);

            return response()->json(['labels' => $labelsES, 'values' => $values]);
        }

        // Global sin camara_id => series por cámara (barras apiladas)
        $rows = (clone $q)
            ->selectRaw('cs.id_camara as camara_id, c.razon_social as camara, MONTH(s.created_at) as m, COUNT(DISTINCT s.id) as total')
            ->groupBy('cs.id_camara', 'c.razon_social', DB::raw('MONTH(s.created_at)'))
            ->orderBy('c.razon_social')
            ->get();

        $labelsES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $map = [];
        foreach ($rows as $r) {
            $cid = (int)$r->camara_id;
            if (!isset($map[$cid])) {
                $map[$cid] = ['label' => (string)$r->camara, 'values' => array_fill(0, 12, 0)];
            }
            $map[$cid]['values'][max(1, min(12, (int)$r->m)) - 1] = (int)$r->total;
        }

        return response()->json(['labels' => $labelsES, 'series' => array_values($map)]);
    }

    // ================================
    // Helpers de períodos / fechas
    // ================================

    private function monthsByTipo(?string $tipo): int
    {
        return match (mb_strtolower($tipo ?? '')) {
            'mensual'   => 1,
            'bimensual' => 2,
            'trimestral' => 3,
            'semestral' => 6,
            'anual'     => 12,
            default     => 0,
        };
    }
    private function periodKeyUnique(string $fechaPresentacion): string
    {
        return 'U:' . Carbon::parse($fechaPresentacion)->format('Y-m-d');
    }
    private function periodKeyMonthly(Carbon $date): string
    {
        return 'M:' . $date->format('Y-m');
    }
    private function periodKeyBimensual(Carbon $date): string
    {
        $m = (int)$date->format('n');
        $start = $m % 2 === 0 ? $m - 1 : $m;
        return 'B2:' . $date->format('Y-') . str_pad((string)$start, 2, '0', STR_PAD_LEFT);
    }
    private function periodKeyTrimestral(Carbon $date): string
    {
        $q = (int)ceil($date->format('n') / 3);
        return 'Q:' . $date->format('Y-') . 'Q' . $q;
    }
    private function periodKeySemestral(Carbon $date): string
    {
        $s = (int)ceil($date->format('n') / 6);
        return 'S:' . $date->format('Y-') . 'S' . $s;
    }
    private function periodKeyAnual(Carbon $date): string
    {
        return 'A:' . $date->format('Y');
    }

    private function periodKeyForTipo(?string $tipo, Carbon $date): string
    {
        return match (mb_strtolower($tipo ?? '')) {
            'mensual'    => $this->periodKeyMonthly($date),
            'bimensual'  => $this->periodKeyBimensual($date),
            'trimestral' => $this->periodKeyTrimestral($date),
            'semestral'  => $this->periodKeySemestral($date),
            'anual'      => $this->periodKeyAnual($date),
            default      => $this->periodKeyMonthly($date),
        };
    }

    private function nextDueDate(?string $tiempo, ?string $tipo, ?string $fechaInicio, ?string $fechaPresentacion, Carbon $today): ?Carbon
    {
        $tiempo = mb_strtolower($tiempo ?? '');
        if ($tiempo === 'unica vez') {
            return $fechaPresentacion ? Carbon::parse($fechaPresentacion)->startOfDay() : null;
        }
        if ($tiempo === 'consecutiva') {
            if (!$fechaInicio) return null;
            $due  = Carbon::parse($fechaInicio)->startOfDay();
            $step = $this->monthsByTipo($tipo);
            if ($step <= 0) return null;

            while ($due->lt($today)) {
                $due->addMonthsNoOverflow($step);
                if ($due->diffInYears($today) > 50) break;
            }
            return $due;
        }
        return null;
    }

    private function expectedPeriodKeysUntilToday(?string $tipo, ?string $fechaInicio, Carbon $today): array
    {
        if (!$fechaInicio) return [];
        $step = $this->monthsByTipo($tipo);
        if ($step <= 0) return [];

        $keys = [];
        $cursor = Carbon::parse($fechaInicio)->startOfDay();
        while ($cursor->lte($today)) {
            $keys[] = $this->periodKeyForTipo($tipo, $cursor);
            $cursor->addMonthsNoOverflow($step);
            if (count($keys) > 1000) break;
        }
        return $keys;
    }

    // ================================
    //   Datos de obligaciones (raw)
    // ================================

    // Solo CÁMARAS (co.estado = 1)
    private function fetchObligacionesCam(Request $request, bool $isGlobal, ?int $teamId)
    {
        $q = DB::table('camaras_obligaciones as co')
            ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->leftJoin('establecimientos as e', 'e.id', '=', 'co.id_establecimiento')
            ->selectRaw("
                'camara' as origen,
                co.id   as id_asignacion,
                co.id_camara,
                NULL    as id_socio,
                co.id_establecimiento,
                o.id    as obligacion_id,
                o.obligacion as obligacion_nombre,
                tp.descripcion  as tiempo_desc,
                tpr.descripcion as tipo_desc,
                co.fecha_inicio,
                co.fecha_presentacion
            ")
            ->where('co.estado', 1);

        if ($isGlobal && $request->filled('camara_id')) {
            $q->where('co.id_camara', (int)$request->input('camara_id'));
        } elseif (!$isGlobal) {
            $q->where('co.id_camara', $teamId);
        }

        // Rango opcional por fechas de la meta (no de cumplimiento)
        if ($request->filled('date_from')) {
            $from = Carbon::parse($request->input('date_from'))->startOfDay();
            $q->where(function ($w) use ($from) {
                $w->whereDate('co.fecha_presentacion', '>=', $from)
                    ->orWhereDate('co.fecha_inicio', '>=', $from);
            });
        }
        if ($request->filled('date_to')) {
            $to = Carbon::parse($request->input('date_to'))->endOfDay();
            $q->where(function ($w) use ($to) {
                $w->whereDate('co.fecha_presentacion', '<=', $to)
                    ->orWhereDate('co.fecha_inicio', '<=', $to);
            });
        }

        return $q->get();
    }

    // Solo SOCIOS (so.estado = 1). Si $socioId se pasa, se filtra a ese socio.
    private function fetchObligacionesSoc(Request $request, bool $isGlobal, ?int $teamId, ?int $socioId = null)
    {
        $q = DB::table('socios_obligaciones as so')
            ->join('obligaciones as o', 'o.id', '=', 'so.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->leftJoin('establecimientos as e', 'e.id', '=', 'so.id_establecimiento')
            ->leftJoin('camaras_socios as cs', 'cs.id_socio', '=', 'so.id_socio')
            ->selectRaw("
                'socio' as origen,
                so.id   as id_asignacion,
                COALESCE(cs.id_camara, e.id_camara) as id_camara,
                so.id_socio,
                so.id_establecimiento,
                o.id    as obligacion_id,
                o.obligacion as obligacion_nombre,
                tp.descripcion  as tiempo_desc,
                tpr.descripcion as tipo_desc,
                so.fecha_inicio,
                so.fecha_presentacion
            ")
            ->where('so.estado', 1);

        if ($socioId) {
            $q->where('so.id_socio', $socioId);
        } else {
            if ($isGlobal && $request->filled('camara_id')) {
                $cid = (int)$request->input('camara_id');
                $q->where(function ($w) use ($cid) {
                    $w->where('cs.id_camara', $cid)
                        ->orWhere('e.id_camara', $cid);
                });
            } elseif (!$isGlobal) {
                $q->where(function ($w) use ($teamId) {
                    $w->where('cs.id_camara', $teamId)
                        ->orWhere('e.id_camara', $teamId);
                });
            }
        }

        if ($request->filled('date_from')) {
            $from = Carbon::parse($request->input('date_from'))->startOfDay();
            $q->where(function ($w) use ($from) {
                $w->whereDate('so.fecha_presentacion', '>=', $from)
                    ->orWhereDate('so.fecha_inicio', '>=', $from);
            });
        }
        if ($request->filled('date_to')) {
            $to = Carbon::parse($request->input('date_to'))->endOfDay();
            $q->where(function ($w) use ($to) {
                $w->whereDate('so.fecha_presentacion', '<=', $to)
                    ->orWhereDate('so.fecha_inicio', '<=', $to);
            });
        }

        return $q->get();
    }

    /**
     * Lee obligaciones_cumplimientos y arma un set por (origen:id_asignacion) => [periodo_key=>true]
     */
    private function fetchCumplimientosMap(array $keys): array
    {
        if (empty($keys)) return [];

        $query = DB::table('obligaciones_cumplimientos')
            ->where(function ($q) use ($keys) {
                foreach ($keys as $k) {
                    $q->orWhere(function ($w) use ($k) {
                        $w->where('origen', $k['origen'])
                            ->where('id_asignacion', $k['id_asignacion']);
                    });
                }
            })
            ->select('origen', 'id_asignacion', 'periodo_key')
            ->get();

        $map = [];
        foreach ($query as $row) {
            $key = $row->origen . ':' . $row->id_asignacion;
            $map[$key][$row->periodo_key] = true;
        }
        return $map;
    }

    /**
     * Construye KPIs: vencida / próxima (≤30d) / al_dia / cumplida
     * usando los cumplimientos reales por periodo_key.
     */
    private function buildObligacionesResumenConCumplimientos($rows): array
    {
        $today   = Carbon::today();
        $soonEnd = Carbon::today()->addDays(30);

        $resumen = ['vencida' => 0, 'proxima' => 0, 'al_dia' => 0, 'cumplida' => 0];
        $topVencidas = [];

        // Llaves para traer cumplimientos
        $keys = [];
        foreach ($rows as $r) $keys[] = ['origen' => $r->origen, 'id_asignacion' => $r->id_asignacion];
        $cumplidos = $this->fetchCumplimientosMap($keys);

        foreach ($rows as $r) {
            $key = $r->origen . ':' . $r->id_asignacion;

            // Única vez
            if (mb_strtolower($r->tiempo_desc) === 'unica vez') {
                if (!$r->fecha_presentacion) continue;
                $due  = Carbon::parse($r->fecha_presentacion)->startOfDay();
                $pKey = $this->periodKeyUnique($r->fecha_presentacion);
                $estaCumplida = !empty($cumplidos[$key][$pKey]);

                if ($estaCumplida) {
                    $resumen['cumplida']++;
                } else {
                    if ($due->lt($today)) {
                        $resumen['vencida']++;
                        $topVencidas[$r->obligacion_nombre] = ($topVencidas[$r->obligacion_nombre] ?? 0) + 1;
                    } elseif ($due->lte($soonEnd)) {
                        $resumen['proxima']++;
                    } else {
                        $resumen['al_dia']++;
                    }
                }
                continue;
            }

            // Consecutiva
            $expected = $this->expectedPeriodKeysUntilToday($r->tipo_desc, $r->fecha_inicio, $today);
            $hayVencida = false;
            foreach ($expected as $pKey) {
                if (empty($cumplidos[$key][$pKey])) {
                    $hayVencida = true;
                    break;
                }
            }

            if ($hayVencida) {
                $resumen['vencida']++;
                $topVencidas[$r->obligacion_nombre] = ($topVencidas[$r->obligacion_nombre] ?? 0) + 1;
                continue;
            }

            $nextDue = $this->nextDueDate($r->tiempo_desc, $r->tipo_desc, $r->fecha_inicio, null, $today);
            if ($nextDue && $nextDue->lte($soonEnd)) $resumen['proxima']++;
            else $resumen['al_dia']++;
        }

        arsort($topVencidas);
        $topVencidas = array_slice($topVencidas, 0, 5, true);

        return ['resumen' => $resumen, 'topVencidas' => $topVencidas];
    }


    public function obligacionesListado(Request $r)
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u  = auth()->user();
        $pr = app(\Spatie\Permission\PermissionRegistrar::class);
        $teamId   = $pr->getPermissionsTeamId();
        $isGlobal = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas') || is_null($teamId);

        $camaraId = $isGlobal ? (int)$r->input('camara_id') : (int)$teamId;

        // Origen: CÁMARA (si también quieres SOCIO, se hace un UNION)
        $rows = DB::table('camaras_obligaciones as co')
            ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
            ->join('establecimientos as e', 'e.id', '=', 'co.id_establecimiento')
            ->when($camaraId, fn($q) => $q->where('co.id_camara', $camaraId))
            ->where('co.estado', 1)
            ->selectRaw("
            'camara' as origen,
            co.id as id_asignacion,
            o.obligacion as obligacion,
            e.nombre_comercial as establecimiento
        ")
            ->orderBy('obligacion')
            ->orderBy('establecimiento')
            ->get();

        return response()->json($rows);
    }

    /**
     * Periodos para una asignación concreta + filtro por año
     * Devuelve una fila por período con su estado (cumplida / al_dia / vencida)
     */
    public function obligacionPeriodos(Request $r)
    {
        $origen        = $r->input('origen');           // 'camara' | 'socio'
        $idAsignacion  = (int)$r->input('id_asignacion');
        $year          = (int)($r->input('year') ?: date('Y'));
        $today         = now()->toDateString();

        $q = DB::table('obligaciones_cumplimientos as oc')
            ->where('oc.origen', $origen)
            ->where('oc.id_asignacion', $idAsignacion)
            ->whereYear('oc.periodo_inicio', $year)
            ->selectRaw("
            oc.periodo_key,
            oc.periodo_inicio,
            oc.periodo_fin,
            oc.fecha_cumplimiento,
            CASE
                WHEN oc.fecha_cumplimiento IS NOT NULL THEN 'cumplida'
                WHEN oc.fecha_cumplimiento IS NULL AND '$today' <= oc.periodo_fin THEN 'al_dia'
                WHEN oc.fecha_cumplimiento IS NULL AND '$today' >  oc.periodo_fin THEN 'vencida'
            END as estado
        ")
            ->orderBy('oc.periodo_inicio');

        $rows = $q->get();

        return response()->json($rows);
    }
}
