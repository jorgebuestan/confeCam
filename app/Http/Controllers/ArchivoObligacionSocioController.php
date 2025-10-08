<?php

namespace App\Http\Controllers;

use App\Models\ArchivoObligacionSocio;
use App\Models\Camara;
use App\Models\Socio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ArchivoObligacionSocioController extends Controller
{
    /**
     * Vista principal
     * - Superadmin o con "Camaras - Modulo - Ver Todas": ve TODAS las cámaras.
     * - Caso contrario: sólo su cámara y precargamos sus socios.
     */
    public function index()
    {
        $this->authorize('viewAny', ArchivoObligacionSocio::class);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();
        $canVerTodas = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');

        $camarasQ = Camara::query()->where('estado', 1);
        if (!$canVerTodas) {
            $camarasQ->where('id', $u->camara_id);
        }
        $camaras = $camarasQ->orderBy('razon_social')->pluck('razon_social', 'id');

        // Socios dependientes de cámara (sólo si no puede ver todas)
        $socios = [];
        if (!$canVerTodas) {
            $socios = DB::table('camaras_socios as cs')
                ->join('socios as s', 's.id', '=', 'cs.id_socio')
                ->where('cs.estado', 1)
                ->where('s.estado', 1)
                ->whereIn('s.id_tipo_personeria', [2, 3])
                ->where('cs.id_camara', $u->camara_id)
                ->orderBy('s.razon_social')
                ->pluck('s.razon_social', 's.id');
        }

        $obligaciones = []; // (si lo usas para otros flujos, se llena por AJAX)

        return view('camara.archivos.obligaciones_socios', compact('camaras', 'socios', 'obligaciones'));
    }

    /**
     * DataTables (server-side)
     * Filtros: id_camara (op), id_socio (req), con_archivo ('1'|'0'|null)
     */
    public function rows(Request $request)
    {
        $this->authorize('viewAny', ArchivoObligacionSocio::class);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();
        $canVerTodas = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');

        $draw        = (int) $request->input('draw', 1);
        $start       = (int) $request->input('start', 0);
        $length      = (int) $request->input('length', 10);
        $idCamaraReq = $request->input('id_camara');
        $idSocio     = $request->input('id_socio');
        $conArchivo  = $request->input('con_archivo'); // '1'|'0'|null
        $search      = trim((string) $request->input('search.value', ''));

        if (!$idSocio || (string)$idSocio === '-1') {
            return response()->json([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        // Forzar cámara si no puede ver todas
        $idCamara = $canVerTodas ? $idCamaraReq : $u->camara_id;

        // Base sin filtros de búsqueda ni con_archivo (para recordsTotal)
        $base = DB::table('socios_obligaciones as so')
            ->join('establecimientos_socios as es', 'es.id', '=', 'so.id_establecimiento')
            ->join('entidades as e', 'e.id', '=', 'so.id_entidad')
            ->join('obligaciones as o', 'o.id', '=', 'so.id_obligacion')
            ->leftJoin('archivos_obligaciones_socios as aos', function ($j) {
                $j->on('aos.id_socio', '=', 'so.id_socio')
                    ->on('aos.id_establecimiento', '=', 'so.id_establecimiento')
                    ->on('aos.id_entidad', '=', 'so.id_entidad')
                    ->on('aos.id_obligacion', '=', 'so.id_obligacion');
            })
            ->join('socios as s', 's.id', '=', 'so.id_socio')
            ->where('so.estado', 1) // SOLO obligaciones activas
            ->where('s.estado', 1)
            ->whereIn('s.id_tipo_personeria', [2, 3])
            ->where('so.id_socio', $idSocio);

        // Restringir por cámara (pivot)
        if ($idCamara && (string)$idCamara !== '-1') {
            $base->join('camaras_socios as cs', function ($j) use ($idCamara) {
                $j->on('cs.id_socio', '=', 'so.id_socio')
                    ->where('cs.estado', 1)
                    ->where('cs.id_camara', $idCamara);
            });
        } elseif (!$canVerTodas) {
            $base->join('camaras_socios as cs', function ($j) use ($u) {
                $j->on('cs.id_socio', '=', 'so.id_socio')
                    ->where('cs.estado', 1)
                    ->where('cs.id_camara', $u->camara_id);
            });
        }

        // Conteo antes de filtros de búsqueda y con_archivo
        $recordsTotal = (clone $base)->count();

        // Aplica filtros de con_archivo y búsqueda para recordsFiltered + datos
        $filtered = clone $base;

        // Filtro Con/Sin Archivo REAL
        if ($conArchivo === '1') {
            $filtered->whereNotNull('aos.id')
                ->where('aos.estado', 1)
                ->where('aos.validado', 1)
                ->whereNotNull('aos.ruta_archivo')
                ->where('aos.ruta_archivo', '!=', '');
        } elseif ($conArchivo === '0') {
            $filtered->where(function ($q) {
                $q->whereNull('aos.id')
                    ->orWhere('aos.estado', '!=', 1)
                    ->orWhere('aos.validado', '!=', 1)
                    ->orWhereNull('aos.ruta_archivo')
                    ->orWhere('aos.ruta_archivo', '=', '');
            });
        }

        if ($search !== '') {
            $filtered->where(function ($q) use ($search) {
                $q->where('e.entidad', 'like', "%{$search}%")
                    ->orWhere('o.obligacion', 'like', "%{$search}%")
                    ->orWhere('es.secuencial', 'like', "%{$search}%");
            });
        }

        $recordsFiltered = (clone $filtered)->count();

        // Orden
        $orderIdx = (int) $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $orderable = [
            0 => 'es.secuencial',
            1 => 'e.entidad',
            2 => 'o.obligacion',
            3 => 'aos.id',
        ];
        $orderCol = $orderable[$orderIdx] ?? 'es.secuencial';

        $rows = (clone $filtered)
            ->select([
                'so.id_socio',
                'so.id_establecimiento',
                'so.id_entidad',
                'so.id_obligacion',
                'es.secuencial as establecimiento_codigo',
                'e.entidad',
                'o.obligacion',
                'aos.id as archivo_id',
                'aos.estado as archivo_estado',
                'aos.validado',
                'aos.ruta_archivo',
                DB::raw(($idCamara && (string)$idCamara !== '-1') ? (int)$idCamara . ' as id_camara' : 'NULL as id_camara'),
            ])
            ->orderBy($orderCol, $orderDir)
            ->skip($start)->take($length)
            ->get();

        // Permisos globales (sin Gate; Spatie can())
        $permSubir      = $u->can('Socios - Archivos Obligaciones - Subir') || $u->can('Socios - Archivos Obligaciones - Guardar');
        $permReemplazar = $u->can('Socios - Archivos Obligaciones - Reemplazar') || $u->can('Socios - Archivos Obligaciones - Guardar');
        $permEliminar   = $u->can('Socios - Archivos Obligaciones - Eliminar');
        $permVer        = true; // si agregas permiso explícito, ajústalo aquí

        $data = $rows->map(function ($r) use ($permSubir, $permReemplazar, $permEliminar, $permVer) {
            $tieneArchivo = ($r->archivo_id !== null)
                && ((int)$r->archivo_estado === 1)
                && ((int)$r->validado === 1)
                && !empty($r->ruta_archivo);

            return [
                'establecimiento_codigo' => $r->establecimiento_codigo,
                'entidad'                => $r->entidad,
                'obligacion'             => $r->obligacion,
                'archivo_id'             => $r->archivo_id,
                'tiene_archivo'          => $tieneArchivo,
                'id_camara'              => $r->id_camara,
                'id_socio'               => $r->id_socio,
                'id_establecimiento'     => $r->id_establecimiento,
                'id_entidad'             => $r->id_entidad,
                'id_obligacion'          => $r->id_obligacion,
                'co_id'                  => $r->archivo_id ?: sprintf('%s-%s-%s-%s', $r->id_socio, $r->id_establecimiento, $r->id_entidad, $r->id_obligacion),

                // Permisos para el front
                'can_subir'      => !$tieneArchivo && $permSubir,
                'can_reemplazar' =>  $tieneArchivo && $permReemplazar,
                'can_eliminar'   =>  $tieneArchivo && $permEliminar,
                'can_ver'        =>  $tieneArchivo && $permVer,
            ];
        });

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /**
     * Subir/Reemplazar archivo
     * - Si no existe el registro, se crea con estado=0 y luego se marca a 1 tras guardar el archivo.
     */
    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'archivo'           => 'required|file|mimes:jpg,jpeg,png,pdf,xls,xlsx,doc,docx,zip|max:5120',
            'id_socio'          => 'required|integer|exists:socios,id',
            'id_establecimiento' => 'required|integer|exists:establecimientos_socios,id',
            'id_entidad'        => 'required|integer|exists:entidades,id',
            'id_obligacion'     => 'required|integer|exists:obligaciones,id',
        ], [
            'archivo.required'  => 'Debes seleccionar un archivo.',
            'archivo.mimes'     => 'Tipo de archivo no permitido.',
            'archivo.max'       => 'El archivo no debe superar 5MB.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $data = $validator->validated();

        // Restringir por cámara si no puede ver todas
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();
        $canVerTodas = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');
        if (!$canVerTodas) {
            $pertenece = DB::table('camaras_socios')
                ->where('estado', 1)
                ->where('id_camara', $u->camara_id)
                ->where('id_socio', $data['id_socio'])
                ->exists();
            if (!$pertenece) {
                return response()->json(['message' => 'No autorizado para operar fuera de su cámara.'], 403);
            }
        }

        $archivo = ArchivoObligacionSocio::where('id_socio', $data['id_socio'])
            ->where('id_establecimiento', $data['id_establecimiento'])
            ->where('id_entidad', $data['id_entidad'])
            ->where('id_obligacion', $data['id_obligacion'])
            ->first();

        if ($archivo) {
            $this->authorize('update', $archivo);
        } else {
            $this->authorize('create', ArchivoObligacionSocio::class);
            $archivo = new ArchivoObligacionSocio([
                'id_socio'           => $data['id_socio'],
                'id_establecimiento' => $data['id_establecimiento'],
                'id_entidad'         => $data['id_entidad'],
                'id_obligacion'      => $data['id_obligacion'],
                'ruta_archivo'       => '',
                'validado'           => 0,
                'estado'             => 0, // empieza sin archivo
                'subido_por'         => null,
            ]);
        }

        // Guardar archivo físico
        $socio   = Socio::findOrFail($data['id_socio']);
        $file    = $request->file('archivo');
        $nombre  = time() . '_' . $file->getClientOriginalName();
        $disk    = 'public';
        $destino = 'archivos/documentos/socios/socio_obligaciones/' . $socio->identificacion;
        $ruta    = $file->storeAs($destino, $nombre, $disk);

        // Actualizar registro: ahora sí hay archivo
        $archivo->subido_por   = $u->id;
        $archivo->ruta_archivo = $ruta;
        $archivo->validado     = 1;
        $archivo->estado       = 1;
        $archivo->save();

        // === Registrar cumplimiento (origen: socio) al subir/reemplazar archivo ===
        try {
            // fecha real de carga (luego de guardar, updated_at refleja esta operación)

            app(\App\Services\ObligacionesCumplimientoService::class)
                ->alimentarDesdeArchivoSocio(
                    (int)$data['id_socio'],
                    (int)$data['id_establecimiento'], // OJO: establecimientos_socios.id
                    (int)$data['id_entidad'],
                    (int)$data['id_obligacion'],
                    $archivo->ruta_archivo ?: null,
                );
        } catch (\Throwable $e) {
            Log::warning('No se pudo alimentar cumplimiento (socio): ' . $e->getMessage());
        }


        return response()->json(['message' => 'Archivo subido correctamente.']);
    }

    /**
     * Ver/streamear archivo
     */
    public function ver($id)
    {
        $archivo = ArchivoObligacionSocio::findOrFail($id);
        $this->authorize('view', $archivo);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();
        $canVerTodas = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');
        if (!$canVerTodas) {
            $pertenece = DB::table('camaras_socios')
                ->where('estado', 1)
                ->where('id_camara', $u->camara_id)
                ->where('id_socio', $archivo->id_socio)
                ->exists();
            if (!$pertenece) abort(403, 'No autorizado para ver este archivo.');
        }

        if (!$archivo->ruta_archivo) abort(404, 'Archivo no encontrado.');

        $absolutePath = storage_path('app/public/' . ltrim($archivo->ruta_archivo, '/'));
        if (!file_exists($absolutePath)) abort(404, 'Archivo no disponible en el servidor.');

        return response()->file($absolutePath);
        // return response()->download($absolutePath);
    }

    /**
     * Eliminar archivo (limpia ruta y marca sin archivo)
     */
    public function eliminar($id)
    {
        $archivo = ArchivoObligacionSocio::findOrFail($id);
        $this->authorize('delete', $archivo);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();
        $canVerTodas = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');
        if (!$canVerTodas) {
            $pertenece = DB::table('camaras_socios')
                ->where('estado', 1)
                ->where('id_camara', $u->camara_id)
                ->where('id_socio', $archivo->id_socio)
                ->exists();
            if (!$pertenece) {
                return response()->json(['message' => 'No autorizado para eliminar fuera de su cámara.'], 403);
            }
        }

        $disk = 'public';
        if ($archivo->ruta_archivo && Storage::disk($disk)->exists($archivo->ruta_archivo)) {
            Storage::disk($disk)->delete($archivo->ruta_archivo);
        }

        $archivo->ruta_archivo = '';
        $archivo->validado = 0;
        $archivo->estado = 0;
        $archivo->save();

        return response()->json(['message' => 'Archivo eliminado correctamente.']);
    }

    /**
     * AJAX: socios por cámara (select dependiente)
     */
    public function sociosPorCamara(Request $request)
    {
        $this->authorize('viewAny', ArchivoObligacionSocio::class);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();
        $canVerTodas = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');

        $idCamara = $request->input('id_camara');
        if (!$canVerTodas) $idCamara = $u->camara_id;

        if (!$idCamara || (string)$idCamara === '-1') {
            return response()->json(['socios' => []]);
        }

        $socios = DB::table('camaras_socios as cs')
            ->join('socios as s', 's.id', '=', 'cs.id_socio')
            ->where('cs.estado', 1)
            ->where('s.estado', 1)
            ->whereIn('s.id_tipo_personeria', [2, 3])
            ->where('cs.id_camara', $idCamara)
            ->orderBy('s.razon_social')
            ->select('s.id', 's.razon_social')
            ->get()
            ->map(fn($r) => ['id' => $r->id, 'nombre' => $r->razon_social])
            ->values();

        return response()->json(['socios' => $socios]);
    }

    /**
     * (Opcional) AJAX: obligaciones activas por socio (si decides mantener este select)
     */
    public function obligacionesActivasPorSocio(Request $request)
    {
        $this->authorize('viewAny', ArchivoObligacionSocio::class);

        $idSocio = $request->input('id_socio');
        if (!$idSocio || (string)$idSocio === '-1') {
            return response()->json(['obligaciones' => []]);
        }

        $rows = DB::table('socios_obligaciones as so')
            ->join('obligaciones as o', 'o.id', '=', 'so.id_obligacion')
            ->where('so.estado', 1)
            ->where('so.id_socio', $idSocio)
            ->orderBy('o.obligacion')
            ->distinct()
            ->select('o.id', 'o.obligacion')
            ->get();

        $obligs = $rows->map(fn($r) => ['id' => $r->id, 'nombre' => $r->obligacion])->values();

        return response()->json(['obligaciones' => $obligs]);
    }
}
