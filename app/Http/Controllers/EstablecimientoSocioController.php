<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\EstablecimientoSocio;
use App\Models\TipoRegimen;
use App\Models\Pais;
use App\Models\Provincia;
use App\Models\Canton;
use App\Models\Parroquia;
use App\Models\ActividadEconomica;
use App\Models\Socio;
use App\Models\Camara;
use App\Models\LogActivity;

class EstablecimientoSocioController extends Controller
{

    public function establecimientos_socio(Request $request)
    {
        $this->authorize('viewAny', EstablecimientoSocio::class);

        $user = $request->user();
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        $regimen = TipoRegimen::pluck('nombre', 'id');
        $paises = Pais::orderBy('nombre')->pluck('nombre', 'id');
        $ECUADOR_ID = 57;
        $provincias = Provincia::where('id_pais', $ECUADOR_ID)->orderBy('nombre')->pluck('nombre', 'id');
        $cantones   = Canton::where('id_pais', $ECUADOR_ID)->where('id_provincia', 2)->orderBy('nombre')->pluck('nombre', 'id');
        $parroquias = Parroquia::where('id_pais', $ECUADOR_ID)->where('id_provincia', 2)->where('id_canton', 2)->orderBy('nombre')->pluck('nombre', 'id');

        $actividadesEconomicas = ActividadEconomica::orderBy('descripcion')->pluck('descripcion', 'id');

        // Cámaras solo si puede ver todas
        $camarasOptions = $puedeVerTodas
            ? Camara::where('estado', 1)->orderBy('razon_social')->pluck('razon_social', 'id')
            : collect([]);

        // Socios filtrados por pivote camaras_socios
        $sociosSelect = Socio::query()
            ->join('camaras_socios', 'camaras_socios.id_socio', '=', 'socios.id')
            ->when(!$puedeVerTodas, fn($q) => $q->where('camaras_socios.id_camara', $user->camara_id))
            ->whereIn('socios.estado', [1, 2])
            ->where('camaras_socios.estado', 1)
            ->orderBy('socios.razon_social')
            ->pluck('socios.razon_social', 'socios.id');

        if ($p = Provincia::find(1)) $provincias->put($p->id, $p->nombre);
        if ($c = Canton::find(1))    $cantones->put($c->id, $c->nombre);
        if ($pq = Parroquia::find(1)) $parroquias->put($pq->id, $pq->nombre);

        $num_establecimiento = collect(range(1, 99))
            ->mapWithKeys(fn($n) => [$k = str_pad($n, 2, '0', STR_PAD_LEFT) => $k]);

        return view('administrador.socios.establecimientos_socio', compact(
            'regimen',
            'paises',
            'provincias',
            'cantones',
            'parroquias',
            'actividadesEconomicas',
            'sociosSelect',
            'num_establecimiento',
            'puedeVerTodas',
            'camarasOptions',
            'user'
        ));
    }

