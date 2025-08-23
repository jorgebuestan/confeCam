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

class CamaraController extends Controller
{
    //
    public function maestro_camaras()
    {
        $regimen = TipoRegimen::pluck('nombre', 'id');
        $paises = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias = Provincia::where('id_pais', 57)->orderBy('nombre', 'asc')->pluck('nombre', 'id'); // Provincias de Ecuador
        $cantones = Canton::where('id_pais', 57)->where('id_provincia', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id'); // Provincias de Ecuador
        $parroquias = Parroquia::where('id_pais', 57)->where('id_provincia', 2)->where('id_canton', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id'); // Provincias de Ecuador
        $actividadesEconomicas = ActividadEconomica::pluck('descripcion', 'id');

        $provinciaDefault = Provincia::find(1); // Obtenemos la provincia con ID = 1
        if ($provinciaDefault) {
            $provincias->put($provinciaDefault->id, $provinciaDefault->nombre); // Añadimos al listado
        }

        $cantonDefault = Canton::find(1); // Obtenemos la provincia con ID = 1
        if ($cantonDefault) {
            $cantones->put($cantonDefault->id, $cantonDefault->nombre); // Añadimos al listado
        }

        $parroquiaDefault = Canton::find(1); // Obtenemos la provincia con ID = 1
        if ($parroquiaDefault) {
            $parroquias->put($parroquiaDefault->id, $parroquiaDefault->nombre); // Añadimos al listado
        }

        // Catálogo para el modal de creación:
        $tiposDocumento = TipoDocumento::orderBy('descripcion')->get(['id', 'descripcion']);

        return view('administrador.camaras.maestro_camaras.index', compact('regimen', 'paises', 'provincias', 'cantones', 'parroquias', 'actividadesEconomicas', 'tiposDocumento'));
    }

    public function obtener_listado_camaras(Request $request)
    {
        $columns = [
            0 => 'camaras.id',
            1 => 'acciones'
        ];

        $query = DB::table('camaras')
            ->select(
                'camaras.id',
                'camaras.fecha_ingreso',
                'camaras.ruc',
                'camaras.razon_social',
                'camaras.cedula_representante_legal',
                'camaras.nombres_representante_legal',
                'camaras.apellidos_representante_legal',
                'camaras.estado_confecam',
                'camaras.fecha_desafiliacion',
                'camaras.motivo_desafiliacion'
            )
            ->orderBy('camaras.razon_social', 'asc');

        // Filtro de localidad 

        // Búsqueda
        if ($search = $request->input('search.value')) {
            $query->where(function ($query) use ($search) {
                $query->where('camaras.ruc', 'LIKE', "%{$search}%")
                    ->orWhere('camaras.razon_social', 'LIKE', "%{$search}%")
                    ->orWhere('camaras.cedula_representante_legal', 'LIKE', "%{$search}%")
                    ->orWhere('camaras.nombres_representante_legal', 'LIKE', "%{$search}%")
                    ->orWhere('camaras.apellidos_representante_legal', 'LIKE', "%{$search}%");
            });
        }

        if ($idEstado = $request->input('estado')) {
            if ($idEstado == 1) {
                $query->wherein('camaras.estado_confecam', [0, 1]);
            }
            if ($idEstado == 2) {
                $query->where('camaras.estado_confecam', 1);
            }
            if ($idEstado == 3) {
                $query->where('camaras.estado_confecam', 0);
            }
        }


        $totalFiltered = $query->count();

        // Orden
        $orderColumnIndex = $request->input('order.0.column', 0); // Por defecto, columna 0
        $orderDir = $request->input('order.0.dir', 'asc'); // Por defecto, orden ascendente

        if (isset($columns[$orderColumnIndex])) {
            $orderColumn = $columns[$orderColumnIndex];
            $query->orderBy($orderColumn, $orderDir);
        }

        // Paginación
        $start = $request->input('start') ?? 0;
        $length = $request->input('length') ?? 10;
        $query->skip($start)->take($length);

        $camaras = $query->get();

        $data = $camaras->map(function ($camara) {
            $botonAfiliacion  = "";

            $representante_legal = $camara->nombres_representante_legal . " " . $camara->apellidos_representante_legal;

            $estado = "";
            if ($camara->estado_confecam == 1) {
                $estado = '<span class="badge bg-success text-light">ACTIVO</span>';
            }
            if ($camara->estado_confecam == 0) {
                $estado = '<span class="badge bg-danger text-light">INACTIVO</span>';
            }

            $botonAfiliacion = "";
            $fecha_desafiliacion = "";
            $motivo_desafiliacion = "";

            if ($camara->estado_confecam == 1) {
                $botonAfiliacion = '<button class="btn btn-outline-danger btn-sm rounded-pill mb-3 desafiliar-camara" title="Desafiliar" data-id="' . $camara->id . '">&nbsp;<i class="fas fa-user-minus"></i>&nbsp;</button>';
            } else {
                $botonAfiliacion = '<button class="btn btn-outline-success btn-sm rounded-pill mb-3 reafiliar-camara" title="Afiliar" data-id="' . $camara->id . '">&nbsp<i class="fas fa-user-plus"></i>&nbsp;</button>';
                $fecha_desafiliacion = $camara->fecha_desafiliacion;
                $motivo_desafiliacion = $camara->motivo_desafiliacion;
            }


            return [
                'fecha_ingreso' => $camara->fecha_ingreso,
                'ruc' => $camara->ruc,
                'razon_social' => $camara->razon_social,
                'cedula_representante_legal' => $camara->cedula_representante_legal,
                'representante_legal' => $representante_legal,
                'fecha_desafiliacion' => $fecha_desafiliacion,
                'motivo_desafiliacion' => $motivo_desafiliacion,
                'estado' => $estado,
                'btn' => '<div class="d-flex justify-content-center align-items-center gap-2">' .
                    '<a class="btn btn-outline-primary btn-sm rounded-pill" title="Archivos" href="' . route('admin.camara.documentos', ['camara' => $camara->id]) . '"> &nbsp;<i class="fas fa-folder-open"></i>&nbsp; </a>' .
                    '<button class="btn btn-outline-warning mb-3 btn-sm rounded-pill open-modal" title="Modificar" data-id="' . $camara->id . '"><i class="fas fa-pen"></i>&nbsp;</button>' .
                    $botonAfiliacion .
                    // '<button class="btn btn-outline-danger btn-sm rounded-pill mb-3 btn-eliminar" title="Eliminar" data-id="' . $camara->id . '"><i class="fas fa-trash"></i></button>' .
                    '</div>'
            ];
        });

        $json_data = [
            "draw" => intval($request->input('draw')),
            "recordsTotal" => DB::table('camaras')->count(),
            "recordsFiltered" => $totalFiltered,
            "data" => $data
        ];

        return response()->json($json_data);
    }


    public function registrar_camara(Request $request)
    {
        DB::beginTransaction();
        try {
            // Convertir fecha_ingreso al formato MySQL (YYYY-MM-DD)
            $fechaIngreso = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_ingreso'))->format('Y-m-d');

            $rutaLogo = 'default/default_logo.png'; // Ruta por defecto al logo

            // Manejo del archivo de logo si existe
            if ($request->hasFile('file')) {
                $ruc = $request->input('ruc');
                $archivoLogo = $request->file('file');
                $nombreArchivo = "{$ruc}." . $archivoLogo->getClientOriginalExtension();

                // Crear carpeta con el nombre del RUC y guardar el archivo
                $rutaLogo = "logos/{$ruc}/{$nombreArchivo}";
                $archivoLogo->storeAs("logos/{$ruc}", $nombreArchivo, 'public');
            }


            // Crear registro en la base de datos
            $camara = Camara::create([
                'logo' => $rutaLogo,
                'fecha_ingreso' => $fechaIngreso, // Usar fecha convertida
                'ruc' => strtoupper($request->input('ruc')),
                'razon_social' => strtoupper($request->input('razon_social')),
                'cedula_representante_legal' => strtoupper($request->input('cedula_representante_legal')),
                'nombres_representante_legal' => strtoupper($request->input('nombres_representante_legal')),
                'apellidos_representante_legal' => strtoupper($request->input('apellidos_representante_legal')),
                'telefono_representante_legal' => strtoupper($request->input('telefono_representante_legal')),
                'correo_representante_legal' => strtoupper($request->input('correo_representante_legal')),
                'cargo_representante_legal' => strtoupper($request->input('cargo_representante_legal')),
                'direccion_representante_legal' => strtoupper($request->input('direccion_representante_legal')),
                'estado' => 2
            ]);

            $fechaRegistro = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_registro'))->format('Y-m-d');
            $fechaConstitucion = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_constitucion'))->format('Y-m-d');


            $actividadesEconomicasSeleccionadas = $request->input('actividad_economica_seleccionados', '');
            // Convertir la cadena en un array (si no está vacío)
            $actividadesEconomicasSeleccionadasArray = $actividadesEconomicasSeleccionadas ? array_map('intval', explode(',', $actividadesEconomicasSeleccionadas)) : [];

            DatoTributario::create([
                'id_camara' => $camara->id,
                'tipo_regimen' => strtoupper($request->input('tipo_regimen')),
                'fecha_registro_sri' => $fechaRegistro,
                'fecha_constitucion' => $fechaConstitucion,
                'agente_retencion' => strtoupper($request->input('agente_retencion')),
                'contribuyente_especial' => strtoupper($request->input('contribuyente_especial')),
                'id_pais' => $request->input('pais'),
                'id_provincia' => $request->input('provincia'),
                'id_canton' => $request->input('canton'),
                'id_parroquia' => $request->input('parroquia'),
                'calle' => strtoupper($request->input('calle')),
                'manzana' => strtoupper($request->input('manzana')),
                'numero' => strtoupper($request->input('numero')),
                'interseccion' => strtoupper($request->input('interseccion')),
                'referencia' => strtoupper($request->input('referencia')),
                'actividades_economicas' =>  json_encode($actividadesEconomicasSeleccionadasArray)
            ]);

            $user= User::create([
                'name' => strtoupper($request->input('razon_social')),
                'email' => strtoupper($request->input('correo_representante_legal')),
                'username' => strtoupper($request->input('ruc')),
                'password' => bcrypt('1234'),
                'estado' => 1
            ]);

            if (Role::where('name', 'Operador')->exists()) {
                $user->assignRole('Operador');
            }

            // Si vinieron archivos desde el flujo de creación, guárdalos ahora
            if ($request->hasFile('archivos')) {
                $ruc = $camara->ruc;

                foreach ($request->file('archivos') as $tipoId => $file) {
                    if (!$file instanceof UploadedFile || !$file->isValid()) {
                        continue;
                    }

                    // 1) Validación por tamaño de archivo (10 MB)
                    Validator::make(['file' => $file], [
                        'file' => 'file|max:10240', // 10 MB
                    ], [
                        'file.max' => 'El archivo supera el tamaño permitido de 10 MB.',
                    ])->validate();

                    // 2) Valida por EXTENSIÓN (robusto en Windows)
                    $ext = strtolower($file->getClientOriginalExtension());
                    $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx'];
                    if (!in_array($ext, $allowedExt, true)) {
                        throw ValidationException::withMessages([
                            'file' => 'Formato no permitido. Aceptados: pdf, jpg, jpeg, png, doc, docx, xls, xlsx, csv, ppt, pptx.',
                        ]);
                    }

                    $titulo   = trim($request->input("titulos.$tipoId", 'Documento'));
                    $slug     = Str::slug($titulo) ?: 'documento';
                    $ext      = strtolower($file->getClientOriginalExtension());
                    $ts       = now()->format('YmdHis');
                    $dir      = "documentos/camaras/{$ruc}";
                    $filename = "{$slug}_{$ts}.{$ext}";
                    $path     = "{$dir}/{$filename}";

                    //Ruta del archivo: storage/app/public/documentos/camaras/{ruc}/{filename}
                    $file->storeAs("documentos/camaras/{$ruc}", $filename, 'public');

                    DocumentoCamara::create([
                        'id_camara'         => $camara->id,
                        'id_tipo_documento' => (int)$tipoId,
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
                'data'    => ['id_camara' => $camara->id]
            ], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error($e);
            DB::rollBack();

            if ($e->getCode() == 23000) {
                $errorMessage = $e->getMessage();
                Log::error("Mensaje de error SQL: " . $errorMessage); // Depurar mensaje completo

                // Analizar el mensaje para determinar el índice violado
                if (preg_match("/Duplicate entry '.*' for key '(?:.*\.)?([^']+)'/", $errorMessage, $matches)) {
                    $indexName = $matches[1]; // Nombre del índice que falló (sin el prefijo de tabla)

                    // Mapear el índice con el campo correspondiente
                    $fieldMap = [
                        'users_email_unique' => 'email',
                        'users_username_unique' => 'username',
                        'camaras_ruc_unique' => 'RUC',
                        // Ajusta los nombres de índices según los resultados del diagnóstico
                    ];

                    if (isset($fieldMap[$indexName])) {
                        $fieldName = $fieldMap[$indexName];
                        return response()->json([
                            'error' => "El valor ingresado para el campo '{$fieldName}' ya existe en el sistema.",
                            'debug' => $errorMessage // Incluye el mensaje completo para depuración en ambiente de desarrollo
                        ], 422);
                    }
                }

                return response()->json([
                    'error' => 'Se ha producido un error de restricción única en la base de datos.',
                    'debug' => $errorMessage // Incluye el mensaje completo para depuración en ambiente de desarrollo
                ], 422);
            }
            return response()->json(['error' => 'Error al registrar la cámara_(): ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            Log::error($e);
            DB::rollBack();
            return response()->json(['error' => 'Error al registrar la cámara: ' . $e->getMessage()], 500);
        }
    }

    public function eliminar_camara($id)
    {
        try {
            DB::beginTransaction();

            // Buscar la cámara
            $camara = Camara::find($id);
            if (!$camara) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Cámara no encontrada.'
                ], 404);
            }

            // Si ya está inactiva, responder
            if ((int)$camara->estado === 0) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'La cámara ya estaba inactiva.'
                ], 200);
            }

            // Desactivar cámara
            $camara->estado = 0;
            $camara->save();

            // Desactivar usuario asociado (si existe)
            $usuario = User::where('username', $camara->ruc)->first();
            if ($usuario) {
                $usuario->estado = 0;
                $usuario->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cámara eliminada correctamente.'
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'error'   => 'Error al eliminar la cámara: ' . $e->getMessage()
            ], 500);
        }
    }


