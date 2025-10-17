<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Noticia;
use Illuminate\Http\JsonResponse;

class NoticiaController extends Controller
{
    public function index(): JsonResponse
    {
        $noticias = Noticia::query()
            ->forCamara(1)
            ->where('estado', 1)
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->get([
                'id',
                'titulo',
                'contenido',
                'imagen_url',
                'published_at',
            ])
            ->map(fn (Noticia $noticia) => [
                'id' => $noticia->id,
                'titulo' => $noticia->titulo,
                'contenido' => $noticia->contenido,
                'imagen_url' => $noticia->imagen_url,
                'published_at' => optional($noticia->published_at)->toIso8601String(),
            ]);

        return response()->json([
            'data' => $noticias,
        ]);
    }
}