    public function obtener_listado_establecimientos_socio(Request $request)
    {
        $this->authorize('viewAny', EstablecimientoSocio::class);

        $user = $request->user();
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // Banderas de permiso para acciones
        $canEdit   = $user->can('Socios - Establecimientos - Editar');
        $canDelete = $user->can('Socios - Establecimientos - Eliminar');

        $columns = [
            0 => 'establecimientos_socios.fecha_inicio_actividades',
            1 => 'establecimientos_socios.secuencial',
            2 => 'establecimientos_socios.nombre_comercial',
            3 => 'direccion',
            4 => 'establecimientos_socios.correo',
            5 => 'establecimientos_socios.estado',
            6 => 'acciones',
        ];

        $base = DB::table('establecimientos_socios')
            ->join('socios', 'socios.id', '=', 'establecimientos_socios.id_socio')
            ->join('camaras_socios', 'camaras_socios.id_socio', '=', 'socios.id')
            ->select(
                'establecimientos_socios.id',
                'establecimientos_socios.fecha_inicio_actividades',
                'establecimientos_socios.secuencial',
                'establecimientos_socios.nombre_comercial',
                'establecimientos_socios.estado',
                DB::raw('CONCAT(establecimientos_socios.calle," ",establecimientos_socios.manzana," ",establecimientos_socios.numero," ",establecimientos_socios.interseccion) AS direccion'),
                'establecimientos_socios.correo',
                'camaras_socios.id_camara'
            )
            ->where('establecimientos_socios.estado', 1)
            ->where('camaras_socios.estado', 1);

        // Scope por camara (pivote)
        if (!$puedeVerTodas) {
            $base->where('camaras_socios.id_camara', $user->camara_id);
        }

        // Filtros UI
        if ($request->filled('id_socio') && $request->input('id_socio') != -1) {
            $base->where('establecimientos_socios.id_socio', (int)$request->input('id_socio'));
        }
        if ($puedeVerTodas && $request->filled('camara_id') && $request->input('camara_id') !== '') {
            $base->where('camaras_socios.id_camara', (int)$request->input('camara_id'));
        }
        if ($request->filled('estado') && in_array((int)$request->input('estado'), [1, 2])) {
            $base->where('establecimientos_socios.estado', (int)$request->input('estado'));
        }

        // Búsqueda
        if ($search = $request->input('search.value')) {
            $base->where(function ($q) use ($search) {
                $q->where('establecimientos_socios.nombre_comercial', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos_socios.calle', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos_socios.manzana', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos_socios.numero', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos_socios.interseccion', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos_socios.correo', 'LIKE', "%{$search}%");
            });
        }

        $totalFiltered = (clone $base)->count();
        $recordsTotal  = DB::table('establecimientos_socios')->count();

        // Orden
        $orderColumnIndex = (int)$request->input('order.0.column', 0);
        $orderDir         = $request->input('order.0.dir', 'asc');
        $orderColumn      = $columns[$orderColumnIndex] ?? 'establecimientos_socios.fecha_inicio_actividades';
        if (!in_array($orderColumn, ['acciones', 'direccion'])) {
            $base->orderBy($orderColumn, $orderDir);
        }

        // Paginación
        $start  = (int)($request->input('start') ?? 0);
        $length = (int)($request->input('length') ?? 10);

        $rows = $base->skip($start)->take($length)->get();

        // ⬇️ NUEVO: usar permisos al construir los botones
        $data = $rows->map(function ($e) use ($canEdit, $canDelete) {
            $estado = $e->estado == 1
                ? '<span class="badge bg-success text-light">ABIERTO</span>'
                : '<span class="badge bg-danger text-light">CERRADO</span>';

            $btns = '<div class="d-flex justify-content-center align-items-center gap-2">';

            if ($canEdit) {
                $btns .= '<button class="btn btn-outline-warning mb-3 btn-sm rounded-pill open-modal" title="Modificar" data-id="' . $e->id . '"><i class="fa-solid fa-pencil"></i></button>';
            }
            if ($canDelete) {
                $btns .= '<button class="btn btn-outline-danger mb-3 btn-sm rounded-pill delete-establecimiento" title="Eliminar" data-id="' . $e->id . '"><i class="fa-solid fa-trash"></i></button>';
            }

            $btns .= '</div>';

            // Si no tiene ninguna acción, deja un guion para no romper layout
            if (!$canEdit && !$canDelete) {
                $btns = '<span class="text-muted">—</span>';
            }

            return [
                'fecha_inicio_actividades' => $e->fecha_inicio_actividades,
                'secuencial'               => $e->secuencial,
                'nombre_comercial'         => $e->nombre_comercial,
                'direccion'                => $e->direccion,
                'correo'                   => $e->correo,
                'estado'                   => $estado,
                'btn'                      => $btns,
            ];
        });

        return response()->json([
            'draw'            => (int)$request->input('draw'),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $totalFiltered,
            'data'            => $data,
        ]);
    }

    public function optionsSociosByCamara(Request $request)
    {
        $user = $request->user();
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        $q = Socio::query()
            ->join('camaras_socios', 'camaras_socios.id_socio', '=', 'socios.id')
            ->whereIn('socios.id_tipo_personeria', [2,3])
            ->where('socios.estado',1)
            ->where('camaras_socios.estado', 1)
            ->select('socios.id', 'socios.razon_social')
            ->orderBy('socios.razon_social');

        if ($puedeVerTodas) {
            if ($request->filled('camara_id') && (int)$request->camara_id > 0) {
                $q->where('camaras_socios.id_camara', (int)$request->camara_id);
            }
        } else {
            $q->where('camaras_socios.id_camara', $user->camara_id);
        }

        return response()->json($q->get());
    }

    public function registrar_establecimiento_socio(Request $request)
    {
        $this->authorize('create', EstablecimientoSocio::class);

        try {
            DB::beginTransaction();

            $user = $request->user();
            $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

            $socioId = (int) $request->input('socioHidden');
            if (!$socioId) {
                return response()->json(['error' => 'Socio no válido.'], 422);
            }

            // Verificar que el socio pertenezca a la cámara del usuario (si no puede ver todas)
            $belongs = DB::table('camaras_socios')
                ->where('id_socio', $socioId)
                ->when(!$puedeVerTodas, fn($q) => $q->where('id_camara', $user->camara_id))
                ->where('estado', 1)
                ->exists();

            if (!$belongs) {
                return response()->json(['error' => 'No autorizado para gestionar establecimientos de este socio.'], 403);
            }

            // Fechas
            $fecha_inicio_actividades = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_inicio_actividades'))->format('Y-m-d');

            // Actividades económicas (hidden CSV -> array<int>)
            $actividadesStr = $request->input('actividad_economica_seleccionados', '');
            $actividades = $actividadesStr ? array_map('intval', explode(',', $actividadesStr)) : [];

            // Secuencial por socio (3 dígitos)
            $ultimoSecuencial = \App\Models\EstablecimientoSocio::where('id_socio', $socioId)
                ->orderBy('secuencial', 'desc')
                ->value('secuencial');

            $nuevoSec = $ultimoSecuencial ? (int)$ultimoSecuencial + 1 : 1;
            if ($nuevoSec > 999) {
                Log::error('Límite de secuencial superado (999) para socio ' . $socioId);
                return response()->json(['error' => 'Se alcanzó el límite de secuencial (999) para este socio.'], 422);
            }
            $secuencialFormateado = str_pad($nuevoSec, 3, '0', STR_PAD_LEFT);

            // Crear
            EstablecimientoSocio::create([
                'secuencial'               => $secuencialFormateado,
                'nombre_comercial'         => strtoupper($request->input('nombre_comercial')),
                'id_socio'                 => $socioId,
                'id_pais'                  => (int)$request->input('pais'),
                'id_provincia'             => (int)$request->input('provincia'),
                'id_canton'                => (int)$request->input('canton'),
                'id_parroquia'             => (int)$request->input('parroquia'),
                'calle'                    => strtoupper($request->input('calle')),
                'manzana'                  => strtoupper($request->input('manzana')),
                'numero'                   => strtoupper($request->input('numero')),
                'interseccion'             => strtoupper($request->input('interseccion')),
                'referencia'               => strtoupper($request->input('referencia')),
                'correo'                   => strtoupper($request->input('correo')),
                'telefono1'                => strtoupper($request->input('telefono1')),
                'telefono2'                => strtoupper($request->input('telefono2')),
                'telefono3'                => strtoupper($request->input('telefono3')),
                'nombres_contacto'         => strtoupper($request->input('nombres_contacto')),
                'apellidos_contacto'       => strtoupper($request->input('apellidos_contacto')),
                'telefono_contacto'        => strtoupper($request->input('telefono_contacto')),
                'email_contacto'           => strtoupper($request->input('email_contacto')),
                'fecha_inicio_actividades' => $fecha_inicio_actividades,
                'actividades_economicas'   => json_encode($actividades),
                'estado'                   => 1,
            ]);

            DB::commit();
            return response()->json(['success' => 'Establecimiento registrado correctamente'], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error($e);

            // Clave duplicada (por ejemplo, unique(secuencial, id_socio) si lo tienes)
            if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                return response()->json(['error' => 'El secuencial ya está registrado para este socio.'], 400);
            }
            return response()->json(['error' => 'Error al registrar el establecimiento: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Error al registrar el establecimiento: ' . $e->getMessage()], 500);
        }
    }

    public function detalle_establecimiento_socio($id)
    {
        // Permiso (Policy o Gate)
        $establecimiento = \App\Models\EstablecimientoSocio::find($id);
        if (!$establecimiento) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }
        $this->authorize('view', $establecimiento);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = auth()->user();
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // Chequeo de pertenencia por pivote
        $belongs = DB::table('camaras_socios')
            ->where('id_socio', $establecimiento->id_socio)
            ->when(!$puedeVerTodas, fn($q) => $q->where('id_camara', $user->camara_id))
            ->where('estado', 1)
            ->exists();

        if (!$belongs) {
            return response()->json(['error' => 'No autorizado para ver este registro.'], 403);
        }

        // Logs
        $logIns = LogActivity::with('user')
            ->where('record_id', $id)
            ->where('table_name', 'establecimientos_socios')
            ->where('action', 'insert')
            ->get()
            ->map(fn($log) => [
                'created_at' => $log->created_at,
                'user_id'    => $log->user_id,
                'user'       => [
                    'name'     => $log->user->name ?? null,
                    'email'    => $log->user->email ?? null,
                    'username' => $log->user->username ?? null,
                ]
            ]);

        $logUpd = \App\Models\LogActivity::with('user')
            ->where('record_id', $id)
            ->where('table_name', 'establecimientos_socios')
            ->where('action', 'update')
            ->get()
            ->map(fn($log) => [
                'created_at' => $log->created_at,
                'user_id'    => $log->user_id,
                'user'       => [
                    'name'     => $log->user->name ?? null,
                    'email'    => $log->user->email ?? null,
                    'username' => $log->user->username ?? null,
                ]
            ]);

        $logBundle = [
            'insert' => $logIns[0] ?? null,
            'update' => $logUpd ?? null,
        ];

        $resp = array_merge($establecimiento->toArray(), $logBundle);

        // Agregar info del socio
        $socio = Socio::find($establecimiento->id_socio);
        if ($socio) {
            $resp['socio'] = $socio->toArray();
        }

        return response()->json($resp);
    }


