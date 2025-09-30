<?php

namespace App\Http\Controllers;

use App\Models\SolicitudSocio;
use App\Models\Camara;
use App\Models\Socio;
use App\Models\TipoPersoneria;
use App\Models\Pais;
use App\Models\Provincia;
use App\Models\Canton;
use App\Models\Parroquia;
use App\Models\TipoIdentificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\EstadoFormulario;
use App\Models\LogActivity;

use Illuminate\Support\Facades\Auth;

class SolicitudSocioController extends Controller
{

    public function index()
    {
        $this->authorize('viewAny', SolicitudSocio::class);
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();

        // Defaults
        $PAIS_DEFAULT     = 57;
        $PROV_DEFAULT     = 2;
        $CANTON_DEFAULT   = 2;

        // Cámaras disponibles según permiso
        if ($u->hasPermissionTo('Camaras - Modulo - Ver Todas')) {
            $camarasOptions = Camara::orderBy('razon_social')->pluck('razon_social', 'id');
        } elseif ($u->camara_id) {
            $camarasOptions = Camara::where('id', $u->camara_id)->pluck('razon_social', 'id');
        } else {
            $camarasOptions = collect();
        }

        // Catálogos
        $tiposPersoneria      = TipoPersoneria::orderBy('descripcion', 'asc')->pluck('descripcion', 'id');
        $tipo_identificacion = TipoIdentificacion::sinRuc()->pluck('descripcion', 'id');
        $paises     = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias = Provincia::where('id_pais', $PAIS_DEFAULT)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $cantones   = Canton::where('id_pais', $PAIS_DEFAULT)->where('id_provincia', $PROV_DEFAULT)
            ->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $parroquias = Parroquia::where('id_pais', $PAIS_DEFAULT)->where('id_provincia', $PROV_DEFAULT)
            ->where('id_canton', $CANTON_DEFAULT)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $estados = EstadoFormulario::pluck('descripcion', 'id');

        // No pasamos $solicitudes (el DataTable lo trae por AJAX)
        return view('administrador.socios.solicitudes_socios', compact(
            'tiposPersoneria',
            'tipo_identificacion',
            'paises',
            'provincias',
            'cantones',
            'parroquias',
            'estados',
            'camarasOptions'
        ));
    }

