<?php

namespace App\Http\Controllers;

use App\Models\Adherente;
use App\Models\Socio;
use App\Models\SocioAdherente;
use App\Models\HistorialSocioAdherente;
use App\Models\Pais;
use App\Models\Provincia;
use App\Models\Canton;
use App\Models\Parroquia;
use App\Models\TipoIdentificacion;
use App\Models\LogActivity;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AdherenteController extends Controller
{
    /**
     * Vista principal del módulo (selects dependientes Cámara -> Socio).
     * El select de Socios se llenará por AJAX según la cámara elegida.
     */
    public function adherentes_socio(Request $request)
    {
        // Permiso base para entrar al módulo (ver listado)
        $this->authorize('viewAny', SocioAdherente::class);

        $paises               = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias           = Provincia::where('id_pais', 57)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $cantones             = Canton::where('id_pais', 57)->where('id_provincia', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $parroquias           = Parroquia::where('id_pais', 57)->where('id_provincia', 2)->where('id_canton', 2)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $tipos_identificacion = TipoIdentificacion::pluck('descripcion', 'id');

        // El select de socios será dinámico, así que no enviamos $sociosSelect
        return view('administrador.socios.adherentes_socio', compact(
            'paises',
            'provincias',
            'cantones',
            'parroquias',
            'tipos_identificacion'
        ));
    }

    /**
     * Listado server-side (DataTables).
     * Filtros: id_socio, búsqueda, estado, mostrar_no_afiliados
     */
    public function index(Request $request)
    {
        // Columnas para "NO AFILIADOS" (consulta directa sobre adherentes)
        $columnsNoAfiliados = [
            0 => 'adherentes.identificacion',
            1 => 'adherentes.nombres',
            2 => 'adherentes.apellidos',
            3 => 'adherentes.estado',
            4 => 'adherentes.id',
        ];

        // Columnas para la grilla principal (AFILIADOS) usando alias a/s
        $columnsAfiliados = [
            0 => 'a.identificacion',
            1 => 'a.nombres',
            2 => 'a.apellidos',
            3 => 'socios_adherentes.estado',
            4 => 'socios_adherentes.id',
        ];

        $validator = Validator::make($request->all(), [
            'id_socio'              => 'sometimes|integer|nullable',
            'busqueda'              => 'sometimes|string|nullable',
            'estado'                => 'sometimes|integer|nullable',
            'start'                 => 'sometimes|integer|nullable',
            'length'                => 'sometimes|integer|nullable',
            'with_socio'            => 'sometimes|boolean|nullable',
            'with_adherente'        => 'sometimes|boolean|nullable',
            'mostrar_no_afiliados'  => 'sometimes|boolean|nullable',
            'order'                 => 'sometimes|array|nullable',
            'order.0.column'        => 'sometimes|integer|nullable',
            'order.0.dir'           => 'sometimes|in:asc,desc|nullable',
            'draw'                  => 'sometimes|integer|nullable',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        $data = $validator->validated();

        $start  = $request->input('start', 0);
        $length = $request->input('length', 10);
        $draw   = intval($request->input('draw', 1));


        // No mostrar datos si NO hay socio seleccionado y el switch "No Afiliados" NO está activo
        $noSocioSeleccionado = !$request->filled('id_socio') || (string)$request->input('id_socio') === '-1';
        $mostrarNoAfiliados  = $request->boolean('mostrar_no_afiliados');

        if ($noSocioSeleccionado && !$mostrarNoAfiliados) {
            return response()->json([
                'draw'            => intval($request->input('draw', 1)),
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
            ]);
        }

        // =========================
        // Rama: NO AFILIADOS
        // =========================
        if (!empty($data['mostrar_no_afiliados'])) {
            $query = Adherente::query()
                ->when($request->filled('busqueda'), function ($q) use ($request) {
                    $term = $request->input('busqueda');
                    $q->where(function ($qq) use ($term) {
                        $qq->where('identificacion', 'like', "%{$term}%")
                            ->orWhere('nombres', 'like', "%{$term}%")
                            ->orWhere('apellidos', 'like', "%{$term}%");
                    });
                })
                ->where('estado', 0);

            // Orden
            if ($request->has('order.0.column')) {
                $orderColumnIndex = intval($request->input('order.0.column'));
                $orderDir         = $request->input('order.0.dir', 'asc');
                $orderCol         = $columnsNoAfiliados[$orderColumnIndex] ?? 'adherentes.identificacion';
                $query->orderBy($orderCol, $orderDir);
            } else {
                $query->orderBy('adherentes.identificacion', 'asc');
            }

            $totalFiltered = (clone $query)->count();

            $adhs = $query->skip($start)->take($length)->get();

            if ($adhs->isEmpty()) {
                return response()->json([
                    'draw'            => $draw,
                    'recordsTotal'    => Adherente::count(),
                    'recordsFiltered' => 0,
                    'data'            => [],
                ]);
            }

            // Render de filas (con botón Reafiliar)
            $response = $adhs->map(function ($ad) {
                $btnReafiliar = '<button class="btn btn-info mb-1 reafiliar-socio-adherente flex-grow-1 flex-shrink-1" style="min-width: 100px;" data-id="' . $ad->id . '">Reafiliar</button>';

                // Si necesitas info del socio anterior:
                $socioAnteriorAdh = SocioAdherente::where('id_adherente', $ad->id)->with('historial')->first();

                return [
                    'id_adherente'   => $ad->id,
                    'identificacion' => $ad->identificacion ?? '',
                    'nombres'        => $ad->nombres ?? '',
                    'apellidos'      => $ad->apellidos ?? '',
                    'estado'         => 'No Afiliado',
                    'socio_anterior' => $socioAnteriorAdh ?: null,
                    'btn'            => '<div class="d-flex justify-content-center align-items-center flex-wrap gap-2">' . $btnReafiliar . '</div>',
                ];
            });

            return response()->json([
                'draw'            => $draw,
                'recordsTotal'    => Adherente::count(),
                'recordsFiltered' => $totalFiltered,
                'data'            => $response,
            ]);
        }

        // =========================
        // Rama: AFILIADOS (listado principal)
        // =========================

        $canEdit   = $request->user()->can('Socios - Adherentes - Editar');
        $canDelete = $request->user()->can('Socios - Adherentes - Eliminar');

        // Base query con JOINs (alias)
        $socioAdherentes = SocioAdherente::query()
            ->leftJoin('adherentes as a', 'socios_adherentes.id_adherente', '=', 'a.id')
            ->leftJoin('socios as s', 'socios_adherentes.id_socio', '=', 's.id')
            ->select('socios_adherentes.*');

        // Eager loads (consultas separadas para hidratar relaciones en el mapeo)
        if (!empty($data['with_socio'])) {
            $socioAdherentes->with('socio');
        }
        if (!empty($data['with_adherente'])) {
            $socioAdherentes->with('adherente');
        }

        // Filtros
        if ($request->filled('id_socio')) {
            $socioAdherentes->where('socios_adherentes.id_socio', $request->input('id_socio'));
        }
        if ($request->filled('busqueda')) {
            $term = $request->input('busqueda');
            $socioAdherentes->where(function ($q) use ($term) {
                $q->where('a.identificacion', 'like', "%{$term}%")
                    ->orWhere('a.nombres', 'like', "%{$term}%")
                    ->orWhere('a.apellidos', 'like', "%{$term}%");
            });
        }
        if ($request->filled('estado')) {
            $socioAdherentes->where('socios_adherentes.estado', $request->input('estado'));
        }

        // Orden
        if ($request->has('order.0.column')) {
            $orderColumnIndex = intval($request->input('order.0.column'));
            $orderDir         = $request->input('order.0.dir', 'asc');
            $orderCol         = $columnsAfiliados[$orderColumnIndex] ?? 'a.identificacion';
            $socioAdherentes->orderBy($orderCol, $orderDir);
        } else {
            $socioAdherentes->orderBy('a.identificacion', 'asc');
        }

        $totalFiltered = (clone $socioAdherentes)->count();

        // Paginación
        $socioAdherentes->skip($start)->take($length);

        // Obtener
        $rows = $socioAdherentes->get()
            ->filter(function ($sa) {
                // Garantizar que venga adherente (por si algún join no encontró coincidencia)
                return isset($sa->adherente);
            });

        if ($rows->isEmpty()) {
            return response()->json([
                'draw'            => $draw,
                'recordsTotal'    => SocioAdherente::count(),
                'recordsFiltered' => 0,
                'data'            => [],
            ]);
        }

        // Mapear a la respuesta DataTables (con logs + botones por permisos)
        $response = $rows->map(function ($sa) use ($canEdit, $canDelete) {
            // --- Logs ---
            $logIns = LogActivity::with('user')
                ->where('record_id', $sa->id)
                ->where('table_name', 'socios_adherentes')
                ->where('action', 'insert')
                ->get()
                ->map(function ($log) {
                    return [
                        'created_at' => $log->created_at,
                        'user_id'    => $log->user_id,
                        'user'       => [
                            'name'     => $log->user->name,
                            'email'    => $log->user->email,
                            'username' => $log->user->username,
                        ],
                    ];
                });

            $logUpd = LogActivity::with('user')
                ->where('record_id', $sa->id)
                ->where('table_name', 'adherentes')
                ->where('action', 'update')
                ->get()
                ->map(function ($log) {
                    return [
                        'created_at' => $log->created_at,
                        'user_id'    => $log->user_id,
                        'user'       => [
                            'name'     => $log->user->name,
                            'email'    => $log->user->email,
                            'username' => $log->user->username,
                        ],
                    ];
                });

            $logs = [
                'insert' => $logIns[0] ?? null,
                'update' => $logUpd ?? null,
            ];

            // --- Botones según permisos ---
            $btns = [];
            if ($canEdit) {
                $btns[] = '<button class="btn btn-outline-warning btn-sm rounded-pill edit-modal" title="Modificar" data-id="' . $sa->id . '">&nbsp;<i class="fa fa-pen"></i>&nbsp;</button>';
            }
            if ($canDelete) {
                $btns[] = '<button class="btn btn-outline-danger btn-sm rounded-pill delete-socio-adherente" title="Desafiliar" data-id="' . $sa->id . '">&nbsp;<i class="fa fa-user"></i>&nbsp;</button>';
            }
            $btnHtml = empty($btns)
                ? '<span class="text-muted">—</span>'
                : '<div class="d-flex justify-content-center align-items-center">' . implode('&nbsp;', $btns) . '</div>';

            // Formateo de fecha (si viene string Y-m-d)
            if (!empty($sa->adherente->fecha_ingreso) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sa->adherente->fecha_ingreso)) {
                $sa->adherente->fecha_ingreso = Carbon::createFromFormat('Y-m-d', $sa->adherente->fecha_ingreso)->format('d/m/Y');
            }

            return [
                'logs'           => $logs,
                'identificacion' => $sa->adherente->identificacion ?? '',
                'nombres'        => $sa->adherente->nombres ?? '',
                'apellidos'      => $sa->adherente->apellidos ?? '',
                'estado'         => $sa->estado == 1 ? 'Afiliado' : 'No Afiliado',
                'btn'            => $btnHtml,
                // Si tu JS usa estos campos internos:
                'id'             => $sa->id,
                'socio'          => $sa->socio ?? null,
                'adherente'      => $sa->adherente ?? null,
            ];
        })->filter()->values();

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => SocioAdherente::count(),
            'recordsFiltered' => $totalFiltered,
            'data'            => $response,
        ]);
    }


    public function store(Request $request)
    {
        $this->authorize('create', [SocioAdherente::class, (int)$request->input('id_socio')]);

        $storedFilePath = null;
        try {
            $validator = Validator::make($request->all(), [
                'id_socio'               => 'required|integer',
                'foto'                   => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                'fecha_ingreso'          => 'required|date_format:d/m/Y',
                'id_tipo_identificacion' => 'required|integer',
                'identificacion'         => 'required|string',
                'ruc'                    => 'sometimes|string|nullable',
                'nombres'                => 'required|string',
                'apellidos'              => 'required|string',
                'correo'                 => 'sometimes|email|nullable',
                'telefono'               => 'sometimes|string|nullable',
                'id_pais'                => 'required|integer',
                'id_provincia'           => 'required|integer',
                'id_canton'              => 'required|integer',
                'id_parroquia'           => 'required|integer',
                'calle'                  => 'sometimes|string|nullable',
                'manzana'                => 'sometimes|string|nullable',
                'numero'                 => 'sometimes|string|nullable',
                'interseccion'           => 'sometimes|string|nullable',
                'referencia'             => 'sometimes|string|nullable',
                'observaciones'          => 'sometimes|string|nullable',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }

            $data = $validator->validated();

            DB::beginTransaction();

            // Unicidad de adherente por identificación
            $existeAdherente = Adherente::where('identificacion', $data['identificacion'])->first();
            if ($existeAdherente) {
                return response()->json(['message' => 'Ya existe un adherente con la identificación ingresada'], 400);
            }

            $data['fecha_ingreso'] = Carbon::createFromFormat('d/m/Y', $data['fecha_ingreso'])->format('Y-m-d');

            // Foto
            $rutaFoto = null;
            if ($request->hasFile('foto')) {
                $archivoFoto   = $request->file('foto');
                $nombreArchivo = $data['identificacion'] . '.' . $archivoFoto->getClientOriginalExtension();
                $storedFilePath = "fotos_adherentes/{$data['identificacion']}/{$nombreArchivo}";
                $rutaFoto       = $storedFilePath;
                $archivoFoto->storeAs("fotos_adherentes/{$data['identificacion']}", $nombreArchivo, 'public');
            }

            $data['estado'] = 1;
            $data['foto']   = $rutaFoto;

            $adherente  = Adherente::create($data);
            $adherenteId = $adherente->id;

            // Evita asociar si ya está con otro socio distinto
            $existeSocioAdherente = SocioAdherente::where('id_adherente', $adherenteId)
                ->where('id_socio', '!=', $data['id_socio'])
                ->first();
            if ($existeSocioAdherente) {
                return response()->json(['message' => 'El adherente ya está asociado a otro socio'], 400);
            }

            $socioAdherente = SocioAdherente::create([
                'id_socio'     => $data['id_socio'],
                'id_adherente' => $adherenteId,
                'estado'       => 1,
            ]);

            HistorialSocioAdherente::create([
                'id_socio_adherente' => $socioAdherente->id,
                'fecha_afiliacion'   => $data['fecha_ingreso'],
            ]);

            DB::commit();
            return response()->json(['message' => 'Adherente guardado correctamente'], 200);
        } catch (\Throwable $th) {
            Log::error($th);
            DB::rollBack();
            if ($storedFilePath && Storage::disk('public')->exists($storedFilePath)) {
                Storage::disk('public')->delete($storedFilePath);
            }
            return response()->json(['message' => 'Error al guardar el adherente'], 500);
        }
    }

    public function update(Request $request, int $id)
    {
        // El id llega en body como 'id' (compat), o como {id} si cambiaste la ruta a PUT /{id}
        $storedFilePath = null;
        $contents = null;

        try {
            $data = $request->validate([
                'id'                     => 'sometimes|integer',
                'foto'                   => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                'fecha_ingreso'          => 'sometimes|date_format:d/m/Y',
                'id_tipo_identificacion' => 'sometimes|integer',
                'identificacion'         => 'sometimes|string',
                'ruc'                    => 'sometimes|string|nullable',
                'nombres'                => 'sometimes|string',
                'apellidos'              => 'sometimes|string',
                'correo'                 => 'sometimes|email|nullable',
                'telefono'               => 'sometimes|string|nullable',
                'id_pais'                => 'sometimes|integer',
                'id_provincia'           => 'sometimes|integer',
                'id_canton'              => 'sometimes|integer',
                'id_parroquia'           => 'sometimes|integer',
                'calle'                  => 'sometimes|string|nullable',
                'manzana'                => 'sometimes|string|nullable',
                'numero'                 => 'sometimes|string|nullable',
                'interseccion'           => 'sometimes|string|nullable',
                'referencia'             => 'sometimes|string|nullable',
                'observaciones'          => 'sometimes|string|nullable',
            ]);

            // Resolver ID del adherente
            $adherenteId = $data['id'] ?? $id;
            $adherente = Adherente::find($adherenteId);
            if (!$adherente) return response()->json(['message' => 'Adherente no existe'], 404);

            // Autorizar por Policy usando el vínculo SocioAdherente
            $socioAdherente = SocioAdherente::where('id_adherente', $adherente->id)->first();
            if ($socioAdherente) {
                $this->authorize('update', $socioAdherente);
            } else {
                // Si por alguna razón no hay vínculo, exige permiso de Editar
                abort_unless($request->user()->can('Socios - Adherentes - Editar'), 403, 'No tienes permiso para editar adherentes.');
            }

            DB::beginTransaction();

            if (!empty($data['fecha_ingreso'])) {
                $data['fecha_ingreso'] = Carbon::createFromFormat('d/m/Y', $data['fecha_ingreso'])->format('Y-m-d');
            }

            // Foto
            if ($adherente->foto && Storage::disk('public')->exists($adherente->foto)) {
                $contents = Storage::disk('public')->get($adherente->foto);
            }

            if ($request->hasFile('foto')) {
                $archivoFoto   = $request->file('foto');
                $identParaFoto = $data['identificacion'] ?? $adherente->identificacion ?? 'adherente';
                $nombreArchivo = $identParaFoto . '.' . $archivoFoto->getClientOriginalExtension();
                $storedFilePath = "fotos_adherentes/{$identParaFoto}/{$nombreArchivo}";
                $data['foto']   = $storedFilePath;
                $archivoFoto->storeAs("fotos_adherentes/{$identParaFoto}", $nombreArchivo, 'public');
            }

            $adherente->update($data);

            DB::commit();
            return response()->json(['message' => 'Adherente actualizado correctamente'], 200);
        } catch (\Throwable $th) {
            Log::error($th);
            DB::rollBack();
            if ($contents && $storedFilePath && Storage::disk('public')->exists($storedFilePath)) {
                Storage::disk('public')->put($storedFilePath, $contents);
            }
            return response()->json(['message' => 'Error al actualizar el adherente'], 500);
        }
    }

    public function reafiliarAdherente(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id_socio'           => 'required|integer',
                'id_adherente'       => 'required|integer',
                'motivo_reafiliacion' => 'required|string|max:255',
                'fecha_reafiliacion' => 'required|date_format:d/m/Y',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }

            $data = $validator->validated();
            DB::beginTransaction();

            $data['fecha_reafiliacion'] = Carbon::createFromFormat('d/m/Y', $data['fecha_reafiliacion'])->format('Y-m-d');

            $socio = Socio::find($data['id_socio']);
            if (!$socio) return response()->json(['message' => 'Socio no existe'], 404);

            $adherente = Adherente::find($data['id_adherente']);
            if (!$adherente) return response()->json(['message' => 'Adherente no existe'], 404);

            // Autorizar (update sobre el vínculo si existe) o Editar
            $sa = SocioAdherente::where('id_adherente', $adherente->id)->first();
            if ($sa) {
                $this->authorize('update', $sa);
            } else {
                abort_unless($request->user()->can('Socios - Adherentes - Editar'), 403, 'No tienes permiso para reafiliar.');
            }

            if ($adherente->fecha_ingreso && $adherente->fecha_ingreso > $data['fecha_reafiliacion']) {
                return response()->json(['message' => 'La fecha de reafiliación no puede ser menor a la fecha de ingreso del adherente'], 400);
            }
            $adherente->estado = 1;
            $adherente->save();

            $esNuevoHistorial = null;
            $socioAnterior    = null;

            if (!$sa) {
                // Si no había vínculo, crearlo
                $sa = SocioAdherente::create([
                    'id_socio'     => $data['id_socio'],
                    'id_adherente' => $adherente->id,
                    'estado'       => 1,
                ]);
                $esNuevoHistorial = true;
            } else {
                if ($sa->id_socio == $data['id_socio']) {
                    $esNuevoHistorial = false;
                } else {
                    $socioAnterior = Socio::find($sa->id_socio);
                    if (!$socioAnterior) return response()->json(['message' => 'El Socio anterior no existe.'], 404);
                    $esNuevoHistorial = true;
                }
                $sa->estado   = 1;
                $sa->id_socio = $data['id_socio'];
                $sa->save();
            }

            if ($esNuevoHistorial) {
                HistorialSocioAdherente::create([
                    'id_socio_adherente' => $sa->id,
                    'id_socio_anterior'  => $socioAnterior->id ?? null,
                    'id_adherente'       => $adherente->id,
                    'fecha_afiliacion'   => $data['fecha_reafiliacion'],
                ]);
                $adherente->fecha_ingreso = $data['fecha_reafiliacion'];
                $adherente->save();
            } else {
                $historial = HistorialSocioAdherente::where('id_socio_adherente', $sa->id)->first();
                if (!$historial) return response()->json(['message' => 'No se encontró historial del socio adherente'], 404);
                if ($historial->fecha_desafiliacion && $historial->fecha_desafiliacion > $data['fecha_reafiliacion']) {
                    return response()->json(['message' => 'La fecha de reafiliación no puede ser menor que la fecha de desafiliación.'], 400);
                }
                $historial->update([
                    'fecha_reafiliacion'   => $data['fecha_reafiliacion'],
                    'fecha_desafiliacion'  => null,
                    'motivo_desafiliacion' => null,
                    'motivo_reafiliacion'  => $data['motivo_reafiliacion'],
                ]);
            }

            DB::commit();
            return response()->json(['message' => 'Adherente reafiliado correctamente', 'socio' => $socio->razon_social], 200);
        } catch (\Throwable $th) {
            Log::error($th);
            DB::rollback();
            return response()->json(['message' => 'Error al reafiliar adherente'], 500);
        }
    }

    /**
     * DELETE /administrador/adherente_socio/{id}
     * Soft delete: estado=0 en SocioAdherente y Adherente, y marca historial.
     */
    public function eliminarAdherente(Request $request, int $id)
    {
        $validator = Validator::make($request->all(), [
            'motivo_desafiliacion' => 'required|string|max:255',
            'fecha_desafiliacion'  => 'required|date_format:d/m/Y',
        ]);
        if ($validator->fails()) return response()->json(['message' => $validator->errors()->first()], 422);

        $fecha = Carbon::createFromFormat('d/m/Y', $request->input('fecha_desafiliacion'))->format('Y-m-d');

        DB::beginTransaction();
        try {
            $sa = SocioAdherente::find($id);
            if (!$sa) return response()->json(['message' => 'Relación Socio-Adherente no existe'], 404);

            // Policy delete (permiso + cámara)
            $this->authorize('delete', $sa);

            // Soft delete (estados a 0)
            $sa->update(['estado' => 0]);

            $adherente = Adherente::find($sa->id_adherente);
            if ($adherente) {
                if ($adherente->fecha_ingreso && $adherente->fecha_ingreso > $fecha) {
                    return response()->json(['message' => 'La fecha de desafiliación no puede ser menor a la fecha de ingreso.'], 400);
                }
                $adherente->update(['estado' => 0]);
            }

            HistorialSocioAdherente::where('id_socio_adherente', $sa->id)->update([
                'motivo_desafiliacion' => $request->input('motivo_desafiliacion'),
                'fecha_desafiliacion'  => $fecha,
            ]);

            DB::commit();
            return response()->json(['message' => 'Adherente eliminado correctamente'], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);
            return response()->json(['message' => 'Error al eliminar adherente'], 500);
        }
    }
}
