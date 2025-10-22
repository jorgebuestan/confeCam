<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Beneficio;
use App\Models\Negocio;
use Illuminate\Http\Request;

class NegocioController extends Controller
{
    /**
     * Devuelve negocios activos con sus sucursales activas y los beneficios activos por sucursal.
     * Protegido por middleware en la ruta (auth:sanctum + app.api).
     */
    public function activos(Request $request)
    {
        $now = now();

        $negocios = Negocio::where('activo', true)
            ->with([
                'categoria', // Asegura que la relación esté cargada
                'sucursales' => function ($q) {
                    $q->where('activo', true)->where('id_camara', 1);
                }
            ])
            ->get();

        $result = $negocios->map(function (Negocio $negocio) use ($now) {
            return [
                'id' => $negocio->id,
                'nombre' => $negocio->nombre,
                'descripcion' => $negocio->descripcion,
                'imagen_principal' => $negocio->imagen_principal,
                'logo_url' => $negocio->logo_url,
                'categoria' => $negocio->categoria->name ?? null,
                'sucursales' => $negocio->sucursales->map(function ($sucursal) use ($negocio, $now) {
                    $beneficiosCount = Beneficio::visiblesParaSucursal($sucursal->id)
                        ->activos()
                        ->vigentes($now)
                        ->deNegocio($negocio->id)
                        ->count();

                    return [
                        'id' => $sucursal->id,
                        'nombre' => $sucursal->nombre,
                        'ciudad' => $sucursal->ciudad ?? null,
                        'zona' => $sucursal->zona ?? null,
                        'beneficios_count' => $beneficiosCount,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json(['data' => $result]);
    }
}
