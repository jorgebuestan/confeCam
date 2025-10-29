<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Camara;
use App\Models\DatoTributario;
use App\Models\TipoRegimen;
use App\Models\Pais;
use App\Models\Provincia;
use App\Models\Canton;
use App\Models\Parroquia;
use App\Models\ActividadEconomica;
use App\Models\Establecimiento;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\LogActivity;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;
use App\Models\TipoDocumento;
use App\Models\DocumentoCamara;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\File;
use App\Models\Entidad;
use Illuminate\Validation\Rule;

class CamaraController extends Controller
{

    public function maestro_camaras(Request $request)
    {
        // Seguridad (Policy)
        $this->authorize('viewAny', Camara::class);

        $user      = $request->user();
        $isSuper   = $user->hasRole('Superadministrador');
        $canSeeAll = $isSuper || $user->can('Camaras - Modulo - Ver Todas');

        // Catálogos
        $regimen   = TipoRegimen::pluck('nombre', 'id');
        $paises    = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias = Provincia::where('id_pais', 57)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $cantones  = Canton::where('id_pais', 57)->where('id_provincia', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $parroquias = Parroquia::where('id_pais', 57)->where('id_provincia', 2)->where('id_canton', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');

        if ($provinciaDefault = Provincia::find(1)) {
            $provincias->put($provinciaDefault->id, $provinciaDefault->nombre);
        }
        if ($cantonDefault = Canton::find(1)) {
            $cantones->put($cantonDefault->id, $cantonDefault->nombre);
        }
        if ($parroquiaDefault = Parroquia::find(1)) {
            $parroquias->put($parroquiaDefault->id, $parroquiaDefault->nombre);
        }

        $actividadesEconomicas = ActividadEconomica::pluck('descripcion', 'id');
        $ministerios = Entidad::where('estado', 1)
            ->whereRaw("UPPER(entidad) LIKE 'MINISTERIO%'")
            ->orderBy('entidad', 'asc')
            ->pluck('entidad', 'id');

        // Para el modal de creación
        $tiposDocumento = TipoDocumento::orderBy('descripcion')->get(['id', 'descripcion']);

        // Selector de cámara (solo si puede ver todas)
        $camarasSelect = $canSeeAll
            ? \App\Models\Camara::orderBy('razon_social')->pluck('razon_social', 'id')
            : collect();

        // Si usas el selector en la vista:
        $selectedCamaraId = $canSeeAll ? (int) $request->query('id_camara', 0) : (int) ($user->camara_id ?? 0);

        return view('administrador.camaras.maestro_camaras.index', compact(
            'regimen',
            'paises',
            'provincias',
            'cantones',
            'parroquias',
            'actividadesEconomicas',
            'tiposDocumento',
            'ministerios',
            'camarasSelect',
            'selectedCamaraId',
            'canSeeAll'
        ));
    }

    /**
     * Store camera logos in a consistent directory, replacing previous files when present.
     */
    private function storeLogoFile(UploadedFile $file, string $rawRuc, ?string $existingPath = null): string
    {
        $normalized = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($rawRuc));
        if (empty($normalized)) {
            $normalized = Str::slug($rawRuc) ?: 'camara';
        }

        $relativeDirectory = "logos/{$normalized}";
        $publicDirectory = public_path("storage/{$relativeDirectory}");

        if ($existingPath) {
            $existingPublicPath = public_path('storage/' . ltrim($existingPath, '/'));
            if (File::exists($existingPublicPath)) {
                File::delete($existingPublicPath);
            }
        }

        if (!File::isDirectory($publicDirectory)) {
            File::makeDirectory($publicDirectory, 0755, true, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $timestamp = now()->format('YmdHis');
        $filename = "{$normalized}_{$timestamp}.{$extension}";

        $file->move($publicDirectory, $filename);

        $storedPath = "{$relativeDirectory}/{$filename}";

        Log::info('Logo de cámara actualizado', [
            'camara_ruc' => $rawRuc,
            'normalized_ruc' => $normalized,
            'path' => $storedPath,
            'size' => File::exists("{$publicDirectory}/{$filename}") ? File::size("{$publicDirectory}/{$filename}") : null,
        ]);

        return $storedPath;
    }


    public function obtener_listado_camaras(Request $request)
    {
        $user      = $request->user();

        // Seguridad base (Policy equivalente a "ver módulo")
        $this->authorize('viewAny', Camara::class);

        // Flags de permisos
        $canVer       = $user->can('Camaras - Mantenimientos - Ver');
        abort_if(!$canVer, 403);

        $canEditar    = $user->can('Camaras - Mantenimientos - Editar');
        $canAfiliar   = $user->can('Camaras - Mantenimientos - Afiliar_Desafiliar');
        $canArchivos  = $user->can('Camaras - Archivos Camaras - Ver') || $user->can('Camaras - Mantenimientos - Acceder_Archivos');

        // Ámbito de visibilidad
        $isSuper   = $user->hasRole('Superadministrador');
        $canSeeAll = $isSuper || $user->can('Camaras - Modulo - Ver Todas');

        // Si la vista envía filtro de cámara:
        $requestedCamaraId = (int) $request->input('id_camara', 0);

        // Columnas ordenables
        $columns = [
            0 => 'camaras.id',
            1 => 'acciones',
        ];

        // Base (solo restricciones de acceso, sin búsqueda)
        $base = DB::table('camaras')
            ->select(
                'camaras.id',
                'camaras.fecha_ingreso',
                'camaras.ruc',
                'camaras.razon_social',
                'camaras.cedula_representante_legal',
                'camaras.representante_legal',
                'camaras.estado_confecam',
                'camaras.fecha_desafiliacion',
                'camaras.motivo_desafiliacion'
            );

        if ($canSeeAll) {
            if ($requestedCamaraId > 0) {
                $base->where('camaras.id', $requestedCamaraId);
            }
        } else {
            $base->where('camaras.id', (int) ($user->camara_id ?? 0));
        }

        // Total sin búsqueda (pero con restricciones de acceso)
        $recordsTotal = (clone $base)->count();

        // Filtros adicionales (estado + search)
        $query = (clone $base);

        // Logica para el filtro de Estado
        switch ($request->input('estado')) {
            case 'all01':
                $query->whereIn('camaras.estado_confecam', [0, 1]);
                break;
            case 'only1':
                $query->where('camaras.estado_confecam', 1);
                break;
            case 'only0':
                $query->where('camaras.estado_confecam', 0);
                break;
        }

        // Búsqueda
        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('camaras.ruc', 'LIKE', "%{$search}%")
                    ->orWhere('camaras.razon_social', 'LIKE', "%{$search}%")
                    ->orWhere('camaras.cedula_representante_legal', 'LIKE', "%{$search}%")
                    ->orWhere('camaras.representante_legal', 'LIKE', "%{$search}%");
            });
        }

        $recordsFiltered = (clone $query)->count();

        // Orden
        $orderColumnIndex = $request->input('order.0.column', 0);
        $orderDir         = $request->input('order.0.dir', 'asc');
        if (isset($columns[$orderColumnIndex])) {
            $orderColumn = $columns[$orderColumnIndex];
            $query->orderBy($orderColumn, $orderDir);
        } else {
            $query->orderBy('camaras.razon_social', 'asc');
        }

        // Paginación
        $start  = (int) ($request->input('start') ?? 0);
        $length = (int) ($request->input('length') ?? 10);
        $camaras = $query->skip($start)->take($length)->get();

        // Pintado de acciones con permisos
        $data = $camaras->map(function ($camara) use ($canEditar, $canAfiliar, $canArchivos) {
            $representante_legal = $camara->representante_legal ?? '';

            $estadoBadge = ((int)$camara->estado_confecam === 1)
                ? '<span class="badge bg-success">AFILIADO</span>'
                : '<span class="badge bg-danger">NO-AFILIADO</span>';

            $btns = '<div class="d-flex justify-content-center align-items-center gap-2">';

            if ($canArchivos) {
                $btns .= '<a class="btn btn-outline-primary btn-sm rounded-pill" title="Archivos" href="' .
                    route('admin.camara.documentos', ['camara' => $camara->id]) .
                    '"><i class="fas fa-folder-open"></i></a> ';
            }

            if ($canEditar) {
                $btns .= '<button class="btn btn-outline-warning btn-sm rounded-pill open-modal" title="Modificar" data-id="' . $camara->id . '"><i class="fas fa-pen"></i></button> ';
            }

            if ($canAfiliar) {
                if ((int)$camara->estado_confecam === 1) {
                    $btns .= '<button class="btn btn-outline-danger btn-sm rounded-pill desafiliar-camara" title="Desafiliar" data-id="' . $camara->id . '"><i class="fas fa-user-minus"></i></button> ';
                } else {
                    $btns .= '<button class="btn btn-outline-success btn-sm rounded-pill reafiliar-camara" title="Afiliar" data-id="' . $camara->id . '"><i class="fas fa-user-plus"></i></button> ';
                }
            }

            $btns .= '</div>';
            if ($btns === '<div class="d-flex justify-content-center align-items-center gap-2"></div>') {
                $btns = '—';
            }

            return [
                'fecha_ingreso'              => $camara->fecha_ingreso,
                'ruc'                        => $camara->ruc,
                'razon_social'               => $camara->razon_social,
                'cedula_representante_legal' => $camara->cedula_representante_legal,
                'representante_legal'        => $representante_legal,
                'fecha_desafiliacion'        => (int)$camara->estado_confecam === 0 ? ($camara->fecha_desafiliacion ?? '') : '',
                'motivo_desafiliacion'       => (int)$camara->estado_confecam === 0 ? ($camara->motivo_desafiliacion ?? '') : '',
                'estado'                     => $estadoBadge,
                'btn'                        => $btns,
            ];
        });

        return response()->json([
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data"            => $data,
        ]);
    }

