<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\Establecimiento;
use App\Models\TipoRegimen;
use App\Models\User;
use App\Models\Pais;
use App\Models\Provincia;
use App\Models\Canton;
use App\Models\Parroquia;
use App\Models\ActividadEconomica;
use App\Models\Camara;
use App\Models\DatoTributario;
use App\Models\LogActivity;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EstablecimientoController extends Controller
{

    public function establecimientos_camara()
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = Auth::user();

        // ¿Puede ver todas las cámaras?
        $canSeeAll = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // Para autorizar la vista/listado inicial (si no puede ver todas, pasamos su cámara)
        $camaraUsuario = $user->camara_id ? Camara::find($user->camara_id) : null;
        $this->authorize('viewAny', [Establecimiento::class, $canSeeAll ? null : $camaraUsuario]);

        // Opciones del select
        if ($canSeeAll) {
            $camarasSelect = Camara::whereIn('estado', [1, 2])
                ->orderBy('razon_social', 'asc')
                ->pluck('razon_social', 'id');
        } else {
            $camarasSelect = collect();
            if ($camaraUsuario) {
                $camarasSelect->put($camaraUsuario->id, $camaraUsuario->razon_social);
            }
        }

        // Catálogos (sin cambios)
        $regimen      = TipoRegimen::pluck('nombre', 'id');
        $paises       = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias   = Provincia::where('id_pais', 57)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $cantones     = Canton::where('id_pais', 57)->where('id_provincia', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $parroquias   = Parroquia::where('id_pais', 57)->where('id_provincia', 2)->where('id_canton', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $actividadesEconomicas = ActividadEconomica::pluck('descripcion', 'id');
        $camaras      = Camara::with('datos_tributarios')->whereIn('estado', [1, 2])->get();

        // Defaults
        if ($provinciaDefault = Provincia::find(1)) {
            $provincias->put($provinciaDefault->id, $provinciaDefault->nombre);
        }
        if ($cantonDefault = Canton::find(1)) {
            $cantones->put($cantonDefault->id, $cantonDefault->nombre);
        }
        if ($parroquiaDefault = Parroquia::find(1)) {
            $parroquias->put($parroquiaDefault->id, $parroquiaDefault->nombre);
        }

        $num_establecimiento = collect(range(1, 99))
            ->mapWithKeys(fn($num) => [str_pad($num, 2, '0', STR_PAD_LEFT) => str_pad($num, 2, '0', STR_PAD_LEFT)]);

        // 🔒 bloquear selector para todo el que NO pueda ver todas
        $lockSelect       = !$canSeeAll;
        $selectedCameraId = $canSeeAll ? 0 : optional($camaraUsuario)->id;

        return view('administrador.camaras.establecimientos_camara', compact(
            'regimen',
            'paises',
            'provincias',
            'cantones',
            'parroquias',
            'actividadesEconomicas',
            'camarasSelect',
            'camaras',
            'num_establecimiento',
            'lockSelect',
            'selectedCameraId'
        ));
    }



    public function obtener_listado_establecimientos_camara(Request $request)
    {
        $user = $request->user();

        // Permisos base (se usarán por-fila con team)
        $canEditarGlobal   = $user->can('Camaras - Establecimientos - Editar');
        $canEliminarGlobal = $user->can('Camaras - Establecimientos - Eliminar');

        // ¿Puede ver todas?
        $canSeeAll = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // Cámara pedida por el select (solo aplica si puede ver todas)
        $requestedCamaraId = (int) $request->input('id_camara', 0);

        // Cámara efectiva para no-SeeAll
        $effectiveCamaraId = $canSeeAll ? $requestedCamaraId : (int) ($user->camara_id ?? 0);

        // Autorizar listado respecto de la cámara efectiva (o null si SeeAll+Todas)
        $camaraForAuth = $canSeeAll
            ? ($requestedCamaraId > 0 ? Camara::find($requestedCamaraId) : null)
            : ($effectiveCamaraId ? Camara::find($effectiveCamaraId) : null);

        $this->authorize('viewAny', [Establecimiento::class, $camaraForAuth]);

        // Si NO puede ver todas y no tiene cámara asignada → 403
        if (!$canSeeAll && !$effectiveCamaraId) {
            return response()->json([
                'draw'            => intval($request->input('draw')),
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
                'error'           => 'Su usuario no está asociado a una cámara.'
            ], 403);
        }

        // Columnas
        $columns = [
            0 => 'establecimientos.id',
            1 => 'acciones'
        ];

        // Query base
        $query = DB::table('establecimientos')
            ->select(
                'establecimientos.id',
                'establecimientos.id_camara',
                'establecimientos.fecha_inicio_actividades',
                'establecimientos.secuencial',
                'establecimientos.nombre_comercial',
                'establecimientos.estado',
                DB::raw('CONCAT(establecimientos.calle, " ", establecimientos.manzana, " ", establecimientos.numero, " ", establecimientos.interseccion) AS direccion'),
                'establecimientos.correo'
            )
            ->whereIn('establecimientos.estado', [1, 2]);

        // Scoping por cámara
        if ($canSeeAll) {
            // Puede ver todas: si seleccionó una cámara concreta, filtramos por ella
            if ($requestedCamaraId > 0) {
                $query->where('establecimientos.id_camara', $requestedCamaraId);
            }
        } else {
            // Solo su cámara
            $query->where('establecimientos.id_camara', $effectiveCamaraId);
        }

        // Búsqueda
        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('establecimientos.nombre_comercial', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos.calle', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos.manzana', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos.numero', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos.interseccion', 'LIKE', "%{$search}%")
                    ->orWhere('establecimientos.correo', 'LIKE', "%{$search}%");
            });
        }

        $totalFiltered = (clone $query)->count();

        // Orden
        $orderColumnIndex = (int) $request->input('order.0.column', 0);
        $orderDir         = $request->input('order.0.dir', 'asc');
        $orderColumn      = $columns[$orderColumnIndex] ?? 'establecimientos.nombre_comercial';
        $query->orderBy($orderColumn, $orderDir);

        // Paginación
        $start  = (int) ($request->input('start') ?? 0);
        $length = (int) ($request->input('length') ?? 10);
        $rows   = $query->skip($start)->take($length)->get();

        // Para pintar botones por fila según el TEAM de la cámara del registro
        $pr        = app(PermissionRegistrar::class);
        $origTeam  = $pr->getPermissionsTeamId();

        $data = $rows->map(function ($r) use ($user, $pr, $canEditarGlobal, $canEliminarGlobal) {
            // Setear team = cámara del registro para evaluar permisos por fila
            $pr->setPermissionsTeamId((int) $r->id_camara);

            $canEditar   = $canEditarGlobal   && $user->can('Camaras - Establecimientos - Editar');
            $canEliminar = $canEliminarGlobal && $user->can('Camaras - Establecimientos - Eliminar');

            $estado = ((int) $r->estado === 1)
                ? '<span class="badge bg-success text-light">ABIERTO</span>'
                : '<span class="badge bg-danger text-light">CERRADO</span>';

            $buttons = '<div class="d-flex justify-content-center align-items-center gap-2">';
            if ($canEditar) {
                $buttons .= '<button class="btn btn-outline-warning mb-3 btn-sm rounded-pill open-modal" title="Modificar" data-id="' . $r->id . '">&nbsp;<i class="fas fa-pen"></i>&nbsp;</button>';
            }
            if ($canEliminar) {
                $buttons .= '<button class="btn btn-outline-danger btn-sm rounded-pill mb-3 delete-establecimiento" title="Eliminar" data-id="' . $r->id . '">&nbsp;<i class="fas fa-trash"></i>&nbsp;</button>';
            }
            $buttons .= '</div>';

            if (!$canEditar && !$canEliminar) {
                $buttons = '<div class="text-muted">—</div>';
            }

            return [
                'fecha_inicio_actividades' => $r->fecha_inicio_actividades,
                'secuencial'               => $r->secuencial,
                'nombre_comercial'         => $r->nombre_comercial,
                'direccion'                => $r->direccion,
                'correo'                   => $r->correo,
                'estado'                   => $estado,
                'btn'                      => $buttons,
            ];
        });

        // Restaurar team original
        $pr->setPermissionsTeamId($origTeam);

        // Totales
        $recordsTotalQuery = DB::table('establecimientos')->whereIn('estado', [1, 2]);
        if ($canSeeAll) {
            if ($requestedCamaraId > 0) {
                $recordsTotalQuery->where('id_camara', $requestedCamaraId);
            }
        } else {
            $recordsTotalQuery->where('id_camara', $effectiveCamaraId);
        }

        $json_data = [
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $recordsTotalQuery->count(),
            "recordsFiltered" => $totalFiltered,
            "data"            => $data
        ];

        return response()->json($json_data);
    }



    public function registrar_establecimiento(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'nombre_comercial' => 'required|string',
                'camaraHidden' => 'required|integer',
                'pais' => 'required|string',
                'provincia' => 'required|string',
                'canton' => 'required|string',
                'parroquia' => 'required|string',
                'calle' => 'required|string',
                'manzana' => 'required|string',
                'numero' => 'required|string',
                'interseccion' => 'required|string',
                'referencia' => 'required|string',
                'correo' => 'required|email',
                'telefono1' => 'required|string',
                'telefono2' => 'sometimes|string|nullable',
                'telefono3' => 'sometimes|string|nullable',
                'fecha_inicio_actividades' => 'required|date_format:d/m/Y',
                'actividad_economica_seleccionados' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors()->first()], 422);
            }
            DB::beginTransaction();

            // Convertir fecha_ingreso al formato MySQL (YYYY-MM-DD)
            $fecha_inicio_actividades = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_inicio_actividades'))->format('Y-m-d');
            //$actividadesEconomicasSeleccionadas = $request->input('actividad_economica_seleccionados', []);
            $actividadesEconomicasSeleccionadas = $request->input('actividad_economica_seleccionados', '');
            // Convertir la cadena en un array (si no está vacío)
            $actividadesEconomicasSeleccionadasArray = $actividadesEconomicasSeleccionadas ? explode(',', $actividadesEconomicasSeleccionadas) : [];
            $actividadesEconomicasSeleccionadasArray = array_map('intval', $actividadesEconomicasSeleccionadasArray);

            if (empty($actividadesEconomicasSeleccionadasArray)) {
                Log::error('Debe seleccionar al menos una actividad económica');
                return response()->json(['error' => 'Debe seleccionar al menos una actividad económica'], 422);
            }
            $camara = Camara::find($request->input('camaraHidden'));
            if (!$camara) {
                Log::error('Cámara no encontrada');
                return response()->json(['error' => 'Cámara no encontrada'], 404);
            }
            $datoTributario = DatoTributario::where('id_camara', $request->input('camaraHidden'))->first();
            $actividadesEconomicasCamara = $datoTributario->actividades_economicas ? json_decode($datoTributario->actividades_economicas, true) : [];

            foreach ($actividadesEconomicasSeleccionadasArray as $actividadId) {
                if (!in_array($actividadId, $actividadesEconomicasCamara)) {
                    Log::error('El establecimiento tiene una actividad económica que no existe en la cámara');
                    return response()->json(['error' => 'El establecimiento tiene una actividad económica que no existe en la cámara'], 422);
                }
            }

            // Obtener el último secuencial para la cámara
            $ultimoSecuencial = Establecimiento::where('id_camara', $request->input('camaraHidden'))
                ->orderBy('secuencial', 'desc')
                ->value('secuencial');

            //return("Ultimo Secuencial: ".$ultimoSecuencial);

            // Calcular el nuevo secuencial
            $nuevoSecuencial = $ultimoSecuencial ? intval($ultimoSecuencial) + 1 : 1;

            if ($nuevoSecuencial > 999) {
                Log::error('No se puede asignar un nuevo secuencial, se alcanzó el límite de 999');
                return response()->json(['error' => 'No se puede asignar un nuevo secuencial, se alcanzó el límite de 999'], 422);
            }

            // Formatear el secuencial a tres dígitos
            $secuencialFormateado = str_pad($nuevoSecuencial, 3, '0', STR_PAD_LEFT);
            //return($secuencialFormateado);

            // Crear registro en la base de datos
            $establecimiento = Establecimiento::create([
                'secuencial' => $secuencialFormateado,
                'nombre_comercial' => strtoupper($request->input('nombre_comercial')),
                'id_camara' => strtoupper($request->input('camaraHidden')),
                'id_pais' => $request->input('pais'),
                'id_provincia' => $request->input('provincia'),
                'id_canton' => $request->input('canton'),
                'id_parroquia' => $request->input('parroquia'),
                'calle' => strtoupper($request->input('calle')),
                'manzana' => strtoupper($request->input('manzana')),
                'numero' => strtoupper($request->input('numero')),
                'interseccion' => strtoupper($request->input('interseccion')),
                'referencia' => strtoupper($request->input('referencia')),
                'correo' => strtoupper($request->input('correo')),
                'telefono1' => strtoupper($request->input('telefono1')),
                'telefono2' => strtoupper($request->input('telefono2')),
                'telefono3' => strtoupper($request->input('telefono3')),
                'nombres_contacto' => strtoupper($request->input('nombres_contacto')),
                'apellidos_contacto' => strtoupper($request->input('apellidos_contacto')),
                'telefono_contacto' => strtoupper($request->input('telefono_contacto')),
                'email_contacto' => strtoupper($request->input('email_contacto')),
                'fecha_inicio_actividades' => $fecha_inicio_actividades, // Usar fecha convertida
                'actividades_economicas' =>  json_encode($actividadesEconomicasSeleccionadasArray),
                'estado' => 1
            ]);

            $camara = Camara::find($request->input('camaraHidden'));
            $camara->update([
                'estado' => 1
            ]);

            DB::commit();

            return response()->json(['success' => 'Establecimiento registrado correctamente'], 200);
        } catch (\Illuminate\Database\QueryException $e) {

            Log::error($e);
            DB::rollBack();

            // Verificar si el error es por la clave única
            if ($e->errorInfo[1] == 1062) { // Código de error SQL para clave duplicada
                return response()->json(['error' => 'El secuencial ya está registrado para esta cámara.'], 400);
            }

            return response()->json(['error' => 'Error al registrar el establecimiento: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {

            Log::error($e);
            DB::rollBack();
            return response()->json(['error' => 'Error al registrar el establecimiento: ' . $e->getMessage()], 500);
        }
    }

    public function detalle_establecimiento($id)
    {
        // Buscar el establecimiento
        $establecimiento = Establecimiento::find($id);
        if (!$establecimiento) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        // ✅ Policy: puede ver este registro
        $this->authorize('view', $establecimiento);

        // Convertir a array para respuesta
        $establecimientoArray = $establecimiento->toArray();

        // Cámara relacionada
        $camara = Camara::find($establecimiento->id_camara);
        if ($camara) {
            $establecimientoArray['camara'] = $camara->toArray();
        }

        // Logs (igual que tenías)
        $logEstablecimientoCamaraIns = LogActivity::with('user')
            ->where('record_id', $id)
            ->where('table_name', 'establecimientos')
            ->where('action', 'insert')
            ->get();

        $logEstablecimientoCamaraMod = LogActivity::with('user')
            ->where('record_id', $id)
            ->where('table_name', 'establecimientos')
            ->where('action', 'update')
            ->get();

        $logEstablecimientoCamaraIns = $logEstablecimientoCamaraIns->map(function ($log) {
            return [
                'created_at' => $log->created_at,
                'user_id'    => $log->user_id,
                'user'       => [
                    'name'     => $log->user->name,
                    'email'    => $log->user->email,
                    'username' => $log->user->username
                ]
            ];
        });

        $logEstablecimientoCamaraMod = $logEstablecimientoCamaraMod->map(function ($log) {
            return [
                'created_at' => $log->created_at,
                'user_id'    => $log->user_id,
                'user'       => [
                    'name'     => $log->user->name,
                    'email'    => $log->user->email,
                    'username' => $log->user->username
                ]
            ];
        });

        $logEstablecimientoCamara = [
            'insert' => $logEstablecimientoCamaraIns[0] ?? null,
            'update' => $logEstablecimientoCamaraMod ?? null
        ];

        $establecimientoArray = array_merge($establecimientoArray, $logEstablecimientoCamara);

        return response()->json($establecimientoArray);
    }

    public function modificar_establecimiento(Request $request)
    {
        try {
            // Validación
            $validator = Validator::make($request->all(), [
                'establecimiento_id'                 => 'required|integer',
                'nombre_comercial_mod'               => 'required|string',
                'camaraHiddenMod'                    => 'required|integer',
                'pais_mod'                           => 'required|string',
                'provincia_mod'                      => 'required|string',
                'canton_mod'                         => 'required|string',
                'parroquia_mod'                      => 'required|string',
                'calle_mod'                          => 'required|string',
                'manzana_mod'                        => 'required|string',
                'numero_mod'                         => 'required|string',
                'interseccion_mod'                   => 'required|string',
                'referencia_mod'                     => 'required|string',
                'correo_mod'                         => 'required|email',
                'telefono1_mod'                      => 'required|string',
                'telefono2_mod'                      => 'sometimes|string|nullable',
                'telefono3_mod'                      => 'sometimes|string|nullable',
                'fecha_inicio_actividades_mod'       => 'required|date_format:d/m/Y',
                'fecha_cese_actividades_mod'         => 'sometimes|date_format:d/m/Y',
                'fecha_reinicio_actividades_mod'     => 'sometimes|date_format:d/m/Y',
                'actividad_economica_seleccionados_mod' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors()->first()], 422);
            }

            // Buscar registro
            $establecimiento = Establecimiento::find((int) $request->input('establecimiento_id'));
            if (!$establecimiento) {
                return response()->json(['error' => 'El establecimiento no existe.'], 404);
            }

            // ✅ Policy: puede editar este registro
            $this->authorize('update', $establecimiento);

            // Evitar manipulación de cámara: NO se permite cambiar cámara del registro
            $camaraHiddenId = (int) $request->input('camaraHiddenMod');
            if ($camaraHiddenId !== (int) $establecimiento->id_camara) {
                return response()->json(['error' => 'No puede cambiar la cámara del establecimiento.'], 422);
            }

            // Cámara y dato tributario
            $camara = Camara::find($camaraHiddenId);
            if (!$camara) {
                Log::error('Cámara no encontrada');
                return response()->json(['error' => 'Cámara no encontrada'], 404);
            }

            $datoTributario = DatoTributario::where('id_camara', $camaraHiddenId)->first();
            $actividadesEconomicasCamara = $datoTributario && $datoTributario->actividades_economicas
                ? json_decode($datoTributario->actividades_economicas, true)
                : [];

            // Actividades seleccionadas
            $actividadesEconomicasSeleccionadas = $request->input('actividad_economica_seleccionados_mod', '');
            $actividadesEconomicasSeleccionadasArray = $actividadesEconomicasSeleccionadas
                ? array_map('intval', explode(',', $actividadesEconomicasSeleccionadas))
                : [];

            if (empty($actividadesEconomicasSeleccionadasArray)) {
                Log::error('Debe seleccionar al menos una actividad económica');
                return response()->json(['error' => 'Debe seleccionar al menos una actividad económica'], 422);
            }

            // Cada actividad debe pertenecer a la cámara
            foreach ($actividadesEconomicasSeleccionadasArray as $actividadId) {
                if (!in_array($actividadId, $actividadesEconomicasCamara, true)) {
                    Log::error('Actividad económica no pertenece a la cámara', [
                        'actividad' => $actividadId,
                        'camara' => $camaraHiddenId
                    ]);
                    return response()->json(['error' => 'El establecimiento tiene una actividad económica que no existe en la cámara'], 422);
                }
            }

            DB::beginTransaction();

            // Fechas
            $fecha_inicio_actividades = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_inicio_actividades_mod'))->format('Y-m-d');
            $fecha_cese_actividades = $request->input('fecha_cese_actividades_mod')
                ? \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_cese_actividades_mod'))->format('Y-m-d')
                : null;

            $fecha_reinicio_actividades = $request->input('fecha_reinicio_actividades_mod')
                ? \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_reinicio_actividades_mod'))->format('Y-m-d')
                : null;

            // Update
            $establecimiento->update([
                'nombre_comercial'        => strtoupper($request->input('nombre_comercial_mod')),
                'id_pais'                 => $request->input('pais_mod'),
                'id_provincia'            => $request->input('provincia_mod'),
                'id_canton'               => $request->input('canton_mod'),
                'id_parroquia'            => $request->input('parroquia_mod'),
                'calle'                   => strtoupper($request->input('calle_mod')),
                'manzana'                 => strtoupper($request->input('manzana_mod')),
                'numero'                  => strtoupper($request->input('numero_mod')),
                'interseccion'            => strtoupper($request->input('interseccion_mod')),
                'referencia'              => strtoupper($request->input('referencia_mod')),
                'correo'                  => strtoupper($request->input('correo_mod')),
                'telefono1'               => strtoupper($request->input('telefono1_mod')),
                'telefono2'               => strtoupper($request->input('telefono2_mod')),
                'telefono3'               => strtoupper($request->input('telefono3_mod')),
                'nombres_contacto'        => strtoupper($request->input('nombres_contacto_mod')),
                'apellidos_contacto'      => strtoupper($request->input('apellidos_contacto_mod')),
                'telefono_contacto'       => strtoupper($request->input('telefono_contacto_mod')),
                'email_contacto'          => strtoupper($request->input('email_contacto_mod')),
                'fecha_inicio_actividades' => $fecha_inicio_actividades,
                'fecha_cese_actividades'  => $fecha_cese_actividades,
                'fecha_reinicio_actividades' => $fecha_reinicio_actividades,
                'actividades_economicas'  => json_encode($actividadesEconomicasSeleccionadasArray),
                'estado'                  => $request->input('estado_mod'),
            ]);

            DB::commit();

            return response()->json([
                'response' => ['msg' => "Registro modificado"],
            ], 201);
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error($e);
            DB::rollBack();
            return response()->json(['error' => 'Error al modificar el establecimiento: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            Log::error($e);
            DB::rollBack();
            return response()->json(['error' => 'Error al modificar el establecimiento: ' . $e->getMessage()], 500);
        }
    }

    //Esta version elimina definitivamente el registro
    // public function eliminar_establecimiento(int $id) 
    // {
    //     $establecimiento = Establecimiento::findOrFail($id);

    //     // 🔒 Policy: solo puede eliminar quien esté autorizado
    //     $this->authorize('delete', $establecimiento);

    //     try {
    //         DB::transaction(function () use ($establecimiento) {
    //             // Si necesitas borrar dependencias, hazlo aquí antes del delete.
    //             $establecimiento->delete();
    //         });

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Registro eliminado correctamente.'
    //         ]);
    //     } catch (\Throwable $e) {
    //         report($e);
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'No se pudo eliminar el establecimiento.'
    //         ], 500);
    //     }
    // }

    public function eliminar_establecimiento(int $id)
    {
        $establecimiento = Establecimiento::findOrFail($id);

        // Policy: autorización para “eliminar”
        $this->authorize('delete', $establecimiento);

        // Si ya está “eliminado” evita trabajo innecesario
        if ((int) $establecimiento->estado === 0) {
            return response()->json([
                'success' => true,
                'message' => 'El establecimiento ya se encontraba eliminado.',
            ]);
        }

        try {
            DB::transaction(function () use ($establecimiento) {
                $establecimiento->update([
                    'estado' => 0, // ← soft delete por estado
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Establecimiento eliminado correctamente.',
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el establecimiento.',
            ], 500);
        }
    }
}
