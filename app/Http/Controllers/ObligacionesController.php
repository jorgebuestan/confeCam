<?php

namespace App\Http\Controllers;

use App\Models\Obligacion;
use App\Models\EntidadObligacion;
use App\Models\TiempoPresentacion;
use App\Models\TipoPresentacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ObligacionesController extends Controller
{
    public function maestro_obligaciones()
    {
        $this->authorize('viewAny', Obligacion::class);

        $tiempo_presentacion = TiempoPresentacion::pluck('descripcion', 'id');
        $tipo_presentacion   = TipoPresentacion::pluck('descripcion', 'id');

        // Flags para renderizar botones en Blade/JS si los necesitas

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = Auth::user();
        $canCreate  = $u->can('Obligaciones Legales - Obligaciones - Crear');
        $canEdit    = $u->can('Obligaciones Legales - Obligaciones - Editar');
        $canDelete  = $u->can('Obligaciones Legales - Obligaciones - Eliminar');

        return view('administrador.obligaciones.maestro_obligaciones', compact(
            'tiempo_presentacion',
            'tipo_presentacion',
            'canCreate',
            'canEdit',
            'canDelete'
        ));
    }

    public function obtener_listado_obligaciones(Request $request)
    {
        $this->authorize('viewAny', Obligacion::class);

        $columns = [
            0 => 'obligaciones.obligacion',
            1 => 'tiempo_presentacion.descripcion',
            2 => 'tipo_presentacion.descripcion',
            3 => 'obligaciones.id'
        ];

        $query = DB::table('obligaciones')
            ->join('tiempo_presentacion', 'tiempo_presentacion.id', '=', 'obligaciones.id_tiempo_presentacion')
            ->leftJoin('tipo_presentacion', 'tipo_presentacion.id', '=', 'obligaciones.id_tipo_presentacion')
            ->select(
                'obligaciones.id',
                'obligaciones.obligacion',
                'tiempo_presentacion.descripcion as tiempo_presentacion',
                'tipo_presentacion.descripcion as tipo_presentacion'
            )
            ->where('obligaciones.estado', 1);

        // Búsqueda
        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('obligaciones.obligacion', 'LIKE', "%{$search}%")
                    ->orWhere('tiempo_presentacion.descripcion', 'LIKE', "%{$search}%")
                    ->orWhere('tipo_presentacion.descripcion', 'LIKE', "%{$search}%");
            });
        }

        $totalFiltered = $query->count();

        // Orden
        $orderColumnIndex = $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'asc');
        if (isset($columns[$orderColumnIndex])) {
            $query->orderBy($columns[$orderColumnIndex], $orderDir);
        } else {
            $query->orderBy('obligaciones.obligacion', 'asc');
        }

        // Paginación
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $obligaciones = $query->skip($start)->take($length)->get();

        // Permisos para acciones

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = Auth::user();
        $canEdit   = $u->can('Obligaciones Legales - Obligaciones - Editar');
        $canDelete = $u->can('Obligaciones Legales - Obligaciones - Eliminar');

        $data = $obligaciones->map(function ($obligacion) use ($request, $canEdit, $canDelete) {
            $boton = '';
            $checkbox = false;

            // Grid administrativo (CRUD)
            if ((int)$request->input('tipo_boton') === 1) {
                $acciones = [];
                if ($canEdit) {
                    $acciones[] = '<button class="btn btn-outline-warning mb-3 btn-sm rounded-pill open-modal" title="Modificar" data-id="' . $obligacion->id . '">&nbsp;<i class="fa fa-pen"></i>&nbsp;</button>';
                }
                if ($canDelete) {
                    $acciones[] = '<button class="btn btn-outline-danger btn-sm rounded-pill mb-3 delete-obligacion" title="Eliminar" data-id="' . $obligacion->id . '">&nbsp;<i class="fa fa-trash"></i></button>';
                }
                $boton = '<div class="d-flex justify-content-center align-items-center gap-2">' . implode('', $acciones) . '</div>';
            }

            // Grid de selección por entidad (checkboxes)
            if ((int)$request->input('tipo_boton') === 2) {
                $existe = EntidadObligacion::where('id_obligacion', $obligacion->id)
                    ->where('id_entidad', (int)$request->input('id_entidad'))
                    ->where('estado', 1)
                    ->exists();
                $checkbox = $existe;
                $boton = '<div class="flex justify-center w-full items-center">
                    <input type="checkbox" style="width:1rem;height:1rem;"
                        class="form-check-input seleccionar-obligacion"
                        data-id="' . $obligacion->id . '" ' . ($checkbox ? 'checked' : '') . '>
                </div>';

                return [
                    'id'                  => $obligacion->id,
                    'obligacion'          => $obligacion->obligacion,
                    'tiempo_presentacion' => $obligacion->tiempo_presentacion,
                    'tipo_presentacion'   => $obligacion->tipo_presentacion ?? 'N/A',
                    'btn'                 => $boton,
                    'selected'            => $checkbox,
                ];
            }

            return [
                'id'                  => $obligacion->id,
                'obligacion'          => $obligacion->obligacion,
                'tiempo_presentacion' => $obligacion->tiempo_presentacion,
                'tipo_presentacion'   => $obligacion->tipo_presentacion ?? 'N/A',
                'btn'                 => $boton,
            ];
        });

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => DB::table('obligaciones')->where('estado', 1)->count(),
            "recordsFiltered" => $totalFiltered,
            "data"            => $data
        ]);
    }

    public function checkObligacion(Request $request)
    {
        // sin autorización; solo validación ligera de texto
        $ob = $request->input('obligacion');
        if (!$ob) {
            return response()->json(['similar' => []]);
        }

        $q = DB::table('obligaciones')
            ->select('obligacion_busqueda')
            ->whereRaw("MATCH(obligacion_busqueda) AGAINST(? IN BOOLEAN MODE)", [strtoupper($ob)]);

        if ($request->filled('obligacion_id')) {
            $q->where('id', '!=', $request->input('obligacion_id'));
        }

        return response()->json(['similar' => $q->pluck('obligacion_busqueda')]);
    }

    public function registrar_obligacion(Request $request)
    {
        $this->authorize('create', Obligacion::class);

        try {
            DB::beginTransaction();

            $id_tipo_presentacion = 0;
            if ($request->filled('tiempo_presentacion')) {
                $id_tipo_presentacion = (int) $request->input('tipo_presentacion', 0);
            }

            $fecha_inicio = $request->input('fecha_inicio');
            $fecha_inicio = $fecha_inicio
                ? Carbon::createFromFormat('d/m/Y', $fecha_inicio)->format('Y-m-d')
                : null;

            $fecha_presentacion = $request->input('fecha_presentacion');
            $fecha_presentacion = $fecha_presentacion
                ? Carbon::createFromFormat('d/m/Y', $fecha_presentacion)->format('Y-m-d')
                : null;

            Obligacion::create([
                'obligacion'             => strtoupper($request->input('obligacion')),
                'obligacion_busqueda'    => strtoupper($request->input('obligacion')),
                'id_tiempo_presentacion' => (int) $request->input('tiempo_presentacion'),
                'id_tipo_presentacion'   => $id_tipo_presentacion,
                'fecha_inicio'           => $fecha_inicio,
                'fecha_presentacion'     => $fecha_presentacion,
                'estado'                 => 1
            ]);

            DB::commit();
            return response()->json(['success' => 'Obligación registrada correctamente'], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error($e);
            if ($e->getCode() == 23000) {
                return response()->json(['error' => 'La Obligación ya existe en el Sistema.'], 422);
            }
            return response()->json(['error' => 'Error al registrar la obligación: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Error al registrar la obligación: ' . $e->getMessage()], 500);
        }
    }

    public function eliminar_obligacion($id)
    {
        // Bloqueo pesimista para evitar condiciones de carrera si hay múltiples solicitudes concurrentes
        $obligacion = Obligacion::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->first();

        if (!$obligacion) {
            return response()->json([
                'success' => false,
                'message' => 'Obligación no encontrada.'
            ], 404);
        }

        // Autorización (la Policy ya bloquea si está en uso, pero validamos también abajo para feedback)
        $this->authorize('delete', $obligacion);

        // Chequeo explícito para mensaje claro (en caso de que la Policy no incluya el detalle)
        if ($obligacion->enUso()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar: la obligación está asignada o tiene registros (archivos) asociados.'
            ], 409);
        }

        try {
            DB::beginTransaction();

            // Soft delete por flag
            $obligacion->estado = 0;
            $obligacion->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Obligación eliminada correctamente.'
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al eliminar obligación', [
                'obligacion_id' => $id,
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la Obligación.'
            ], 500);
        }
    }

    // ===================== DETALLE =====================
    public function detalle_obligacion($id)
    {
        $obligacion = Obligacion::find($id);
        if (!$obligacion) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        $this->authorize('view', $obligacion);

        // Flags de uso para el front
        $enUso = $obligacion->enUso();

        if ($obligacion->fecha_inicio) {
            $obligacion->fecha_inicio = Carbon::parse($obligacion->fecha_inicio)->format('d/m/Y');
        }
        if ($obligacion->fecha_presentacion) {
            $obligacion->fecha_presentacion = Carbon::parse($obligacion->fecha_presentacion)->format('d/m/Y');
        }

        $logIns = DB::table('log_activities')->where('record_id', $id)
            ->where('table_name', 'obligaciones')->where('action', 'insert')->get();
        $logUpd = DB::table('log_activities')->where('record_id', $id)
            ->where('table_name', 'obligaciones')->where('action', 'update')->get();

        $logIns = $logIns->map(function ($log) {
            $user = DB::table('users')->where('id', $log->user_id)->first();
            return [
                'created_at' => $log->created_at,
                'user_id'    => $log->user_id,
                'user'       => $user ? [
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username ?? null
                ] : null
            ];
        });

        $logUpd = $logUpd->map(function ($log) {
            $user = DB::table('users')->where('id', $log->user_id)->first();
            return [
                'created_at' => $log->created_at,
                'user_id'    => $log->user_id,
                'user'       => $user ? [
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username ?? null
                ] : null
            ];
        });

        $payload = array_merge($obligacion->toArray(), [
            'insert'               => $logIns[0] ?? null,
            'update'               => $logUpd ?? null,
            // === Flags para el front ===
            'en_uso'               => $enUso,
            'bloquea_campos_criticos' => $enUso, // si true, deshabilita tiempo/tipo (y opcional fechas)
            'mensaje_bloqueo'      => $enUso
                ? 'Esta obligación está en uso: solo puede editarse el nombre.'
                : null,
        ]);

        return response()->json($payload);
    }

    // ===================== MODIFICAR =====================
    public function modificar_obligacion(Request $request)
    {
        $id = (int) $request->input('obligacion_id');
        $obligacion = Obligacion::query()->whereKey($id)->lockForUpdate()->first();

        if (!$obligacion) {
            return response()->json(['error' => 'La Obligación no existe.'], 404);
        }

        $this->authorize('update', $obligacion);

        // Normalización de nombre
        $nuevoNombre = trim((string) $request->input('obligacion_mod', ''));
        if ($nuevoNombre === '') {
            return response()->json(['error' => 'El nombre de la obligación es requerido.'], 422);
        }
        $nuevoNombre = mb_strtoupper($nuevoNombre, 'UTF-8');

        // Inputs (pueden venir vacíos)
        $reqTiempo = $request->input('tiempo_presentacion_mod', null);
        $reqTipo   = $request->input('tipo_presentacion_mod', null);

        // Fechas (puedes mantenerlas como opcionales; si quieres bloquear fechas al estar en uso, ver comentario más abajo)
        $fecha_inicio = $request->input('fecha_inicio_mod');
        $fecha_presentacion = $request->input('fecha_presentacion_mod');

        try {
            // Parseo de fechas si vienen (formato dd/mm/YYYY)
            $fecha_inicio = $fecha_inicio
                ? Carbon::createFromFormat('d/m/Y', $fecha_inicio)->format('Y-m-d')
                : null;

            $fecha_presentacion = $fecha_presentacion
                ? Carbon::createFromFormat('d/m/Y', $fecha_presentacion)->format('Y-m-d')
                : null;
        } catch (\Exception $e) {
            return response()->json(['error' => 'Formato de fecha inválido. Use dd/mm/YYYY.'], 422);
        }

        // Regla de negocio: si está en uso, NO se puede tocar tiempo/tipo.
        $estaEnUso = $obligacion->enUso();

        // Detecta cambios críticos únicamente si hay diferencia real
        $intReqTiempo = is_null($reqTiempo) ? null : (int) $reqTiempo;
        $intReqTipo   = is_null($reqTipo)   ? null : (int) $reqTipo;

        $cambiaTiempo = !is_null($intReqTiempo) && $intReqTiempo !== (int) $obligacion->id_tiempo_presentacion;
        $cambiaTipo   = !is_null($intReqTipo)   && $intReqTipo   !== (int) $obligacion->id_tipo_presentacion;

        if ($estaEnUso && ($cambiaTiempo || $cambiaTipo)) {
            return response()->json([
                'error' => 'No se puede modificar el Tiempo/Tipo de presentación porque la obligación ya está en uso. Cree una nueva versión.'
            ], 409);
        }

        // Si está en uso, solo actualiza nombre (+ opcionalmente fechas si así lo decides).
        // Por ahora, aplicamos SOLO nombre (y mantenemos estado=1 como en tu flujo).
        $dataUpdate = [
            'obligacion'          => $nuevoNombre,
            'obligacion_busqueda' => $nuevoNombre,
            'estado'              => 1,
        ];

        // Si NO está en uso, permite edición completa
        if (!$estaEnUso) {
            // Si envían tiempo, lo seteamos; si no, mantenemos el valor actual
            if (!is_null($intReqTiempo)) {
                $dataUpdate['id_tiempo_presentacion'] = $intReqTiempo;
            }

            // Regla que ya usabas: tipo solo si viene (antes lo atabas a que venga tiempo; mantenemos independencia)
            if (!is_null($intReqTipo)) {
                $dataUpdate['id_tipo_presentacion'] = $intReqTipo;
            }

            // Manejo de fechas (opcionales)
            $dataUpdate['fecha_inicio']        = $fecha_inicio;
            $dataUpdate['fecha_presentacion']  = $fecha_presentacion;
        }

        try {
            DB::beginTransaction();

            $obligacion->update($dataUpdate);

            DB::commit();
            return response()->json(['success' => 'Obligación modificada correctamente'], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error($e);

            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'error' => 'La Obligación que intenta modificar ya existe en el sistema.'
                ], 422);
            }

            return response()->json([
                'error' => 'Error al modificar la Obligación: ' . $e->getMessage()
            ], 500);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'error' => 'Error al modificar la Obligación: ' . $e->getMessage()
            ], 500);
        }
    }
}
