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


        // =================
        //    OBLIGACIONES
        // =================
        // 1) OBLIGACIONES (con cumplimientos reales por periodo)
        $obRows  = $this->fetchObligacionesRaw($request, $isGlobal, $teamId);      // mezcla camara + socio (scoped)
        $obBuilt = $this->buildObligacionesResumenConCumplimientos($obRows);       // clasifica vencida/proxima/al_dia/cumplida + top

        // 2) Asigna a variables para compact()
        $obligacionesResumen     = $obBuilt['resumen'];     // ['vencida'=>x,'proxima'=>y,'al_dia'=>z,'cumplida'=>w]
        $topObligacionesVencidas = $obBuilt['topVencidas']; // ['Nombre obligacion'=>total, ...]

        // (Opcional: si luego quieres listar próximas a 30 días, puedes extender build... para devolver `proximas`)
        // $proximasObligaciones = $obBuilt['proximas'] ?? [];


        // --- construiste $obBuilt con los helpers ---
        $obligacionesResumen     = $obBuilt['resumen'];      // ['vencida'=>x,'proxima'=>y,'al_dia'=>z,'cumplida'=>w]
        $topObligacionesVencidas = $obBuilt['topVencidas'];  // ['Licencia'=>10, ...]
        $proximasObligaciones    = $obBuilt['proximas'] ?? []; // si también las usas (lista opcional)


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

            'obligacionesResumen',
            'topObligacionesVencidas'
            // ,'proximasObligaciones' // si la usas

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
        $pr = app(\Spatie\Permission\PermissionRegistrar::class);

        $teamId   = $pr->getPermissionsTeamId(); // null => global
        $isGlobal = $u->hasRole('Superadministrador')
            || $u->can('Camaras - Modulo - Ver Todas')
            || is_null($teamId);

        $year     = (int)($request->input('year') ?: date('Y'));
        $camaraId = (int)$request->input('camara_id');

        // Si no es global, fuerza su cámara
        if (!$isGlobal) {
            $camaraId = (int)$teamId;
        }

        // Base query (con filtros de soft-delete de la relación pivot)
        $q = DB::table('socios as s')
            ->join('camaras_socios as cs', 'cs.id_socio', '=', 's.id')
            ->join('camaras as c', 'c.id', '=', 'cs.id_camara')
            ->whereYear('s.created_at', $year)
            ->where('cs.estado', 1);   // <-- pivot activo solamente

        // Si tienes columna estado en socios, activa también:
        // ->where('s.estado', 1);

        // Caso 1: hay camaraId (o no-global) => una sola serie
        if ($camaraId) {
            $base = (clone $q)
                ->where('cs.id_camara', $camaraId)
                ->selectRaw('MONTH(s.created_at) as m, COUNT(DISTINCT s.id) as total')
                ->groupBy(DB::raw('MONTH(s.created_at)'))
                ->pluck('total', 'm'); // [mes => total]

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

        // Caso 2: GLOBAL y SIN camara_id => series por cámara (para barras apiladas)
        $rows = (clone $q)
            ->selectRaw('cs.id_camara as camara_id, c.razon_social as camara, MONTH(s.created_at) as m, COUNT(DISTINCT s.id) as total')
            ->groupBy('cs.id_camara', 'c.razon_social', DB::raw('MONTH(s.created_at)'))
            ->orderBy('c.razon_social')
            ->get();

        // Normalizar a series 12-meses por cámara
        $labelsES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $map = []; // camara_id => ['label'=>..., 'values'=>[12]]
        foreach ($rows as $r) {
            $cid = (int)$r->camara_id;
            if (!isset($map[$cid])) {
                $map[$cid] = [
                    'label'  => (string)$r->camara,
                    'values' => array_fill(0, 12, 0),
                ];
            }
            $mes = max(1, min(12, (int)$r->m));
            $map[$cid]['values'][$mes - 1] = (int)$r->total;
        }

        // Ordenar por nombre de cámara
        $series = array_values($map);

        return response()->json([
            'labels' => $labelsES,
            'series' => $series, // <- para barras apiladas en el front
        ]);
    }



    // =========================================
    // 
    //       Helpers de períodos/fechas
    //
    // ==========================================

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
        // normalizamos al mes de inicio del bimestre: 1-2->01, 3-4->03, ...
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

    /**
     * Devuelve la "clave de periodo" para una fecha y tipo de presentación.
     */
    private function periodKeyForTipo(?string $tipo, Carbon $date): string
    {
        return match (mb_strtolower($tipo ?? '')) {
            'mensual'    => $this->periodKeyMonthly($date),
            'bimensual'  => $this->periodKeyBimensual($date),
            'trimestral' => $this->periodKeyTrimestral($date),
            'semestral'  => $this->periodKeySemestral($date),
            'anual'      => $this->periodKeyAnual($date),
            default      => $this->periodKeyMonthly($date), // fallback
        };
    }

    /**
     * Calcula la próxima fecha de presentación (>= hoy) para una obligación.
     * - Única vez: fecha_presentacion
     * - Consecutiva: avanza en 'step' meses desde fecha_inicio hasta >= hoy
     */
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
                if ($due->diffInYears($today) > 50) break; // safety
            }
            return $due;
        }

        return null;
    }

    /**
     * Genera todas las "claves de periodo" esperadas entre fecha_inicio y hoy (solo para consecutivas).
     */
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
            if (count($keys) > 1000) break; // safety limit
        }
        return $keys;
    }

    // === Datos desde BD ===

    /**
     * Trae obligaciones de camaras_obligaciones y socios_obligaciones (scoped).
     */
    private function fetchObligacionesRaw(Request $request, bool $isGlobal, ?int $teamId)
    {
        // (A) camaras_obligaciones
        $qCam = DB::table('camaras_obligaciones as co')
            ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->leftJoin('establecimientos as e', 'e.id', '=', 'co.id_establecimiento')
            ->selectRaw("
            'camara' as origen,
            co.id   as asign_id,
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
            $qCam->where('co.id_camara', (int)$request->input('camara_id'));
        } elseif (!$isGlobal) {
            $qCam->where('co.id_camara', $teamId);
        }

        // (B) socios_obligaciones
        $qSoc = DB::table('socios_obligaciones as so')
            ->join('obligaciones as o', 'o.id', '=', 'so.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->leftJoin('establecimientos as e', 'e.id', '=', 'so.id_establecimiento')
            ->leftJoin('camaras_socios as cs', 'cs.id_socio', '=', 'so.id_socio')
            ->selectRaw("
            'socio' as origen,
            so.id   as asign_id,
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

        if ($isGlobal && $request->filled('camara_id')) {
            $cid = (int)$request->input('camara_id');
            $qSoc->where(function ($w) use ($cid) {
                $w->where('cs.id_camara', $cid)
                    ->orWhere('e.id_camara', $cid);
            });
        } elseif (!$isGlobal) {
            $qSoc->where(function ($w) use ($teamId) {
                $w->where('cs.id_camara', $teamId)
                    ->orWhere('e.id_camara', $teamId);
            });
        }

        // Rango opcional (para ventana de trabajo)
        if ($request->filled('date_from')) {
            $from = Carbon::parse($request->input('date_from'))->startOfDay();
            $qCam->where(function ($w) use ($from) {
                $w->whereDate('co.fecha_presentacion', '>=', $from)
                    ->orWhereDate('co.fecha_inicio', '>=', $from);
            });
            $qSoc->where(function ($w) use ($from) {
                $w->whereDate('so.fecha_presentacion', '>=', $from)
                    ->orWhereDate('so.fecha_inicio', '>=', $from);
            });
        }
        if ($request->filled('date_to')) {
            $to = Carbon::parse($request->input('date_to'))->endOfDay();
            $qCam->where(function ($w) use ($to) {
                $w->whereDate('co.fecha_presentacion', '<=', $to)
                    ->orWhereDate('co.fecha_inicio', '<=', $to);
            });
            $qSoc->where(function ($w) use ($to) {
                $w->whereDate('so.fecha_presentacion', '<=', $to)
                    ->orWhereDate('so.fecha_inicio', '<=', $to);
            });
        }

        return $qCam->unionAll($qSoc)->get(); // Collection stdClass
    }

    /**
     * Devuelve un map de cumplimientos por (origen+asign_id) => set(periodo => true)
     */
    private function fetchCumplimientosMap(array $keys): array
    {
        if (empty($keys)) return [];

        // keys: array de ['origen'=>'camara|socio','asign_id'=>int]
        // Traemos todos y los agrupamos
        $query = DB::table('obligaciones_cumplimientos')
            ->where(function ($q) use ($keys) {
                foreach ($keys as $i => $k) {
                    $q->orWhere(function ($w) use ($k) {
                        $w->where('origen', $k['origen'])
                            ->where('asign_id', $k['asign_id']);
                    });
                }
            })
            ->select('origen', 'asign_id', 'periodo')
            ->get();

        $map = [];
        foreach ($query as $row) {
            $key = $row->origen . ':' . $row->asign_id;
            $map[$key][$row->periodo] = true;
        }
        return $map; // ['camara:12' => ['M:2024-01'=>true, ...], ...]
    }

    /**
     * Construye KPIs: vencida / próxima (≤30d) / al_dia / cumplida
     * usando los cumplimientos reales por periodo.
     */
    private function buildObligacionesResumenConCumplimientos($rows): array
    {
        $today   = Carbon::today();
        $soonEnd = Carbon::today()->addDays(30);

        $resumen = ['vencida' => 0, 'proxima' => 0, 'al_dia' => 0, 'cumplida' => 0];
        $topVencidas = [];

        // Prepara llaves para buscar cumplimientos
        $keys = [];
        foreach ($rows as $r) {
            $keys[] = ['origen' => $r->origen, 'asign_id' => $r->asign_id];
        }
        $cumplidos = $this->fetchCumplimientosMap($keys);

        foreach ($rows as $r) {
            $key = $r->origen . ':' . $r->asign_id;

            // Única vez
            if (mb_strtolower($r->tiempo_desc) === 'unica vez') {
                if (!$r->fecha_presentacion) continue;
                $due = Carbon::parse($r->fecha_presentacion)->startOfDay();
                $pKey = $this->periodKeyUnique($r->fecha_presentacion);

                $estaCumplida = !empty($cumplidos[$key][$pKey]);

                if ($estaCumplida) {
                    $resumen['cumplida']++;
                    continue;
                }

                if ($due->lt($today)) {
                    $resumen['vencida']++;
                    $topVencidas[$r->obligacion_nombre] = ($topVencidas[$r->obligacion_nombre] ?? 0) + 1;
                } elseif ($due->lte($soonEnd)) {
                    $resumen['proxima']++;
                } else {
                    $resumen['al_dia']++;
                }
                continue;
            }

            // Consecutiva
            $expected = $this->expectedPeriodKeysUntilToday($r->tipo_desc, $r->fecha_inicio, $today);
            $hayVencida = false;

            foreach ($expected as $pKey) {
                // si algún periodo pasado no está cumplido, ya está vencida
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

            // Si no hay vencidas hasta hoy, vemos la próxima fecha para clasificar proxima / al_dia
            $nextDue = $this->nextDueDate($r->tiempo_desc, $r->tipo_desc, $r->fecha_inicio, null, $today);
            if ($nextDue && $nextDue->lte($soonEnd)) $resumen['proxima']++;
            else $resumen['al_dia']++;
        }

        arsort($topVencidas);
        $topVencidas = array_slice($topVencidas, 0, 5, true);

        return ['resumen' => $resumen, 'topVencidas' => $topVencidas];
    }
}
