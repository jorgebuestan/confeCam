<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\ArchivoObligacionCamara;
use App\Models\Camara;
use App\Models\CamaraObligacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\ObligacionesCumplimientoService;



class ArchivoObligacionCamaraController extends Controller
{

    public function index()
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = auth()->user();
        $this->authorize('viewAny', ArchivoObligacionCamara::class);

        $puedeVerTodas = $user->hasRole('Superadministrador')
            || $user->can('Camaras - Modulo - Ver Todas');

        // Cámaras visibles
        if ($puedeVerTodas) {
            $camaras = Camara::orderBy('razon_social')->pluck('razon_social', 'id');
        } else {
            $ids = collect();
            if (!empty($user->id_camara)) {
                $ids->push($user->id_camara);
            }
            if (!empty($user->camara_id)) {
                $ids->push($user->camara_id);
            } // fallback
            if (method_exists($user, 'camaras')) {
                $ids = $ids->merge($user->camaras()->pluck('camaras.id'));
            }
            $ids = $ids->unique()->filter();

            $camaras = $ids->isNotEmpty()
                ? Camara::whereIn('id', $ids)->orderBy('razon_social')->pluck('razon_social', 'id')
                : collect();
        }

        // Preselección si solo hay una
        $id_camara = $camaras->count() === 1 ? (string)$camaras->keys()->first() : '';

        // Obligaciones solo si ya hay cámara preseleccionada (co.estado = 1)
        $obligaciones = collect();
        if ($id_camara !== '') {
            $rowsObl = DB::table('camaras_obligaciones as co')
                ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
                ->leftJoin('entidades as en', 'en.id', '=', 'co.id_entidad')
                ->leftJoin('establecimientos as es', 'es.id', '=', 'co.id_establecimiento')
                ->where('co.id_camara', $id_camara)
                ->where('co.estado', 1)
                ->select([
                    'o.id as obligacion_id',
                    'o.obligacion',
                    'en.entidad',
                    'es.secuencial as est_codigo',
                ])
                ->distinct()
                ->orderBy('es.secuencial')->orderBy('en.entidad')->orderBy('o.obligacion')
                ->get();

            $obligaciones = $rowsObl->mapWithKeys(function ($r) {
                $num   = $r->est_codigo !== null ? str_pad((string)$r->est_codigo, 3, '0', STR_PAD_LEFT) : '—';
                $ent   = trim((string)($r->entidad ?? ''));
                $label = $num . ' - ' . ($ent !== '' ? $ent . ' - ' : '') . $r->obligacion;
                return [$r->obligacion_id => $label];
            });
        }

        // Filas iniciales de la tabla (si hay cámara preseleccionada)
        $rows = collect();
        if ($id_camara !== '') {
            $rows = DB::table('camaras_obligaciones as co')
                ->join('establecimientos as es', 'es.id', '=', 'co.id_establecimiento')
                ->leftJoin('entidades as en', 'en.id', '=', 'co.id_entidad')
                ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
                ->leftJoin('archivos_obligaciones_camaras as aoc', function ($j) {
                    $j->on('aoc.id_camara', '=', 'co.id_camara')
                        ->on('aoc.id_establecimiento', '=', 'co.id_establecimiento')
                        ->on('aoc.id_obligacion', '=', 'co.id_obligacion')
                        ->where('aoc.estado', 1);
                })
                ->where('co.id_camara', $id_camara)
                ->where('co.estado', 1)
                ->groupBy(
                    'co.id',
                    'co.id_camara',
                    'co.id_establecimiento',
                    'co.id_obligacion',
                    'es.secuencial',
                    'en.entidad',
                    'o.obligacion'
                )
                ->orderBy('es.secuencial')->orderBy('en.entidad')->orderBy('o.obligacion')
                ->select([
                    'co.id                 as co_id',
                    'co.id_camara          as id_camara',
                    'co.id_establecimiento',
                    'co.id_obligacion',
                    'es.secuencial             as establecimiento_codigo',
                    'en.entidad            as entidad',
                    'o.obligacion          as obligacion',
                    DB::raw('MAX(aoc.id) as archivo_id'),
                ])
                ->get();
        }

