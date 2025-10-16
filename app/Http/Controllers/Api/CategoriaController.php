<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NegocioCategoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = NegocioCategoria::query()->where('is_active', true);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->input('search') . '%');
        }

        $categorias = $query
            ->orderBy('name')
            ->get()
            ->map(fn (NegocioCategoria $categoria) => [
                'id' => $categoria->id,
                'name' => $categoria->name,
                'icon' => $categoria->icon,
            ]);

        return response()->json([
            'data' => $categorias->values()->all(),
            'meta' => [
                'total' => $categorias->count(),
            ],
        ]);
    }
}
