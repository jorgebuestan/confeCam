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
        $canVer       = $user->can('Camaras - Archivos Obligaciones - Ver');
        $canGuardar   = $user->can('Camaras - Archivos Obligaciones - Guardar');
        $canEliminar  = $user->can('Camaras - Archivos Obligaciones - Eliminar');
        $canDetalles  = $canVer || $canGuardar || $canEliminar; // habilita “Detalles” si tiene algún permiso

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
        // 1) Validación (arreglos por legibilidad y composición)
        $validated = $request->validate([
            'id_camara'          => ['required', 'integer', 'exists:camaras,id'],
            'id_establecimiento' => ['required', 'integer', 'exists:establecimientos,id'],
            'id_obligacion'      => ['required', 'integer', 'exists:obligaciones,id'],
            'archivo'            => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,zip', 'max:20480'],
        ], [], [
            'id_camara'          => 'cámara',
            'id_establecimiento' => 'establecimiento',
            'id_obligacion'      => 'obligación',
            'archivo'            => 'archivo',
        ]);

        $user = auth()->user();
        $idCam = (int) $validated['id_camara'];

        // 2) Policies
        $this->authorize('create', ArchivoObligacionCamara::class);
        $this->authorize('viewByCamaraId', [ArchivoObligacionCamara::class, $idCam]);

        // 3) Confirmar asociación activa y obtener id_entidad
        $co = DB::table('camaras_obligaciones')
            ->where('id_camara',          $validated['id_camara'])
            ->where('id_establecimiento',  $validated['id_establecimiento'])
            ->where('id_obligacion',       $validated['id_obligacion'])
            ->where('estado', 1)
            ->select('id_entidad')
            ->first();

        abort_unless($co, 422, 'La obligación no está activa para esa cámara/establecimiento.');
        $idEntidad = (int) ($co->id_entidad ?? 0);

        // 4) Obtener RUC de la cámara y secuencial/código del establecimiento
        $rucCamara = DB::table('camaras')->where('id', $validated['id_camara'])->value('ruc');
        $secEst    = DB::table('establecimientos')->where('id', $validated['id_establecimiento'])->value('secuencial'); // <-- cambia a tu campo si no es 'codigo'

        // Sanitizar y formatear
        $rucSafe = preg_replace('/[^0-9A-Za-z_-]/', '', (string)($rucCamara ?? 'sin_ruc'));
        $secStr  = $secEst !== null ? str_pad((string)$secEst, 3, '0', STR_PAD_LEFT) : '000';

        // 5) Subida de archivo al disco 'public'
        $file     = $request->file('archivo');
        $ext      = strtolower($file->getClientOriginalExtension());
        $filename = "ob_{$validated['id_obligacion']}_" . time() . ".{$ext}";

        // Ruta requerida: archivos/camara_obligaciones/{RUC}/{SECUENCIAL}
        $folder   = "archivos/camara_obligaciones/{$rucSafe}/{$secStr}";
        $path     = $file->storeAs($folder, $filename, 'public'); // php artisan storage:link

        // 6) Upsert (único por camara-establecimiento-obligacion)
        $aoc = ArchivoObligacionCamara::where([
            'id_camara'          => $validated['id_camara'],
            'id_establecimiento' => $validated['id_establecimiento'],
            'id_obligacion'      => $validated['id_obligacion'],
        ])->first();

        if ($aoc) {
            // (Opcional) eliminar físico anterior si existía
            if (!empty($aoc->ruta_archivo) && Storage::disk('public')->exists($aoc->ruta_archivo)) {
                Storage::disk('public')->delete($aoc->ruta_archivo);
            }
        } else {
            $aoc = new ArchivoObligacionCamara();
            $aoc->id_camara          = $validated['id_camara'];
            $aoc->id_establecimiento = $validated['id_establecimiento'];
            $aoc->id_obligacion      = $validated['id_obligacion'];
        }

        // 7) Completar y guardar
        $aoc->id_entidad   = $idEntidad;          // consistente con la asociación activa
        $aoc->ruta_archivo = $path;               // nueva ruta
        $aoc->subido_por   = $user->id;           // quién sube (puedes usar $user->name si tu columna es string)
        $aoc->validado     = $aoc->validado ?? 0; // conserva o default 0
        $aoc->estado       = 1;                   // SUBIDA/REEMPLAZO => activo
        $aoc->save();

        // === Registrar cumplimiento (origen: camara) al subir/reemplazar archivo ===
        try {
            // fecha real de carga del archivo (después de save())

            app(\App\Services\ObligacionesCumplimientoService::class)
                ->alimentarDesdeArchivoCamara(
                    (int)$validated['id_camara'],
                    (int)$validated['id_establecimiento'],
                    (int)$idEntidad,                      // <- ya lo obtuviste arriba
                    (int)$validated['id_obligacion'],
                    $aoc->ruta_archivo ?: null,            // <- la ruta que acabas de guardar
                );
        } catch (\Throwable $e) {
            Log::warning('No se pudo alimentar cumplimiento (cámara): ' . $e->getMessage());
        }

        return response()->json([
            'ok'         => true,
            'message'    => 'Archivo guardado correctamente.',
            'archivo_id' => $aoc->id,
            'ruta'       => $path,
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
        $aoc = ArchivoObligacionCamara::findOrFail($id);

        // Policy: permiso + alcance por cámara
        $this->authorize('delete', $aoc);

        // Solo eliminas si está activo y con ruta válida
        abort_if((int)$aoc->estado !== 1 || empty($aoc->ruta_archivo), 404, 'Archivo no disponible para eliminar.');

        // Borra archivo físico si existe
        $ruta = ltrim($aoc->ruta_archivo, '/');
        $disk = Storage::disk('public');
        if ($ruta && $disk->exists($ruta)) {
            $disk->delete($ruta);
        }

        // Dejar registro como placeholder inactivo
        $aoc->ruta_archivo = '';
        $aoc->estado       = 0;
        $aoc->validado     = 0;
        $aoc->subido_por   = null;
        $aoc->save();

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

        // 1) Cargar la asignación + policy por cámara
        $co = DB::table('camaras_obligaciones as co')
            ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->join('establecimientos as es', 'es.id', '=', 'co.id_establecimiento')
            ->select([
                'co.id',
                'co.id_camara',
                'co.id_establecimiento',
                'co.id_obligacion',
                'co.fecha_inicio',
                'co.fecha_presentacion',
                'tp.descripcion as tiempo_desc',    // Consecutiva | Única vez
                'tpr.descripcion as tipo_desc',     // Mensual | ...
                'es.secuencial as est_codigo',
            ])
            ->where('co.id', $coId)
            ->first();

        abort_unless($co, 404, 'Asignación no encontrada');

        // Alcance por cámara (reusa tu policy actual)
        $this->authorize('viewByCamaraId', [ArchivoObligacionCamara::class, $co->id_camara]);

        // 2) Tomamos los períodos ya generados en obligaciones_cumplimientos (tras sync/alimentar)
        $iniYear = "{$year}-01-01";
        $finYear = "{$year}-12-31";

        $cumpl = DB::table('obligaciones_cumplimientos as oc')
            ->where('oc.origen', 'camara')
            ->where('oc.id_asignacion', $coId)
            //->whereBetween('oc.periodo_inicio', [$iniYear, $finYear])
            ->whereYear('oc.periodo_inicio', $year)
            ->orderBy('oc.periodo_inicio')
            ->get();

        // 3) Traer AOC por periodo_key (solo activos y con archivo)
        $aocRows = DB::table('archivos_obligaciones_camaras as aoc')
            ->where('aoc.id_camara', $co->id_camara)
            ->where('aoc.id_establecimiento', $co->id_establecimiento)
            ->where('aoc.id_obligacion', $co->id_obligacion)
            ->where('aoc.estado', 1)
            ->whereNotNull('aoc.ruta_archivo')
            ->select('aoc.id', 'aoc.periodo_key')
            ->get()
            ->keyBy('periodo_key');

        // 4) Formateo label por tipo (M:2025-04 → “Abr 2025”, etc.)
        $toLabel = function ($tipo, $key, $ini, $fin) {
            $tipo = strtoupper((string)$tipo);
            try {
                $iniC = \Illuminate\Support\Carbon::parse($ini);
            } catch (\Throwable $e) {
                $iniC = null;
            }
            if ($tipo === 'MEN' && $iniC) return $iniC->translatedFormat('M Y');      // “abr 2025”
            if ($tipo === 'BIM' && $iniC) return 'Bim ' . ceil($iniC->month / 2) . ' ' . $iniC->year;
            if ($tipo === 'TRI' && $iniC) return 'T' . ceil($iniC->month / 3) . ' ' . $iniC->year;
            if ($tipo === 'SEM' && $iniC) return 'H' . ($iniC->month <= 6 ? 1 : 2) . ' ' . $iniC->year;
            if ($tipo === 'ANU' && $iniC) return (string)$iniC->year;
            if ($tipo === 'UNI')         return 'Única vez';
            // fallback: usa key
            return $key;
        };

        $rows = [];
        foreach ($cumpl as $c) {
            $aoc = $aocRows->get($c->periodo_key);
            $rows[] = [
                'periodo_key' => $c->periodo_key,
                'label'       => $toLabel($c->periodo_tipo, $c->periodo_key, $c->periodo_inicio, $c->periodo_fin),
                'estado'      => $aoc ? 'con' : 'sin',
                'aoc_id'      => $aoc->id ?? null,
                'ini'         => $c->periodo_inicio,
                'fin'         => $c->periodo_fin,
                'estado_calc' => $c->estado_calc,
            ];
        }

        return response()->json($rows);
    }
}