    public function datatable(Request $r)
    {
        $this->authorize('viewAny', SolicitudSocio::class);
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = auth()->user();

        // Mapeo seguro de columnas (solo columnas reales para ordenar)
        $orderableMap = [
            0 => 'fecha_ingreso',     // nuestra col "Fecha"
            1 => 'id_tipo_personeria', // "Tipo Personería" (si no quieres ordenar, lo desactivas en JS)
            2 => 'identificacion',    // "Identificación"
            3 => 'razon_social',      // "Nombre / Razón Social" (caerá a nombre_persona si es null)
            // 4 = Estado (no ordenable a nivel SQL si no haces join); lo desactivamos en JS
        ];

        $start  = (int) $r->input('start', 0);
        $length = (int) $r->input('length', 10);
        $search = trim((string) data_get($r->input('search'), 'value', ''));

        $orderColIdx = (int) $r->input('order.0.column', 0);
        $orderDir    = strtolower($r->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderBy     = $orderableMap[$orderColIdx] ?? 'id';

        $base = SolicitudSocio::query()->with(['estado', 'tipoPersoneria', 'tipoIdentificacion', 'camara'])
            ->visibleByCamara('camara_id'); // Filtrado por cámara según usuario (Trait)

        // Total sin filtros
        $recordsTotal = (clone $base)->count();

        // Filtro explícito por cámara (solo si puede ver todas)
        if ($user->hasPermissionTo('Camaras - Modulo - Ver Todas') && $r->filled('camara_id')) {
            $base->where('camara_id', (int)$r->camara_id);
        }

        // Búsqueda básica (identificación, razón social, nombre persona, correo)
        if ($search !== '') {
            $base->where(function ($q) use ($search) {
                $q->where('identificacion', 'like', "%{$search}%")
                    ->orWhere('razon_social', 'like', "%{$search}%")
                    ->orWhere('nombre_persona', 'like', "%{$search}%")
                    ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        // Filtros adicionales opcionales (por ejemplo, estado)
        if ($r->filled('estado')) {
            $base->where('id_estado_formulario', (int) $r->input('estado'));
        }
        if ($r->filled('tipo_personeria')) {
            $base->where('id_tipo_personeria', (int) $r->input('tipo_personeria'));
        }
        if ($r->filled('desde')) {
            // espera dd/mm/yyyy; conviértelo si lo envías así
            try {
                $desde = \Carbon\Carbon::createFromFormat('d/m/Y', $r->input('desde'))->format('Y-m-d');
                $base->whereDate('fecha_ingreso', '>=', $desde);
            } catch (\Throwable $e) {
            }
        }
        if ($r->filled('hasta')) {
            try {
                $hasta = \Carbon\Carbon::createFromFormat('d/m/Y', $r->input('hasta'))->format('Y-m-d');
                $base->whereDate('fecha_ingreso', '<=', $hasta);
            } catch (\Throwable $e) {
            }
        }

        // Total con filtros
        $recordsFiltered = (clone $base)->count();

        // Orden + paginación
        $rows = $base->orderBy($orderBy, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        // Mapear filas a tu formato
        $data = $rows->map(function ($s) use ($user) {
            return [
                'id'              => $s->id,
                'fecha'           => ($s->fecha_ingreso?->format('d/m/Y')) ?? optional($s->created_at)->format('d/m/Y'),
                'tipo_personeria' => $s->tipoPersoneria->descripcion ?? $s->id_tipo_personeria,
                'identificacion'  => $s->identificacion,
                'nombre_razon'    => $s->razon_social ?: $s->nombre_persona,
                'estado_text'     => $s->estado->descripcion ?? '—',
                'estado_badge'    => $s->estado_badge ?? 'badge bg-light text-dark',
                'camara'          => $s->camara->razon_social ?? '—',
                // Permisos de acciones según política y estado actual
                'can_ver'       => $user->can('Socios - Solicitudes - Ver'),
                'can_agregar'   => $user->can('Socios - Solicitudes - Agregar'),
                'can_aprobar'   => $user->can('Socios - Solicitudes - Aprobar') && $s->id_estado_formulario !== SolicitudSocio::APROBADO,
                'can_rechazar'  => $user->can('Socios - Solicitudes - Rechazar') && $s->id_estado_formulario !== SolicitudSocio::RECHAZADO,
                'can_eliminar'  => $user->can('Socios - Solicitudes - Eliminar'),
            ];
        });

        // Respuesta DataTables server-side
        return response()->json([
            'draw'            => (int) $r->input('draw'),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }


    public function store(Request $r)
    {
        $this->authorize('create', SolicitudSocio::class);
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();

        $identificacion = $r->input('identificacion') ?: $r->input('identificacion_sin_ruc');
        if (!$identificacion) {
            return response()->json(['ok' => false, 'msg' => 'Identificación requerida.'], 422);
        }

        $fechaIngreso = null;
        if ($r->filled('fecha_ingreso')) {
            try {
                $fechaIngreso = Carbon::createFromFormat('d/m/Y', $r->input('fecha_ingreso'))->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }

        $data = $r->validate([
            'tipo_personeria'       => 'required|integer',
            'tipo_identificacion'   => 'nullable|integer',
            'correo'                => 'required|email|max:255',
            'telefono'              => 'nullable|string|max:50',
            'pais'                  => 'nullable|integer',
            'provincia'             => 'nullable|integer',
            'canton'                => 'nullable|integer',
            'parroquia'             => 'nullable|integer',
            'cedula_representante'  => 'nullable|string|max:20',
            'nombre_representante'  => 'nullable|string|max:150',
            'apellido_representante' => 'nullable|string|max:150',
        ]);

        // Cámara: si NO puede ver todas, se fuerza la suya.
        $camaraId = $u->hasPermissionTo('Camaras - Modulo - Ver Todas')
            ? ($r->integer('camara_id') ?: $u->camara_id)
            : $u->camara_id;

        abort_if(!$camaraId, 422, 'No tiene cámara asignada.');

        $row = SolicitudSocio::create([
            'fecha_ingreso'         => $fechaIngreso,
            'id_tipo_personeria'    => (int) $data['tipo_personeria'],
            'id_tipo_identificacion' => $r->filled('tipo_identificacion') && $r->input('tipo_identificacion') != -1 ? (int)$r->input('tipo_identificacion') : null,
            'identificacion'        => $identificacion,
            'razon_social'          => $r->input('razon_social') ?: null,
            'nombre_persona'        => $r->input('razon_social_nombre') ?: null,
            'correo'                => $data['correo'],
            'telefono'              => $data['telefono'] ?? null,
            'pais_id'               => $r->input('pais') > 0 ? (int)$r->input('pais') : null,
            'provincia_id'          => $r->input('provincia') > 0 ? (int)$r->input('provincia') : null,
            'canton_id'             => $r->input('canton') > 0 ? (int)$r->input('canton') : null,
            'parroquia_id'          => $r->input('parroquia') > 0 ? (int)$r->input('parroquia') : null,
            'direccion'             => $r->input('calle') ?: null,
            'id_estado_formulario'  => SolicitudSocio::EN_PROCESO,
            'camara_id'             => $camaraId,
        ]);

        return response()->json(['ok' => true, 'msg' => 'Solicitud registrada.', 'id' => $row->id]);
    }

    public function cambiarEstado(Request $r, SolicitudSocio $solicitud)
    {
        $to = (int) $r->validate([
            'estado' => 'required|integer|in:1,2,3,4',
            'motivo' => 'nullable|string|max:500',
        ])['estado'];

        // Autoriza según destino
        if ($to === SolicitudSocio::APROBADO) {
            $this->authorize('approve', $solicitud);
        } elseif ($to === SolicitudSocio::RECHAZADO) {
            $this->authorize('reject', $solicitud);
        } else {
            // EN_PROCESO / EN_REVISION → basta con poder ver; ajusta si quieres otro permiso
            $this->authorize('view', $solicitud);
        }

        $from = $solicitud->id_estado_formulario;
        $permitidas = [
            SolicitudSocio::EN_PROCESO  => [SolicitudSocio::EN_REVISION, SolicitudSocio::APROBADO, SolicitudSocio::RECHAZADO],
            SolicitudSocio::EN_REVISION => [SolicitudSocio::APROBADO, SolicitudSocio::RECHAZADO],
            SolicitudSocio::APROBADO    => [],
            SolicitudSocio::RECHAZADO   => [],
        ];
        abort_unless(in_array($to, $permitidas[$from] ?? []), 422, 'Transición no permitida.');

        if ($to === SolicitudSocio::APROBADO) {
            DB::transaction(function () use ($solicitud) {
                // if (!$solicitud->socio_id) {
                //     $socio = Socio::query()
                //         ->where('cedula_ruc', $solicitud->identificacion)
                //         ->orWhere('correo', $solicitud->correo)
                //         ->first();

                //     if (!$socio) {
                //         $socio = Socio::create([
                //             'razon_social' => $solicitud->razon_social ?? $solicitud->nombre_persona,
                //             'cedula_ruc'   => $solicitud->identificacion,
                //             'correo'       => $solicitud->correo,
                //             'telefono'     => $solicitud->telefono,
                //             'direccion'    => $solicitud->direccion,
                //             'estado'       => 1,
                //         ]);
                //     }

                //     $solicitud->socio_id = $socio->id;
                // }
                $solicitud->id_estado_formulario = SolicitudSocio::APROBADO;
                $solicitud->aprobado_at = $solicitud->aprobado_at ?? now();
                $solicitud->save();
            });
        } elseif ($to === SolicitudSocio::RECHAZADO) {
            $solicitud->update([
                'id_estado_formulario' => SolicitudSocio::RECHAZADO,
                'rechazado_at'         => now(),
                'motivo_rechazo'       => $r->input('motivo'),
            ]);
        } else {
            $solicitud->update(['id_estado_formulario' => $to]);
        }

        return response()->json(['ok' => true, 'msg' => 'Estado actualizado.']);
    }


    public function show(SolicitudSocio $solicitud)
    {
        $this->authorize('view', $solicitud);

        // === Logs con el mismo enfoque que detalle_camara ===
        $tableName = (new SolicitudSocio)->getTable(); // asegura coherencia con LogActivity.table_name

        $logIns = LogActivity::with('user')
            ->where('record_id', $solicitud->id)
            ->where('table_name', $tableName)
            ->where('action', 'insert')
            ->orderBy('created_at')
            ->get()
            ->map(function ($log) {
                return [
                    'created_at' => optional($log->created_at)->toDateTimeString(),
                    'user_id'    => $log->user_id,
                    'user'       => [
                        'name'     => optional($log->user)->name,
                        'email'    => optional($log->user)->email,
                        'username' => optional($log->user)->username,
                    ],
                ];
            });

        $logUpd = LogActivity::with('user')
            ->where('record_id', $solicitud->id)
            ->where('table_name', $tableName)
            ->where('action', 'update')
            ->orderBy('created_at')
            ->get()
            ->map(function ($log) {
                return [
                    'created_at' => optional($log->created_at)->toDateTimeString(),
                    'user_id'    => $log->user_id,
                    'user'       => [
                        'name'     => optional($log->user)->name,
                        'email'    => optional($log->user)->email,
                        'username' => optional($log->user)->username,
                    ],
                ];
            });

        $logPayload = [
            'insert' => $logIns[0] ?? null, // primer insert
            'update' => $logUpd ?? null,    // array de updates
        ];

        // Respuesta preparada para llenar el modal
        return response()->json([
            'ok'  => true,
            'data' => [
                'id'                     => $solicitud->id,
                'camara_id'              => $solicitud->camara_id,
                'fecha_ingreso'          => optional($solicitud->fecha_ingreso ?? $solicitud->created_at)->format('d/m/Y'),
                'id_tipo_personeria'     => $solicitud->id_tipo_personeria,
                'id_tipo_identificacion' => $solicitud->id_tipo_identificacion,
                'identificacion'         => $solicitud->identificacion,
                'nombre_persona'         => $solicitud->nombre_persona,
                'razon_social'           => $solicitud->razon_social,
                'correo'                 => $solicitud->correo,
                'telefono'               => $solicitud->telefono,
                'id_pais'                => $solicitud->pais_id,
                'id_provincia'           => $solicitud->provincia_id,
                'id_canton'              => $solicitud->canton_id,
                'id_parroquia'           => $solicitud->parroquia_id,
                'direccion'              => $solicitud->direccion,
                'cedula_representante'   => $solicitud->cedula_representante,
                'nombre_representante'   => $solicitud->nombre_representante,
                'apellido_representante' => $solicitud->apellido_representante,
            ],
            // === Adjuntamos logs para el modal de "Más info" ===
            'camara_log' => $logPayload,
        ]);
    }


    public function update(Request $r, SolicitudSocio $solicitud)
    {
        $this->authorize('update', $solicitud);
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $u */
        $u = auth()->user();

        // Reglas similares al store (ajústalas a tu realidad)
        $rules = [
            'fecha_ingreso'        => ['required', 'date_format:d/m/Y'],
            'tipo_personeria'      => ['required', 'in:1,2,3'],
            'correo'               => ['required', 'email'],
            'telefono'             => ['required', 'regex:/^\+?\d{7,14}$/'],
            'pais'                 => ['nullable', 'integer'],
            'provincia'            => ['nullable', 'integer'],
            'canton'               => ['nullable', 'integer'],
            'parroquia'            => ['nullable', 'integer'],
            'calle'                => ['nullable', 'string', 'max:255'],
        ];

        // Condiciones por tipo de personería
        if ((int)$r->input('tipo_personeria') === 1) {
            $rules['tipo_identificacion']    = ['required', 'integer'];
            $rules['identificacion_sin_ruc'] = ['required', 'digits:10'];
            $rules['razon_social_nombre']    = ['required', 'string', 'max:255'];
        } else {
            $rules['identificacion'] = ['required', 'digits:13'];
            $rules['razon_social']   = ['required', 'string', 'max:255'];
        }
        if ((int)$r->input('tipo_personeria') === 3) {
            $rules['cedula_representante']   = ['required', 'digits:10'];
            $rules['nombre_representante']   = ['required', 'string', 'max:255'];
            $rules['apellido_representante'] = ['required', 'string', 'max:255'];
        }

        $data = $r->validate($rules);

        // Permitir cambiar camara SOLO a quien ve todas:
        if ($u->hasPermissionTo('Camaras - Modulo - Ver Todas') && $r->filled('camara_id')) {
            $solicitud->camara_id = (int)$r->camara_id;
        }

        // Mapear al esquema de BD
        $solicitud->fecha_ingreso        = \Carbon\Carbon::createFromFormat('d/m/Y', $data['fecha_ingreso'])->format('Y-m-d');
        $solicitud->id_tipo_personeria   = (int)$data['tipo_personeria'];
        $solicitud->correo               = $data['correo'];
        $solicitud->telefono             = $data['telefono'];

        // Ubicación (si la manejas)
        $solicitud->pais_id              = $r->input('pais') ?: null;
        $solicitud->provincia_id         = $r->input('provincia') ?: null;
        $solicitud->canton_id            = $r->input('canton') ?: null;
        $solicitud->parroquia_id         = $r->input('parroquia') ?: null;
        $solicitud->direccion            = $r->input('calle');

        if ((int)$data['tipo_personeria'] === 1) {
            $solicitud->id_tipo_identificacion = (int)$data['tipo_identificacion'];
            $solicitud->identificacion         = $data['identificacion_sin_ruc']; // aquí guardas la cédula
            $solicitud->nombre_persona         = $data['razon_social_nombre'];
            $solicitud->razon_social           = null;
            // limpia representante
            $solicitud->cedula_representante   = null;
            $solicitud->nombre_representante   = null;
            $solicitud->apellido_representante = null;
        } else {
            $solicitud->id_tipo_identificacion = null; // no aplica cuando hay RUC directo
            $solicitud->identificacion         = $data['identificacion']; // RUC
            $solicitud->razon_social           = $data['razon_social'];
            $solicitud->nombre_persona         = null;

            if ((int)$data['tipo_personeria'] === 3) {
                $solicitud->cedula_representante   = $data['cedula_representante'];
                $solicitud->nombre_representante   = $data['nombre_representante'];
                $solicitud->apellido_representante = $data['apellido_representante'];
            } else {
                $solicitud->cedula_representante   = null;
                $solicitud->nombre_representante   = null;
                $solicitud->apellido_representante = null;
            }
        }

        $solicitud->save();

        return response()->json(['ok' => true, 'msg' => 'Solicitud actualizada.']);
    }



    public function destroy(SolicitudSocio $solicitud)
    {
        $this->authorize('delete', $solicitud);
        $solicitud->delete();

        return response()->json(['ok' => true, 'msg' => 'Solicitud eliminada.']);
    }
}