    public function detalle_camara($id)
    {
        // Buscar la cámara por ID
        $camara = Camara::find($id);

        if (!$camara) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        // Convertir el modelo Camara a un array
        $camaraArray = $camara->toArray();

        // Buscar el DatoTributario relacionado
        $datoTributario = DatoTributario::where('id_camara', $id)->first();

        // Si existe un DatoTributario, agregarlo al array de respuesta
        if ($datoTributario) {
            $camaraArray['dato_tributario'] = $datoTributario->toArray();
        }

        $logCamaraIns = LogActivity::with('user')->where('record_id', $id)->where('table_name', 'camaras')->where('action', 'insert')->get();
        $logCamaraMod = LogActivity::with('user')->where('record_id', $id)->where('table_name', 'camaras')->where('action', 'update')->get();

        $logCamaraIns = $logCamaraIns->map(function ($log) {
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

        $logCamaraMod = $logCamaraMod->map(function ($log) {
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

        $logCamara = [
            'insert' => $logCamaraIns[0] ?? null,
            'update' => $logCamaraMod ?? null
        ];


        // Convertir el modelo Camara a un array
        $camaraArray = array_merge($camaraArray, $logCamara);


        // Contar los registros en Establecimiento relacionados con esta cámara
        $totalEstablecimientos = Establecimiento::where('id_camara', $id)->count();

        // Contar los registros de estado igual a 1 y estado igual a 2
        $estado1 = Establecimiento::where('id_camara', $id)->where('estado', 1)->count();
        $estado2 = Establecimiento::where('id_camara', $id)->where('estado', 2)->count();

        // Agregar la información de los establecimientos al array de respuesta
        $camaraArray['establecimientos'] = [
            'total' => $totalEstablecimientos,
            'estado_1' => $estado1,
            'estado_2' => $estado2
        ];

        // Devolver la respuesta JSON
        return response()->json($camaraArray);
    }

    public function modificar_camara(Request $request)
    {

        try {
            DB::beginTransaction();

            // 1. Recibir actividades económicas desde el select múltiple
            $actividadesEconomicasSeleccionadasArray = $request->input('actividad_economica_mod', []);
            $actividadesEconomicasSeleccionadasArray = array_map('intval', $actividadesEconomicasSeleccionadasArray);

            Log::info("Actividades económicas seleccionadas (mod):", $actividadesEconomicasSeleccionadasArray);

            // 2. Convertir fecha_ingreso al formato MySQL (YYYY-MM-DD)
            $fechaIngreso = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_ingreso_mod'))->format('Y-m-d');

            // 3. Buscar el registro existente por ID
            $camara = Camara::find($request->input('camara_id'));
            if (!$camara) {
                return response()->json(['error' => 'La cámara no existe.'], 404);
            }

            $oldRuc = $camara->ruc; // ← RUC anterior en BD
            $newRuc = preg_replace('/\D/', '', (string) $request->input('ruc_mod')); // solo dígitos

            $rutaLogo = $camara->logo; // Ruta por defecto al logo

            // 4. Manejo del archivo de logo si existe
            if ($request->hasFile('file_mod')) {
                $ruc = $newRuc;
                $archivoLogo = $request->file('file_mod');
                $nombreArchivo = "{$ruc}." . $archivoLogo->getClientOriginalExtension();

                // Crear carpeta con el nombre del RUC y guardar el archivo
                $rutaLogo = "logos/{$ruc}/{$nombreArchivo}";
                $archivoLogo->storeAs("logos/{$ruc}", $nombreArchivo, 'public');
            }

            // 5. Actualizar los campos del registro existente
            $camara->update([
                'logo' => $rutaLogo,
                'fecha_ingreso' => $fechaIngreso,
                'ruc' => $newRuc,
                'razon_social' => strtoupper($request->input('razon_social_mod')),
                'cedula_representante_legal' => strtoupper($request->input('cedula_representante_legal_mod')),
                'nombres_representante_legal' => strtoupper($request->input('nombres_representante_legal_mod')),
                'apellidos_representante_legal' => strtoupper($request->input('apellidos_representante_legal_mod')),
                'telefono_representante_legal' => strtoupper($request->input('telefono_representante_legal_mod')),
                'correo_representante_legal' => strtolower($request->input('correo_representante_legal_mod')),
                'cargo_representante_legal' => strtoupper($request->input('cargo_representante_legal_mod')),
                'direccion_representante_legal' => strtoupper($request->input('direccion_representante_legal_mod')),
                'estado' => 1
            ]);

            // 6. Convertir fechas al formato MySQL (YYYY-MM-DD)
            $fechaRegistro = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_registro_mod'))->format('Y-m-d');
            $fechaConstitucion = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('fecha_constitucion_mod'))->format('Y-m-d');

            // 7. Buscar DatoTributario relacionado
            $datoTributario = DatoTributario::where('id_camara', $camara->id)->first();
            if (!$datoTributario) {
                return response()->json(['error' => 'Los datos tributarios no existen.'], 404);
            }

            // Log antes
            Log::info('DT antes:', ['old' => $datoTributario->getOriginal('actividades_economicas')]);

            // 8. Actualizar DatoTributario (sin mass-assignment para aislar problemas)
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

            $dirtyBefore = $datoTributario->isDirty('actividades_economicas'); // debería ser true
            $saved = $datoTributario->save();

            $datoTributario->refresh();
            Log::info('DT después:', [
                'dirtyBefore' => $dirtyBefore,
                'saved'       => $saved,
                'new'         => $datoTributario->actividades_economicas
            ]);

            // 9. Actualizar establecimientos relacionados
            $establecimientos = Establecimiento::where('id_camara', $camara->id)->get();
            foreach ($establecimientos as $establecimiento) {
                $old = $establecimiento->actividades_economicas;
                $establecimiento->actividades_economicas = json_encode($actividadesEconomicasSeleccionadasArray);
                $establecimiento->save();
                Log::info('Estab act. econ. actualizado', [
                    'id'  => $establecimiento->id,
                    'old' => $old,
                    'new' => $establecimiento->actividades_economicas,
                ]);
            }

            // 10. Actualizar usuario relacionado
            // Buscar por RUC ANTERIOR (username anterior); si no existe, intenta por RUC NUEVO
            $usuario = User::where('username', $oldRuc)->lockForUpdate()->first();
            if (!$usuario) {
                $usuario = User::where('username', $newRuc)->lockForUpdate()->first();
            }

            if ($usuario) {
                $nuevoNombre = strtoupper($request->input('razon_social_mod'));
                $nuevoEmail  = strtolower($request->input('correo_representante_legal_mod')); // emails en minúsculas
                $nuevoUser   = $newRuc; // exactamente 13 dígitos

                // Verificar unicidad de email si cambia
                if (!empty($nuevoEmail) && $nuevoEmail !== strtolower($usuario->email)) {
                    $emailEnUso = User::where('email', $nuevoEmail)
                        ->where('id', '!=', $usuario->id)
                        ->exists();
                    if ($emailEnUso) {
                        DB::rollBack();
                        return response()->json(['error' => 'El correo ya está en uso por otro usuario.'], 422);
                    }
                }

                // Verificar unicidad de username (RUC) si cambia
                if ($nuevoUser !== $usuario->username) {
                    $userEnUso = User::where('username', $nuevoUser)
                        ->where('id', '!=', $usuario->id)
                        ->exists();
                    if ($userEnUso) {
                        DB::rollBack();
                        return response()->json(['error' => 'El RUC ya está asignado a otro usuario.'], 422);
                    }
                }

                // Actualizar usuario
                $usuario->name     = $nuevoNombre;
                $usuario->email    = $nuevoEmail ?: $usuario->email; // no pisar con vacío
                $usuario->username = $nuevoUser;
                $usuario->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cámara actualizada correctamente'
            ], 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            Log::error($e);

            if ($e->getCode() == 23000) { // Código de error para violaciones de restricción única
                $errorMessage = $e->getMessage();
                Log::error("Mensaje de error SQL: " . $errorMessage); // Registro detallado para depuración

                // Analizar el mensaje para determinar el índice violado
                if (preg_match("/Duplicate entry '.*' for key '(?:.*\.)?([^']+)'/", $errorMessage, $matches)) {
                    $indexName = $matches[1]; // Extraer el nombre del índice violado

                    // Mapear el índice con el campo correspondiente
                    $fieldMap = [
                        'users_email_unique' => 'email',
                        'users_username_unique' => 'username',
                        'camaras_ruc_unique' => 'RUC',
                        // Agrega más índices según tu esquema de base de datos
                    ];

                    if (isset($fieldMap[$indexName])) {
                        $fieldName = $fieldMap[$indexName];

                        // Respuesta en caso de un valor duplicado
                        return response()->json([
                            'error' => "El valor ingresado para el campo '{$fieldName}' ya existe en el sistema.",
                            'debug' => app()->isLocal() ? $errorMessage : null // Incluir detalles solo en entornos locales
                        ], 422);
                    }
                }

                // Respuesta genérica si no se puede determinar el campo afectado
                return response()->json([
                    'error' => 'Se ha producido un error de restricción única en la base de datos.',
                    'debug' => app()->isLocal() ? $errorMessage : null // Incluir detalles solo en entornos locales
                ], 422);
            }

            // Respuesta genérica para otros errores de base de datos
            return response()->json([
                'error' => 'Error al modificar el registro: ' . $e->getMessage()
            ], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json([
                'error' => 'Error al modificar la Cámara: ' . $e->getMessage(),
                'debug' => app()->isLocal() ? $e->getMessage() : null // Incluir detalles solo en entornos locales
            ], 500);
        }
    }

    public function desafiliar_camara(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'camara_id' => 'required|integer',
                'motivo' => 'required|string|max:255',
                'fecha_desafiliacion' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }
            $data = $validator->validated();
            DB::beginTransaction();

            //$colaborador = Colaborador::find($id);
            $camaraId = $data['camara_id'];
            $motivo = $data['motivo'];
            $fecha_desafiliacion = $data['fecha_desafiliacion'];
            $camara = Camara::where('id', $camaraId)->first();

            if (!$camara) {
                return response()->json(['error' => 'Cámara no encontrada'], 404);
            }

            $fecha_desafiliacion = \Carbon\Carbon::createFromFormat('d/m/Y', $data['fecha_desafiliacion'])->format('Y-m-d');


            // Cambiar el valor del campo 'activo' a 0
            $camara->estado_confecam = 0;
            $camara->fecha_desafiliacion = $fecha_desafiliacion;
            $camara->motivo_desafiliacion = $motivo;
            $camara->save();

            DB::commit();

            //return response()->json(['success' => 'Socio por Cámara desafiliado correctamente']);
            return response()->json(['message' => 'Cámara desafiliada correctamente'], 200);
        } catch (\Exception $e) {
            Log::error($e);
            DB::rollBack();
            //return response()->json(['error' => 'Error al eliminar el Socio por Cámara: ' . $e->getMessage()], 500);
            return response()->json(
                [
                    'error' => $e->getMessage(),
                    'message' => 'Error al desafiliar la Cámara',
                ],
                500
            );
        }
    }

    public function reafiliar_camara(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'camara_id' => 'required|integer',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }
            $data = $validator->validated();
            DB::beginTransaction();

            //$colaborador = Colaborador::find($id);
            $camaraId = $data['camara_id'];
            $camara = Camara::where('id', $camaraId)->first();

            if (!$camara) {
                return response()->json(['error' => 'Cámara no encontrado'], 404);
            }

            // Cambiar el valor del campo 'activo' a 0
            $camara->estado_confecam = 1;
            $camara->save();

            DB::commit();

            //return response()->json(['success' => 'Socio por Cámara desafiliado correctamente']);
            return response()->json(['message' => 'Cámara reafiliada correctamente a ConfeCam'], 200);
        } catch (\Exception $e) {
            Log::error($e);
            DB::rollBack();
            //return response()->json(['error' => 'Error al eliminar el Socio por Cámara: ' . $e->getMessage()], 500);
            return response()->json(
                [
                    'error' => $e->getMessage(),
                    'message' => 'Error al reafiliar al Socio',
                ],
                500
            );
        }
    }
}
