<?php

namespace App\Http\Controllers\Administrador;

use App\Http\Controllers\Controller;
use App\Models\Beneficio;
use App\Models\Negocio;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class BeneficioController extends Controller
{
    protected function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'restricciones' => 'nullable|string',
            'imagen_url' => 'nullable|string|max:255',
            'activo' => 'nullable',
            'aplica_a_todas' => 'nullable',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date',
            'stock_total' => 'nullable|integer|min:0',
            'limite_por_usuario' => 'nullable|integer|min:0',
            'sucursales' => 'nullable|array',
            'sucursales.*' => 'integer|exists:sucursales,id',
        ]);

        $validated['activo'] = $request->has('activo') ? 1 : 0;
        $validated['aplica_a_todas'] = $request->has('aplica_a_todas') ? 1 : 0;
        $validated['fecha_inicio'] = $request->filled('fecha_inicio') ? $request->input('fecha_inicio') : null;
        $validated['fecha_fin'] = $request->filled('fecha_fin') ? $request->input('fecha_fin') : null;

        return $validated;
    }

    protected function syncSucursales(Beneficio $beneficio, bool $aplicaATodas, array $sucursales): void
    {
        if ($aplicaATodas) {
            $beneficio->sucursales()->detach();
            return;
        }

        $sucursales = array_values(array_filter($sucursales, fn ($id) => filled($id)));

        if (count($sucursales) > 0) {
            $beneficio->sucursales()->sync($sucursales);
            return;
        }

        $beneficio->sucursales()->detach();
    }

    public function store(Request $request, Negocio $negocio)
    {
        $payload = $this->validatePayload($request);

        $sucursalesSeleccionadas = $payload['sucursales'] ?? [];

        $beneficio = $negocio->beneficios()->create(Arr::except($payload, ['sucursales']));

        $this->syncSucursales(
            $beneficio,
            (bool) ($payload['aplica_a_todas'] ?? false),
            $sucursalesSeleccionadas
        );

        return redirect()
            ->route('admin.aplicacion_negocios.sucursales', $negocio)
            ->with('success', 'Beneficio creado correctamente.');
    }

    public function edit(Negocio $negocio, Beneficio $beneficio)
    {
        if ($beneficio->negocio_id !== $negocio->id) {
            abort(404);
        }

        $beneficio->loadMissing('sucursales:id,nombre');
        $sucursales = $negocio->sucursales()->orderBy('nombre')->get(['id', 'nombre']);

        return view('administrador.aplicacion.negocios.beneficios-form', [
            'negocio' => $negocio,
            'beneficio' => $beneficio,
            'sucursales' => $sucursales,
        ]);
    }

    public function update(Request $request, Negocio $negocio, Beneficio $beneficio)
    {
        if ($beneficio->negocio_id !== $negocio->id) {
            abort(404);
        }

        $payload = $this->validatePayload($request);

        $sucursalesSeleccionadas = $payload['sucursales'] ?? [];

        $beneficio->update(Arr::except($payload, ['sucursales']));

        $this->syncSucursales(
            $beneficio,
            (bool) ($payload['aplica_a_todas'] ?? false),
            $sucursalesSeleccionadas
        );

        return redirect()
            ->route('admin.aplicacion_negocios.sucursales', $negocio)
            ->with('success', 'Beneficio actualizado correctamente.');
    }
}
