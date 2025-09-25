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
        $this->authorize('viewAny', SocioAdherente::class);

        $columns = [
            0 => 'adherentes.identificacion',
            1 => 'adherentes.nombres',
            2 => 'adherentes.apellidos',
            3 => 'socios_adherentes.estado',
            4 => 'socios_adherentes.id',
        ];

        $validator = Validator::make($request->all(), [
            'id_socio'               => 'sometimes|integer|nullable',
            'busqueda'               => 'sometimes|string|nullable',
            'estado'                 => 'sometimes|integer|nullable',
            'start'                  => 'sometimes|integer|nullable',
            'length'                 => 'sometimes|integer|nullable',
            'with_socio'             => 'sometimes|boolean|nullable',
            'with_adherente'         => 'sometimes|boolean|nullable',
            'mostrar_no_afiliados'   => 'sometimes|boolean|nullable',
            'order'                  => 'sometimes|array|nullable',
            'order.0.column'         => 'sometimes|integer|nullable',
            'order.0.dir'            => 'sometimes|in:asc,desc|nullable',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        $data = $validator->validated();

        // Rama: mostrar adherentes NO afiliados (adherentes.estado=0)
        if (!empty($data['mostrar_no_afiliados'])) {
            $query = Adherente::query()
                ->when(!empty($data['busqueda']), function ($q) use ($data) {
                    $b = $data['busqueda'];
                    $q->where(function ($w) use ($b) {
                        $w->where('identificacion', 'like', "%{$b}%")
                            ->orWhere('nombres', 'like', "%{$b}%")
                            ->orWhere('apellidos', 'like', "%{$b}%");
                    });
                })
                ->where('estado', 0);

            if (isset($data['order']['0']['column'])) {
                $orderCol = $columns[$data['order']['0']['column']] ?? 'adherentes.nombres';
                $orderDir = $data['order']['0']['dir'] ?? 'asc';
                $query->orderBy($orderCol, $orderDir);
            }

            $totalFiltered = $query->count();
            $start  = $data['start']  ?? 0;
            $length = $data['length'] ?? 10;

            $adherentes = $query->skip($start)->take($length)->get();

            if ($adherentes->isEmpty()) {
                return response()->json([
                    'draw' => intval($request['draw']) ?? 1,
                    'recordsTotal' => Adherente::count(),
                    'recordsFiltered' => 0,
                    'data' => [],
                ]);
            }

            $u = $request->user();
            $canEdit = $u->can('Socios - Adherentes - Editar');

            $response = $adherentes->map(function ($adherente) use ($canEdit) {
                $btnReafiliar = '';
                if ($canEdit) {
                    $btnReafiliar = '<button class="btn btn-info mb-1 reafiliar-socio-adherente flex-grow-1 flex-shrink-1" style="min-width: 100px;" data-id="' . $adherente->id . '">Reafiliar</button>';
                }
                $socioAnteriorAdherente = SocioAdherente::where('id_adherente', $adherente->id)->with('historial')->first();

                return array_merge($adherente->toArray(), [
                    'id_adherente'   => $adherente->id,
                    'identificacion' => $adherente->identificacion ?? '',
                    'nombres'        => $adherente->nombres ?? '',
                    'apellidos'      => $adherente->apellidos ?? '',
                    'estado'         => 'No Afiliado',
                    'socio_anterior' => $socioAnteriorAdherente ?: null,
                    'btn'            => '<div class="d-flex justify-content-center align-items-center flex-wrap gap-2">' . $btnReafiliar . '</div>',
                ]);
            });

            return response()->json([
                'draw'            => intval($request['draw']) ?? 1,
                'recordsTotal'    => Adherente::count(),
                'recordsFiltered' => $totalFiltered,
                'data'            => $response,
            ]);
        }

        // Rama: adherentes ligados (socios_adherentes)
        $u = $request->user();
        $puedeVerTodas = $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');
        $camaraIdUser  = (int)($u->camara_id ?? 0);

        $socioAdherentes = SocioAdherente::query()
            ->when(isset($data['id_socio']) && $data['id_socio'], fn($q) => $q->where('socios_adherentes.id_socio', $data['id_socio']))
            ->when(!isset($data['id_socio']) && !$puedeVerTodas && $camaraIdUser, function ($q) use ($camaraIdUser) {
                $q->join('camaras_socios as cs', function ($j) use ($camaraIdUser) {
                    $j->on('cs.socio_id', '=', 'socios_adherentes.id_socio')
                        ->where('cs.camara_id', $camaraIdUser)
                        ->where('cs.estado', 1);
                });
            })
            ->when(!empty($data['busqueda']), function ($q) use ($data) {
                $b = $data['busqueda'];
                $q->leftJoin('adherentes', 'socios_adherentes.id_adherente', '=', 'adherentes.id')
                    ->leftJoin('socios', 'socios_adherentes.id_socio', '=', 'socios.id')
                    ->where(function ($w) use ($b) {
                        $w->where('adherentes.identificacion', 'like', "%{$b}%")
                            ->orWhere('adherentes.nombres', 'like', "%{$b}%")
                            ->orWhere('adherentes.apellidos', 'like', "%{$b}%");
                    })
                    ->select(['socios_adherentes.*']);
            })
            ->when(isset($data['estado']), fn($q) => $q->where('socios_adherentes.estado', $data['estado']))
            ->when(isset($data['with_socio']), fn($q) => $q->with('socio'))
            ->when(isset($data['with_adherente']), fn($q) => $q->with('adherente'));

        if (isset($data['order']['0']['column'])) {
            $orderCol = $columns[$data['order']['0']['column']] ?? 'socios_adherentes.id';
            $orderDir = $data['order']['0']['dir'] ?? 'asc';
            $socioAdherentes->leftJoin('adherentes as a2', 'socios_adherentes.id_adherente', '=', 'a2.id')
                ->leftJoin('socios as s2', 'socios_adherentes.id_socio', '=', 's2.id')
                ->select(['socios_adherentes.*'])
                ->orderBy($orderCol, $orderDir);
        }

        $totalFiltered = $socioAdherentes->count();

        $start  = $data['start']  ?? 0;
        $length = $data['length'] ?? 10;
        $socioAdherentes->skip($start)->take($length);

        $socioAdherentes = $socioAdherentes->get()->filter(function ($sa) {
            return isset($sa->adherente); // asegura que exista el adherente
        });

        if ($socioAdherentes->isEmpty()) {
            return response()->json([
                'draw'            => intval($request['draw']) ?? 1,
                'recordsTotal'    => SocioAdherente::count(),
                'recordsFiltered' => 0,
                'data'            => [],
            ]);
        }

        $response = $socioAdherentes->map(function ($sa) use ($u) {
            // Logs (como los tenías)
            $logIns = LogActivity::with('user')->where('record_id', $sa->id)->where('table_name', 'socios_adherentes')->where('action', 'insert')->get();
            $logMod = LogActivity::with('user')->where('record_id', $sa->id)->where('table_name', 'adherentes')->where('action', 'update')->get();

            $logIns = $logIns->map(function ($log) {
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

            $logMod = $logMod->map(function ($log) {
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

            $logs = ['insert' => $logIns[0] ?? null, 'update' => $logMod ?? null];

            // Formato de fecha
            if ($sa->adherente && $sa->adherente->fecha_ingreso) {
                try {
                    $sa->adherente->fecha_ingreso = Carbon::createFromFormat('Y-m-d', $sa->adherente->fecha_ingreso)->format('d/m/Y');
                } catch (\Throwable $e) {
                }
            }

            // -------- Botones con permisos + Policy --------
            $btns = '<div class="d-flex justify-content-center align-items-center">';
            // Editar
            if ($u->can('Socios - Adherentes - Editar') && Gate::allows('update', $sa)) {
                $btns .= '<button class="btn btn-outline-warning btn-sm rounded-pill edit-modal" title="Modificar" data-id="' . $sa->id . '">&nbsp;<i class="fa-solid fa-pencil"></i>&nbsp;</button>&nbsp;';
            }
            // Eliminar (soft)
            if ($u->can('Socios - Adherentes - Eliminar') && Gate::allows('delete', $sa)) {
                $btns .= '<button class="btn btn-outline-danger btn-sm rounded-pill delete-socio-adherente" title="Desafiliar" data-id="' . $sa->id . '">&nbsp;<i class="fa-solid fa-trash"></i>&nbsp;</button>';
            }
            $btns .= '</div>';
            // ------------------------------------------------

            return array_merge($sa->toArray(), [
                'logs'           => $logs,
                'identificacion' => $sa->adherente->identificacion ?? '',
                'nombres'        => $sa->adherente->nombres ?? '',
                'apellidos'      => $sa->adherente->apellidos ?? '',
                'estado'         => $sa->estado == 1 ? 'Afiliado' : 'No Afiliado',
                'btn'            => $btns,
            ]);
        })->filter()->values();

        if ($response->isEmpty()) {
            return response()->json([
                'draw'            => intval($request['draw']) ?? 1,
                'recordsTotal'    => SocioAdherente::count(),
                'recordsFiltered' => 0,
                'data'            => [],
            ]);
        }

        return response()->json([
            'draw'            => intval($request['draw']) ?? 1,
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

    public function update(Request $request, int $id )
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
