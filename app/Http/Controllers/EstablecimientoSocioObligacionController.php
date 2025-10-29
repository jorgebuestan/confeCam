<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;
use App\Models\Socio;
use App\Models\Entidad;
use App\Models\DatoTributario;
use App\Models\LogActivity;
use App\Models\SocioObligacion;
use App\Models\Camara;
use Carbon\Carbon;
use App\Models\ArchivoObligacionSocio;

class EstablecimientoSocioObligacionController extends Controller
{

    public function obligaciones_establecimientos_socio(Request $request)
    {
        $this->authorize('viewAny', SocioObligacion::class);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // CÁMARAS visibles
        $camarasSelect = [];
        $camaraActual = null;
        if ($puedeVerTodas) {
            $camarasSelect = Camara::query()
                ->orderBy('razon_social')
                ->pluck('razon_social', 'id');
        } else {
            $camaraActual = Camara::query()->find($user->camara_id);
        }

        // SOCIOS (personería 2/3, activos, y con datos tributarios), filtrados por cámara si no puede ver todas
        $sociosSelect = Socio::query()
            ->where('estado', 1)
            ->whereIn('id_tipo_personeria', [2, 3])
            ->whereIn('id', function ($q) {
                $q->select('id_socio')->from('datos_tributarios_socio');
            })
            ->when(!$puedeVerTodas, function ($q) use ($user) {
                // Pivot camaras_socios: solo socios vinculados a la cámara del usuario
                $q->whereIn('id', function ($sub) use ($user) {
                    $sub->select('id_socio')
                        ->from('camaras_socios')
                        ->where('id_camara', $user->camara_id)
                        ->where('estado', 1);
                });
            })
            ->orderBy('razon_social')
            ->pluck('razon_social', 'id');

        // ENTIDADES para el modal (como tenías)
        $entidades = Entidad::with('obligaciones.obligacion.tiempo_presentacion', 'obligaciones.obligacion.tipo_presentacion')
            ->where('estado', 1)->get();
        $entidadesSelect = $entidades->pluck('entidad', 'id');

        return view(
            'administrador.socios.obligaciones_establecimientos',
            compact('sociosSelect', 'entidadesSelect', 'camarasSelect', 'camaraActual', 'puedeVerTodas')
        );
    }

    // Select dependiente: socios por cámara (personería 2/3, activos, visibles por la cámara) 
    public function optionsSociosPorCamara(Request $request)
    {
        $this->authorize('viewAny', SocioObligacion::class);

        $camaraId = $request->query('camara_id');
        if (!$camaraId || !is_numeric($camaraId)) {
            return response()->json(['socios' => []]);
        }

        $socios = Socio::query()
            ->where('estado', 1)
            ->whereIn('id_tipo_personeria', [2, 3])
            ->whereIn('id', function ($q) {
                $q->select('id_socio')->from('datos_tributarios_socio');
            })
            ->whereIn('id', function ($sub) use ($camaraId) {
                $sub->select('id_socio')
                    ->from('camaras_socios')
                    ->where('id_camara', $camaraId)
                    ->where('estado', 1);
            })
            ->orderBy('razon_social')
            ->pluck('razon_social', 'id');

        $out = $socios->map(fn($razon, $id) => ['id' => $id, 'nombre' => $razon])->values();

        return response()->json(['socios' => $out]);
    }

