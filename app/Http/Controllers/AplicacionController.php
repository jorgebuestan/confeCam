<?php

namespace App\Http\Controllers;

use App\Models\Camara;
use App\Models\NegocioCategoria;
use App\Models\Noticia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Carbon;

class AplicacionController extends Controller
{
    public function negocios(): View
    {
        return view('administrador.aplicacion.negocios');
    }

    public function noticias(): View
    {
        $noticias = Noticia::with('camaras:id,razon_social')
            ->orderByDesc('created_at')
            ->get();

        $activeNoticias = $noticias->where('estado', 1)->values();
        $inactiveNoticias = $noticias->where('estado', 0)->values();
        $archivedNoticias = $noticias->where('estado', 2)->values();

        $camaras = Camara::query()
            ->orderBy('razon_social')
            ->get(['id', 'razon_social']);

        return view('administrador.aplicacion.noticias', [
            'activeNoticias' => $activeNoticias,
            'inactiveNoticias' => $inactiveNoticias,
            'archivedNoticias' => $archivedNoticias,
            'camaras' => $camaras,
            'totalNoticias' => $noticias->count(),
        ]);
    }

    public function categorias(): View
    {
        $activeCategorias = NegocioCategoria::query()
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get();

        $inactiveCategorias = NegocioCategoria::query()
            ->where('is_active', false)
            ->orderByDesc('created_at')
            ->get();

        $totalCategorias = $activeCategorias->count() + $inactiveCategorias->count();

        return view('administrador.aplicacion.categorias', compact('activeCategorias', 'inactiveCategorias', 'totalCategorias'));
    }

    public function guardarCategoria(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:negocios_categorias,name'],
            'icon' => ['required', 'string', 'max:255'],
        ]);

        $icon = trim($validated['icon']);

        if (str_contains($icon, ':')) {
            [, $icon] = array_pad(explode(':', $icon, 2), 2, null);
        }

        $icon = $icon !== null ? trim((string) $icon) : '';

        if ($icon === '') {
            return back()
                ->withErrors(['icon' => 'Debe seleccionar un icono válido.'])
                ->withInput();
        }

        if (NegocioCategoria::where('icon', $icon)->exists()) {
            return back()
                ->withErrors(['icon' => 'El icono seleccionado ya está en uso.'])
                ->withInput();
        }

        $validated['icon'] = $icon;
        $validated['is_active'] = true;

        NegocioCategoria::create($validated);

        return redirect()
            ->route('admin.aplicacion_categorias')
            ->with('success', 'Categoría creada correctamente.');
    }

    public function actualizarEstado(Request $request, NegocioCategoria $categoria): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $categoria->update([
            'is_active' => (bool) $data['is_active'],
        ]);

        $mensaje = $categoria->is_active
            ? 'Categoría activada correctamente.'
            : 'Categoría desactivada correctamente.';

        return redirect()
            ->route('admin.aplicacion_categorias')
            ->with('success', $mensaje);
    }

    public function guardarNoticia(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'contenido' => ['nullable', 'string'],
            'imagen_url' => ['nullable', 'string', 'max:2048'],
            'es_general' => ['sometimes', 'boolean'],
            'estado' => ['nullable', 'integer', 'in:0,1,2'],
            'published_at' => ['nullable', 'date'],
            'camara_ids' => ['nullable', 'array'],
            'camara_ids.*' => ['integer', 'distinct', 'exists:camaras,id'],
        ]);

        $esGeneral = $request->boolean('es_general', true);
        $estado = (int) ($validated['estado'] ?? 1);
        $camaraIds = $esGeneral ? [] : collect($request->input('camara_ids', []))
            ->filter()
            ->unique()
            ->all();

        if (! $esGeneral && empty($camaraIds)) {
            return back()
                ->withErrors(['camara_ids' => 'Selecciona al menos una cámara para una noticia específica.'])
                ->withInput();
        }

        $publishedAt = $request->filled('published_at')
            ? Carbon::parse($request->input('published_at'))
            : null;

        $noticia = Noticia::create([
            'titulo' => $validated['titulo'],
            'contenido' => $validated['contenido'] ?? null,
            'imagen_url' => $validated['imagen_url'] ?? null,
            'es_general' => $esGeneral,
            'estado' => $estado,
            'published_at' => $publishedAt,
        ]);

        $this->syncNoticiasCamaras($noticia, $esGeneral, $camaraIds);

        return redirect()
            ->route('admin.aplicacion_noticias')
            ->with('success', 'Noticia creada correctamente.');
    }

    public function actualizarNoticia(Request $request, Noticia $noticia): RedirectResponse
    {
        $validated = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'contenido' => ['nullable', 'string'],
            'imagen_url' => ['nullable', 'string', 'max:2048'],
            'es_general' => ['sometimes', 'boolean'],
            'estado' => ['required', 'integer', 'in:0,1,2'],
            'published_at' => ['nullable', 'date'],
            'camara_ids' => ['nullable', 'array'],
            'camara_ids.*' => ['integer', 'distinct', 'exists:camaras,id'],
        ]);

        $esGeneral = $request->boolean('es_general', false);
        $camaraIds = $esGeneral ? [] : collect($request->input('camara_ids', []))
            ->filter()
            ->unique()
            ->all();

        if (! $esGeneral && empty($camaraIds)) {
            return back()
                ->withErrors(['camara_ids' => 'Selecciona al menos una cámara para una noticia específica.'])
                ->withInput();
        }

        $publishedAt = $request->filled('published_at')
            ? Carbon::parse($request->input('published_at'))
            : null;

        $noticia->update([
            'titulo' => $validated['titulo'],
            'contenido' => $validated['contenido'] ?? null,
            'imagen_url' => $validated['imagen_url'] ?? null,
            'es_general' => $esGeneral,
            'estado' => (int) $validated['estado'],
            'published_at' => $publishedAt,
        ]);

        $this->syncNoticiasCamaras($noticia, $esGeneral, $camaraIds);

        return redirect()
            ->route('admin.aplicacion_noticias')
            ->with('success', 'Noticia actualizada correctamente.');
    }

    public function cambiarEstadoNoticia(Request $request, Noticia $noticia): RedirectResponse
    {
        $data = $request->validate([
            'estado' => ['required', 'integer', 'in:0,1,2'],
        ]);

        $noticia->update([
            'estado' => (int) $data['estado'],
        ]);

        $mensaje = match ($noticia->estado) {
            1 => 'Noticia activada correctamente.',
            0 => 'Noticia desactivada correctamente.',
            default => 'Noticia archivada correctamente.',
        };

        return redirect()
            ->route('admin.aplicacion_noticias')
            ->with('success', $mensaje);
    }

    protected function syncNoticiasCamaras(Noticia $noticia, bool $esGeneral, array $camaraIds): void
    {
        if ($esGeneral) {
            $noticia->camaras()->detach();
            return;
        }

        $syncData = collect($camaraIds)
            ->mapWithKeys(fn ($id) => [$id => ['estado' => 1]])
            ->all();

        $noticia->camaras()->sync($syncData);
    }
}