    public function modificar_establecimiento_socio(Request $request)
    {
        // Permiso (Policy o Gate)
        $this->authorize('update', \App\Models\EstablecimientoSocio::class);

        try {
            DB::beginTransaction();

            $id = (int) $request->input('establecimiento_id');
            $establecimiento = \App\Models\EstablecimientoSocio::find($id);
            if (!$establecimiento) {
                return response()->json(['error' => 'El establecimiento no existe.'], 404);
            }

            $user = $request->user();
            $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

            // Chequeo de pertenencia por pivote (del socio del establecimiento)
            $belongs = DB::table('camaras_socios')
                ->where('id_socio', $establecimiento->id_socio)
                ->when(!$puedeVerTodas, fn($q) => $q->where('id_camara', $user->camara_id))
                ->where('estado', 1)
                ->exists();

            if (!$belongs) {
                return response()->json(['error' => 'No autorizado para modificar este registro.'], 403);
            }

            // Fechas (obligatoria inicio; cese/reinicio opcionales)
            $fecha_inicio_actividades = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_inicio_actividades_mod'))->format('Y-m-d');

            $fecha_cese_actividades = $request->filled('fecha_cese_actividades_mod')
                ? \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_cese_actividades_mod'))->format('Y-m-d')
                : null;

            $fecha_reinicio_actividades = $request->filled('fecha_reinicio_actividades_mod')
                ? \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_reinicio_actividades_mod'))->format('Y-m-d')
                : null;

            // Actividades económicas (hidden CSV -> array<int>)
            $actividadesStr = $request->input('actividad_economica_seleccionados_mod', '');
            $actividades = $actividadesStr ? array_map('intval', explode(',', $actividadesStr)) : [];

            // Estado
            $estado = (int) $request->input('estado_mod');

            // Update
            $establecimiento->update([
                'nombre_comercial'         => strtoupper($request->input('nombre_comercial_mod')),
                'id_pais'                  => (int)$request->input('pais_mod'),
                'id_provincia'             => (int)$request->input('provincia_mod'),
                'id_canton'                => (int)$request->input('canton_mod'),
                'id_parroquia'             => (int)$request->input('parroquia_mod'),
                'calle'                    => strtoupper($request->input('calle_mod')),
                'manzana'                  => strtoupper($request->input('manzana_mod')),
                'numero'                   => strtoupper($request->input('numero_mod')),
                'interseccion'             => strtoupper($request->input('interseccion_mod')),
                'referencia'               => strtoupper($request->input('referencia_mod')),
                'correo'                   => strtoupper($request->input('correo_mod')),
                'telefono1'                => strtoupper($request->input('telefono1_mod')),
                'telefono2'                => strtoupper($request->input('telefono2_mod')),
                'telefono3'                => strtoupper($request->input('telefono3_mod')),
                'nombres_contacto'         => strtoupper($request->input('nombres_contacto_mod')),
                'apellidos_contacto'       => strtoupper($request->input('apellidos_contacto_mod')),
                'telefono_contacto'        => strtoupper($request->input('telefono_contacto_mod')),
                'email_contacto'           => strtoupper($request->input('email_contacto_mod')),
                'fecha_inicio_actividades' => $fecha_inicio_actividades,
                'fecha_cese_actividades'   => $fecha_cese_actividades,
                'fecha_reinicio_actividades' => $fecha_reinicio_actividades,
                'actividades_economicas'   => json_encode($actividades),
                'estado'                   => $estado,
            ]);

            DB::commit();

            return response()->json([
                'response' => ['msg' => "Registro modificado"],
            ], 201);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Error al modificar el establecimiento: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['error' => 'Error al modificar el establecimiento: ' . $e->getMessage()], 500);
        }
    }
}
