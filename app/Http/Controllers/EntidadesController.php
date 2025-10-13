<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Pais;
use App\Models\Provincia;
use App\Models\Canton;
use App\Models\TipoEntidad;
use App\Models\Entidad;
use App\Models\LogActivity;
use App\Models\TiempoPresentacion;
use App\Models\TipoPresentacion;
use App\Models\Obligacion;

class EntidadesController extends Controller
{
    public function maestro_entidades()
    {
        // $this->authorize('viewAny', Entidad::class);

        // $paises      = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        // $provincias  = Provincia::where('id_pais', 57)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        // $cantones    = Canton::where('id_pais', 57)->where('id_provincia', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        // $tipo_entidad = TipoEntidad::pluck('descripcion', 'id');

        // // (opcional) defaults
        // if ($provinciaDefault = Provincia::find(1)) $provincias->put($provinciaDefault->id, $provinciaDefault->nombre);
        // if ($cantonDefault = Canton::find(1))       $cantones->put($cantonDefault->id,   $cantonDefault->nombre);

        // // Permisos (útil si quieres mostrar/ocultar botones en Blade)
        // /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        // $u = auth()->user();
        // $canCrear   = $u->can('Obligaciones Legales - Entidades - Crear');
        // $canEditar  = $u->can('Obligaciones Legales - Entidades - Editar');
        // $canEliminar = $u->can('Obligaciones Legales - Entidades - Eliminar');

        // return view(
        //     'administrador.entidades.maestro_entidades',
        //     compact('paises', 'provincias', 'cantones', 'tipo_entidad', 'canCrear', 'canEditar', 'canEliminar')
        // );

        return redirect()->route('admin.obligaciones_legales.index', ['tab' => 'entidades']);
    }


    public function obtener_listado_entidades(Request $request)
    {
        $this->authorize('viewAny', Entidad::class);

        $columns = [
            0 => 'entidades.id',
            1 => 'entidades.entidad',
            2 => 'tipo_entidad',
            3 => 'entidades.direccion',
            4 => 'entidades.representante',
        ];

        $q = DB::table('entidades')
            ->join('tipo_entidad', 'tipo_entidad.id', '=', 'entidades.id_tipo_entidad')
            ->select(
                'entidades.id',
                'entidades.entidad',
                'tipo_entidad.descripcion as tipo_entidad',
                'entidades.alcance',
                'entidades.direccion',
                'entidades.representante',
                'entidades.created_at'
            )
            ->where('entidades.estado', 1);

        if ($search = $request->input('search.value')) {
            $q->where(function ($q) use ($search) {
                $q->where('entidades.entidad', 'like', "%{$search}%")
                    ->orWhere('entidades.representante', 'like', "%{$search}%")
                    ->orWhere('entidades.direccion', 'like', "%{$search}%");
            });
        }

        $totalFiltered = (clone $q)->count();

        // Orden
        $orderColumnIndex = $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'asc');
        if (isset($columns[$orderColumnIndex])) {
            $q->orderBy($columns[$orderColumnIndex], $orderDir);
        } else {
            $q->orderBy('entidades.entidad', 'asc');
        }

        // Paginación
        $start  = (int)($request->input('start') ?? 0);
        $length = (int)($request->input('length') ?? 10);
        $rows = $q->skip($start)->take($length)->get();

        // Permisos de acción
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();
        $canEditar   = $u->can('Obligaciones Legales - Entidades - Editar');
        $canEliminar = $u->can('Obligaciones Legales - Entidades - Eliminar');

        $data = $rows->map(function ($r) use ($canEditar, $canEliminar) {
            $btns = '<div class="d-flex justify-content-center align-items-center gap-2">';

            if ($canEditar) {
                $btns .= '<button type="button" class="btn btn-outline-warning mb-3 btn-sm rounded-pill open-modal" title="Modificar" data-id="' . $r->id . '">&nbsp;<i class="fa fa-pen"></i>&nbsp;</button>';
            } else {
                $btns .= '<button type="button" class="btn btn-outline-secondary mb-3 btn-sm rounded-pill" disabled title="Sin permiso">&nbsp;<i class="fa fa-pen"></i>&nbsp;</button>';
            }

            if ($canEliminar) {
                $btns .= '<button type="button" class="btn btn-outline-danger btn-sm rounded-pill mb-3 delete-entidad" title="Eliminar" data-id="' . $r->id . '">&nbsp;<i class="fa fa-trash"></i>&nbsp;</button>';
            } else {
                $btns .= '<button type="button" class="btn btn-outline-secondary btn-sm rounded-pill mb-3" disabled title="Sin permiso">&nbsp;<i class="fa fa-trash"></i>&nbsp;</button>';
            }

            $btns .= '</div>';

            return [
                'fecha_ingreso' => $r->created_at,
                'entidad'       => $r->entidad,
                'tipo_entidad'  => $r->tipo_entidad,
                'direccion'     => $r->direccion,
                'representante' => $r->representante,
                'btn'           => $btns,
            ];
        });

