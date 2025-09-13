<?php

namespace App\Http\Controllers;

use App\Models\SolicitudSocio;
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
use Illuminate\Support\Facades\Auth;

class SolicitudSocioController extends Controller
{

    public function index()
    {
        $this->authorize('viewAny', SolicitudSocio::class);

        // Defaults
        $PAIS_DEFAULT     = 57;
        $PROV_DEFAULT     = 2;
        $CANTON_DEFAULT   = 2;

        // Catálogos
        $tiposPersoneria      = TipoPersoneria::orderBy('descripcion', 'asc')->pluck('descripcion', 'id');
        $tipo_identificacion = TipoIdentificacion::sinRuc()->pluck('descripcion', 'id');
        $paises     = Pais::orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $provincias = Provincia::where('id_pais', $PAIS_DEFAULT)->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $cantones   = Canton::where('id_pais', $PAIS_DEFAULT)->where('id_provincia', $PROV_DEFAULT)
            ->orderBy('nombre', 'asc')->pluck('nombre', 'id');
        $parroquias = Parroquia::where('id_pais', $PAIS_DEFAULT)->where('id_provincia', $PROV_DEFAULT)
            ->where('id_canton', $CANTON_DEFAULT)->orderBy('nombre', 'asc')->pluck('nombre', 'id');

        // No pasamos $solicitudes (el DataTable lo trae por AJAX)
        return view('administrador.socios.solicitudes_socios', compact(
            'tiposPersoneria',
            'tipo_identificacion',
            'paises',
            'provincias',
            'cantones',
            'parroquias'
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

        $base = SolicitudSocio::query()->with(['estado', 'tipoPersoneria', 'tipoIdentificacion']);

        // Total sin filtros
        $recordsTotal = (clone $base)->count();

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
            // 'camara_id' => $user->camara_id ?? null, // si corresponde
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
                if (!$solicitud->socio_id) {
                    $socio = Socio::query()
                        ->where('cedula_ruc', $solicitud->identificacion)
                        ->orWhere('correo', $solicitud->correo)
                        ->first();

                    if (!$socio) {
                        $socio = Socio::create([
                            'razon_social' => $solicitud->razon_social ?? $solicitud->nombre_persona,
                            'cedula_ruc'   => $solicitud->identificacion,
                            'correo'       => $solicitud->correo,
                            'telefono'     => $solicitud->telefono,
                            'direccion'    => $solicitud->direccion,
                            'estado'       => 1,
                        ]);
                    }

                    $solicitud->socio_id = $socio->id;
                }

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

    public function destroy(SolicitudSocio $solicitud)
    {
        $this->authorize('delete', $solicitud);
        $solicitud->delete();

        return response()->json(['ok' => true, 'msg' => 'Solicitud eliminada.']);
    }
}