    public function registrar_camara(Request $request)
    {
        // Policy: solo si puede crear cámaras (Superadmin o permiso Crear)
        $this->authorize('create', Camara::class);

        // Validación (ajusta reglas según tus restricciones reales)
        $request->validate([
            'fecha_ingreso'               => ['required', 'date_format:d/m/Y'],
            'ruc'                         => ['required', 'string', 'max:13', 'unique:camaras,ruc'],
            'razon_social'                => ['required', 'string', 'max:255'],
            'tipo_institucion'            => ['nullable', 'string', 'max:150'],
            'numero_resolucion_acuerdo'   => ['required', 'string', 'max:25', 'regex:/^[A-Za-z0-9-]+$/'],
            'ministerio_emisor_resolucion' => [
                'required',
                'integer',
                Rule::exists('entidades', 'id')->where('estado', 1)
            ],
            'cedula_representante_legal'  => ['required', 'regex:/^\d{10}$/'],
            'representante_legal'         => ['required', 'string', 'max:255'],
            'telefono_representante_legal' => ['nullable', 'string', 'max:50'],
            'correo_representante_legal'  => ['required', 'email', 'max:255', 'unique:users,email'], // creas un user
            'cargo_representante_legal'   => ['nullable', 'string', 'max:255'],
            'direccion_representante_legal' => ['nullable', 'string', 'max:255'],

            'fecha_registro'              => ['required', 'date_format:d/m/Y'],
            'fecha_constitucion'          => ['required', 'date_format:d/m/Y'],
            'tipo_regimen'                => ['required'],
            'agente_retencion'            => ['required'],
            'contribuyente_especial'      => ['required'],
            'pais'                        => ['required', 'integer', 'exists:paises,id'],
            'provincia'                   => ['required', 'integer', 'exists:provincias,id'],
            'canton'                      => ['required', 'integer', 'exists:cantones,id'],
            'parroquia'                   => ['required', 'integer', 'exists:parroquias,id'],
            'calle'                       => ['required', 'string', 'max:255'],
            'manzana'                     => ['nullable', 'string', 'max:255'],
            'numero'                      => ['nullable', 'string', 'max:255'],
            'interseccion'                => ['nullable', 'string', 'max:255'],
            'referencia'                  => ['nullable', 'string', 'max:255'],

            'actividad_economica_seleccionados' => ['nullable', 'string'], // "1,2,3"

            'file'                        => ['nullable', 'file', 'max:10240'], // logo
            'archivos.*'                  => ['nullable', 'file', 'max:10240'], // documentos (cada uno)
            'titulos'                     => ['nullable', 'array'],
            'titulos.*'                   => ['nullable', 'string', 'max:255'],
        ], [
            'correo_representante_legal.unique' => 'El correo del representante ya existe como usuario.',
            'cedula_representante_legal.regex'  => 'La cédula debe tener 10 dígitos.',
        ]);

        DB::beginTransaction();
        try {
            // Fechas al formato MySQL
            $fechaIngreso      = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_ingreso'))->format('Y-m-d');
            $fechaRegistro     = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_registro'))->format('Y-m-d');
            $fechaConstitucion = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_constitucion'))->format('Y-m-d');

            // Logo (opcional)
            $rutaLogo = 'default/default_logo.png';
            if ($request->hasFile('file')) {
                $rutaLogo = $this->storeLogoFile(
                    $request->file('file'),
                    (string) $request->input('ruc')
                );
            }

            $ministerioEntidad = Entidad::where('estado', 1)
                ->whereKey((int) $request->input('ministerio_emisor_resolucion'))
                ->first();
            if (!$ministerioEntidad) {
                throw ValidationException::withMessages([
                    'ministerio_emisor_resolucion' => 'La entidad seleccionada no es válida.'
                ]);
            }

            // Crear Cámara
            $camara = Camara::create([
                'logo'                          => $rutaLogo,
                'fecha_ingreso'                 => $fechaIngreso,
                'ruc'                           => strtoupper($request->input('ruc')),
                'razon_social'                  => strtoupper($request->input('razon_social')),
                'tipo_institucion'              => $request->filled('tipo_institucion') ? strtoupper($request->input('tipo_institucion')) : null,
                'numero_resolucion_acuerdo'     => strtoupper($request->input('numero_resolucion_acuerdo')),
                'ministerio_emisor_resolucion'  => mb_strtoupper($ministerioEntidad->entidad),
                'cedula_representante_legal'   => strtoupper($request->input('cedula_representante_legal')),
                'representante_legal'          => strtoupper($request->input('representante_legal')),
                'telefono_representante_legal' => strtoupper($request->input('telefono_representante_legal')),
                'correo_representante_legal'   => strtolower($request->input('correo_representante_legal')),
                'cargo_representante_legal'    => strtoupper($request->input('cargo_representante_legal')),
                'direccion_representante_legal' => strtoupper($request->input('direccion_representante_legal')),
                'estado'                        => 1,
            ]);

            // Dato tributario
            $actividades = $request->input('actividad_economica_seleccionados', '');
            $actividadesArray = $actividades ? array_map('intval', explode(',', $actividades)) : [];

            DatoTributario::create([
                'id_camara'             => $camara->id,
                'tipo_regimen'          => strtoupper($request->input('tipo_regimen')),
                'fecha_registro_sri'    => $fechaRegistro,
                'fecha_constitucion'    => $fechaConstitucion,
                'agente_retencion'      => strtoupper($request->input('agente_retencion')),
                'contribuyente_especial' => strtoupper($request->input('contribuyente_especial')),
                'id_pais'               => $request->input('pais'),
                'id_provincia'          => $request->input('provincia'),
                'id_canton'             => $request->input('canton'),
                'id_parroquia'          => $request->input('parroquia'),
                'calle'                 => strtoupper($request->input('calle')),
                'manzana'               => strtoupper($request->input('manzana')),
                'numero'                => strtoupper($request->input('numero')),
                'interseccion'          => strtoupper($request->input('interseccion')),
                'referencia'            => strtoupper($request->input('referencia')),
                'actividades_economicas' => json_encode($actividadesArray),
            ]);

            // Crear usuario Administrador por defecto de la cámara
            $user = User::create([
                'name'      => strtoupper($request->input('razon_social')),
                'email'     => strtolower($request->input('correo_representante_legal')),
                'username'  => $request->input('cedula_representante_legal'), // cédula (10 dígitos)
                'password'  => bcrypt('1234'),
                'estado'    => 1,
                'camara_id' => $camara->id,
            ]);

            // Asignar rol en el team correcto
            $registrar = app(PermissionRegistrar::class);
            $prevTeam  = $registrar->getPermissionsTeamId();
            $registrar->setPermissionsTeamId($camara->id);

            if (Role::where('name', 'Administrador')->exists()) {
                $user->assignRole('Administrador');
            }

            $registrar->setPermissionsTeamId($prevTeam);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            // Subida de documentos iniciales (opcional)
            if ($request->hasFile('archivos')) {
                $ruc = $camara->ruc;

                foreach ($request->file('archivos') as $tipoId => $file) {
                    if (!$file instanceof UploadedFile || !$file->isValid()) {
                        continue;
                    }

                    // Validación por extensión (extra a la regla max)
                    $ext = strtolower($file->getClientOriginalExtension());
                    $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx'];
                    if (!in_array($ext, $allowed, true)) {
                        throw ValidationException::withMessages([
                            'file' => 'Formato no permitido. Aceptados: pdf, jpg, jpeg, png, doc, docx, xls, xlsx, csv, ppt, pptx.',
                        ]);
                    }

                    $titulo   = trim($request->input("titulos.$tipoId", 'Documento'));
                    $slug     = Str::slug($titulo) ?: 'documento';
                    $ts       = now()->format('YmdHis');
                    $dir      = "documentos/camaras/{$ruc}";
                    $filename = "{$slug}_{$ts}.{$ext}";
                    $path     = "{$dir}/{$filename}";

                    $file->storeAs($dir, $filename, 'public');

                    DocumentoCamara::create([
                        'id_camara'         => $camara->id,
                        'id_tipo_documento' => (int) $tipoId,
                        'url'               => $path,
                        'nombre'            => $file->getClientOriginalName(),
                        'titulo'            => $titulo,
                        'estado'            => 1,
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Cámara creada correctamente.',
                'data'    => ['id_camara' => $camara->id],
            ], 201);
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error($e);
            DB::rollBack();

            if ($e->getCode() == 23000) {
                $errorMessage = $e->getMessage();
                if (preg_match("/Duplicate entry '.*' for key '(?:.*\.)?([^']+)'/", $errorMessage, $m)) {
                    $indexName = $m[1] ?? '';
                    $fieldMap = [
                        'users_email_unique'     => 'email',
                        'users_username_unique'  => 'username',
                        'camaras_ruc_unique'     => 'RUC',
                    ];
                    if (isset($fieldMap[$indexName])) {
                        return response()->json([
                            'error' => "El valor ingresado para el campo '{$fieldMap[$indexName]}' ya existe en el sistema.",
                            'debug' => $errorMessage
                        ], 422);
                    }
                }
                return response()->json([
                    'error' => 'Se ha producido un error de restricción única en la base de datos.',
                    'debug' => $errorMessage
                ], 422);
            }

            return response()->json(['error' => 'Error al registrar la cámara: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            Log::error($e);
            DB::rollBack();
            return response()->json(['error' => 'Error al registrar la cámara: ' . $e->getMessage()], 500);
        }
    }

    // public function eliminar_camara($id)
    // {
    //     try {
    //         DB::beginTransaction();

    //         // Buscar la cámara
    //         $camara = Camara::find($id);
    //         if (!$camara) {
    //             return response()->json([
    //                 'success' => false,
    //                 'error'   => 'Cámara no encontrada.'
    //             ], 404);
    //         }

    //         // Si ya está inactiva, responder
    //         if ((int)$camara->estado === 0) {
    //             DB::commit();
    //             return response()->json([
    //                 'success' => true,
    //                 'message' => 'La cámara ya estaba inactiva.'
    //             ], 200);
    //         }

    //         // Desactivar cámara
    //         $camara->estado = 0;
    //         $camara->save();

    //         // Desactivar usuario asociado (si existe)
    //         $usuario = User::where('username', $camara->ruc)->first();
    //         if ($usuario) {
    //             $usuario->estado = 0;
    //             $usuario->save();
    //         }

    //         DB::commit();

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Cámara eliminada correctamente.'
    //         ], 200);
    //     } catch (\Throwable $e) {
    //         DB::rollBack();
    //         Log::error($e);

    //         return response()->json([
    //             'success' => false,
    //             'error'   => 'Error al eliminar la cámara: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }


    public function detalle_camara($id)
    {
        $camara = Camara::find($id);
        if (!$camara) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        // Policy
        $this->authorize('view', $camara);

        $camaraArray = $camara->toArray();

        // Dato tributario
        $datoTributario = DatoTributario::where('id_camara', $id)->first();
        if ($datoTributario) {
            $camaraArray['dato_tributario'] = $datoTributario->toArray();
        }

        // Logs (tal cual los tienes)
        $logCamaraIns = LogActivity::with('user')->where('record_id', $id)->where('table_name', 'camaras')->where('action', 'insert')->get();
        $logCamaraMod = LogActivity::with('user')->where('record_id', $id)->where('table_name', 'camaras')->where('action', 'update')->get();

        $logCamaraIns = $logCamaraIns->map(function ($log) {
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

        $logCamaraMod = $logCamaraMod->map(function ($log) {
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

        $logCamara = [
            'insert' => $logCamaraIns[0] ?? null,
            'update' => $logCamaraMod ?? null
        ];

        $camaraArray = array_merge($camaraArray, $logCamara);

        $camaraArray['ministerio_emisor_resolucion_id'] = Entidad::where('estado', 1)
            ->whereRaw('UPPER(entidad) = ?', [mb_strtoupper($camara->ministerio_emisor_resolucion ?? '')])
            ->value('id');

        // ===== KPIs de establecimientos (1 query; respeta estados 1/2; ignora 0) =====
        $kpis = Establecimiento::query()
            ->where('id_camara', $id)
            ->selectRaw("
            SUM(CASE WHEN estado = 1 THEN 1 ELSE 0 END) AS abiertos,
            SUM(CASE WHEN estado = 2 THEN 1 ELSE 0 END) AS cerrados,
            SUM(CASE WHEN estado IN (1,2) THEN 1 ELSE 0 END) AS total_visibles,
            SUM(CASE WHEN estado = 0 THEN 1 ELSE 0 END) AS eliminados
        ")
            ->first();

        $camaraArray['establecimientos'] = [
            'abiertos'        => (int) ($kpis->abiertos ?? 0),
            'cerrados'        => (int) ($kpis->cerrados ?? 0),
            'total_visibles'  => (int) ($kpis->total_visibles ?? 0),
            'eliminados'      => (int) ($kpis->eliminados ?? 0),
        ];
        // ============================================================================

        return response()->json($camaraArray);
    }



    public function modificar_camara(Request $request)
    {
        try {
            DB::beginTransaction();

            // 0) Cámara y Policy
            $camara = Camara::find($request->input('camara_id'));
            if (!$camara) {
                return response()->json(['error' => 'La cámara no existe.'], 404);
            }
            $this->authorize('update', $camara);

            // 1) Validaciones mínimas (ajusta si deseas más)
            $request->validate([
                'fecha_ingreso_mod'                => ['required', 'date_format:d/m/Y'],
                'ruc_mod'                          => ['required', 'string', 'max:13', "unique:camaras,ruc,{$camara->id}"],
                'razon_social_mod'                 => ['required', 'string', 'max:255'],
                'tipo_institucion_mod'             => ['nullable', 'string', 'max:150'],
                'numero_resolucion_acuerdo_mod'    => ['required', 'string', 'max:25', 'regex:/^[A-Za-z0-9-]+$/'],
                'ministerio_emisor_resolucion_mod' => [
                    'required',
                    'integer',
                    Rule::exists('entidades', 'id')->where('estado', 1)
                ],
                'cedula_representante_legal_mod'   => ['required', 'regex:/^\d{10}$/'],
                'representante_legal_mod'          => ['required', 'string', 'max:255'],
                'telefono_representante_legal_mod' => ['nullable', 'string', 'max:50'],
                'correo_representante_legal_mod'   => ['required', 'email', 'max:255'],
                'cargo_representante_legal_mod'    => ['nullable', 'string', 'max:255'],
                'direccion_representante_legal_mod' => ['nullable', 'string', 'max:255'],

                'fecha_registro_mod'               => ['required', 'date_format:d/m/Y'],
                'fecha_constitucion_mod'           => ['required', 'date_format:d/m/Y'],
                'tipo_regimen_mod'                 => ['required'],
                'agente_retencion_mod'             => ['required'],
                'contribuyente_especial_mod'       => ['required'],
                'pais_mod'                         => ['required', 'integer', 'exists:paises,id'],
                'provincia_mod'                    => ['required', 'integer', 'exists:provincias,id'],
                'canton_mod'                       => ['required', 'integer', 'exists:cantones,id'],
                'parroquia_mod'                    => ['required', 'integer', 'exists:parroquias,id'],
                'calle_mod'                        => ['required', 'string', 'max:255'],
                'manzana_mod'                      => ['nullable', 'string', 'max:255'],
                'numero_mod'                       => ['nullable', 'string', 'max:255'],
                'interseccion_mod'                 => ['nullable', 'string', 'max:255'],
                'referencia_mod'                   => ['nullable', 'string', 'max:255'],

                'actividad_economica_mod'          => ['array'], // [1,2,3]
                'actividad_economica_mod.*'        => ['integer'],

                'file_mod'                         => ['nullable', 'file', 'max:10240'],
            ], [
                'cedula_representante_legal_mod.regex' => 'La cédula debe tener 10 dígitos.',
                'ruc_mod.unique'                       => 'El RUC ya existe.',
            ]);

            // 2) Fechas
            $fechaIngreso      = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_ingreso_mod'))->format('Y-m-d');
            $fechaRegistro     = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_registro_mod'))->format('Y-m-d');
            $fechaConstitucion = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_constitucion_mod'))->format('Y-m-d');

            // 3) Datos previos para actualizar usuario luego
            $oldEmailRep = strtolower($camara->correo_representante_legal ?? '');
            $oldCedRep   = preg_replace('/\D/', '', (string) $camara->cedula_representante_legal);

            // 4) Logo (opcional)
            $newRuc = preg_replace('/\D/', '', (string) $request->input('ruc_mod'));
            $rutaLogo = $camara->logo;
            if ($request->hasFile('file_mod')) {
                $rutaLogo = $this->storeLogoFile(
                    $request->file('file_mod'),
                    (string) $request->input('ruc_mod', $camara->ruc),
                    $camara->logo
                );
            }

            $ministerioEntidad = Entidad::where('estado', 1)
                ->whereKey((int) $request->input('ministerio_emisor_resolucion_mod'))
                ->first();
            if (!$ministerioEntidad) {
                throw ValidationException::withMessages([
                    'ministerio_emisor_resolucion_mod' => 'La entidad seleccionada no es válida.'
                ]);
            }

            // 5) Update Cámara
            $camara->update([
                'logo'                         => $rutaLogo,
                'fecha_ingreso'                => $fechaIngreso,
                'ruc'                          => $newRuc,
                'razon_social'                 => strtoupper($request->input('razon_social_mod')),
                'tipo_institucion'             => $request->filled('tipo_institucion_mod') ? strtoupper($request->input('tipo_institucion_mod')) : null,
                'numero_resolucion_acuerdo'    => strtoupper($request->input('numero_resolucion_acuerdo_mod')),
                'ministerio_emisor_resolucion' => mb_strtoupper($ministerioEntidad->entidad),
                'cedula_representante_legal'   => strtoupper($request->input('cedula_representante_legal_mod')),
                'representante_legal'          => strtoupper($request->input('representante_legal_mod')),
                'telefono_representante_legal' => strtoupper($request->input('telefono_representante_legal_mod')),
                'correo_representante_legal'   => strtolower($request->input('correo_representante_legal_mod')),
                'cargo_representante_legal'    => strtoupper($request->input('cargo_representante_legal_mod')),
                'direccion_representante_legal' => strtoupper($request->input('direccion_representante_legal_mod')),
                'estado'                       => 1
            ]);

            // 6) Update DatoTributario
            $datoTributario = DatoTributario::where('id_camara', $camara->id)->first();
            if (!$datoTributario) {
                return response()->json(['error' => 'Los datos tributarios no existen.'], 404);
            }

            $actividadesEconomicasSeleccionadasArray = array_map('intval', $request->input('actividad_economica_mod', []));
            $datoTributario->tipo_regimen           = $request->input('tipo_regimen_mod');
            $datoTributario->fecha_registro_sri     = $fechaRegistro;
            $datoTributario->fecha_constitucion     = $fechaConstitucion;
            $datoTributario->agente_retencion       = $request->input('agente_retencion_mod');
            $datoTributario->contribuyente_especial = $request->input('contribuyente_especial_mod');
            $datoTributario->id_pais                = $request->input('pais_mod');
            $datoTributario->id_provincia           = $request->input('provincia_mod');
            $datoTributario->id_canton              = $request->input('canton_mod');
            $datoTributario->id_parroquia           = $request->input('parroquia_mod');
            $datoTributario->calle                  = strtoupper($request->input('calle_mod'));
            $datoTributario->manzana                = strtoupper($request->input('manzana_mod'));
            $datoTributario->numero                 = strtoupper($request->input('numero_mod'));
            $datoTributario->interseccion           = strtoupper($request->input('interseccion_mod'));
            $datoTributario->referencia             = strtoupper($request->input('referencia_mod'));
            $datoTributario->actividades_economicas = json_encode($actividadesEconomicasSeleccionadasArray);
            $datoTributario->save();

            // 7) Cascada a Establecimientos (como tenías)
            $establecimientos = Establecimiento::where('id_camara', $camara->id)->get();
            foreach ($establecimientos as $establecimiento) {
                $establecimiento->actividades_economicas = json_encode($actividadesEconomicasSeleccionadasArray);
                $establecimiento->save();
            }

            // 8) Actualizar el usuario Administrador “principal” de esta cámara
            //    (ya no usamos RUC; ahora username = cédula)
            $newCed  = preg_replace('/\D/', '', (string) $request->input('cedula_representante_legal_mod'));
            $newMail = strtolower($request->input('correo_representante_legal_mod'));
            $newName = strtoupper($request->input('razon_social_mod'));

            // Fijar team para role() → cámara actual
            $pr = app(PermissionRegistrar::class);
            $prevTeam = $pr->getPermissionsTeamId();
            $pr->setPermissionsTeamId($camara->id);

            // Candidato: admin de esta cámara que coincida por cédula o email anteriores
            $usuario = User::where('camara_id', $camara->id)
                ->role('Administrador')
                ->where(function ($q) use ($oldCedRep, $oldEmailRep) {
                    if ($oldCedRep)   $q->orWhere('username', $oldCedRep);
                    if ($oldEmailRep) $q->orWhere('email', $oldEmailRep);
                })
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->first();

            // Si no se encontró por coincidencia, toma algún Administrador de la cámara (el más antiguo)
            if (!$usuario) {
                $usuario = User::where('camara_id', $camara->id)
                    ->role('Administrador')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->first();
            }

            // Restaurar team
            $pr->setPermissionsTeamId($prevTeam);

            if ($usuario) {
                // Chequear unicidad de email si cambia
                if ($newMail && strtolower($usuario->email) !== $newMail) {
                    $emailEnUso = User::where('email', $newMail)->where('id', '!=', $usuario->id)->exists();
                    if ($emailEnUso) {
                        DB::rollBack();
                        return response()->json(['error' => 'El correo ya está en uso por otro usuario.'], 422);
                    }
                }

                // Chequear unicidad de username (cédula) si cambia
                if ($newCed && $usuario->username !== $newCed) {
                    if (!preg_match('/^\d{10}$/', $newCed)) {
                        DB::rollBack();
                        return response()->json(['error' => 'La cédula del representante debe tener 10 dígitos.'], 422);
                    }
                    $userEnUso = User::where('username', $newCed)->where('id', '!=', $usuario->id)->exists();
                    if ($userEnUso) {
                        DB::rollBack();
                        return response()->json(['error' => 'La cédula ya está registrada como usuario.'], 422);
                    }
                }

                // Actualizar campos del usuario Admin de la cámara
                $usuario->name     = $newName;
                $usuario->email    = $newMail ?: $usuario->email;
                $usuario->username = $newCed ?: $usuario->username;
                $usuario->save();
            } else {
                Log::warning('No se encontró usuario Administrador principal para la cámara', ['camara_id' => $camara->id]);
                // Si prefieres, aquí podrías crear uno nuevo… pero por ahora lo dejamos en log.
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cámara actualizada correctamente'
            ], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error($e);

            if ($e->getCode() == 23000) {
                $errorMessage = $e->getMessage();
                if (preg_match("/Duplicate entry '.*' for key '(?:.*\.)?([^']+)'/", $errorMessage, $matches)) {
                    $indexName = $matches[1] ?? '';
                    $fieldMap = [
                        'users_email_unique'     => 'email',
                        'users_username_unique'  => 'username',
                        'camaras_ruc_unique'     => 'RUC',
                    ];
                    if (isset($fieldMap[$indexName])) {
                        return response()->json([
                            'error' => "El valor ingresado para el campo '{$fieldMap[$indexName]}' ya existe en el sistema.",
                            'debug' => app()->isLocal() ? $errorMessage : null
                        ], 422);
                    }
                }

                return response()->json([
                    'error' => 'Se ha producido un error de restricción única en la base de datos.',
                    'debug' => app()->isLocal() ? $errorMessage : null
                ], 422);
            }

            return response()->json([
                'error' => 'Error al modificar el registro: ' . $e->getMessage()
            ], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json([
                'error' => 'Error al modificar la Cámara: ' . $e->getMessage(),
                'debug' => app()->isLocal() ? $e->getMessage() : null
            ], 500);
        }
    }


    public function desafiliar_camara(Request $request)
    {
        try {
            $data = Validator::make($request->all(), [
                'camara_id'           => ['required', 'integer', 'exists:camaras,id'],
                'motivo'              => ['required', 'string', 'max:255'],
                'fecha_desafiliacion' => ['required', 'date_format:d/m/Y'],
            ])->validate();

            $camara = Camara::findOrFail($data['camara_id']);
            $this->authorize('affiliate', $camara);

            if ((int) $camara->estado_confecam === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'La cámara ya está desafiliada.'
                ], 409);
            }

            $fecha = \Carbon\Carbon::createFromFormat('d/m/Y', $data['fecha_desafiliacion'])->format('Y-m-d');

            $affected = DB::table('camaras')
                ->where('id', $camara->id)
                ->update([
                    'estado_confecam'      => 0,
                    'fecha_desafiliacion'  => $fecha,
                    'motivo_desafiliacion' => $data['motivo'],
                    'updated_at'           => now(),
                ]);

            if ($affected < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo desafiliar (0 filas afectadas).'
                ], 409);
            }

            return response()->json([
                'success' => true,
                'message' => 'Cámara desafiliada correctamente.'
            ], 200);
        } catch (\Throwable $e) {
            Log::error($e);
            return response()->json([
                'success' => false,
                'message' => 'Error al desafiliar la Cámara',
                'error'   => app()->isLocal() ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function reafiliar_camara(Request $request)
    {
        try {
            $data = Validator::make($request->all(), [
                'camara_id' => ['required', 'integer', 'exists:camaras,id'],
            ])->validate();

            $camara = Camara::findOrFail($data['camara_id']);
            $this->authorize('affiliate', $camara);

            if ((int) $camara->estado_confecam === 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'La cámara ya está afiliada.'
                ], 409);
            }

            $affected = DB::table('camaras')
                ->where('id', $camara->id)
                ->update([
                    'estado_confecam'      => 1,
                    'fecha_desafiliacion'  => null,
                    'motivo_desafiliacion' => null,
                    'updated_at'           => now(),
                ]);

            if ($affected < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo reafiliar (0 filas afectadas).'
                ], 409);
            }

            return response()->json([
                'success' => true,
                'message' => 'Cámara reafiliada correctamente a ConfeCam.'
            ], 200);
        } catch (\Throwable $e) {
            Log::error($e);
            return response()->json([
                'success' => false,
                'message' => 'Error al reafiliar la Cámara',
                'error'   => app()->isLocal() ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function options(Request $request)
    {
        $u = $request->user();
        $puedeVerTodas = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');

        $data = [];

        if ($puedeVerTodas) {
            $data[] = ['id' => '', 'text' => 'Todas'];
            foreach (Camara::orderBy('razon_social')->get(['id', 'razon_social']) as $c) {
                $data[] = ['id' => $c->id, 'text' => $c->razon_social];
            }
        } else {
            // Fallbacks para obtener la cámara del usuario
            $camaraId = $u->camara_id ?? null;

            if (!$camaraId && method_exists($u, 'camara')) {
                // Si existe la relación y/o puede cargarse
                $cam = $u->relationLoaded('camara') ? $u->camara : $u->camara()->first();
                $camaraId = $cam->id ?? null;
            }

            if (!$camaraId) {
                $camaraId = session('camara_id'); // último recurso si manejas sesión
            }

            if ($camaraId) {
                if ($c = Camara::find($camaraId)) {
                    $data[] = ['id' => $c->id, 'text' => $c->razon_social];
                }
            }
        }

        return response()->json($data);
    }
}
