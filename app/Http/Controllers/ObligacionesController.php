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
                    $acciones[] = '<button class="btn btn-outline-danger btn-sm rounded-pill mb-3 delete-obligacion" title="Eliminar" data-id="' . $obligacion->id . '">&nbsp;<i class="fa fa-trash"></i>&nbsp;</button>';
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
        $obligacion = Obligacion::find($id);
        if (!$obligacion) {
            return response()->json(['error' => 'Obligación no encontrada'], 404);
        }

        $this->authorize('delete', $obligacion);

        try {
            DB::beginTransaction();

            $obligacion->estado = 0;
            $obligacion->save();

            DB::commit();
            return response()->json(['success' => 'Obligación eliminada correctamente']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Error al eliminar la Obligación: ' . $e->getMessage()], 500);
        }
    }

    public function detalle_obligacion($id)
    {
        $obligacion = Obligacion::find($id);
        if (!$obligacion) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        $this->authorize('view', $obligacion);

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
            'insert' => $logIns[0] ?? null,
            'update' => $logUpd ?? null,
        ]);

        return response()->json($payload);
    }

    public function modificar_obligacion(Request $request)
    {
        $obligacion = Obligacion::find($request->input('obligacion_id'));
        if (!$obligacion) {
            return response()->json(['error' => 'La Obligación no existe.'], 404);
        }

        $this->authorize('update', $obligacion);

        try {
            DB::beginTransaction();

            $id_tipo_presentacion = 0;
            if ($request->filled('tiempo_presentacion_mod')) {
                $id_tipo_presentacion = (int) $request->input('tipo_presentacion_mod', 0);
            }

            $fecha_inicio = $request->input('fecha_inicio_mod');
            $fecha_inicio = $fecha_inicio
                ? Carbon::createFromFormat('d/m/Y', $fecha_inicio)->format('Y-m-d')
                : null;

            $fecha_presentacion = $request->input('fecha_presentacion_mod');
            $fecha_presentacion = $fecha_presentacion
                ? Carbon::createFromFormat('d/m/Y', $fecha_presentacion)->format('Y-m-d')
                : null;

            $obligacion->update([
                'obligacion'             => strtoupper($request->input('obligacion_mod')),
                'obligacion_busqueda'    => strtoupper($request->input('obligacion_mod')),
                'id_tiempo_presentacion' => (int) $request->input('tiempo_presentacion_mod'),
                'id_tipo_presentacion'   => $id_tipo_presentacion,
                'fecha_inicio'           => $fecha_inicio,
                'fecha_presentacion'     => $fecha_presentacion,
                'estado'                 => 1
            ]);

            DB::commit();
            return response()->json(['success' => 'Obligación modificada correctamente'], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error($e);
            if ($e->getCode() == 23000) {
                return response()->json(['error' => 'La Obligación que intenta modificar ya existe en el Sistema.'], 422);
            }
            return response()->json(['error' => 'Error al modificar la Obligación: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Error al modificar la Obligación: ' . $e->getMessage()], 500);
        }
    }
}