        return view('camara.archivos.obligaciones_camaras', compact(
            'camaras',
            'obligaciones',
            'id_camara',
            'puedeVerTodas',
            'rows'
        ));
    }

    /**
     * Devuelve SOLO <tr>...</tr> para reemplazar el tbody desde JS.
     * Aplica Policy por cámara y filtra co.estado = 1.
     */
    public function tablaRows(Request $request)
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = auth()->user();
        $canDetalles  = $user->can('Camaras - Archivos Obligaciones - Detalles');

        $idCamara = (string) $request->query('id_camara', '');
        if ($idCamara === '') {
            return response(''); // sin cámara => sin filas
        }

        // Autoriza por cámara
        $this->authorize('viewByCamaraId', [ArchivoObligacionCamara::class, $idCamara]);

        $q = DB::table('camaras_obligaciones as co')
            ->join('establecimientos as es', 'es.id', '=', 'co.id_establecimiento')
            ->leftJoin('entidades as en', 'en.id', '=', 'co.id_entidad')
            ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
            ->leftJoin('archivos_obligaciones_camaras as aoc', function ($j) {
                $j->on('aoc.id_camara', '=', 'co.id_camara')
                    ->on('aoc.id_establecimiento', '=', 'co.id_establecimiento')
                    ->on('aoc.id_obligacion', '=', 'co.id_obligacion');
            })
            ->where('co.id_camara', $idCamara)
            ->where('co.estado', 1);

        $rows = $q->groupBy(
            'co.id',
            'co.id_camara',
            'co.id_establecimiento',
            'co.id_obligacion',
            'es.secuencial',
            'en.entidad',
            'o.obligacion'
        )
            ->orderBy('es.secuencial')->orderBy('en.entidad')->orderBy('o.obligacion')
            ->select([
                'co.id                 as co_id',
                'co.id_camara          as id_camara',
                'co.id_establecimiento',
                'co.id_obligacion',
                'es.secuencial         as establecimiento_codigo',
                'en.entidad            as entidad',
                'o.obligacion          as obligacion',
                // Métricas para el badge:
                DB::raw('COUNT(aoc.periodo_key) as total_periodos'),
                DB::raw("SUM(CASE WHEN aoc.estado = 1 AND aoc.ruta_archivo IS NOT NULL AND aoc.ruta_archivo <> '' THEN 1 ELSE 0 END) as con_archivo"),
            ])
            ->get();

        // Construye HTML <tr>... con el badge y el botón único “Detalles”
        $html = '';
        foreach ($rows as $r) {
            $codigo = $r->establecimiento_codigo !== null
                ? str_pad((string)$r->establecimiento_codigo, 3, '0', STR_PAD_LEFT)
                : '—';

            $ent    = e($r->entidad ?? '—');
            $obl    = e($r->obligacion);

            $total  = (int)($r->total_periodos ?? 0);
            $conArc = (int)($r->con_archivo ?? 0);
            $alDia  = $total > 0 && $conArc === $total;

            $badge = $alDia
                ? '<span class="badge bg-success">Al día</span>'
                : '<span class="badge bg-warning text-dark">Faltan archivos</span>';

            $btn = $canDetalles
                ? ('<button type="button" class="btn btn-primary btn-detalles"'
                    . ' data-co="' . $r->co_id . '"'
                    . ' data-camara="' . $r->id_camara . '"'
                    . ' data-est="' . $r->id_establecimiento . '"'
                    . ' data-oblig="' . $r->id_obligacion . '">Detalles</button>')
                : ('<button type="button" class="btn btn-secondary" disabled>Detalles</button>');

            $html .= '<tr>'
                . '<td>' . $codigo . '</td>'
                . '<td>' . $ent . '</td>'
                . '<td>' . $obl . '</td>'
                . '<td>' . $badge . '</td>'
                . '<td><div class="btn-group btn-group-sm" role="group" aria-label="Acciones">'
                . $btn
                . '</div></td>'
                . '</tr>';
        }

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }



    public function guardar(Request $request)
    {
        // 1) Validación
        $validated = $request->validate([
            'id_camara'          => ['required', 'integer', 'exists:camaras,id'],
            'id_establecimiento' => ['required', 'integer', 'exists:establecimientos,id'],
            'id_obligacion'      => ['required', 'integer', 'exists:obligaciones,id'],
            'periodo_key'        => [
                'required',
                'string',
                'max:20',
                // M:YYYY-MM | B:YYYY-1..6 | T:YYYY-Q1..Q4 | S:YYYY-H1..H2 | A:YYYY | U:UNICA
                'regex:/^(M:\d{4}-\d{2}|B:\d{4}-[1-6]|T:\d{4}-Q[1-4]|S:\d{4}-H[12]|A:\d{4}|U:UNICA)$/i'
            ],
            'archivo'            => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,zip', 'max:20480'],
        ], [], [
            'id_camara'          => 'cámara',
            'id_establecimiento' => 'establecimiento',
            'id_obligacion'      => 'obligación',
            'periodo_key'        => 'período',
            'archivo'            => 'archivo',
        ]);

        $user = auth()->user();
        $idCam = (int) $validated['id_camara'];

        // 2) Policies
        $this->authorize('create', ArchivoObligacionCamara::class);
        $this->authorize('viewByCamaraId', [ArchivoObligacionCamara::class, $idCam]);

        // 3) Confirmar asociación activa y obtener id_entidad + co_id
        $co = DB::table('camaras_obligaciones')
            ->where('id_camara',          $validated['id_camara'])
            ->where('id_establecimiento',  $validated['id_establecimiento'])
            ->where('id_obligacion',       $validated['id_obligacion'])
            ->where('estado', 1)
            ->select('id', 'id_entidad')
            ->first();

        abort_unless($co, 422, 'La obligación no está activa para esa cámara/establecimiento.');
        $coId     = (int) $co->id;
        $idEntidad = (int) ($co->id_entidad ?? 0);

        // 4) Obtener RUC y secuencial
        $rucCamara = DB::table('camaras')->where('id', $validated['id_camara'])->value('ruc');
        $secEst    = DB::table('establecimientos')->where('id', $validated['id_establecimiento'])->value('secuencial');

        $rucSafe = preg_replace('/[^0-9A-Za-z_-]/', '', (string)($rucCamara ?? 'sin_ruc'));
        $secStr  = $secEst !== null ? str_pad((string)$secEst, 3, '0', STR_PAD_LEFT) : '000';

        // 5) Subida del archivo
        $file     = $request->file('archivo');
        $ext      = strtolower($file->getClientOriginalExtension());
        $filename = "ob_{$validated['id_obligacion']}_" . time() . ".{$ext}";
        $folder   = "archivos/camara_obligaciones/{$rucSafe}/{$secStr}";
        $path     = $file->storeAs($folder, $filename, 'public'); // requiere storage:link

        // 6) Upsert AOC por (camara, establecimiento, obligacion, periodo_key)
        $periodoKey = strtoupper($validated['periodo_key']); // normalizamos
        $aoc = ArchivoObligacionCamara::where([
            'id_camara'          => $validated['id_camara'],
            'id_establecimiento' => $validated['id_establecimiento'],
            'id_entidad'         => $idEntidad,
            'id_obligacion'      => $validated['id_obligacion'],
            'periodo_key'        => $periodoKey,
        ])->first();

        if ($aoc) {
            // eliminar físico anterior SOLO si es del mismo período
            if (!empty($aoc->ruta_archivo) && Storage::disk('public')->exists($aoc->ruta_archivo)) {
                Storage::disk('public')->delete($aoc->ruta_archivo);
            }
        } else {
            $aoc = new ArchivoObligacionCamara();
            $aoc->id_camara          = $validated['id_camara'];
            $aoc->id_establecimiento = $validated['id_establecimiento'];
            $aoc->id_entidad         = $idEntidad;
            $aoc->id_obligacion      = $validated['id_obligacion'];
            $aoc->periodo_key        = $periodoKey;
        }

        // 7) Completar y guardar AOC
        $aoc->ruta_archivo        = $path;
        $aoc->fecha_cumplimiento  = now();      // <- solicitado
        $aoc->subido_por          = $user->id;  // <- id del usuario
        $aoc->eliminado_por       = null;       // <- limpio por si venía con valor
        $aoc->validado            = $aoc->validado ?? 0;
        $aoc->estado              = 1;          // activo / con archivo
        $aoc->save();

        // 8) Reflejar en OC SOLO ese período usando el service
        try {
            app(ObligacionesCumplimientoService::class)
                ->alimentarDesdeArchivoCamaraPorPeriodoKey(
                    (int)$validated['id_camara'],
                    (int)$validated['id_establecimiento'],
                    (int)$idEntidad,
                    (int)$validated['id_obligacion'],
                    $periodoKey,
                    $path,
                    now()
                );
        } catch (\Throwable $e) {
            Log::warning('No se pudo alimentar cumplimiento (camara/periodo): ' . $e->getMessage(), [
                'co_id' => $coId,
                'periodo_key' => $periodoKey
            ]);
        }

        return response()->json([
            'ok'         => true,
            'message'    => 'Archivo guardado correctamente.',
            'archivo_id' => $aoc->id,
            'ruta'       => $path,
            'periodo'    => $periodoKey,
        ]);
    }


    public function ver($id)
    {
        $archivo = ArchivoObligacionCamara::findOrFail($id);

        // Policy
        $this->authorize('view', $archivo);

        // Debe estar activo y con ruta válida
        abort_if((int)$archivo->estado !== 1 || empty($archivo->ruta_archivo), 404, 'Archivo no disponible.');

        // Ruta física en storage/app/public/...
        $fullPath = storage_path('app/public/' . ltrim($archivo->ruta_archivo, '/'));
        abort_unless(is_file($fullPath), 404, 'Archivo físico no encontrado.');

        $filename   = basename($fullPath);
        $ext        = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $inlineExts = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'];

        $response = in_array($ext, $inlineExts, true)
            ? response()->file($fullPath, ['Content-Disposition' => 'inline; filename="' . $filename . '"'])
            : response()->download($fullPath, $filename);

        // 👇 anti-caché + validadores
        $mtime = @filemtime($fullPath) ?: time();
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        $response->setLastModified((new \DateTime())->setTimestamp($mtime));
        $response->setEtag(md5($filename . $mtime));

        return $response;
    }

    public function eliminar($id)
    {
        /** @var \App\Models\ArchivoObligacionCamara $aoc */
        $aoc = ArchivoObligacionCamara::findOrFail($id);

        // Policy: permiso + alcance por cámara
        $this->authorize('delete', $aoc);

        // Solo si hay archivo activo
        abort_if((int)$aoc->estado !== 1 || empty($aoc->ruta_archivo), 404, 'Archivo no disponible para eliminar.');

        $userId = auth()->id();

        // Borra archivo físico si existe
        $ruta = ltrim((string)$aoc->ruta_archivo, '/');
        $disk = Storage::disk('public');
        if ($ruta && $disk->exists($ruta)) {
            $disk->delete($ruta);
        }

        // Dejar el registro como placeholder inactivo + tracking
        $aoc->ruta_archivo       = '';
        $aoc->estado             = 0;
        $aoc->validado           = 0;
        $aoc->subido_por         = null;
        $aoc->eliminado_por      = $userId;
        $aoc->fecha_cumplimiento = null;
        $aoc->save();

        // Reflejar en obligaciones_cumplimientos para ese MISMO período (usa tu service)
        try {
            app(\App\Services\ObligacionesCumplimientoService::class)->anularArchivoCamaraPorPeriodoKey(
                (int)$aoc->id_camara,
                (int)$aoc->id_establecimiento,
                (int)$aoc->id_entidad,
                (int)$aoc->id_obligacion,
                (string)$aoc->periodo_key
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo anular OC del período al eliminar archivo: ' . $e->getMessage(), [
                'aoc_id' => $aoc->id,
                'periodo_key' => $aoc->periodo_key,
            ]);
        }

        return response()->json([
            'ok'      => true,
            'message' => 'Archivo eliminado correctamente.',
        ]);
    }


    public function periodos(Request $request)
    {
        $coId = (int) $request->query('co_id');
        $year = (int) $request->query('year', date('Y'));

        abort_if(!$coId || $year < 2000 || $year > 2100, 422, 'Parámetros inválidos');

        // 1) Asignación + policy
        $co = DB::table('camaras_obligaciones as co')
            ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->leftJoin('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->join('establecimientos as es', 'es.id', '=', 'co.id_establecimiento')
            ->select([
                'co.id',
                'co.id_camara',
                'co.id_establecimiento',
                'co.id_obligacion',
                'co.fecha_inicio',
                'co.fecha_presentacion',
                'tp.descripcion as tiempo_desc',
                'tpr.descripcion as tipo_desc',
                'es.secuencial as est_codigo',
            ])
            ->where('co.id', $coId)
            ->first();

        abort_unless($co, 404, 'Asignación no encontrada');
        $this->authorize('viewByCamaraId', [\App\Models\ArchivoObligacionCamara::class, $co->id_camara]);

        $isUnicaVez = str_contains(mb_strtolower($co->tiempo_desc ?? ''), 'única')
            || str_contains(mb_strtolower($co->tiempo_desc ?? ''), 'unica');

        /** @var \App\Models\User $user */
        $user = auth()->user();

        $canVer     = $user->can('Camaras - Archivos Obligaciones - Ver');
        $canGuardar = $user->can('Camaras - Archivos Obligaciones - Guardar');
        $canEliminar = $user->can('Camaras - Archivos Obligaciones - Eliminar');

        // 2) Períodos existentes (OC) para el año
        $cumpl = DB::table('obligaciones_cumplimientos as oc')
            ->where('oc.origen', 'camara')
            ->where('oc.id_asignacion', $coId)
            ->when(!$isUnicaVez, function ($q) use ($year) {
                $q->whereYear('oc.periodo_inicio', $year);
            })
            ->orderBy('oc.periodo_inicio')
            ->get();

        // 3) AOC por periodo_key (trae TODO y decidimos en PHP si hay archivo)
        $aocRows = DB::table('archivos_obligaciones_camaras as aoc')
            ->where('aoc.id_camara', $co->id_camara)
            ->where('aoc.id_establecimiento', $co->id_establecimiento)
            ->where('aoc.id_obligacion', $co->id_obligacion)
            ->select('aoc.id', 'aoc.periodo_key', 'aoc.estado', 'aoc.ruta_archivo', 'aoc.validado')
            ->get()
            ->keyBy('periodo_key');

        // 4) Formateo de etiqueta por tipo
        $toLabel = function ($tipo, $key, $ini, $fin) {
            $tipo = strtoupper((string)$tipo);
            try {
                $iniC = \Illuminate\Support\Carbon::parse($ini);
            } catch (\Throwable $e) {
                $iniC = null;
            }
            if ($tipo === 'MEN' && $iniC) return $iniC->translatedFormat('M Y');
            if ($tipo === 'BIM' && $iniC) return 'Bim ' . ceil($iniC->month / 2) . ' ' . $iniC->year;
            if ($tipo === 'TRI' && $iniC) return 'T' . ceil($iniC->month / 3) . ' ' . $iniC->year;
            if ($tipo === 'SEM' && $iniC) return 'H' . ($iniC->month <= 6 ? 1 : 2) . ' ' . $iniC->year;
            if ($tipo === 'ANU' && $iniC) return (string)$iniC->year;
            if ($tipo === 'UNI')         return 'Única vez';
            return $key;
        };

        // 5) Construcción de respuesta
        $rows = [];
        foreach ($cumpl as $c) {
            $aoc = $aocRows->get($c->periodo_key);

            // "hay archivo" SOLO si estado=1 y ruta no vacía
            $hasArchivo = $aoc && (int)$aoc->estado === 1 && !empty($aoc->ruta_archivo);

            $rows[] = [
                'periodo_key' => $c->periodo_key,
                'label'       => $toLabel($c->periodo_tipo, $c->periodo_key, $c->periodo_inicio, $c->periodo_fin),

                // ahora binario 0/1 (no 'con'/'sin')
                'estado'      => $hasArchivo ? 1 : 0,

                // habilita Ver/Eliminar solo si hay archivo
                'aoc_id'      => $hasArchivo ? (int)$aoc->id : null,

                // extras útiles para UI
                'validado'    => $hasArchivo ? (int)$aoc->validado : 0,
                'ini'         => $c->periodo_inicio,
                'fin'         => $c->periodo_fin,
                'estado_calc' => $c->estado_calc,
            ];
        }

        // Este falckback es por si la obligación es "única vez" y no tiene OC creada
        // (caso raro pero posible)
        if ($isUnicaVez && $rows === []) {
            // Buscar AOC manualmente
            $aoc = DB::table('archivos_obligaciones_camaras')
                ->where('id_camara', $co->id_camara)
                ->where('id_establecimiento', $co->id_establecimiento)
                ->where('id_obligacion', $co->id_obligacion)
                ->where('periodo_key', 'U:UNICA')
                ->first();

            if ($aoc) {
                $rows[] = [
                    'periodo_key' => 'U:UNICA',
                    'label'       => 'Única vez',
                    'estado'      => ($aoc->estado == 1 && $aoc->ruta_archivo) ? 1 : 0,
                    'aoc_id'      => $aoc->id ?? null,
                    'validado'    => (int) ($aoc->validado ?? 0),
                    'ini'         => $aoc->periodo_inicio ?? null,
                    'fin'         => $aoc->periodo_fin ?? null,
                    'estado_calc' => null,
                ];
            }
        }

        return response()->json([
            'periodos'     => $rows,
            'canVer'       => $canVer,
            'canGuardar'   => $canGuardar,
            'canEliminar'  => $canEliminar,
        ]);
    }
}
