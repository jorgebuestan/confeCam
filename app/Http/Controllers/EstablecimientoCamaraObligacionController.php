<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;
use App\Models\Camara;
use App\Models\Entidad;
use App\Models\LogActivity;
use App\Models\CamaraObligacion;
use Carbon\Carbon;
use App\Models\ArchivoObligacionCamara;
use App\Models\Establecimiento;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;
use App\Services\ObligacionesCumplimientoService;


use App\Models\Obligacion;

class EstablecimientoCamaraObligacionController extends Controller
{
    //
    public function obligaciones_establecimientos()
    {
        // ⛔️ Policy: solo quien tenga permiso puede ver el módulo
        $this->authorize('viewAny', CamaraObligacion::class);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = Auth::user();

        // ¿Puede ver todas las cámaras? (Superadmin o permiso explícito)
        $canVerTodas = $user->hasRole('Superadministrador')
            || $user->can('Camaras - Modulo - Ver Todas');

        // Opciones del selector de cámara
        $camarasSelect = $canVerTodas
            ? \App\Models\Camara::whereIn('estado', [1, 2])
            ->orderBy('razon_social')
            ->pluck('razon_social', 'id')
            : collect($user->camara_id ? [$user->camara_id => optional($user->camara)->razon_social] : []);

        // Bloquear select si NO puede ver todas
        $lockSelect = !$canVerTodas;
        $selectedCameraId = $lockSelect ? ($user->camara_id ?? null) : null;

        // Entidades para el otro select
        $entidadesSelect = Entidad::where('estado', 1)
            ->orderBy('entidad')
            ->pluck('entidad', 'id');

        return view(
            'administrador.camaras.obligaciones_establecimientos',
            compact('camarasSelect', 'entidadesSelect', 'lockSelect', 'selectedCameraId', 'canVerTodas')
        );
    }


    public function obtener_listado_obligaciones_establecimientos(Request $request)
    {
        // Policy: puede ver el listado del módulo
        $this->authorize('viewAny', CamaraObligacion::class);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $canVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // Cámara efectiva a usar
        $requestedCamaraId = (int) $request->input('id_camara');
        $camaraId = $canVerTodas ? $requestedCamaraId : (int) ($user->camara_id ?? 0);

        // Si puede ver todas y no eligió cámara -> devolver vacío (igual que en otras pantallas)
        if ($canVerTodas && !$camaraId) {
            return response()->json([
                'draw' => (int) $request->input('draw'),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        // Si NO puede ver todas y tampoco tiene cámara -> 403
        if (!$canVerTodas && !$camaraId) {
            return response()->json([
                'draw' => (int) $request->input('draw'),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Su usuario no está asociado a una cámara.',
            ], 403);
        }

        // Permisos para pintar botones
        $canEditar  = $user->can('Camaras - Obligaciones - Editar');
        $canEliminar = $user->can('Camaras - Obligaciones - Eliminar');

        $columns = [
            0 => 'camaras_obligaciones.id',
            1 => 'establecimientos.secuencial',
            2 => 'entidades.entidad',
            3 => 'obligaciones.obligacion',
        ];

        // Base (solo restricciones "estables": estado y cámara)
        $baseQuery = DB::table('camaras_obligaciones')
            ->join('camaras', 'camaras.id', '=', 'camaras_obligaciones.id_camara')
            ->join('establecimientos', 'establecimientos.id', '=', 'camaras_obligaciones.id_establecimiento')
            ->join('entidades', 'entidades.id', '=', 'camaras_obligaciones.id_entidad')
            ->join('obligaciones', 'obligaciones.id', '=', 'camaras_obligaciones.id_obligacion')
            ->where('camaras_obligaciones.estado', 1)
            ->when($camaraId, fn($q) => $q->where('camaras_obligaciones.id_camara', $camaraId));

        // Conteo total antes de búsqueda
        $recordsTotal = (clone $baseQuery)->count();

        // Búsqueda
        $search = $request->input('search.value');
        $filteredQuery = (clone $baseQuery)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('entidades.entidad', 'LIKE', "%{$search}%")
                        ->orWhere('establecimientos.secuencial', 'LIKE', "%{$search}%")
                        ->orWhere('obligaciones.obligacion', 'LIKE', "%{$search}%");
                });
            });