    public function obtener_listado_obligaciones_establecimientos_socios(Request $request)
    {
        $this->authorize('viewAny', SocioObligacion::class);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        $columns = [
            0 => 'establecimientos_socios.secuencial',
            1 => 'entidades.entidad',
            2 => 'obligaciones.obligacion',
        ];

        $base = DB::table('socios_obligaciones')
            ->join('socios', 'socios.id', '=', 'socios_obligaciones.id_socio')
            ->join('establecimientos_socios', 'establecimientos_socios.id', '=', 'socios_obligaciones.id_establecimiento')
            ->join('entidades', 'entidades.id', '=', 'socios_obligaciones.id_entidad')
            ->join('obligaciones', 'obligaciones.id', '=', 'socios_obligaciones.id_obligacion')
            // PIVOT camaras_socios para scoping
            ->join('camaras_socios', function ($j) {
                $j->on('camaras_socios.id_socio', '=', 'socios.id')
                    ->where('camaras_socios.estado', 1);
            })
            // Baseline: estado=1 y personería 2/3
            ->where('socios_obligaciones.estado', 1)
            ->where('socios.estado', 1)
            ->whereIn('socios.id_tipo_personeria', [2, 3]);

        // Filtro por cámara
        $camaraId = $request->input('camara_id');
        if ($puedeVerTodas) {
            if ($camaraId && is_numeric($camaraId)) {
                $base->where('camaras_socios.id_camara', $camaraId);
            }
        } else {
            $base->where('camaras_socios.id_camara', $user->camara_id);
        }

        // Filtro por socio
        if ($idSocio = $request->input('id_socio')) {
            $base->where('socios_obligaciones.id_socio', $idSocio);
        }

        // Búsqueda global
        if ($search = $request->input('search.value')) {
            $base->where(function ($q) use ($search) {
                $q->where('entidades.entidad', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos_socios.secuencial', 'LIKE', "%{$search}%")
                    ->orWhere('obligaciones.obligacion', 'LIKE', "%{$search}%");
            });
        }

        // Clonar para conteos
        $countQuery = clone $base;
        $recordsFiltered = $countQuery->count();

        // Orden
        $orderColumnIndex = $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'asc');
        if (isset($columns[$orderColumnIndex])) {
            $base->orderBy($columns[$orderColumnIndex], $orderDir);
        }

        // Paginación
        $start  = intval($request->input('start', 0));
        $length = intval($request->input('length', 10));

        $rows = $base
            ->select(
                'socios_obligaciones.id',
                'establecimientos_socios.secuencial',
                'entidades.entidad',
                'obligaciones.obligacion'
            )
            ->skip($start)->take($length)
            ->get();

        $data = $rows->map(function ($r) {
            return [
                'establecimiento' => $r->secuencial,
                'entidad'         => $r->entidad,
                'obligacion'      => $r->obligacion,
                'btn'             =>
                '<div class="d-flex justify-content-center align-items-center gap-2">' .
                    '<button class="btn btn-outline-warning mb-3 btn-sm rounded-pill edit-modal" title="Modificar" data-id="' . $r->id . '">&nbsp;<i class="fa fa-pen"></i>&nbsp;</button>' .
                    '<button class="btn btn-outline-danger btn-sm rounded-pill mb-3 delete-obligacion" title="Eliminar" data-id="' . $r->id . '">&nbsp;<i class="fa fa-trash"></i>&nbsp;</button>' .
                    '</div>'
            ];
        });

        // Baseline total (sin búsqueda pero con scoping + filtros de personería/estado y cámara)
        $recordsTotal = DB::table('socios_obligaciones')
            ->join('socios', 'socios.id', '=', 'socios_obligaciones.id_socio')
            ->join('camaras_socios', function ($j) {
                $j->on('camaras_socios.id_socio', '=', 'socios.id')
                    ->where('camaras_socios.estado', 1);
            })
            ->where('socios_obligaciones.estado', 1)
            ->where('socios.estado', 1)
            ->whereIn('socios.id_tipo_personeria', [2, 3])
            ->when($puedeVerTodas && $camaraId, function ($q) use ($camaraId) {
                $q->where('camaras_socios.id_camara', $camaraId);
            })
            ->when(!$puedeVerTodas, function ($q) use ($user) {
                $q->where('camaras_socios.id_camara', $user->camara_id);
            })
            ->count();

        return response()->json([
            'draw'            => intval($request->input('draw')),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    public function registrar_obligacion_establecimiento_socio(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $canVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // 1) Validación (con exists, como en Cámaras)
        $validator = Validator::make($request->all(), [
            'id_socio'            => ['required', 'integer', 'exists:socios,id'],
            'id_establecimiento'  => ['required', 'integer', 'exists:establecimientos_socios,id'],
            'id_entidad'          => ['required', 'integer', 'exists:entidades,id'],
            'id_obligacion'       => ['required', 'integer', 'exists:obligaciones,id'],
            'fecha_inicio'        => ['sometimes', 'nullable', 'date_format:d/m/Y'],
            'fecha_presentacion'  => ['sometimes', 'nullable', 'date_format:d/m/Y'],
        ], [], [
            'id_socio'           => 'socio',
            'id_establecimiento' => 'establecimiento',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Datos incorrectos',
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        // 2) Policy de creación (igual que ya tenías)
        $this->authorize('create', \App\Models\SocioObligacion::class);

        // 3) Alcance por cámara: si NO puede ver todas, el socio debe pertenecer a su cámara
        if (!$canVerTodas) {
            $pertenece = DB::table('camaras_socios')
                ->where('estado', 1)
                ->where('id_camara', $user->camara_id)
                ->where('id_socio', $data['id_socio'])
                ->exists();
            if (!$pertenece) {
                return response()->json(['message' => 'El socio no pertenece a su cámara.'], 422);
            }
        }

        // 4) Normalizar fechas
        $data['fecha_inicio'] = !empty($data['fecha_inicio'])
            ? \Carbon\Carbon::createFromFormat('d/m/Y', $data['fecha_inicio'])->format('Y-m-d')
            : null;

        $data['fecha_presentacion'] = !empty($data['fecha_presentacion'])
            ? \Carbon\Carbon::createFromFormat('d/m/Y', $data['fecha_presentacion'])->format('Y-m-d')
            : null;

        $data['estado'] = 1;

        try {
            DB::beginTransaction();

            // 5) Duplicados como en Cámaras:
            //    - Si hay ACTIVA => error 422
            //    - Si hay INACTIVA => reactivar la más reciente
            $soActiva = \App\Models\SocioObligacion::where([
                'id_socio'           => $data['id_socio'],
                'id_establecimiento' => $data['id_establecimiento'],
                'id_entidad'         => $data['id_entidad'],
                'id_obligacion'      => $data['id_obligacion'],
                'estado'             => 1,
            ])->first();

            if ($soActiva) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Ya existe una obligación activa con la misma combinación (Socio, Establecimiento, Entidad, Obligación).'
                ], 422);
            }

            $soInactiva = \App\Models\SocioObligacion::where([
                'id_socio'           => $data['id_socio'],
                'id_establecimiento' => $data['id_establecimiento'],
                'id_entidad'         => $data['id_entidad'],
                'id_obligacion'      => $data['id_obligacion'],
                'estado'             => 0,
            ])->orderByDesc('updated_at')->first();

            if ($soInactiva) {
                // Reactivar
                $soInactiva->update([
                    'fecha_inicio'       => $data['fecha_inicio'],
                    'fecha_presentacion' => $data['fecha_presentacion'],
                    'estado'             => 1,
                ]);
                $so = $soInactiva;
            } else {
                // Crear nueva
                $so = \App\Models\SocioObligacion::create([
                    'id_socio'           => $data['id_socio'],
                    'id_establecimiento' => $data['id_establecimiento'],
                    'id_entidad'         => $data['id_entidad'],
                    'id_obligacion'      => $data['id_obligacion'],
                    'fecha_inicio'       => $data['fecha_inicio'],
                    'fecha_presentacion' => $data['fecha_presentacion'],
                    'estado'             => 1,
                ]);
            }

            // 6) Generar/sincronizar períodos (ANÁLOGO A CÁMARAS, pero para SOCIOS)
            /** @var \App\Services\ObligacionesCumplimientoService $svc */
            $svc = app(\App\Services\ObligacionesCumplimientoService::class);

            if ($so->wasRecentlyCreated) {
                // Sembrar AOS + OC desde la asignación de socio
                $svc->seedAOSyOCDesdeAsignacionSocio((int) $so->id);
                $msg = 'Obligación registrada y períodos generados correctamente.';
                $status = 201;
            } else {
                // Sincronizar por cambio de fecha de inicio
                $svc->syncAOSyOCPorCambioFechaInicioSocio((int) $so->id);
                $msg = 'Obligación reactivada y períodos sincronizados correctamente.';
                $status = 200;
            }

            DB::commit();
            return response()->json(['message' => $msg], $status);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error("DB error registrar_obligacion_establecimiento_socio: " . $e->getMessage());
            return response()->json(['message' => 'Error en la base de datos.'], 500);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error registrar_obligacion_establecimiento_socio: " . $th->getMessage());
            return response()->json(['message' => 'Error al registrar la obligación.'], 500);
        }
    }


    // public function detalle_obligacion_establecimiento_socio($id)
    // {
    //     $this->authorize('viewAny', SocioObligacion::class);

    //     $socioObl = SocioObligacion::with(['socio', 'entidad', 'obligacion', 'establecimientos'])->find($id);
    //     if (!$socioObl) {
    //         return response()->json(['error' => 'Registro no encontrado'], 404);
    //     }

    //     $logIns = LogActivity::with('user')->where('record_id', $id)->where('table_name', 'socios_obligaciones')->where('action', 'insert')->get();
    //     $logUpd = LogActivity::with('user')->where('record_id', $id)->where('table_name', 'socios_obligaciones')->where('action', 'update')->get();

    //     $ins = $logIns->map(function ($log) {
    //         return [
    //             'created_at' => $log->created_at,
    //             'user_id'    => $log->user_id,
    //             'user'       => [
    //                 'name' => $log->user->name,
    //                 'email' => $log->user->email,
    //                 'username' => $log->user->username
    //             ]
    //         ];
    //     });

    //     $upd = $logUpd->map(function ($log) {
    //         return [
    //             'created_at' => $log->created_at,
    //             'user_id'    => $log->user_id,
    //             'user'       => [
    //                 'name' => $log->user->name,
    //                 'email' => $log->user->email,
    //                 'username' => $log->user->username
    //             ]
    //         ];
    //     });

    //     $out = array_merge($socioObl->toArray(), [
    //         'insert' => $ins[0] ?? null,
    //         'update' => $upd ?? null,
    //     ]);

    //     return response()->json($out);
    // }

    public function detalle_obligacion_establecimiento_socio($id)
    {
        // 1) Carga instancia y policy por registro
        $socioObl = SocioObligacion::findOrFail($id);
        Log::info("Detalle obligiacion establecimiento socio ID: {$id}");
        $this->authorize('view', $socioObl);

        // 2) Carga relaciones
        $socioObl->load(['socio', 'entidad', 'obligacion', 'establecimientos']);
        if (!$socioObl) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        // 3) Logs sin hardcodear la tabla y usando optional()
        $table = (new SocioObligacion)->getTable();

        $logIns = LogActivity::with('user')
            ->where('record_id', $id)->where('table_name', $table)->where('action', 'insert')
            ->orderBy('created_at')->get()->map(function ($log) {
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

        $logUpd = LogActivity::with('user')
            ->where('record_id', $id)->where('table_name', $table)->where('action', 'update')
            ->orderBy('created_at')->get()->map(function ($log) {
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

        $out = array_merge($socioObl->toArray(), [
            'insert' => $logIns[0] ?? null,
            'update' => $logUpd ?? null,
        ]);

        return response()->json($out);
    }


    public function modificar_obligacion_establecimiento_socio(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id'                 => 'required|integer', // opcional: |exists:socios_obligaciones,id
                'fecha_inicio'       => 'sometimes|nullable|date_format:d/m/Y',
                'fecha_presentacion' => 'sometimes|nullable|date_format:d/m/Y',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => 'Datos incorrectos', 'errors' => $validator->errors()], 422);
            }

            $data = $validator->validated();

            /** @var \App\Models\SocioObligacion $s */
            $s = SocioObligacion::findOrFail($data['id']);
            $this->authorize('update', $s);

            DB::beginTransaction();

            // Normalización d/m/Y -> Y-m-d
            $nuevaFechaInicio = !empty($data['fecha_inicio'])
                ? Carbon::createFromFormat('d/m/Y', $data['fecha_inicio'])->format('Y-m-d')
                : null;

            $nuevaFechaPresentacion = !empty($data['fecha_presentacion'])
                ? Carbon::createFromFormat('d/m/Y', $data['fecha_presentacion'])->format('Y-m-d')
                : null;

            // Detectar cambio respecto a los valores actuales
            $cambioFechas = ($s->fecha_inicio !== $nuevaFechaInicio)
                || ($s->fecha_presentacion !== $nuevaFechaPresentacion);

            // Actualizar
            $s->update([
                'fecha_inicio'       => $nuevaFechaInicio,
                'fecha_presentacion' => $nuevaFechaPresentacion,
            ]);

            // Sincronizar períodos AOS/OC SOLO si cambió alguna fecha (igual que en Cámaras)
            if ($cambioFechas) {
                try {
                    app(\App\Services\ObligacionesCumplimientoService::class)
                        ->syncAOSyOCPorCambioFechaInicioSocio((int) $s->id);
                } catch (\Throwable $e) {
                    // No romper la actualización por un problema en el service; solo loguea
                    Log::warning('syncAOSyOCPorCambioFechaInicioSocio fallo: ' . $e->getMessage(), ['socio_obl_id' => $s->id]);
                }
            }

            DB::commit();
            return response()->json(['message' => 'Obligación actualizada correctamente'], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error($th);

            $debug = config('app.debug') ? [
                'error_detail' => $th->getMessage(),
                'error_line'   => $th->getLine(),
                'error_file'   => $th->getFile(),
            ] : [];

            return response()->json(array_merge(['message' => 'Error al actualizar la obligación'], $debug), 500);
        }
    }


    /*public function modificar_obligacion_establecimiento_socio(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'id'                => 'required|integer',
                'fecha_inicio'      => 'sometimes|nullable|date_format:d/m/Y',
                'fecha_presentacion' => 'sometimes|nullable|date_format:d/m/Y',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => 'Datos incorrectos', 'errors' => $validator->errors()], 422);
            }

            $data = $validator->validated();

            $s = SocioObligacion::findOrFail($data['id']);
            $this->authorize('update', $s);

            DB::beginTransaction();

            if (!$s) {
                return response()->json(['message' => 'La obligación no existe'], 400);
            }

            if (array_key_exists('fecha_inicio', $data) && $data['fecha_inicio']) {
                $data['fecha_inicio'] = Carbon::createFromFormat('d/m/Y', $data['fecha_inicio'])->format('Y-m-d');
            } else {
                $data['fecha_inicio'] = null;
            }

            if (array_key_exists('fecha_presentacion', $data) && $data['fecha_presentacion']) {
                $data['fecha_presentacion'] = Carbon::createFromFormat('d/m/Y', $data['fecha_presentacion'])->format('Y-m-d');
            } else {
                $data['fecha_presentacion'] = null;
            }

            $s->update([
                'fecha_inicio'       => $data['fecha_inicio'],
                'fecha_presentacion' => $data['fecha_presentacion'],
            ]);

            DB::commit();
            return response()->json(['message' => 'Obligación actualizada correctamente'], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error($th);

            $debug = config('app.debug') ? [
                'error_detail' => $th->getMessage(),
                'error_line'   => $th->getLine(),
                'error_file'   => $th->getFile(),
            ] : [];

            return response()->json(array_merge(['message' => 'Error al actualizar la obligación'], $debug), 500);
        }
    }*/

    public function eliminarObligacionEstablecimientoSocio($id)
    {
        $s = SocioObligacion::findOrFail($id);
        $this->authorize('delete', $s);

        try {
            DB::beginTransaction();

            $s = SocioObligacion::find($id);
            if (!$s) {
                return response()->json(['message' => 'La obligación no existe'], 400);
            }

            $s->estado = 0;
            $s->save();

            $archivo = ArchivoObligacionSocio::query()
                ->where('id_socio', $s->id_socio)
                ->where('id_establecimiento', $s->id_establecimiento)
                ->where('id_entidad', $s->id_entidad)
                ->where('id_obligacion', $s->id_obligacion)
                ->first();

            if ($archivo) {
                $archivo->estado = 0;
                $archivo->save();
            }

            DB::commit();
            return response()->json(['message' => 'Obligación eliminada correctamente'], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error($th);
            return response()->json(['message' => 'Error al eliminar la obligación'], 500);
        }
    }
}
