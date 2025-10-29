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
use App\Models\CamaraSocio;

class EstablecimientoSocioController extends Controller
{

    public function establecimientos_socio(Request $request)
    {
        $this->authorize('viewAny', EstablecimientoSocio::class);

        $user = $request->user();
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        $regimen   = TipoRegimen::pluck('nombre', 'id');
        $paises    = Pais::orderBy('nombre')->pluck('nombre', 'id');
        $ECUADOR_ID = 57;
        $provincias = Provincia::where('id_pais', $ECUADOR_ID)->orderBy('nombre')->pluck('nombre', 'id');
        $cantones   = Canton::where('id_pais', $ECUADOR_ID)->where('id_provincia', 2)->orderBy('nombre')->pluck('nombre', 'id');
        $parroquias = Parroquia::where('id_pais', $ECUADOR_ID)->where('id_provincia', 2)->where('id_canton', 2)->orderBy('nombre')->pluck('nombre', 'id');

        $actividadesEconomicas = ActividadEconomica::orderBy('descripcion')->pluck('descripcion', 'id');

        // Cámaras solo si puede ver todas
        $camarasOptions = $puedeVerTodas
            ? Camara::where('estado', 1)->orderBy('razon_social')->pluck('razon_social', 'id')
            : collect([]);

        // ⬇️ SOLO socios con personería 2 o 3 y con vínculo activo en camaras_socios
        $sociosSelect = Socio::query()
            ->join('camaras_socios', 'camaras_socios.id_socio', '=', 'socios.id')
            ->when(!$puedeVerTodas, fn($q) => $q->where('camaras_socios.id_camara', $user->camara_id))
            ->whereIn('socios.id_tipo_personeria', [2, 3]) // <-- AQUÍ
            ->whereIn('socios.estado', [1, 2])
            ->where('camaras_socios.estado', 1)
            ->orderBy('socios.razon_social')
            ->distinct('socios.id') // evita duplicados si un socio estuvo en varias cámaras
            ->pluck('socios.razon_social', 'socios.id');

        if ($p = Provincia::find(1))  $provincias->put($p->id, $p->nombre);
        if ($c = Canton::find(1))     $cantones->put($c->id, $c->nombre);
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
        $puedeVerTodas = $user->hasRole('Superadministrador')
            || $user->can('Camaras - Modulo - Ver Todas');

        // Permisos para acciones
        $canEdit   = $user->can('Socios - Establecimientos - Editar');
        $canDelete = $user->can('Socios - Establecimientos - Eliminar');

        // 👉 Si el usuario TIENE selector (puede ver todas) y NO ha elegido socio: tabla vacía
        $idSocioParam = $request->input('id_socio', -1);
        if ($puedeVerTodas && (int)$idSocioParam === -1) {
            return response()->json([
                'draw'            => (int)$request->input('draw', 1),
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
            ]);
        }

        // Map de columnas para orden
        $columns = [
            0 => 'es.fecha_inicio_actividades',
            1 => 'es.secuencial',
            2 => 'es.nombre_comercial',
            3 => 'direccion',          // calculado (se bloquea más abajo)
            4 => 'es.correo',
            5 => 'es.estado',
            6 => 'acciones',           // no existe (se bloquea más abajo)
        ];

        // 1) BASELINE: personería 2/3 + pivote activo + excluir estado 0
        $baseline = DB::table('establecimientos_socios as es')
            ->join('socios as s', 's.id', '=', 'es.id_socio')
            ->join('camaras_socios as cs', function ($join) use ($puedeVerTodas, $user) {
                $join->on('cs.id_socio', '=', 's.id')
                    ->where('cs.estado', 1); // vínculo activo
                // Si NO puede ver todas (sin selector): fijar cámara del usuario
                if (!$puedeVerTodas) {
                    $join->where('cs.id_camara', $user->camara_id);
                }
            })
            ->whereIn('s.id_tipo_personeria', [2, 3])
            ->whereIn('es.estado', [1, 2]); // ocultar eliminados (0)

        // 2) COPIA PARA APLICAR FILTROS UI
        $withFilters = (clone $baseline);

        // Filtro por estado (1 Abierto, 2 Cerrado) – por defecto ya están [1,2]
        if ($request->filled('estado') && in_array((int)$request->input('estado'), [1, 2], true)) {
            $withFilters->where('es.estado', (int)$request->input('estado'));
        }

        // Filtro por socio (cuando hay selector y eligieron)
        if ($request->filled('id_socio') && (int)$request->input('id_socio') !== -1) {
            $withFilters->where('es.id_socio', (int)$request->input('id_socio'));
        }

        // Filtro por cámara (solo si puede ver todas y mandan camara_id)
        if ($puedeVerTodas && $request->filled('camara_id')) {
            $camaraId = $request->input('camara_id');
            // 'all' = Todas ⇒ no filtrar; numérico ⇒ filtrar
            if ($camaraId !== 'all' && $camaraId !== '') {
                $withFilters->where('cs.id_camara', (int)$camaraId);
            }
        }

        // 3) BÚSQUEDA GLOBAL
        if ($search = $request->input('search.value')) {
            $withFilters->where(function ($q) use ($search) {
                $q->where('es.nombre_comercial', 'LIKE', "%{$search}%")
                    ->orWhere('es.calle', 'LIKE', "%{$search}%")
                    ->orWhere('es.manzana', 'LIKE', "%{$search}%")
                    ->orWhere('es.numero', 'LIKE', "%{$search}%")
                    ->orWhere('es.interseccion', 'LIKE', "%{$search}%")
                    ->orWhere('es.correo', 'LIKE', "%{$search}%");
            });
        }

        // 4) CONTEOS
        $recordsTotal    = (clone $baseline)->count();
        $recordsFiltered = (clone $withFilters)->count();

        // 5) ORDEN
        $orderColumnIndex = (int)$request->input('order.0.column', 0);
        $orderDir         = $request->input('order.0.dir', 'asc');
        $orderColumn      = $columns[$orderColumnIndex] ?? 'es.fecha_inicio_actividades';

        // Bloquear orden por columnas no reales o calculadas
        if (!in_array($orderColumn, ['acciones', 'direccion'], true)) {
            $withFilters->orderBy($orderColumn, $orderDir);
        }

        // 6) PAGINACIÓN
        $start  = (int)($request->input('start') ?? 0);
        $length = (int)($request->input('length') ?? 10);

        // 7) SELECT FINAL + PAGINAR
        $rows = (clone $withFilters)
            ->select(
                'es.id',
                'es.fecha_inicio_actividades',
                'es.secuencial',
                'es.nombre_comercial',
                'es.estado',
                DB::raw('TRIM(CONCAT(COALESCE(es.calle,""), " ", COALESCE(es.manzana,""), " ", COALESCE(es.numero,""), " ", COALESCE(es.interseccion,""))) AS direccion'),
                'es.correo',
                'cs.id_camara'
            )
            ->skip($start)
            ->take($length)
            ->get();

        // 8) FORMATEO
        $data = $rows->map(function ($e) use ($canEdit, $canDelete) {
            $estadoBadge = $e->estado == 1
                ? '<span class="badge bg-success text-light">ABIERTO</span>'
                : '<span class="badge bg-danger text-light">CERRADO</span>';

            $btns = '<div class="d-flex justify-content-center align-items-center gap-2">';
            if ($canEdit) {
                $btns .= '<button class="btn btn-outline-warning mb-3 btn-sm rounded-pill open-modal" title="Modificar" data-id="' . $e->id . '"><i class="fa fa-pen"></i></button>';
            }
            if ($canDelete) {
                $btns .= '<button class="btn btn-outline-danger mb-3 btn-sm rounded-pill delete-establecimiento" title="Eliminar" data-id="' . $e->id . '"><i class="fa fa-trash"></i></button>';
            }
            $btns .= '</div>';
            if (!$canEdit && !$canDelete) {
                $btns = '<span class="text-muted">—</span>';
            }

            return [
                'fecha_inicio_actividades' => $e->fecha_inicio_actividades,
                'secuencial'               => $e->secuencial,
                'nombre_comercial'         => $e->nombre_comercial,
                'direccion'                => trim($e->direccion),
                'correo'                   => $e->correo,
                'estado'                   => $estadoBadge,
                'btn'                      => $btns,
            ];
        });

        // 9) RESPUESTA
        return response()->json([
            'draw'            => (int)$request->input('draw', 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }



    public function optionsSocios(Request $request)
    {
        $this->authorize('viewAny', EstablecimientoSocio::class);

        $camaraId = $request->integer('camara_id');

        $q = Socio::query()
            ->join('camaras_socios', 'camaras_socios.id_socio', '=', 'socios.id')
            ->whereIn('socios.id_tipo_personeria', [2, 3])       // <-- SOLO 2 y 3
            ->whereIn('socios.estado', [1, 2])
            ->where('camaras_socios.estado', 1);

        if ($camaraId) {
            $q->where('camaras_socios.id_camara', $camaraId);
        }

        $list = $q->orderBy('socios.razon_social')
            ->distinct('socios.id')
            ->get(['socios.id', 'socios.razon_social']);

        return response()->json($list);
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
        $this->authorize('update', EstablecimientoSocio::class);

        try {
            DB::beginTransaction();

            $id = (int) $request->input('establecimiento_id');
            $establecimiento = EstablecimientoSocio::find($id);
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

    public function eliminar_establecimiento_socio(Request $request, int $id)
    {
        $user = $request->user();

        // 1) Permiso explícito para eliminar
        if (!$user->can('Socios - Establecimientos - Eliminar')) {
            return response()->json(['error' => 'No autorizado.'], 403);
        }

        // 2) Buscar registro (rápido) para validar existencia y scoping
        $establecimiento = EstablecimientoSocio::find($id);
        if (!$establecimiento) {
            return response()->json(['error' => 'Registro no encontrado.'], 404);
        }

        // 3) Scoping por cámara (si no puede ver todas)
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');
        if (!$puedeVerTodas) {
            $pertenece = CamaraSocio::where('id_socio', $establecimiento->id_socio)
                ->where('id_camara', $user->camara_id)
                ->where('estado', 1)
                ->exists();

            if (!$pertenece) {
                return response()->json(['error' => 'No autorizado para eliminar este registro.'], 403);
            }
        }

        try {
            DB::beginTransaction();

            // 4) Releer con bloqueo para evitar carreras
            $establecimiento = EstablecimientoSocio::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (!$establecimiento) { // por si se eliminó entre el primer read y el lock
                DB::rollBack();
                return response()->json(['error' => 'Registro no encontrado.'], 404);
            }

            // 5) Idempotente: ya "eliminado" por flag
            if ((int) ($establecimiento->estado ?? 1) === 0) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'El establecimiento ya se encontraba eliminado.'
                ], 200);
            }

            // 6) Regla de negocio: NO eliminar si tiene obligaciones asociadas
            $enUso = method_exists($establecimiento, 'enUso')
                ? $establecimiento->enUso()
                : DB::table('establecimientos_socios_obligaciones') // <-- ajusta nombre si difiere
                ->where('establecimiento_socio_id', $establecimiento->id)
                ->exists();

            if ($enUso) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar: el establecimiento del socio tiene obligaciones asociadas.'
                ], 409);
            }

            // 7) Soft delete por bandera
            $establecimiento->estado = 0;
            $establecimiento->save();

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Registro eliminado correctamente.'
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al eliminar EstablecimientoSocio', [
                'id' => $establecimiento->id ?? $id,
                'ex' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el registro.'
            ], 500);
        }
    }
}