        // Conteo filtrado
        $recordsFiltered = (clone $filteredQuery)->count();

        // Orden
        $orderColumnIndex = (int) $request->input('order.0.column', 0);
        $orderDir         = $request->input('order.0.dir', 'asc');
        $orderColumn      = $columns[$orderColumnIndex] ?? 'camaras_obligaciones.id';

        // Paginación
        $start  = (int) ($request->input('start') ?? 0);
        $length = (int) ($request->input('length') ?? 10);

        // Datos
        $obligaciones = $filteredQuery
            ->select(
                'camaras_obligaciones.id',
                'establecimientos.secuencial',
                'entidades.entidad',
                'obligaciones.obligacion'
            )
            ->orderBy($orderColumn, $orderDir)
            ->skip($start)->take($length)
            ->get();

        $data = $obligaciones->map(function ($row) use ($canEditar, $canEliminar) {
            $btns = '<div class="d-flex justify-content-center align-items-center gap-2">';

            if ($canEditar) {
                $btns .= '<button class="btn btn-outline-warning mb-3 btn-sm rounded-pill edit-modal" title="Modificar" data-id="' . $row->id . '"><i class="fas fa-pen"></i></button>';
            }
            if ($canEliminar) {
                $btns .= '<button class="btn btn-outline-danger btn-sm rounded-pill mb-3 delete-obligacion" title="Eliminar" data-id="' . $row->id . '"><i class="fas fa-trash"></i></button>';
            }
            if (!$canEditar && !$canEliminar) {
                $btns .= '<span class="text-muted">—</span>';
            }

            $btns .= '</div>';

            return [
                'establecimiento' => $row->secuencial,
                'entidad'         => $row->entidad,
                'obligacion'      => $row->obligacion,
                'btn'             => $btns,
            ];
        });

