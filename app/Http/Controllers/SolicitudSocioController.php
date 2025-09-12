<?php

namespace App\Http\Controllers;

use App\Models\SolicitudSocio;
use App\Models\Socio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SolicitudSocioController extends Controller
{

    public function index()
    {
        $this->authorize('viewAny', SolicitudSocio::class);
        // No pasamos $solicitudes porque DataTables las trae por AJAX
        return view('administrador.socios.solicitudes_socios');
    }

    public function datatable(Request $r)
    {
        $this->authorize('viewAny', SolicitudSocio::class);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = Auth::user();

        $rows = SolicitudSocio::query()
            ->with(['estado', 'tipoPersoneria', 'tipoIdentificacion'])
            ->latest('id')
            ->get();

        $data = $rows->map(function ($s) use ($user) {
            return [
                'id'               => $s->id,
                'fecha'            => ($s->fecha_ingreso?->format('d/m/Y')) ?? optional($s->created_at)->format('d/m/Y'),
                'tipo_personeria'  => $s->tipoPersoneria->descripcion ?? $s->id_tipo_personeria,
                'identificacion'   => $s->identificacion,
                'nombre_razon'     => $s->razon_social ?: $s->nombre_persona,
                'estado_text'      => $s->estado->descripcion ?? '—',
                'estado_badge'     => $s->estado_badge ?? 'badge bg-light text-dark',
                'can_ver'        => $user->can('Socios - Solicitudes - Ver'),
                'can_agregar'    => $user->can('Socios - Solicitudes - Agregar'),
                'can_aprobar'    => $user->can('Socios - Solicitudes - Aprobar') && $s->id_estado_formulario !== SolicitudSocio::APROBADO,
                'can_rechazar'   => $user->can('Socios - Solicitudes - Rechazar') && $s->id_estado_formulario !== SolicitudSocio::RECHAZADO,
                'can_eliminar'   => $user->can('Socios - Solicitudes - Eliminar'),
            ];
        });

        return response()->json(['data' => $data]);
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