        return response()->json([
            "draw"            => (int)$request->input('draw'),
            "recordsTotal"    => DB::table('entidades')->where('estado', 1)->count(),
            "recordsFiltered" => $totalFiltered,
            "data"            => $data,
        ]);
    }


    public function checkEntidad(Request $request)
    {
        $this->authorize('viewAny', Entidad::class);
        $entidad = strtoupper($request->input('entidad'));

        // Lista de palabras genéricas que no queremos comparar
        $stopWords = ['CAMARA', 'COMERCIO', 'DE'];
        $entidadFiltrada = preg_replace('/\b(' . implode('|', $stopWords) . ')\b/', '', $entidad);

        // Obtener todas las entidades para comparar
        $entidadesExistentes = DB::table('entidades')->pluck('entidad');

        // Lista para almacenar entidades similares
        $entidadesSimilares = [];

        // Calcular similitudes usando similar_text
        foreach ($entidadesExistentes as $existente) {
            $existenteFiltrado = preg_replace('/\b(' . implode('|', $stopWords) . ')\b/', '', strtoupper($existente));
            similar_text($entidadFiltrada, $existenteFiltrado, $porcentajeSimilitud);

            if ($porcentajeSimilitud >= 70) { // Umbral de similitud
                $entidadesSimilares[] = $existente;
            }
        }

        return response()->json([
            'similar' => $entidadesSimilares,
        ]);
    }

    public function checkEntidadMod(Request $request)
    {
        $this->authorize('viewAny', Entidad::class);
        $entidad = strtoupper($request->input('entidad'));

        // Lista de palabras genéricas que no queremos comparar
        $stopWords = ['CAMARA', 'COMERCIO', 'DE'];
        $entidadFiltrada = preg_replace('/\b(' . implode('|', $stopWords) . ')\b/', '', $entidad);

        // Obtener todas las entidades para comparar
        $entidadesExistentes = DB::table('entidades')->where('id', '!=', $request->input('entidad_id'))->pluck('entidad');

        // Lista para almacenar entidades similares
        $entidadesSimilares = [];

        // Calcular similitudes usando similar_text
        foreach ($entidadesExistentes as $existente) {
            $existenteFiltrado = preg_replace('/\b(' . implode('|', $stopWords) . ')\b/', '', strtoupper($existente));
            similar_text($entidadFiltrada, $existenteFiltrado, $porcentajeSimilitud);

            if ($porcentajeSimilitud >= 70) { // Umbral de similitud
                $entidadesSimilares[] = $existente;
            }
        }

        return response()->json([
            'similar' => $entidadesSimilares,
        ]);
    }

    public function registrar_entidad(Request $request)
    {
        $this->authorize('create', Entidad::class);

        try {
            DB::beginTransaction();

            $pais = $request->integer('pais', 0);
            $provincia = $request->integer('provincia', 0);
            $canton = $request->integer('canton', 0);

            Entidad::create([
                'ruc'                    => strtoupper($request->input('ruc')),
                'entidad'                => strtoupper($request->input('entidad')),
                'entidad_busqueda'       => strtoupper($request->input('entidad')),
                'id_tipo_entidad'        => (int)$request->input('tipo_entidad'),
                'alcance'                => (int)$request->input('alcance'),
                'direccion'              => strtoupper($request->input('direccion')),
                'telefono'               => strtoupper($request->input('telefono')),
                'representante'          => strtoupper($request->input('representante')),
                'telefono_representante' => strtoupper($request->input('telefono_representante')),
                'id_pais'                => $pais,
                'id_provincia'           => $provincia,
                'id_canton'              => $canton,
                'estado'                 => 1,
            ]);

            DB::commit();
            return response()->json(['success' => 'Entidad registrada correctamente'], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            if ($e->getCode() == 23000) {
                return response()->json(['error' => 'El RUC o nombre de Entidad ingresado ya existe en el Sistema.'], 422);
            }
            return response()->json(['error' => 'Error al registrar la Entidad: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al registrar la Entidad: ' . $e->getMessage()], 500);
        }
    }

    public function eliminar_entidad($id)
    {
        $entidad = Entidad::find($id);
        if (!$entidad) return response()->json(['error' => 'Entidad no encontrada'], 404);

        $this->authorize('delete', $entidad);

        try {
            DB::beginTransaction();
            $entidad->estado = 0;
            $entidad->save();
            DB::commit();
            return response()->json(['success' => 'Entidad eliminada correctamente']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al eliminar la Entidad: ' . $e->getMessage()], 500);
        }
    }

    public function detalle_entidad($id)
    {
        $entidad = Entidad::find($id);

        if (!$entidad) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        $this->authorize('view', $entidad);

        $logEntidadIns = LogActivity::with('user')->where('record_id', $id)->where('table_name', 'entidades')->where('action', 'insert')->get();
        $logEntidadMod = LogActivity::with('user')->where('record_id', $id)->where('table_name', 'entidades')->where('action', 'update')->get();

        $logEntidadIns = $logEntidadIns->map(function ($log) {
            return [
                'created_at' => $log->created_at,
                'user_id' => $log->user_id,
                'user' => [
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                    'username' => $log->user->username
                ]
            ];
        });

        $logEntidadMod = $logEntidadMod->map(function ($log) {
            return [
                'created_at' => $log->created_at,
                'user_id' => $log->user_id,
                'user' => [
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                    'username' => $log->user->username
                ]
            ];
        });

        $logEntidad = [
            'insert' => $logEntidadIns[0] ?? null,
            'update' => $logEntidadMod ?? null
        ];

        // Convertir el modelo Camara a un array
        $entidadArray = array_merge($entidad->toArray(), $logEntidad);

        // Devolver la respuesta JSON
        return response()->json($entidadArray);
    }

    public function modificar_entidad(Request $request)
    {
        $entidad = Entidad::find($request->input('entidad_id'));
        if (!$entidad) return response()->json(['error' => 'La entidad no existe.'], 404);

        $this->authorize('update', $entidad);

        try {
            DB::beginTransaction();

            $pais = (int)$request->input('pais_mod', 0);
            $provincia = (int)$request->input('provincia_mod', 0);
            $canton = (int)$request->input('canton_mod', 0);

            $entidad->update([
                'ruc'                    => strtoupper($request->input('ruc_mod')),
                'entidad'                => strtoupper($request->input('entidad_mod')),
                'entidad_busqueda'       => strtoupper($request->input('entidad_mod')),
                'id_tipo_entidad'        => (int)$request->input('tipo_entidad_mod'),
                'alcance'                => (int)$request->input('alcance_mod'),
                'direccion'              => strtoupper($request->input('direccion_mod')),
                'telefono'               => strtoupper($request->input('telefono_mod')),
                'representante'          => strtoupper($request->input('representante_mod')),
                'telefono_representante' => strtoupper($request->input('telefono_representante_mod')),
                'id_pais'                => $pais,
                'id_provincia'           => $provincia,
                'id_canton'              => $canton,
                'estado'                 => 1,
            ]);

            DB::commit();
            return response()->json(['success' => 'Entidad modificada correctamente'], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            if ($e->getCode() == 23000) {
                return response()->json(['error' => 'El RUC o nombre de Entidad que intenta modificar ya existe en el Sistema.'], 422);
            }
            return response()->json(['error' => 'Error al modificar la Entidad: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al modificar la Entidad: ' . $e->getMessage()], 500);
        }
    }

    public function options()
    {
        $items = Entidad::where('estado', 1)
            ->orderBy('entidad', 'asc')
            ->get(['id', 'entidad'])
            ->map(fn($e) => ['id' => $e->id, 'text' => $e->entidad]);

        return response()->json(['data' => $items]);
    }
}
