<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Beneficio;
use App\Models\Cupon;
use Illuminate\Http\Request;

class CuponController extends Controller
{
    public function store(Request $request, Beneficio $beneficio)
    {
        $validated = $request->validate([
            'sucursal_id' => ['nullable', 'exists:sucursales,id'],
        ]);

        $usuario = $request->user();
        if (!$usuario) {
            return response()->json([
                'message' => 'No se pudo identificar al usuario autenticado.',
            ], 401);
        }

        if (!$beneficio->estaVigente()) {
            return response()->json([
                'message' => 'El beneficio no se encuentra vigente.',
            ], 422);
        }

        $timezone = config('app.timezone', 'UTC');
        $now = now($timezone);

        $cuponActivo = Cupon::where('beneficio_id', $beneficio->id)
            ->where('emitido_a_usuario_id', $usuario->id)
            ->where('estado', 1)
            ->where(function ($q) use ($now) {
                $q->whereNull('expira_en')->orWhere('expira_en', '>', $now);
            })
            ->latest('created_at')
            ->first();

        if ($cuponActivo) {
            return response()->json([
                'codigo' => $cuponActivo->codigo,
            ]);
        }

        $codigo = $this->generarCodigoUnico();
        $expiraEn = $now->copy()->addMinutes(3);

        Cupon::where('beneficio_id', $beneficio->id)
            ->where('emitido_a_usuario_id', $usuario->id)
            ->where('estado', 1)
            ->delete();

        Cupon::where('emitido_a_usuario_id', $usuario->id)
            ->where('beneficio_id', $beneficio->id)
            ->whereNotNull('expira_en')
            ->where('expira_en', '<=', $now)
            ->delete();

        Cupon::create([
            'beneficio_id' => $beneficio->id,
            'codigo' => $codigo,
            'emitido_a_usuario_id' => $usuario->id,
            'emitido_por_sucursal_id' => $validated['sucursal_id'] ?? null,
            'estado' => 1,
            'expira_en' => $expiraEn,
        ]);

        return response()->json([
            'codigo' => $codigo,
        ], 201);
    }

    public function validar(Request $request)
    {
        $validated = $request->validate([
            'codigo' => ['required', 'string', 'size:8'],
            'sucursal_id' => ['required', 'exists:sucursales,id'],
        ]);

        $codigo = strtoupper($validated['codigo']);
        $sucursalId = (int) $validated['sucursal_id'];

        $timezone = config('app.timezone', 'UTC');
        $now = now($timezone);

        $cupon = Cupon::where('codigo', $codigo)
            ->where('estado', 1)
            ->where(function ($q) use ($now) {
                $q->whereNull('expira_en')->orWhere('expira_en', '>', $now);
            })
            ->first();

        if (!$cupon) {
            return response()->json([
                'valido' => false,
                'message' => 'Cupón inválido o expirado.',
            ], 404);
        }

        if ((int) $cupon->emitido_por_sucursal_id !== $sucursalId) {
            return response()->json([
                'valido' => false,
                'message' => 'La sucursal no coincide con el cupón.',
            ], 422);
        }

        return response()->json([
            'valido' => true,
            'codigo' => $cupon->codigo,
            'usuario_id' => $cupon->emitido_a_usuario_id,
            'beneficio_id' => $cupon->beneficio_id,
            'expira_en' => $cupon->expira_en?->setTimezone($timezone)->toIso8601String(),
        ]);
    }

    protected function generarCodigoUnico(): string
    {
        do {
            $codigo = $this->codigoAleatorioSeguro(8);
        } while (Cupon::where('codigo', $codigo)->exists());

        return $codigo;
    }

    protected function codigoAleatorioSeguro(int $longitud): string
    {
        $alfabeto = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $codigo = '';

        for ($i = 0; $i < $longitud; $i++) {
            $indice = random_int(0, strlen($alfabeto) - 1);
            $codigo .= $alfabeto[$indice];
        }

        return $codigo;
    }
}
