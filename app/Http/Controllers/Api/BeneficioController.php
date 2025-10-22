<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Beneficio;
use Illuminate\Http\Request;

class BeneficioController extends Controller
{
    /**
     * Devuelve beneficios visibles para una sucursal específica (visibles, activos y vigentes).
     */
    public function porSucursal(Request $request, $sucursalId)
    {
        $now = now();

        $beneficios = Beneficio::visiblesParaSucursal($sucursalId)
            ->activos()
            ->vigentes($now)
            ->get()
            ->map(function (Beneficio $b) {
                return [
                    'id' => $b->id,
                    'titulo' => $b->titulo,
                    'descripcion' => $b->descripcion,
                    'restricciones' => $b->restricciones,
                    'imagen_url' => $b->imagen_url,
                    'aplica_a_todas' => (bool) $b->aplica_a_todas,
                    'fecha_inicio' => $b->fecha_inicio ? $b->fecha_inicio->toDateString() : null,
                    'fecha_fin' => $b->fecha_fin ? $b->fecha_fin->toDateString() : null,
                    'stock_total' => $b->stock_total,
                    'limite_por_usuario' => $b->limite_por_usuario,
                ];
            });

        return response()->json(['data' => $beneficios]);
    }
}