        return response()->json([
            'draw'            => (int) $request->input('draw'),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }


    public function registrar_obligacion_establecimiento(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $canVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // 1) Validación
        $validator = Validator::make($request->all(), [
            'id_camara'          => ['required', 'integer', 'exists:camaras,id'],
            'id_establecimiento' => ['required', 'integer', 'exists:establecimientos,id'],
            'id_entidad'         => ['required', 'integer', 'exists:entidades,id'],
            'id_obligacion'      => ['required', 'integer', 'exists:obligaciones,id'],
            'fecha_inicio'       => ['sometimes', 'nullable', 'date_format:d/m/Y'],
            'fecha_presentacion' => ['sometimes', 'nullable', 'date_format:d/m/Y'],
        ], [], [
            'id_camara'          => 'cámara',
            'id_establecimiento' => 'establecimiento',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Datos incorrectos',
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        // 2) Resolver cámara efectiva
        $requestedCamaraId = (int)$data['id_camara'];
        $camaraId = $canVerTodas ? $requestedCamaraId : (int)($user->camara_id ?? 0);
        if (!$camaraId) {
            return response()->json(['message' => 'Su usuario no está asociado a una cámara.'], 403);
        }
        if (!$canVerTodas) {
            $data['id_camara'] = $camaraId;
        }

        // 3) Policy (alcance por cámara)
        $this->authorize('create', [CamaraObligacion::class, $camaraId]);

        // 4) El establecimiento debe pertenecer a la cámara
        $establecimientoPertenece = Establecimiento::where('id', $data['id_establecimiento'])
            ->where('id_camara', $camaraId)
            ->exists();

        if (!$establecimientoPertenece) {
            return response()->json(['message' => 'El establecimiento no pertenece a la cámara seleccionada.'], 422);
        }

        // 5) Normalizar fechas
        $data['fecha_inicio'] = !empty($data['fecha_inicio'])
            ? Carbon::createFromFormat('d/m/Y', $data['fecha_inicio'])->format('Y-m-d')
            : null;

        $data['fecha_presentacion'] = !empty($data['fecha_presentacion'])
            ? Carbon::createFromFormat('d/m/Y', $data['fecha_presentacion'])->format('Y-m-d')
            : null;

        $data['estado'] = 1;

        try {
            DB::beginTransaction();

            // 6) Crear o reactivar asignación (idempotente)
            $co = CamaraObligacion::where([
                'id_camara'          => $camaraId,
                'id_establecimiento' => $data['id_establecimiento'],
                'id_entidad'         => $data['id_entidad'],
                'id_obligacion'      => $data['id_obligacion'],
            ])->first();

            if ($co) {
                // actualizar fechas/estado
                $co->update([
                    'fecha_inicio'       => $data['fecha_inicio'],
                    'fecha_presentacion' => $data['fecha_presentacion'],
                    'estado'             => 1,
                ]);
            } else {
                $co = CamaraObligacion::create([
                    'id_camara'          => $camaraId,
                    'id_establecimiento' => $data['id_establecimiento'],
                    'id_entidad'         => $data['id_entidad'],
                    'id_obligacion'      => $data['id_obligacion'],
                    'fecha_inicio'       => $data['fecha_inicio'],
                    'fecha_presentacion' => $data['fecha_presentacion'],
                    'estado'             => 1,
                ]);
            }

            // === 7) Sincronizar períodos en obligaciones_cumplimientos ===
            app(\App\Services\ObligacionesCumplimientoService::class)
                ->syncPorCambioFechaInicio('camara', (int)$co->id);

            // Traer todos los períodos de OC para esta asignación
            $ocRows = DB::table('obligaciones_cumplimientos')
                ->where('origen', 'camara')
                ->where('id_asignacion', $co->id)
                ->select('periodo_key', 'periodo_tipo', 'periodo_inicio', 'periodo_fin')
                ->get();

            // Conjunto esperado de keys (para limpieza luego)
            $expectedKeys = $ocRows->pluck('periodo_key')->all();

            // === 8) Sembrar/Upsert en archivos_obligaciones_camaras (placeholders por período) ===
            foreach ($ocRows as $r) {
                // Índice único: (camara, establecimiento, entidad, obligacion, periodo_key)
                ArchivoObligacionCamara::updateOrCreate(
                    [
                        'id_camara'          => $co->id_camara,
                        'id_establecimiento' => $co->id_establecimiento,
                        'id_entidad'         => $co->id_entidad,
                        'id_obligacion'      => $co->id_obligacion,
                        'periodo_key'        => $r->periodo_key,
                    ],
                    [
                        // si ya existía con archivo, NO lo tocamos; si era placeholder, dejamos ruta ''
                        'periodo_tipo'       => $r->periodo_tipo,
                        'periodo_inicio'     => $r->periodo_inicio,
                        'periodo_fin'        => $r->periodo_fin,
                        // no pisamos ruta_archivo si ya hay, por seguridad usamos COALESCE a nivel SQL si quieres
                        'ruta_archivo'       => DB::raw("COALESCE(ruta_archivo, '')"),
                        'validado'           => DB::raw("COALESCE(validado, 0)"),
                        'fecha_cumplimiento' => DB::raw("fecha_cumplimiento"), // se mantiene si ya estaba
                        'estado'             => DB::raw("COALESCE(estado, 1)"),
                    ]
                );
            }

            // === 9) Limpiar placeholders AOC que ya no corresponden a los períodos esperados ===
            // Solo eliminamos los que NO tengan archivo y NO tengan fecha_cumplimiento
            if (!empty($expectedKeys)) {
                DB::table('archivos_obligaciones_camaras')
                    ->where('id_camara', $co->id_camara)
                    ->where('id_establecimiento', $co->id_establecimiento)
                    ->where('id_entidad', $co->id_entidad)
                    ->where('id_obligacion', $co->id_obligacion)
                    ->whereNotIn('periodo_key', $expectedKeys)
                    ->where(function ($q) {
                        $q->whereNull('ruta_archivo')->orWhere('ruta_archivo', '');
                    })
                    ->whereNull('fecha_cumplimiento')
                    ->delete();
            }

            DB::commit();
            return response()->json(['message' => 'Obligación registrada y períodos generados correctamente'], $co->wasRecentlyCreated ? 201 : 200);
        } catch (QueryException $e) {
            DB::rollBack();
            Log::error("DB error registrar_obligacion_establecimiento: " . $e->getMessage());
            return response()->json(['message' => 'Error en la base de datos'], 500);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error registrar_obligacion_establecimiento: " . $th->getMessage());
            return response()->json(['message' => 'Error al registrar la obligación'], 500);
        }
    }

    // 1) Establecimientos por cámara (para el <select>)
    public function establecimientosOptions(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $canVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        $idCamara = (int) $request->query('id_camara');
        if (!$canVerTodas) {
            $idCamara = (int) ($user->camara_id ?? 0);
            if (!$idCamara) {
                return response()->json(['items' => []]);
            }
        }

        $items = Establecimiento::select('id', 'secuencial', 'nombre_comercial')
            ->where('id_camara', $idCamara)
            ->whereIn('estado', [1, 2])
            ->orderBy('secuencial')
            ->get()
            ->map(fn($e) => [
                'id'    => $e->id,
                'label' => $e->secuencial . ' — ' . $e->nombre_comercial,
            ]);

        return response()->json(['items' => $items]);
    }


    // 2) Obligaciones por entidad (para el <select> de obligación y la tabla inferior)
    public function obligacionesPorEntidad($id)
    {
        $entidad = Entidad::query()
            ->with([
                'obligaciones' => function ($q) {
                    $q->where('estado', 1)
                        ->with([
                            'obligacion' => function ($oq) {
                                $oq->where('estado', 1)
                                    ->with([
                                        'tiempo_presentacion:id,descripcion',
                                        'tipo_presentacion:id,descripcion',
                                    ])
                                    ->select('id', 'obligacion', 'id_tiempo_presentacion', 'id_tipo_presentacion', 'estado');
                            }
                        ]);
                }
            ])
            ->findOrFail($id);

        // Mapear a lo que consume el front
        $items = collect($entidad->obligaciones)->map(function ($eo) {
            $o = $eo->obligacion;
            return [
                'id'                 => $o->id,
                'obligacion'         => $o->obligacion,
                // si tus columnas son 'descripcion' en vez de 'nombre', cámbialo aquí:
                'tiempo_presentacion' => $o->tiempo_presentacion->descripcion ?? '',
                'tipo_presentacion'  => $o->tipo_presentacion->descripcion ?? '',
                'id_tiempo_presentacion' => $o->id_tiempo_presentacion,
                'id_tipo_presentacion' => $o->id_tipo_presentacion,
            ];
        })->values();

        return response()->json(['items' => $items]);
    }


    public function detalle_obligacion_establecimiento($id)
    {
        $row = CamaraObligacion::with(['camara', 'entidad', 'obligacion', 'establecimiento'])->findOrFail($id);

        Log::info('POLICY DEBUG', [
            'user_id'    => auth()->id(),
            'can_ver'    => \Illuminate\Support\Facades\Gate::allows('Camaras - Obligaciones - Ver'),
            'can_edit'   => \Illuminate\Support\Facades\Gate::allows('Camaras - Obligaciones - Editar'),
            'ver_todas'  => \Illuminate\Support\Facades\Gate::allows('Camaras - Modulo - Ver Todas'),
            'user_camara' => auth()->user()->camara_id,
            'row_camara' => $row->id_camara,
        ]);

        // Policy 'view'
        $this->authorize('view', $row);

        // ========= NUEVO: logs (idéntico enfoque a detalle_camara) =========
        // Usamos el nombre real de la tabla del modelo.
        $tableName = (new CamaraObligacion)->getTable();

        $logIns = LogActivity::with('user')
            ->where('record_id', $id)
            ->where('table_name', $tableName)
            ->where('action', 'insert')
            ->orderBy('created_at')
            ->get();

        $logUpd = LogActivity::with('user')
            ->where('record_id', $id)
            ->where('table_name', $tableName)
            ->where('action', 'update')
            ->orderBy('created_at')
            ->get();

        $logIns = $logIns->map(function ($log) {
            return [
                'created_at' => optional($log->created_at)->toDateTimeString(),
                'user_id'    => $log->user_id,
                'user'       => [
                    'name'     => optional($log->user)->name,
                    'email'    => optional($log->user)->email,
                    'username' => optional($log->user)->username,
                ],
            ];
        });

        $logUpd = $logUpd->map(function ($log) {
            return [
                'created_at' => optional($log->created_at)->toDateTimeString(),
                'user_id'    => $log->user_id,
                'user'       => [
                    'name'     => optional($log->user)->name,
                    'email'    => optional($log->user)->email,
                    'username' => optional($log->user)->username,
                ],
            ];
        });

        $logPayload = [
            'insert' => $logIns[0] ?? null,  // primer insert
            'update' => $logUpd ?? null,     // array de updates
        ];

        return response()->json([
            'id'                     => $row->id,
            'id_camara'              => $row->id_camara,
            'id_establecimiento'     => $row->id_establecimiento,
            'id_entidad'             => $row->id_entidad,
            'id_obligacion'          => $row->id_obligacion,
            'fecha_inicio'           => $row->fecha_inicio,
            'fecha_presentacion'     => $row->fecha_presentacion,
            'camara'                 => optional($row->camara)->razon_social,
            'entidad'                => optional($row->entidad)->entidad,
            'obligacion'             => optional($row->obligacion)->obligacion,
            'establecimiento'        => optional($row->establecimiento)->nombre_comercial,
            'tiempo_presentacion'    => optional($row->obligacion->tiempo_presentacion)->descripcion,
            'tipo_presentacion'      => optional($row->obligacion->tipo_presentacion)->descripcion,
            'id_tiempo_presentacion' => $row->obligacion->id_tiempo_presentacion ?? null,
            'id_tipo_presentacion'   => $row->obligacion->id_tipo_presentacion ?? null,
            'camara_log'             => $logPayload,
        ]);
    }


    public function modificar_obligacion_establecimiento(Request $request)
    {
        // 1) Validación
        $data = $request->validate([
            'id'                 => 'required|integer|exists:camaras_obligaciones,id',
            'fecha_inicio'       => 'nullable|date_format:d/m/Y',
            'fecha_presentacion' => 'nullable|date_format:d/m/Y',
        ]);

        /** @var CamaraObligacion $co */
        $co = CamaraObligacion::with('obligacion:id,id_tiempo_presentacion,id_tipo_presentacion')
            ->findOrFail($data['id']);

        $this->authorize('update', $co);

        // 2) Normalizar fechas
        $fechaInicio = !empty($data['fecha_inicio'])
            ? Carbon::createFromFormat('d/m/Y', $data['fecha_inicio'])->format('Y-m-d')
            : null;

        $fechaPresentacion = !empty($data['fecha_presentacion'])
            ? Carbon::createFromFormat('d/m/Y', $data['fecha_presentacion'])->format('Y-m-d')
            : null;

        // 3) Reglas según tipo de tiempo
        $tiempo = (int) ($co->obligacion->id_tiempo_presentacion ?? 0);
        if ($tiempo === 1 && !$fechaPresentacion) {
            return response()->json([
                'message' => 'Debe registrar la Fecha de Presentación para obligaciones de Única vez',
            ], 422);
        }
        if ($tiempo === 2 && !$fechaInicio) {
            return response()->json([
                'message' => 'Debe registrar la Fecha de Inicio para obligaciones Consecutivas',
            ], 422);
        }

        $cambioFechas =
            ($co->fecha_inicio !== $fechaInicio) ||
            ($co->fecha_presentacion !== $fechaPresentacion);

        DB::beginTransaction();
        try {
            // 4) Actualizar asignación
            $co->update([
                'fecha_inicio'       => $fechaInicio,
                'fecha_presentacion' => $fechaPresentacion,
            ]);

            if ($cambioFechas) {
                /** @var \App\Services\ObligacionesCumplimientoService $svc */
                $svc = app(\App\Services\ObligacionesCumplimientoService::class);

                // 5) Sincroniza períodos en obligaciones_cumplimientos
                $svc->syncPorCambioFechaInicio('camara', (int)$co->id);

                // 6) Lee los períodos esperados desde OC para espejar en AOC
                $ocRows = DB::table('obligaciones_cumplimientos')
                    ->where('origen', 'camara')
                    ->where('id_asignacion', $co->id)
                    ->select('periodo_key', 'periodo_tipo', 'periodo_inicio', 'periodo_fin')
                    ->get();

                $expectedKeys = $ocRows->pluck('periodo_key')->all();

                // 7) Upsert de placeholders por período en AOC (no pisar archivo si existe)
                foreach ($ocRows as $r) {
                    \App\Models\ArchivoObligacionCamara::updateOrCreate(
                        [
                            'id_camara'          => $co->id_camara,
                            'id_establecimiento' => $co->id_establecimiento,
                            'id_entidad'         => $co->id_entidad,
                            'id_obligacion'      => $co->id_obligacion,
                            'periodo_key'        => $r->periodo_key,
                        ],
                        [
                            'periodo_tipo'   => $r->periodo_tipo,
                            'periodo_inicio' => $r->periodo_inicio,
                            'periodo_fin'    => $r->periodo_fin,
                            // conserva archivo/validado/fecha_cumplimiento/estado si ya existen
                            'ruta_archivo'       => DB::raw('COALESCE(ruta_archivo, "")'),
                            'validado'           => DB::raw('COALESCE(validado, 0)'),
                            'fecha_cumplimiento' => DB::raw('fecha_cumplimiento'),
                            'estado'             => DB::raw('COALESCE(estado, 1)'),
                        ]
                    );
                }

                // 8) Eliminar placeholders AOC que ya no corresponden (sin archivo y sin fecha_cumplimiento)
                if (!empty($expectedKeys)) {
                    DB::table('archivos_obligaciones_camaras')
                        ->where('id_camara', $co->id_camara)
                        ->where('id_establecimiento', $co->id_establecimiento)
                        ->where('id_entidad', $co->id_entidad)
                        ->where('id_obligacion', $co->id_obligacion)
                        ->whereNotIn('periodo_key', $expectedKeys)
                        ->where(function ($q) {
                            $q->whereNull('ruta_archivo')->orWhere('ruta_archivo', '');
                        })
                        ->whereNull('fecha_cumplimiento')
                        ->delete();
                }
            }

            DB::commit();
            return response()->json(['message' => 'Obligación actualizada correctamente'], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('modificar_obligacion_establecimiento: ' . $e->getMessage(), ['id' => $co->id]);
            return response()->json(['message' => 'Error al actualizar la obligación'], 500);
        }
    }


    /*public function eliminarObligacionEstablecimiento($id)
    {
        try {
            DB::beginTransaction();
            $camaraObligacion = CamaraObligacion::find($id);
            if (!$camaraObligacion) {
                return response()->json(['message' => 'La obligación no existe'], 400);
            }
            $camaraObligacion->estado = 0;
            $camaraObligacion->save();

            $archivoObligacionCamara = ArchivoObligacionCamara::where('id_camara', $camaraObligacion->id_camara)
                ->where('id_establecimiento', $camaraObligacion->id_establecimiento)
                ->where('id_entidad', $camaraObligacion->id_entidad)
                ->where('id_obligacion', $camaraObligacion->id_obligacion)
                ->first();
            $archivoObligacionCamara->estado = 0;
            $archivoObligacionCamara->save();

            DB::commit();
            return response()->json(['message' => 'Obligación eliminada correctamente'], 200);
        } catch (\Throwable $th) {
            Log::error($th);
            DB::rollBack();
            return response()->json(['message' => 'Error al eliminar la obligación'], 500);
        }
    }*/


    public function eliminarObligacionEstablecimiento(int $id)
    {
        try {
            /** @var \App\Models\CamaraObligacion $co */
            $co = CamaraObligacion::findOrFail($id);

            // 🔒 Policy: necesita permiso 'Camaras - Obligaciones - Eliminar' y alcance por cámara
            $this->authorize('delete', $co);

            DB::beginTransaction();

            // Baja lógica
            $co->estado = 0;
            $co->save();

            // Sincroniza el “archivo” relacionado (si existe)
            ArchivoObligacionCamara::where('id_camara', $co->id_camara)
                ->where('id_establecimiento', $co->id_establecimiento)
                ->where('id_entidad', $co->id_entidad)
                ->where('id_obligacion', $co->id_obligacion)
                ->update(['estado' => 0]);

            DB::commit();

            return response()->json(['message' => 'Obligación eliminada correctamente'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'La obligación no existe'], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => 'No autorizado'], 403);
        } catch (\Throwable $th) {
            Log::error($th);
            DB::rollBack();
            return response()->json(['message' => 'Error al eliminar la obligación'], 500);
        }
    }
}
