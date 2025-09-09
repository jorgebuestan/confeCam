<?php

namespace App\Http\Controllers;

use App\Models\TipoRegimen;
use App\Models\TipoIdentificacion;
use App\Models\Pais;
use App\Models\Provincia;
use App\Models\Canton;
use App\Models\DatoTributarioSocio;
use App\Models\Parroquia;
use App\Models\Socio;
use App\Models\TipoPersoneria;
use App\Models\SolicitudSocio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Models\LogActivity;
use App\Models\ActividadEconomica;
use App\Models\EstablecimientoSocio;
use App\Models\Camara;
use Illuminate\Support\Facades\Gate;

use Illuminate\Support\Str;

class SocioController extends Controller
{
    public function maestro_socios()
    {
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = auth()->user();
        $this->authorize('viewAny', Socio::class);

        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // Cámaras visibles para el usuario
        if ($puedeVerTodas) {
            $camaras = Camara::orderBy('razon_social')->pluck('razon_social', 'id');
        } else {
            $ids = $this->userCamaraIds($user);
            $camaras = $ids->isNotEmpty()
                ? Camara::whereIn('id', $ids)->orderBy('razon_social')->pluck('razon_social', 'id')
                : collect();
        }

        // Preselección si solo hay una
        $id_camara = $camaras->count() === 1 ? (string) $camaras->keys()->first() : '';

        // ===== TU LÓGICA ORIGINAL =====
        $regimenes = TipoRegimen::pluck('nombre', 'id');
        $paises = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias = Provincia::where('id_pais', 57)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $cantones = Canton::where('id_pais', 57)->where('id_provincia', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $parroquias = Parroquia::where('id_pais', 57)->where('id_provincia', 2)->where('id_canton', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $tipo_identificacion = TipoIdentificacion::where('descripcion', '!=', 'RUC')->pluck('descripcion', 'id');
        $actividadesEconomicas = ActividadEconomica::pluck('descripcion', 'id');
        $tiposPersoneria = TipoPersoneria::pluck('descripcion', 'id');

        $provinciaDefault = Provincia::find(1);
        if ($provinciaDefault) {
            $provincias->put($provinciaDefault->id, $provinciaDefault->nombre);
        }

        $cantonDefault = Canton::find(1);
        if ($cantonDefault) {
            $cantones->put($cantonDefault->id, $cantonDefault->nombre);
        }

        $parroquiaDefault = Canton::find(1);
        if ($parroquiaDefault) {
            $parroquias->put($parroquiaDefault->id, $parroquiaDefault->nombre);
        }
        // ===== FIN LÓGICA ORIGINAL =====

        return view('administrador.socios.maestro_socios', compact(
            'regimenes',
            'paises',
            'provincias',
            'cantones',
            'parroquias',
            'tiposPersoneria',
            'tipo_identificacion',
            'actividadesEconomicas',
            'camaras',
            'id_camara'
        ));
    }

    /** @return \Illuminate\Support\Collection<int,int> */
    private function userCamaraIds($user)
    {
        $ids = collect();
        if (!empty($user->camara_id)) {
            $ids->push((int)$user->camara_id);
        }
        if (!empty($user->id_camara)) {
            $ids->push((int)$user->id_camara);
        }
        if (method_exists($user, 'camaras')) {
            $ids = $ids->merge($user->camaras()->pluck('camaras.id'));
        }
        return $ids->unique()->filter()->values();
    }


    public function obtener_listado_socios(Request $request)
    {
        try {
            /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
            $user = auth()->user();
            $this->authorize('viewAny', Socio::class);

            $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');
            $accesibles = $this->userCamaraIds($user); // Collection<int>

            $columns = [
                0 => 'socios.id',
                1 => 'socios.razon_social',
            ];

            // ===== Base: relaciones + JOIN pivot para scoping =====
            $base = Socio::with([
                'tipo_identificacion',
                'tipo_persona',
                'tipo_personeria',
                'datos_tributarios.provincia',
                'datos_tributarios.pais',
                'datos_tributarios.canton',
                'datos_tributarios.parroquia',
            ])
                ->whereIn('socios.estado', [1, 2])
                ->join('camaras_socios as cs', 'cs.id_socio', '=', 'socios.id')
                ->select('socios.*')
                ->distinct();

            // Scope por cámaras accesibles (si NO puede ver todas)
            if (!$puedeVerTodas) {
                $base->whereIn('cs.id_camara', $accesibles->all());
            }

            // Filtro explícito por cámara desde el front (opcional pero recomendado)
            if ($request->filled('id_camara')) {
                $idCam = (int) $request->input('id_camara');
                $this->authorize('viewByCamaraId', [Socio::class, $idCam]);
                $base->where('cs.id_camara', $idCam);
            }

            // Totales antes del search
            $recordsTotal = (clone $base)->count('socios.id');

            // ===== Search agrupado correctamente =====
            if ($search = $request->input('search.value')) {
                $search = trim($search);
                $formattedSearch = $search;

                try {
                    $d = Carbon::createFromFormat('d/m/Y', $search);
                    $formattedSearch = $d->format('Y-m-d');
                } catch (\Throwable $e) { /* no date */
                }

                $base->where(function ($q) use ($formattedSearch, $search) {
                    $q->where('socios.identificacion', 'LIKE', "%{$formattedSearch}%")
                        ->orWhere('socios.razon_social', 'LIKE', "%{$formattedSearch}%");

                    if (Carbon::hasFormat($formattedSearch, 'Y-m-d')) {
                        $q->orWhereDate('socios.fecha_ingreso', '=', $formattedSearch);
                    }

                    $q->orWhereHas('tipo_personeria', function ($qq) use ($search) {
                        $qq->where('descripcion', 'LIKE', "%{$search}%");
                    });
                });
            }

            $recordsFiltered = (clone $base)->count('socios.id');

            // Orden
            $orderColumnIndex = $request->input('order.0.column', 0);
            $orderDir = $request->input('order.0.dir', 'asc');
            if (isset($columns[$orderColumnIndex])) {
                $base->orderBy($columns[$orderColumnIndex], $orderDir);
            }

            // Paginación
            $start  = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);
            $socios = $base->skip($start)->take($length)->get();

            // ===== Map con botones por permisos (fila a fila) =====
            $data = $socios->map(function ($socio) use ($user) {
                // Logs (tu misma lógica)
                $logSociosIns = LogActivity::with('user')->where('record_id', $socio->id)->where('table_name', 'socios')->where('action', 'insert')->get();
                $logSociosModSocios = LogActivity::with('user')->where('record_id', $socio->id)->where('table_name', 'socios')->where('action', 'update')->get();
                $logSociosModDatosTributarios = LogActivity::with('user')
                    ->where('table_name', 'datos_tributarios_socio')
                    ->whereIn('record_id', function ($query) use ($socio) {
                        $query->select('id')->from('datos_tributarios_socio')->where('id_socio', $socio->id);
                    })
                    ->where('action', 'update')->get();
                $logSociosMod = $logSociosModSocios->merge($logSociosModDatosTributarios);

                $logSociosIns = $logSociosIns->map(function ($log) {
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
                $logSociosMod = $logSociosMod->map(function ($log) {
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

                $logSocios = [
                    'insert' => $logSociosIns[0] ?? null,
                    'update' => $logSociosMod ?? null
                ];

                // Texto de estado (igual que tenías)
                $tipo_personeria = $socio->tipo_personeria->descripcion ?? '';
                $estado = "No aplica";
                if ($tipo_personeria != "NATURAL SIN RUC") {
                    if ($socio->estado == 1) $estado = '<span class="badge bg-success text-light">ACTIVO</span>';
                    if ($socio->estado == 2) $estado = '<span class="badge bg-danger text-light">INACTIVO</span>';
                }

                // Totales establecimientos (igual que tenías)
                $totalEstablecimientos = EstablecimientoSocio::where('id_socio', $socio->id)->count();
                $estado1 = EstablecimientoSocio::where('id_socio', $socio->id)->where('estado', 1)->count();
                $estado2 = EstablecimientoSocio::where('id_socio', $socio->id)->where('estado', 2)->count();
                $socioEstablecimientoArray = ['total' => $totalEstablecimientos, 'estado_1' => $estado1, 'estado_2' => $estado2];

                // ==== Permisos por fila (Policy) ====
                $canFiles  = Gate::forUser($user)->allows('accessFiles', $socio);
                $canEdit   = Gate::forUser($user)->allows('update', $socio);
                $canDelete = Gate::forUser($user)->allows('delete', $socio);

                $btns = '<div class="d-flex justify-content-center align-items-center flex-wrap gap-2">';
                if ($canFiles) {
                    $btns .= '<button type="button" class="btn btn-outline-primary btn-sm rounded-pill"'
                        .  ' title="Archivos" onclick="window.open(\'' . route('admin.documentos_socio', ['id' => $socio->id]) . '\', \'_blank\')">'
                        .  '&nbsp;<i class="fas fa-file"></i>&nbsp;</button>';
                }
                if ($canEdit) {
                    $btns .= '<button type="button" class="btn btn-outline-warning btn-sm rounded-pill edit-modal"'
                        .  ' title="Modificar" data-id="' . $socio->id . '">'
                        .  '&nbsp;<i class="fas fa-pen"></i>&nbsp;</button>';
                }
                if ($canDelete) {
                    $btns .= '<button type="button" class="btn btn-outline-danger btn-sm rounded-pill delete-socio"'
                        .  ' title="Eliminar" data-id="' . $socio->id . '">'
                        .  '&nbsp;<i class="fa fa-trash"></i>&nbsp;</button>';
                }
                $btns .= '</div>';

                $socio_arr = $socio->toArray();
                return array_merge($socio_arr, [
                    'logs' => $logSocios,
                    'fecha_ingreso' => Carbon::parse($socio->fecha_ingreso)->format('d/m/Y'),
                    'consecutivo' => $socio->numero_consecutivo,
                    'fecha_registro_mercantil' => Carbon::parse($socio->fecha_registro_mercantil)->format('d/m/Y'),
                    'fecha_vencimiento_nombramiento' => Carbon::parse($socio->fecha_vencimiento_nombramiento)->format('d/m/Y'),
                    'tipo_regimen' => $socio->datos_tributarios->tipo_regimen->id ?? '',
                    'fecha_registro_sri' => Carbon::parse($socio->datos_tributarios->fecha_registro_sri ?? '')->format('d/m/Y') ?? '',
                    'fecha_actualizacion_ruc' => Carbon::parse($socio->datos_tributarios->fecha_actualizacion_ruc ?? '')->format('d/m/Y') ?? '',
                    'fecha_constitucion' => Carbon::parse($socio->datos_tributarios->fecha_constitucion ?? '')->format('d/m/Y') ?? '',
                    'agente_retencion' => $socio->datos_tributarios->agente_retencion ?? '',
                    'contribuyente_especial' => $socio->datos_tributarios->contribuyente_especial ?? '',
                    'fecha_nacimiento' => Carbon::parse($socio->datos_tributarios->fecha_nacimiento ?? '')->format('d/m/Y') ?? '',
                    'id_provincia' => $socio->datos_tributarios->provincia->id ?? '',
                    'id_canton' => $socio->datos_tributarios->canton->id ?? '',
                    'id_parroquia' => $socio->datos_tributarios->parroquia->id ?? '',
                    'id_pais' => $socio->datos_tributarios->pais->id ?? '',
                    'calle' => $socio->datos_tributarios->calle ?? '',
                    'manzana' => $socio->datos_tributarios->manzana ?? '',
                    'numero' => $socio->datos_tributarios->numero ?? '',
                    'interseccion' => $socio->datos_tributarios->interseccion ?? '',
                    'referencia' => $socio->datos_tributarios->referencia ?? '',
                    'razon_social' => $socio->razon_social,
                    'tipo_personeria' => $tipo_personeria,
                    'identificacion' => $socio->identificacion,
                    'estado_sri' => $socio->datos_tributarios->estado_sri ?? '',
                    'estado' => $estado,
                    'establecimientos' => $socioEstablecimientoArray,
                    'btn' => $btns,
                ]);
            });

            return response()->json([
                "draw" => intval($request->input('draw')),
                "recordsTotal" => $recordsTotal,
                "recordsFiltered" => $recordsFiltered,
                "data" => $data,
            ]);
        } catch (\Throwable $th) {
            Log::error($th);
            return response()->json([
                'error' => $th->getMessage(),
                'message' => 'Error al obtener los socios',
            ], 500);
        }
    }

    public function precheck_identificacion(Request $request)
    {
        $request->validate([
            'identificacion' => 'required|string',
            'id_camara'      => 'nullable|integer|exists:camaras,id',
        ]);

        $ident = trim($request->input('identificacion'));
        $idCam = $request->integer('id_camara');

        $socio = Socio::where('identificacion', $ident)->first();

        if (!$socio) {
            return response()->json(['exists' => false]);
        }

        // Cám. donde ya está afiliado
        $camaras = DB::table('camaras')
            ->join('camaras_socios as cs', 'cs.id_camara', '=', 'camaras.id')
            ->where('cs.id_socio', $socio->id)
            ->pluck('camaras.razon_social', 'camaras.id');

        $yaEnCamara = false;
        if ($idCam) {
            $yaEnCamara = $camaras->keys()->contains($idCam);
        }

        return response()->json([
            'exists'          => true,
            'socio_id'        => $socio->id,
            'camaras_texto'   => $camaras->values()->implode(', '), // "Cámara A, Cámara B"
            'ya_en_camara'    => $yaEnCamara,
            'camaras_ids'     => $camaras->keys()->values(),
        ]);
    }



    public function registrar_socio(Request $request)
    {
        $storedFilePath = null;

        // ===== 1) Resolver cámara destino según permisos =====
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = auth()->user();
        $puedeVerTodas = $user->hasRole('Superadministrador') || $user->can('Camaras - Modulo - Ver Todas');

        // Para superadmin / ver todas: exige id_camara del form. Para el resto: usa su(s) cámara(s).
        if ($puedeVerTodas) {
            $idCamara = (int) $request->input('id_camara', 0);
            if ($idCamara <= 0) {
                return response()->json(['message' => 'Debe seleccionar una Cámara.'], 422);
            }
        } else {
            // tomar la primera cámara accesible del usuario
            $ids = $this->userCamaraIds($user);
            if ($ids->isEmpty()) {
                return response()->json(['message' => 'No tiene una Cámara asignada.'], 422);
            }
            $idCamara = (int) $ids->first();
        }

        // Autorizar creación en esa cámara
        $this->authorize('createInCamara', [Socio::class, $idCamara]);


        // === Vincular socio existente (sin crear uno nuevo) ===
        if ($request->boolean('vincular_existente') && $request->filled('socio_id')) {
            // ✅ ahora validamos fecha_ingreso
            $request->validate([
                'fecha_ingreso' => 'required|date_format:d/m/Y',
            ]);

            $socio = Socio::find($request->input('socio_id'));
            if (!$socio) {
                return response()->json(['message' => 'Socio no encontrado.'], 404);
            }

            $ya = DB::table('camaras_socios')
                ->where('id_camara', $idCamara)
                ->where('id_socio',  $socio->id)
                ->exists();

            if ($ya) {
                return response()->json(['message' => 'El socio ya está afiliado en esta cámara.'], 422);
            }

            // ✅ fecha_afiliacion = fecha_ingreso
            $fechaAf = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_ingreso'))->format('Y-m-d');

            DB::table('camaras_socios')->updateOrInsert(
                ['id_camara' => $idCamara, 'id_socio' => $socio->id],
                [
                    'id_camara'        => $idCamara,
                    'id_socio'         => $socio->id,
                    'fecha_afiliacion' => $fechaAf,
                    'estado'           => 1,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]
            );

            return response()->json([
                'message' => 'Socio vinculado a la cámara usando los datos existentes.',
                'id'      => $socio->id,
            ], 200);
        }



        try {
            // ===== 2) Validación (mantengo tu lógica, añado id_camara cuando aplica) =====
            $rulesBase = [
                // para todos exigimos fecha_ingreso y (si superadmin) id_camara válido
                'fecha_ingreso' => 'required|date_format:d/m/Y',
            ];
            if ($puedeVerTodas) {
                $rulesBase['id_camara'] = 'required|integer|exists:camaras,id';
            }

            if ($request->input('tipo_personeria') != 1) {
                if ($request->input('tipo_personeria') == 2) {
                    $validator = Validator::make($request->all(), array_merge($rulesBase, [
                        'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                        'tipo_personeria' => 'required|integer',
                        'identificacion' => 'required|string',
                        'razon_social' => 'required|string|max:255',
                        'cedula_representante' => 'required_if:tipo_personeria,3|nullable|string|max:13',
                        'nombre_representante' => 'required_if:tipo_personeria,3|nullable|string|max:255',
                        'apellido_representante' => 'required_if:tipo_personeria,3|nullable|string|max:255',
                        'telefono_representante' => 'required_if:tipo_personeria,3|nullable|string|max:15',
                        'correo_representante' => 'required_if:tipo_personeria,3|nullable|email|max:255',
                        'fecha_registro_mercantil' => 'required_if:tipo_personeria,3|nullable|date_format:d/m/Y',
                        'vencimiento_nombramiento' => 'required_if:tipo_personeria,3|nullable|date_format:d/m/Y',
                        'correo' => 'required_if:tipo_personeria,2|nullable|email|max:255',
                        'telefono' => 'required_if:tipo_personeria,2|nullable|string|max:15',
                        'tipo_regimen' => 'required|integer',
                        'fecha_registro_sri' => 'required|date_format:d/m/Y',
                        'fecha_actualizacion_ruc' => 'required|date_format:d/m/Y',
                        'agente_retencion' => 'required|integer',
                        'contribuyente_especial' => 'required|integer',
                        'fecha_nacimiento' => 'required_if:tipo_personeria,2|nullable|date_format:d/m/Y',
                        'pais' => 'required|integer',
                        'provincia' => 'required|integer',
                        'canton' => 'required|integer',
                        'parroquia' => 'required|integer',
                        'calle' => 'required|string|max:255',
                        'manzana' => 'required|string|max:255',
                        'numero' => 'required|string|max:255',
                        'interseccion' => 'required|string|max:255',
                        'referencia' => 'required|string|max:255',
                        'hiddenSelectedItems' => 'required|string|max:255',
                    ]));
                } else {
                    $validator = Validator::make($request->all(), array_merge($rulesBase, [
                        'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                        'tipo_personeria' => 'required|integer',
                        'identificacion' => 'required|string',
                        'razon_social' => 'required|string|max:255',
                        'cedula_representante' => 'required_if:tipo_personeria,3|nullable|string|max:13',
                        'nombre_representante' => 'required_if:tipo_personeria,3|nullable|string|max:255',
                        'apellido_representante' => 'required_if:tipo_personeria,3|nullable|string|max:255',
                        'telefono_representante' => 'required_if:tipo_personeria,3|nullable|string|max:15',
                        'correo_representante' => 'required_if:tipo_personeria,3|nullable|email|max:255',
                        'fecha_registro_mercantil' => 'required_if:tipo_personeria,3|nullable|date_format:d/m/Y',
                        'vencimiento_nombramiento' => 'required_if:tipo_personeria,3|nullable|date_format:d/m/Y',
                        'correo' => 'required_if:tipo_personeria,2|nullable|email|max:255',
                        'telefono' => 'required_if:tipo_personeria,2|nullable|string|max:15',
                        'tipo_regimen' => 'required|integer',
                        'fecha_registro_sri' => 'required|date_format:d/m/Y',
                        'fecha_actualizacion_ruc' => 'required|date_format:d/m/Y',
                        'fecha_constitucion' => 'required|date_format:d/m/Y',
                        'agente_retencion' => 'required|integer',
                        'contribuyente_especial' => 'required|integer',
                        'fecha_nacimiento' => 'required_if:tipo_personeria,2|nullable|date_format:d/m/Y',
                        'pais' => 'required|integer',
                        'provincia' => 'required|integer',
                        'canton' => 'required|integer',
                        'parroquia' => 'required|integer',
                        'calle' => 'required|string|max:255',
                        'manzana' => 'required|string|max:255',
                        'numero' => 'required|string|max:255',
                        'interseccion' => 'required|string|max:255',
                        'referencia' => 'required|string|max:255',
                        'hiddenSelectedItems' => 'required|string|max:255',
                    ]));
                }
            } else {
                $validator = Validator::make($request->all(), array_merge($rulesBase, [
                    'tipo_identificacion' => 'required|integer',
                    'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                    'tipo_personeria' => 'required|integer',
                    'identificacion_sin_ruc' => 'required|string',
                    'razon_social_nombre' => 'required|string|max:255',
                ]));
            }

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }

            $data = $validator->validated();

            DB::beginTransaction();

            // ===== 3) Unicidad básica =====
            $identi = $request->input('tipo_personeria') != 1 ? $data['identificacion'] : $data['identificacion_sin_ruc'];
            $razon_social = $request->input('tipo_personeria') != 1 ? ($data['razon_social'] ?? '') : ($data['razon_social_nombre'] ?? '');

            $socioExiste = Socio::where(function ($q) use ($identi, $razon_social) {
                $q->where('identificacion', $identi)
                    ->orWhere('razon_social', $razon_social);
            })->first();

            if ($socioExiste) {
                return response()->json(['message' => 'El socio con estos datos ya existe en el sistema.'], 422);
            }

            // ===== 4) Foto =====
            $rutaFoto = '';
            if ($request->hasFile('foto')) {
                $archivoFoto = $request->file('foto');
                $nombreArchivo = $identi . '.' . $archivoFoto->getClientOriginalExtension();
                $storedFilePath = "fotos_socios/{$identi}/{$nombreArchivo}";
                $rutaFoto = $storedFilePath;
                $archivoFoto->storeAs("fotos_socios/{$identi}", $nombreArchivo, 'public');
            }

            // ===== 5) Fechas =====
            $fecha_ingreso = Carbon::createFromFormat('d/m/Y', $data['fecha_ingreso'])->format('Y-m-d');

            $numero_consecutivo = Socio::count() + 1;

            $fmtOrNull = function ($v) {
                return ($v && Carbon::hasFormat($v, 'd/m/Y'))
                    ? Carbon::createFromFormat('d/m/Y', $v)->format('Y-m-d')
                    : null;
            };

            // normaliza campos variables
            $data['fecha_registro_mercantil']   = $fmtOrNull($data['fecha_registro_mercantil']   ?? null);
            $data['vencimiento_nombramiento']   = $fmtOrNull($data['vencimiento_nombramiento']   ?? null);
            $data['fecha_registro_sri']         = $fmtOrNull($data['fecha_registro_sri']         ?? null);
            $data['fecha_actualizacion_ruc']    = $fmtOrNull($data['fecha_actualizacion_ruc']    ?? null);
            $data['fecha_constitucion']         = $fmtOrNull($data['fecha_constitucion']         ?? null);
            if (($data['tipo_personeria'] ?? null) == 2) { // NATURAL CON RUC
                $data['fecha_nacimiento'] = $fmtOrNull($data['fecha_nacimiento'] ?? null);
            }

            // ===== 6) Crear Socio (mantengo tu payload) =====
            if ($request->input('tipo_personeria') != 1) {
                $socio = Socio::create([
                    'logo' => $rutaFoto,
                    'numero_consecutivo' => $numero_consecutivo,
                    'fecha_ingreso' => $fecha_ingreso,
                    'id_tipo_persona' => 1,
                    'id_tipo_personeria' => $data['tipo_personeria'],
                    'id_tipo_identificacion' => 1,
                    'identificacion' => $data['identificacion'],
                    'razon_social' => $data['razon_social'] ?? null,
                    'correo' => $data['correo'] ?? null,
                    'telefono' => $data['telefono'] ?? null,
                    'cedula_representante_legal' => $data['cedula_representante'] ?? null,
                    'nombres_representante_legal' => $data['nombre_representante'] ?? null,
                    'apellidos_representante_legal' => $data['apellido_representante'] ?? null,
                    'telefono_representante_legal' => $data['telefono_representante'] ?? null,
                    'correo_representante_legal' => $data['correo_representante'] ?? null,
                    'fecha_registro_mercantil' => $data['fecha_registro_mercantil'],
                    'fecha_vencimiento_nombramiento' => $data['vencimiento_nombramiento'],
                    'fecha_desafiliacion' => null,
                    'motivo_desafiliacion' => null,
                    'estado' => 1,
                ]);

                if (!$socio) throw new \Exception("Error al crear el socio");

                // actividades económicas
                $actividadesEconomicasSeleccionadasArray = [];
                if (!empty($data['hiddenSelectedItems'])) {
                    $actividadesEconomicasSeleccionadasArray = array_map('intval', explode(',', $data['hiddenSelectedItems']));
                }

                DatoTributarioSocio::create([
                    'id_socio' => $socio->id,
                    'estado_sri' => 1,
                    'id_tipo_regimen' => $data['tipo_regimen'],
                    'fecha_registro_sri' => $data['fecha_registro_sri'],
                    'fecha_actualizacion_ruc' => $data['fecha_actualizacion_ruc'],
                    'fecha_constitucion' => $data['fecha_constitucion'],
                    'fecha_nacimiento' => $data['fecha_nacimiento'] ?? null,
                    'agente_retencion' => $data['agente_retencion'],
                    'contribuyente_especial' => $data['contribuyente_especial'],
                    'id_pais' => $data['pais'],
                    'id_provincia' => $data['provincia'],
                    'id_canton' => $data['canton'],
                    'id_parroquia' => $data['parroquia'],
                    'calle' => $data['calle'],
                    'manzana' => $data['manzana'],
                    'numero' => $data['numero'],
                    'interseccion' => $data['interseccion'] ?? null,
                    'referencia' => $data['referencia'] ?? null,
                    'actividades_economicas' => json_encode($actividadesEconomicasSeleccionadasArray),
                ]);
            } else {
                // NATURAL SIN RUC
                $socio = Socio::create([
                    'logo' => $rutaFoto,
                    'numero_consecutivo' => $numero_consecutivo,
                    'fecha_ingreso' => $fecha_ingreso,
                    'id_tipo_persona' => 1,
                    'id_tipo_personeria' => $data['tipo_personeria'],
                    'id_tipo_identificacion' => $data['tipo_identificacion'],
                    'identificacion' => $data['identificacion_sin_ruc'],
                    'razon_social' => $data['razon_social_nombre'] ?? null,
                    'correo' => $data['correo'] ?? null,
                    'telefono' => $data['telefono'] ?? null,
                    'cedula_representante_legal' => $data['cedula_representante'] ?? null,
                    'nombres_representante_legal' => $data['nombre_representante'] ?? null,
                    'apellidos_representante_legal' => $data['apellido_representante'] ?? null,
                    'telefono_representante_legal' => $data['telefono_representante'] ?? null,
                    'correo_representante_legal' => $data['correo_representante'] ?? null,
                    'fecha_registro_mercantil' => $data['fecha_registro_mercantil'] ?? null,
                    'fecha_vencimiento_nombramiento' => $data['vencimiento_nombramiento'] ?? null,
                    'fecha_desafiliacion' => null,
                    'motivo_desafiliacion' => null,
                    'estado' => 1,
                ]);
            }

            // ===== 7) Vincular en pivote camaras_socios =====
            // (si tu tabla tiene columnas extra NOT NULL, añade valores aquí según tu esquema)
            DB::table('camaras_socios')->updateOrInsert(
                ['id_camara' => $idCamara, 'id_socio' => $socio->id],
                [
                    'id_camara'        => $idCamara,
                    'id_socio'         => $socio->id,
                    'fecha_afiliacion' => $fecha_ingreso, 
                    'estado'           => 1,               
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]
            );

            DB::commit();

            return response()->json([
                'message' => 'Socio registrado correctamente',
                'id' => $socio->id,
            ], 200);
        } catch (\Throwable $th) {
            Log::error($th);
            DB::rollBack();

            if ($storedFilePath && Storage::disk('public')->exists($storedFilePath)) {
                Storage::disk('public')->delete($storedFilePath);
            }

            return response()->json(
                ['error' => $th->getMessage(), 'message' => 'Error al registrar el socio'],
                500
            );
        }
    }


    public function modificar_socio(Request $request)
    {
        $storedFilePath = null;
        $contents = null; // Inicialización de la variable $contents
        try {
            if ($request->input('tipo_personeria') != 1) {

                if ($request->input('tipo_personeria') == 2) {
                    $validator = Validator::make($request->all(), [
                        'fecha_ingreso' => 'required|date_format:d/m/Y',
                        'tipo_identificacion' => 'nullable|integer',
                        'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                        'tipo_personeria' => 'required|integer',
                        'identificacion' => 'required|string',
                        'razon_social' => 'required|string|max:255',
                        'cedula_representante' => 'required_if:tipo_personeria,3|nullable|string|max:13',
                        'nombre_representante' => 'required_if:tipo_personeria,3|nullable|string|max:255',
                        'apellido_representante' => 'required_if:tipo_personeria,3|nullable|string|max:255',
                        'telefono_representante' => 'required_if:tipo_personeria,3|nullable|string|max:15',
                        'correo_representante' => 'required_if:tipo_personeria,3|nullable|email|max:255',
                        'fecha_registro_mercantil' => 'required_if:tipo_personeria,3|nullable|date_format:d/m/Y',
                        'vencimiento_nombramiento' => 'required_if:tipo_personeria,3|nullable|date_format:d/m/Y',
                        'correo' => 'required_if:tipo_personeria,2|nullable|email|max:255',
                        'telefono' => 'required_if:tipo_personeria,2|nullable|string|max:15',
                        'tipo_regimen' => 'required|integer',
                        'fecha_registro_sri' => 'required|date_format:d/m/Y',
                        'fecha_actualizacion_ruc' => 'required|date_format:d/m/Y',
                        'agente_retencion' => 'required|integer',
                        'contribuyente_especial' => 'required|integer',
                        'fecha_nacimiento' => 'required_if:tipo_personeria,2|nullable|date_format:d/m/Y',
                        'pais' => 'required|integer',
                        'provincia' => 'required|integer',
                        'canton' => 'required|integer',
                        'parroquia' => 'required|integer',
                        'calle' => 'required|string|max:255',
                        'manzana' => 'required|string|max:255',
                        'numero' => 'required|string|max:255',
                        'interseccion' => 'required|string|max:255',
                        'referencia' => 'required|string|max:255',
                        'hiddenSelectedItems' => 'required|string|max:255',
                    ]);
                } else {
                    $validator = Validator::make($request->all(), [
                        'fecha_ingreso' => 'required|date_format:d/m/Y',
                        'tipo_identificacion' => 'nullable|integer',
                        'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                        'tipo_personeria' => 'required|integer',
                        'identificacion' => 'required|string',
                        'razon_social' => 'required|string|max:255',
                        'cedula_representante' => 'required_if:tipo_personeria,3|nullable|string|max:13',
                        'nombre_representante' => 'required_if:tipo_personeria,3|nullable|string|max:255',
                        'apellido_representante' => 'required_if:tipo_personeria,3|nullable|string|max:255',
                        'telefono_representante' => 'required_if:tipo_personeria,3|nullable|string|max:15',
                        'correo_representante' => 'required_if:tipo_personeria,3|nullable|email|max:255',
                        'fecha_registro_mercantil' => 'required_if:tipo_personeria,3|nullable|date_format:d/m/Y',
                        'vencimiento_nombramiento' => 'required_if:tipo_personeria,3|nullable|date_format:d/m/Y',
                        'correo' => 'required_if:tipo_personeria,2|nullable|email|max:255',
                        'telefono' => 'required_if:tipo_personeria,2|nullable|string|max:15',
                        'tipo_regimen' => 'required|integer',
                        'fecha_registro_sri' => 'required|date_format:d/m/Y',
                        'fecha_actualizacion_ruc' => 'required|date_format:d/m/Y',
                        'fecha_constitucion' => 'required|date_format:d/m/Y',
                        'agente_retencion' => 'required|integer',
                        'contribuyente_especial' => 'required|integer',
                        'fecha_nacimiento' => 'required_if:tipo_personeria,2|nullable|date_format:d/m/Y',
                        'pais' => 'required|integer',
                        'provincia' => 'required|integer',
                        'canton' => 'required|integer',
                        'parroquia' => 'required|integer',
                        'calle' => 'required|string|max:255',
                        'manzana' => 'required|string|max:255',
                        'numero' => 'required|string|max:255',
                        'interseccion' => 'required|string|max:255',
                        'referencia' => 'required|string|max:255',
                        'hiddenSelectedItems' => 'required|string|max:255',
                    ]);
                }
            } else {

                //return($request['tipo_identificacion']);
                $validator = Validator::make($request->all(), [
                    'fecha_ingreso' => 'required|date_format:d/m/Y',
                    'tipo_identificacion' => 'required|integer',
                    'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                    'tipo_personeria' => 'required|integer',
                    'identificacion_sin_ruc' => 'required|string',
                    'razon_social_nombre' => 'required|string|max:255'
                ]);
            }

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }
            $data = $validator->validated();
            DB::beginTransaction();
            $socioId = $request->socio_id;
            $socioId = intval($socioId);

            $socio = Socio::find($socioId);
            if (!$socio) {
                return response()->json(['message' => 'Socio no encontrado.'], 404);
            }

            $identi = "";
            $razon_social = "";
            if ($request->input('tipo_personeria') != 1) {
                $identi = $data['identificacion'];
                $razon_social = $data['razon_social'];
            } else {
                $identi = $data['identificacion_sin_ruc'];
                $razon_social = $data['razon_social_nombre'];
            }

            $socioExiste = Socio::where(function ($query) use ($data, $socioId, $identi, $razon_social) {
                $query->where('identificacion', $identi)
                    ->orWhere('razon_social', $razon_social);
            })->where('id', '!=', $socioId)->count();
            if ($socioExiste > 0) {
                return response()->json(['message' => 'Existe un socio con estos datos en el sistema.'], 422);
            }
            $fecha_ingreso = Carbon::createFromFormat('d/m/Y', $data['fecha_ingreso'])->format('Y-m-d');
            $rutaFoto = null;
            $contents = Storage::disk('public')->get($socio->logo);


            if ($request->hasFile('foto')) {
                $archivoFoto = $request->file('foto');
                $nombreArchivo = $identi . '.' . $archivoFoto->getClientOriginalExtension();

                $storedFilePath = "fotos_socios/" . $identi . "/" . $nombreArchivo;
                $rutaFoto = $storedFilePath;

                // Guardar la foto en el disco público
                $archivoFoto->storeAs("fotos_socios/" . $identi, $nombreArchivo, 'public');
            } else {
                // Intentar leer el logo existente
                if ($socio->logo && Storage::disk('public')->exists($socio->logo)) {
                    $contents = Storage::disk('public')->get($socio->logo);
                }
            }

            if (!isset($data['fecha_registro_mercantil'])) {
                $data['fecha_registro_mercantil'] = null;
            } else {
                $data['fecha_registro_mercantil'] = Carbon::createFromFormat('d/m/Y', $data['fecha_registro_mercantil'])->format('Y-m-d');
            }

            if (!isset($data['vencimiento_nombramiento'])) {
                $data['vencimiento_nombramiento'] = null;
            } else {
                $data['vencimiento_nombramiento'] = Carbon::createFromFormat('d/m/Y', $data['vencimiento_nombramiento'])->format('Y-m-d');
            }


            if ($data['tipo_personeria'] == 2) {
                $data['cedula_representante'] = null;
                $data['nombre_representante'] = null;
                $data['apellido_representante'] = null;
                $data['telefono_representante'] = null;
                $data['correo_representante'] = null;
                $data['fecha_registro_mercantil'] = null;
                $data['vencimiento_nombramiento'] = null;
                $data['fecha_nacimiento'] = Carbon::createFromFormat('d/m/Y', $data['fecha_nacimiento'])->format('Y-m-d');
            } else if ($data['tipo_personeria'] == 3) {
                $data['fecha_nacimiento'] = null;
            }
            $data['foto'] = $rutaFoto ?? $socio->foto;

            if (!isset($rutaFoto)) {
                $rutaFoto = $socio->foto;
            }
            //return("Fecha nacimiento". $data['fecha_nacimiento']);


            if ($data['tipo_personeria'] != 1) {

                // Función para validar formato de fecha
                function validarFecha($fecha, $formato = 'd/m/Y')
                {
                    return $fecha && Carbon::hasFormat($fecha, $formato);
                }

                // Actualización del socio
                $socio->update([
                    'logo' => $rutaFoto ?? '',
                    'fecha_ingreso' => $fecha_ingreso,
                    'id_tipo_persona' => 1,
                    'id_tipo_personeria' => $data['tipo_personeria'],
                    'id_tipo_identificacion' => 1,
                    'identificacion' => $data['identificacion'],
                    'razon_social' => $data['razon_social'] ?? null,
                    'correo' => $data['correo'] ?? null,
                    'telefono' => $data['telefono'] ?? null,
                    'cedula_representante_legal' => $data['cedula_representante'] ?? null,
                    'nombres_representante_legal' => $data['nombre_representante'] ?? null,
                    'apellidos_representante_legal' => $data['apellido_representante'] ?? null,
                    'telefono_representante_legal' => $data['telefono_representante'] ?? null,
                    'correo_representante_legal' => $data['correo_representante'] ?? null,
                    'fecha_registro_mercantil' => validarFecha($data['fecha_registro_mercantil'])
                        ? Carbon::createFromFormat('d/m/Y', $data['fecha_registro_mercantil'])->format('Y-m-d')
                        : null,
                    'fecha_vencimiento_nombramiento' => validarFecha($data['vencimiento_nombramiento'])
                        ? Carbon::createFromFormat('d/m/Y', $data['vencimiento_nombramiento'])->format('Y-m-d')
                        : null,
                    'fecha_desafiliacion' => null,
                    'motivo_desafiliacion' => null,
                    'estado' => 1,
                ]);

                $actividadesEconomicasSeleccionadas = $data['hiddenSelectedItems'];
                // Convertir la cadena en un array (si no está vacío)
                $actividadesEconomicasSeleccionadasArray = $actividadesEconomicasSeleccionadas ? array_map('intval', explode(',', $actividadesEconomicasSeleccionadas)) : [];


                // Actualización o creación de los datos tributarios
                $datosTributarios = DatoTributarioSocio::updateOrCreate(
                    ['id_socio' => $socioId], // Condición de búsqueda (en este caso, el id_socio)
                    [
                        'id_socio' => $socio->id,
                        'estado_sri' => 1,
                        'id_tipo_regimen' => $data['tipo_regimen'],
                        'fecha_registro_sri' => validarFecha($data['fecha_registro_sri'])
                            ? Carbon::createFromFormat('d/m/Y', $data['fecha_registro_sri'])->format('Y-m-d')
                            : null,
                        'fecha_actualizacion_ruc' => validarFecha($data['fecha_actualizacion_ruc'])
                            ? Carbon::createFromFormat('d/m/Y', $data['fecha_actualizacion_ruc'])->format('Y-m-d')
                            : null,
                        'fecha_constitucion' => array_key_exists('fecha_constitucion', $data) && validarFecha($data['fecha_constitucion'])
                            ? Carbon::createFromFormat('d/m/Y', $data['fecha_constitucion'])->format('Y-m-d')
                            : null,
                        'fecha_nacimiento' =>  $data['fecha_nacimiento'],
                        'agente_retencion' => $data['agente_retencion'],
                        'contribuyente_especial' => $data['contribuyente_especial'],
                        'id_pais' => $data['pais'] ?? null,
                        'id_provincia' => $data['provincia'] ?? null,
                        'id_canton' => $data['canton'] ?? null,
                        'id_parroquia' => $data['parroquia'] ?? null,
                        'calle' => $data['calle'],
                        'manzana' => $data['manzana'],
                        'numero' => $data['numero'],
                        'interseccion' => $data['interseccion'] ?? null,
                        'referencia' => $data['referencia'] ?? null,
                        'actividades_economicas' =>  json_encode($actividadesEconomicasSeleccionadasArray)
                    ]
                );
            } else {

                $socio->update([
                    'logo' => $rutaFoto ?? '',
                    'fecha_ingreso' => $fecha_ingreso,
                    'id_tipo_persona' => 1,
                    'id_tipo_personeria' => $data['tipo_personeria'],
                    'id_tipo_identificacion' => $data['tipo_identificacion'],
                    'identificacion' => $data['identificacion_sin_ruc'],
                    'razon_social' => $data['razon_social_nombre'] ?? null,
                    'correo' => $data['correo'] ?? null,
                    'telefono' => $data['telefono'] ?? null,
                    'cedula_representante_legal' => $data['cedula_representante'] ?? null,
                    'nombres_representante_legal' => $data['nombre_representante'] ?? null,
                    'apellidos_representante_legal' => $data['apellido_representante'] ?? null,
                    'telefono_representante_legal' => $data['telefono_representante'] ?? null,
                    'correo_representante_legal' => $data['correo_representante'] ?? null,
                    'fecha_registro_mercantil' => $data['fecha_registro_mercantil'] ?? null,
                    'fecha_vencimiento_nombramiento' => $data['vencimiento_nombramiento'] ?? null,
                    'fecha_desafiliacion' => null,
                    'motivo_desafiliacion' => null,
                    'estado' => 1,
                ]);
            }

            DB::commit();
            return response()->json([
                'message' => 'Socio actualizado correctamente',
            ], 200);
        } catch (\Throwable $th) {
            Log::error($th);
            DB::rollBack();
         
            if ($contents && $storedFilePath && Storage::disk('public')->exists($storedFilePath)) {
                Storage::disk('public')->put($storedFilePath, $contents);
            }
            return response()->json(
                [
                    'error' => $th->getMessage(),
                    'message' => 'Error al modificar el socio',
                ],
                500,
            );
        }
    }


    public function eliminar_socio(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'socio_id' => 'required|integer',
                'motivo' => 'required|string|max:255',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }
            $data = $validator->validated();
            DB::beginTransaction();

            $socioId = $data['socio_id'];
            $motivo = $data['motivo'];
            $socio = Socio::find($socioId);

            if (!$socio) {
                return response()->json(['message' => 'Socio no encontrado.'], 404);
            }

            $socio->estado = 0;
            $socio->fecha_desafiliacion = Carbon::now();
            $socio->motivo_desafiliacion = $motivo;
            $socio->save();
            DB::commit();

            return response()->json(['message' => 'Socio eliminado correctamente.'], 200);
        } catch (\Throwable $th) {
            Log::error($th);
            DB::rollBack();
            return response()->json(
                [
                    'error' => $th->getMessage(),
                    'message' => 'Error al eliminar el socio',
                ],
                500
            );
        }
    }

    public function get_socios()
    {
        // Obtiene todos los socios
        $socios = Socio::all();

        // Retorna los socios como JSON
        return response()->json([
            'success' => true,
            'data' => $socios
        ], 200);
    }

    public function formulario_ingreso(Request $request)
    {
        // Validar los campos
        $request->validate([
            'file1' => 'required|string', // Base64 del primer archivo
            'file2' => 'required|string', // Base64 del segundo archivo (opcional)
            'file3' => 'nullable|string', // Base64 del segundo archivo (opcional)
            'file4' => 'nullable|string', // Base64 del segundo archivo (opcional)
            'name1' => 'required|string', // Nombre del primer archivo
            'name2' => 'required|string', // Nombre del segundo archivo (opcional)
            'name3' => 'nullable|string', // Nombre del segundo archivo (opcional)
            'name4' => 'nullable|string', // Nombre del segundo archivo (opcional)
            'type1' => 'required|in:pdf,docx', // Tipo del primer archivo
            'type2' => 'required|in:pdf,docx', // Tipo del segundo archivo (opcional)
            'type3' => 'nullable|in:pdf,docx', // Tipo del segundo archivo (opcional)
            'type4' => 'nullable|in:pdf,docx', // Tipo del segundo archivo (opcional)
            'tipo_personeria' => 'required|in:1,2,3', // Debe ser 1, 2 o 3
            'tipo_identificacion' => 'required|in:1,2,3,4', // Debe ser 1 o 2 o 3 o 4
            'cedula_ruc' => [
                'required',
                'regex:/^\d{10}|\d{13}$/', // Solo acepta 10 o 13 dígitos
            ],
            'razon_social' => 'required|string',
            'correo' => 'nullable|email', // Campo no obligatorio, puede ser null o un correo válido
            'telefono' => 'nullable|string|regex:/^\+?[0-9]{7,15}$/', // Campo no obligatorio, puede ser null o un número válido
            'direccion' => 'nullable|string',
        ]);

        if ($request->input('tipo_personeria') == 2) {
            $request->validate([
                'file3' => 'required|string', // Si tipo_personeria es 2, file3 es obligatorio
                'name3' => 'nullable|string', // Nombre del segundo archivo (opcional)
                'type3' => 'nullable|in:pdf,docx', // Tipo del segundo archivo (opcional)
            ]);
        }

        if ($request->input('tipo_personeria') == 3) {
            $request->validate([
                'file3' => 'required|string', // Si tipo_personeria es 2, file3 es obligatorio
                'name3' => 'required|string', // Nombre del segundo archivo (opcional)
                'type3' => 'required|in:pdf,docx', // Tipo del segundo archivo (opcional)
                'file4' => 'required|string', // Si tipo_personeria es 2, file3 es obligatorio
                'name4' => 'required|string', // Nombre del segundo archivo (opcional)
                'type4' => 'required|in:pdf,docx', // Tipo del segundo archivo (opcional)
            ]);
        }

        $data = $request->all();

        // Verificar si ya existe un registro con la misma cédula o RUC
        $existingSocio = SolicitudSocio::where('cedula_ruc', $data['cedula_ruc'])->first();

        if ($existingSocio) {
            return response()->json([
                'codigo' => '400',
                'message' => 'Ya existe una Solicitud con la misma Cédula o RUC.',
            ], 400);
        }

        if (
            // Validar para tipo_personeria 2 o 3
            (in_array($data['tipo_personeria'], ['2', '3']) &&
                ($data['tipo_identificacion'] != '1' || strlen($data['cedula_ruc']) != 13))
        ) {
            return response()->json([
                'message' => 'Error: El tipo de identificación o la longitud del RUC no corresponde con el tipo de personería.',
            ], 400);
        }

        // Crear la carpeta con el nombre de la cédula o RUC
        $folder = $data['cedula_ruc'];
        $folderPath = 'solicitudes/' . $folder;

        if (!Storage::disk('public')->exists($folderPath)) {
            Storage::disk('public')->makeDirectory($folderPath);
        }

        // Procesar el primer archivo
        $fileContent1 = base64_decode($data['file1']);
        $fileName1 = $data['name1'] . '.' . $data['type1'];
        $filePath1 = $folderPath . '/' . $fileName1;
        Storage::disk('public')->put($filePath1, $fileContent1);

        // Si el tipo de personería no es 1, procesamos el segundo archivo
        $filePath2 = null;
        $fileContent2 = base64_decode($data['file2']);
        $fileName2 = $data['name2'] . '.' . $data['type2'];
        $filePath2 = $folderPath . '/' . $fileName2;
        Storage::disk('public')->put($filePath2, $fileContent2);

        // Inicializamos las variables como null
        $fileContent3 = null;
        $fileName3 = null;
        $filePath3 = null;
        $fileContent4 = null;
        $fileName4 = null;
        $filePath4 = null;

        // Si Tipo Personeria es 2, se procesa el 3er archivo, Natural con Ruc
        if ($data['tipo_personeria'] == '2') {
            // Verificamos si el archivo 3 existe
            if (isset($data['file3']) && isset($data['name3']) && isset($data['type3']) && !empty($data['file3'])) {
                $fileContent3 = base64_decode($data['file3']);
                $fileName3 = $data['name3'] . '.' . $data['type3'];
                $filePath3 = $folderPath . '/' . $fileName3;
                Storage::disk('public')->put($filePath3, $fileContent3);
            } else {
                // Si el archivo no existe, asignamos null
                $fileContent3 = null;
                $fileName3 = null;
                $filePath3 = null;
            }
        }

        // Si Tipo Personeria es 3, se procesa el 3er archivo, Persona Juridica
        if ($data['tipo_personeria'] == '3') {

            // Verificamos si el archivo 3 existe
            if (isset($data['file3']) && isset($data['name3']) && isset($data['type3']) && !empty($data['file3'])) {
                $fileContent3 = base64_decode($data['file3']);
                $fileName3 = $data['name3'] . '.' . $data['type3'];
                $filePath3 = $folderPath . '/' . $fileName3;
                Storage::disk('public')->put($filePath3, $fileContent3);
            } else {
                // Si el archivo no existe, asignamos null
                $fileContent3 = null;
                $fileName3 = null;
                $filePath3 = null;
            }

            // Verificamos si el archivo 4 existe
            if (isset($data['file4']) && isset($data['name4']) && isset($data['type4']) && !empty($data['file4'])) {
                $fileContent4 = base64_decode($data['file4']);
                $fileName4 = $data['name4'] . '.' . $data['type4'];
                $filePath4 = $folderPath . '/' . $fileName4;
                Storage::disk('public')->put($filePath4, $fileContent4);
            } else {
                // Si el archivo no existe, asignamos null
                $fileContent4 = null;
                $fileName4 = null;
                $filePath4 = null;
            }
        }



        // Guardar en la base de datos la Solicitud para nuevo Socio
        $socio = SolicitudSocio::create([
            'id_tipo_personeria' => $data['tipo_personeria'],
            'id_tipo_identificacion' => $data['tipo_identificacion'],
            'cedula_ruc' => $data['cedula_ruc'],
            'razon_social' => $data['razon_social'],
            'correo' => $data['correo'],
            'telefono' => $data['telefono'],
            'direccion' => $data['direccion'],
            'id_estado_formulario' => 1,
            'ruta_archivo1' => $filePath1, // Ruta del primer archivo
            'ruta_archivo2' => $filePath2, // Ruta del segundo archivo (puede ser null si tipo_personeria es 1)
            'ruta_archivo3' => $filePath3, // Ruta del primer archivo
            'ruta_archivo4' => $filePath4, // Ruta del segundo archivo (puede ser null si tipo_personeria es 1)
        ]);

        /*return response()->json([
            'message' => 'Archivos subidos exitosamente',
            'file1_path' => $filePath1,
            'file2_path' => $filePath2,
        ], 201);*/
        return response()->json([
            'codigo' => '200',
            'message' => 'Archivos subidos exitosamente'
        ], 201);
    }

    public function estado_solicitud(Request $request)
    {
        /*$request->validate([
            'cedula_ruc' => 'required|string',  
        ]);*/
        $data = $request->all();

        // Buscar la solicitud y unir con la tabla 'estados_formulario_socio' para obtener la descripción
        $socio = DB::table('solicitudes_socios')
            ->join('estados_formulario_socio', 'solicitudes_socios.id_estado_formulario', '=', 'estados_formulario_socio.id')
            ->where('cedula_ruc', $data['cedula_ruc'])
            ->select('solicitudes_socios.*', 'estados_formulario_socio.descripcion as estado_descripcion')
            ->first(); // Usamos first() para obtener un solo registro

        if (!$socio) {
            return response()->json([
                'codigo' => '400',
                'message' => 'No existe una Solicitud con la información ingresada.',
            ], 400);
        }

        // Si se encuentra la solicitud, retornar los datos con la descripción del estado
        return response()->json([
            'codigo' => '200',
            'message' => 'Solicitud encontrada.',
            'estado' => $socio->estado_descripcion, // Aquí usamos la descripción del estado 
        ], 200);
    }
}
