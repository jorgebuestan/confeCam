<?php

namespace App\Http\Controllers;

use App\Models\AppBanner;
use App\Models\Camara;
use App\Models\Negocio;
use App\Models\NegocioCategoria;
use App\Models\Noticia;
use App\Models\Sucursal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AplicacionController extends Controller
{
    public function negocios(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $base = Negocio::query()
            ->with('categoria:id,name')
            ->withCount('sucursales')
            ->orderByDesc('created_at');

        if ($q !== '') {
            $base->where('nombre', 'like', "%{$q}%");
        }

        // activos (paginador estándar `page`)
        $activeNegocios = (clone $base)
            ->where('activo', true)
            ->paginate(12)->withQueryString();

        // inactivos (paginador independiente `inactivos_page`)
        $inactiveNegocios = (clone $base)
            ->where('activo', false)
            ->paginate(12, ['*'], 'inactivos_page')->withQueryString();

        $categorias = NegocioCategoria::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'icon']);

        $totalNegocios = Negocio::query()
            ->when($q !== '', fn ($query) => $query->where('nombre', 'like', "%{$q}%"))
            ->count();

        return view('administrador.aplicacion.negocios', [
            'activeNegocios' => $activeNegocios,
            'inactiveNegocios' => $inactiveNegocios,
            'categorias' => $categorias,
            'totalNegocios' => $totalNegocios,
            'q' => $q,
        ]);
    }

    public function guardarNegocio(Request $request): RedirectResponse
    {
        $payload = $this->validateNegocioPayload($request);

        $negocio = Negocio::create([
            'categoria_id' => (int) $payload['categoria_id'],
            'nombre' => trim($payload['nombre']),
            'descripcion' => $payload['descripcion'] ?? null,
            'imagen_principal' => filled($payload['imagen_principal'] ?? null) ? trim($payload['imagen_principal']) : null,
            'telefono_contacto' => filled($payload['telefono_contacto'] ?? null) ? trim($payload['telefono_contacto']) : null,
            'logo_url' => trim($payload['logo_url']),
            'redes' => collect($payload['redes'] ?? [])
                ->map(fn ($valor) => is_string($valor) ? trim($valor) : $valor)
                ->filter(fn ($valor) => filled($valor))
                ->all(),
            'activo' => $this->toBoolean($payload['activo'] ?? null, true),
        ]);

        return redirect()
            ->route('admin.aplicacion_negocios')
            ->with('success', 'Negocio creado correctamente. Ahora puedes gestionar sus sucursales desde el listado.');
    }

    public function sucursales(Negocio $negocio): View
    {
        $negocio->load('categoria:id,name');

        $sucursales = $negocio->sucursales()
            ->with([
                'horarios' => fn ($query) => $query->orderBy('dia_semana'),
                'camara:id,razon_social',
            ])
            ->orderByDesc('created_at')
            ->get();

        $camaras = Camara::query()
            ->orderBy('razon_social')
            ->get(['id', 'razon_social']);

        $ciudades = \App\Models\Ciudad::where('estado', true)->orderBy('nombre')->get(['id', 'nombre']);

        $beneficios = $negocio->beneficios()->orderByDesc('created_at')->get();
        return view('administrador.aplicacion.negocios.sucursales', [
            'negocio' => $negocio,
            'sucursales' => $sucursales,
            'totalSucursales' => $sucursales->count(),
            'camaras' => $camaras,
            'ciudades' => $ciudades,
            'beneficios' => $beneficios,
        ]);
    }

    public function guardarSucursal(Request $request, Negocio $negocio): RedirectResponse
    {
        $payload = $this->validateSucursalPayload($request);

        $zonaNormalizada = filled($payload['zona'] ?? null)
            ? strtolower(trim($payload['zona']))
            : null;

        $sucursal = $negocio->sucursales()->create([
            'nombre' => trim($payload['nombre']),
            'email' => strtolower(trim($payload['email'])),
            'password' => bcrypt($payload['password']),
            'ciudad' => filled($payload['ciudad'] ?? null) ? trim($payload['ciudad']) : null,
            'zona' => $zonaNormalizada,
            'id_camara' => (int) $payload['id_camara'],
            'activo' => $this->toBoolean($payload['activo'] ?? null, true),
        ]);

        $horarios = collect($payload['horarios'] ?? [])
            ->sortBy('dia')
            ->values();

        foreach ($horarios as $horario) {
            $cerrado = $this->toBoolean(Arr::get($horario, 'cerrado'));
            $abre = Arr::get($horario, 'abre');
            $cierra = Arr::get($horario, 'cierra');

            $sucursal->horarios()->create([
                'dia_semana' => (int) Arr::get($horario, 'dia'),
                'abre' => $cerrado ? null : (filled($abre) ? $abre : null),
                'cierra' => $cerrado ? null : (filled($cierra) ? $cierra : null),
                'cerrado' => $cerrado,
            ]);
        }

        return redirect()
            ->route('admin.aplicacion_negocios.sucursales', $negocio)
            ->with('success', 'Sucursal creada correctamente.');
    }

    public function editarSucursal(Negocio $negocio, Sucursal $sucursal): View
    {
        if ($sucursal->negocio_id !== $negocio->id) {
            abort(404);
        }

        $sucursal->load([
            'horarios' => fn ($query) => $query->orderBy('dia_semana'),
            'camara:id,razon_social',
        ]);

        $weekdayLabels = [
            0 => 'Lunes',
            1 => 'Martes',
            2 => 'Miércoles',
            3 => 'Jueves',
            4 => 'Viernes',
            5 => 'Sábado',
            6 => 'Domingo',
        ];

        $camaras = Camara::query()
            ->orderBy('razon_social')
            ->get(['id', 'razon_social']);

        $ciudades = \App\Models\Ciudad::where('estado', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return view('administrador.aplicacion.negocios.sucursales.editar', [
            'negocio' => $negocio,
            'sucursal' => $sucursal,
            'camaras' => $camaras,
            'ciudades' => $ciudades,
            'weekdayLabels' => $weekdayLabels,
        ]);
    }

    public function actualizarSucursal(Request $request, Negocio $negocio, Sucursal $sucursal): RedirectResponse
    {
        if ($sucursal->negocio_id !== $negocio->id) {
            abort(404);
        }

        $payload = $this->validateSucursalPayload($request, $sucursal);

        $zonaNormalizada = filled($payload['zona'] ?? null)
            ? strtolower(trim($payload['zona']))
            : null;

        $updateData = [
            'nombre' => trim($payload['nombre']),
            'email' => strtolower(trim($payload['email'])),
            'ciudad' => filled($payload['ciudad'] ?? null) ? trim($payload['ciudad']) : null,
            'zona' => $zonaNormalizada,
            'id_camara' => (int) $payload['id_camara'],
            'activo' => $this->toBoolean($payload['activo'] ?? null, $sucursal->activo),
        ];

        if (filled($payload['password'])) {
            $updateData['password'] = $payload['password'];
        }

        $sucursal->update($updateData);

        $horarios = collect($payload['horarios'] ?? [])
            ->sortBy('dia')
            ->values();

        $sucursal->horarios()->delete();

        foreach ($horarios as $horario) {
            $cerrado = $this->toBoolean(Arr::get($horario, 'cerrado'));
            $abre = Arr::get($horario, 'abre');
            $cierra = Arr::get($horario, 'cierra');

            $sucursal->horarios()->create([
                'dia_semana' => (int) Arr::get($horario, 'dia'),
                'abre' => $cerrado ? null : (filled($abre) ? $abre : null),
                'cierra' => $cerrado ? null : (filled($cierra) ? $cierra : null),
                'cerrado' => $cerrado,
            ]);
        }

        return redirect()
            ->route('admin.aplicacion_negocios.sucursales.editar', [$negocio, $sucursal])
            ->with('success', 'Sucursal actualizada correctamente.');
    }

    public function editarNegocio(Negocio $negocio): View
    {
        $negocio->load('categoria:id,name');

        $categorias = NegocioCategoria::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'icon']);

        return view('administrador.aplicacion.negocios.editar', [
            'negocio' => $negocio,
            'categorias' => $categorias,
        ]);
    }

    public function actualizarNegocio(Request $request, Negocio $negocio): RedirectResponse
    {
        $payload = $this->validateNegocioPayload($request);

        $negocio->update([
            'categoria_id' => (int) $payload['categoria_id'],
            'nombre' => trim($payload['nombre']),
            'descripcion' => $payload['descripcion'] ?? null,
            'imagen_principal' => filled($payload['imagen_principal'] ?? null) ? trim($payload['imagen_principal']) : null,
            'telefono_contacto' => filled($payload['telefono_contacto'] ?? null) ? trim($payload['telefono_contacto']) : null,
            'logo_url' => trim($payload['logo_url']),
            'redes' => collect($payload['redes'] ?? [])
                ->map(fn ($valor) => is_string($valor) ? trim($valor) : $valor)
                ->filter(fn ($valor) => filled($valor))
                ->all(),
            'activo' => $this->toBoolean($payload['activo'] ?? null, $negocio->activo),
        ]);

        return redirect()
            ->route('admin.aplicacion_negocios')
            ->with('success', 'Negocio actualizado correctamente.');
    }

    public function cambiarEstadoNegocio(Request $request, Negocio $negocio): RedirectResponse
    {
        $payload = $request->validate([
            'activo' => ['required', 'boolean'],
        ]);

        $negocio->update([
            'activo' => $this->toBoolean($payload['activo']),
        ]);

        $mensaje = $negocio->activo
            ? 'Negocio activado correctamente.'
            : 'Negocio desactivado correctamente.';

        return redirect()
            ->route('admin.aplicacion_negocios')
            ->with('success', $mensaje);
    }

    public function cambiarEstadoSucursal(Request $request, Negocio $negocio, Sucursal $sucursal): RedirectResponse
    {
        if ($sucursal->negocio_id !== $negocio->id) {
            abort(404);
        }

        $payload = $request->validate([
            'activo' => ['required', 'boolean'],
        ]);

        $sucursal->update([
            'activo' => $this->toBoolean($payload['activo'], $sucursal->activo),
        ]);

        $mensaje = $sucursal->activo
            ? 'Sucursal activada correctamente.'
            : 'Sucursal desactivada correctamente.';

        return redirect()
            ->route('admin.aplicacion_negocios.sucursales', $negocio)
            ->with('success', $mensaje);
    }

    public function banners(Request $request): View
    {
        $selectedCamaraId = $this->resolveSelectedCamaraId($request);

        $banners = AppBanner::with('camara')
            ->where('is_active', true)
            ->where('camara_id', $selectedCamaraId)
            ->orderBy('orden')
            ->orderByDesc('created_at')
            ->get();

        $camaras = Camara::query()
            ->orderBy('razon_social')
            ->get(['id', 'razon_social']);

        return view('administrador.aplicacion.banners', [
            'activeBanners' => $banners,
            'totalBanners' => $banners->count(),
            'camaras' => $camaras,
            'selectedCamaraId' => $selectedCamaraId,
        ]);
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

    public function guardarBanner(Request $request): RedirectResponse
    {
        $data = $this->validateBannerPayload($request);

        $existing = AppBanner::query()
            ->where('camara_id', $data['camara_id'])
            ->where('orden', $data['orden'])
            ->first();

        if ($existing) {
            $existing->update($data);

            return redirect()
                ->route('admin.aplicacion_banners', ['camara_id' => $data['camara_id']])
                ->with('success', 'Banner actualizado correctamente (se reemplazó el mismo orden).');
        }

        AppBanner::create($data);

        return redirect()
            ->route('admin.aplicacion_banners', ['camara_id' => $data['camara_id']])
            ->with('success', 'Banner creado correctamente.');
    }

    public function actualizarBanner(Request $request, AppBanner $banner): RedirectResponse
    {
        $data = $this->validateBannerPayload($request);

        $conflictingBanner = AppBanner::query()
            ->where('camara_id', $data['camara_id'])
            ->where('orden', $data['orden'])
            ->where('id', '!=', $banner->id)
            ->first();

        if ($conflictingBanner) {
            $conflictingBanner->update(['is_active' => false]);
        }

        $banner->update($data);

        return redirect()
            ->route('admin.aplicacion_banners', ['camara_id' => $data['camara_id']])
            ->with('success', 'Banner actualizado correctamente.');
    }

    public function cambiarEstadoBanner(Request $request, AppBanner $banner): RedirectResponse
    {
        $payload = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $banner->update([
            'is_active' => (bool) $payload['is_active'],
        ]);

        $mensaje = $banner->is_active
            ? 'Banner activado correctamente.'
            : 'Banner desactivado correctamente.';

        return redirect()
            ->route('admin.aplicacion_banners', ['camara_id' => $banner->camara_id])
            ->with('success', $mensaje);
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

    protected function validateBannerPayload(Request $request): array
    {
        $validated = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'imagen_url' => ['required', 'string', 'max:2048'],
            'orden' => ['required', 'integer', 'between:1,3'],
            'is_active' => ['required', 'boolean'],
            'camara_id' => ['required', 'integer', 'exists:camaras,id'],
        ]);

        return [
            'titulo' => $validated['titulo'],
            'imagen_url' => $validated['imagen_url'],
            'orden' => (int) $validated['orden'],
            'is_active' => $request->boolean('is_active'),
            'camara_id' => $validated['camara_id'],
        ];
    }

    protected function resolveSelectedCamaraId(Request $request): int
    {
        $sessionKey = 'app_banners.selected_camara_id';
        $camaraId = $request->query('camara_id');

        if ($camaraId !== null) {
            $camaraId = (int) $camaraId;
            session()->put($sessionKey, $camaraId);
        } else {
            $camaraId = (int) session()->get($sessionKey, 1);
        }

        $exists = Camara::whereKey($camaraId)->exists();
        if (! $exists) {
            $camaraId = Camara::query()->orderBy('id')->value('id') ?? 1;
            session()->put($sessionKey, $camaraId);
        }

        return $camaraId;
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

    protected function validateNegocioPayload(Request $request): array
    {
        $rules = [
            'categoria_id' => ['required', 'integer', 'exists:negocios_categorias,id'],
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'telefono_contacto' => ['nullable', 'string', 'max:255'],
            'imagen_principal' => ['nullable', 'url', 'max:2048'],
            'logo_url' => ['required', 'url', 'max:2048'],
            'activo' => ['sometimes', 'boolean'],
            'redes' => ['nullable', 'array'],
            'redes.facebook' => ['nullable', 'url', 'max:2048'],
            'redes.instagram' => ['nullable', 'url', 'max:2048'],
            'redes.whatsapp' => ['nullable', 'string', 'max:255'],
            'redes.sitio_web' => ['nullable', 'url', 'max:2048'],
        ];

        $messages = [
            'categoria_id.required' => 'La categoría es obligatoria.',
            'categoria_id.exists' => 'La categoría seleccionada no es válida.',
            'nombre.required' => 'El nombre del negocio es obligatorio.',
            'nombre.max' => 'El nombre del negocio no puede exceder 255 caracteres.',
            'logo_url.required' => 'El logo del negocio es obligatorio.',
            'logo_url.url' => 'El logo debe ser una URL válida.',
            'logo_url.max' => 'La URL del logo no puede exceder 2048 caracteres.',
            'imagen_principal.url' => 'La imagen principal debe ser una URL válida.',
            'imagen_principal.max' => 'La URL de la imagen principal no puede exceder 2048 caracteres.',
            'redes.facebook.url' => 'Ingresa un enlace válido de Facebook.',
            'redes.instagram.url' => 'Ingresa un enlace válido de Instagram.',
            'redes.whatsapp.max' => 'El número de WhatsApp no puede exceder 255 caracteres.',
            'redes.sitio_web.url' => 'Ingresa un enlace válido para el sitio web.',
        ];

        return Validator::make($request->all(), $rules, $messages)->validate();
    }

    protected function validateSucursalPayload(Request $request, ?Sucursal $sucursal = null): array
    {
        $emailRule = Rule::unique('sucursales', 'email');

        if ($sucursal) {
            $emailRule->ignore($sucursal->id);
        }

        $passwordRules = $sucursal
            ? ['nullable', 'string', 'min:8', 'max:255', 'confirmed']
            : ['required', 'string', 'min:8', 'max:255', 'confirmed'];

        $rules = [
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $emailRule],
            'password' => $passwordRules,
            'ciudad' => ['nullable', 'string', 'max:255'],
            'zona' => ['nullable', 'string', 'max:255'],
            'id_camara' => ['required', 'integer', 'exists:camaras,id'],
            'activo' => ['sometimes', 'boolean'],
            'horarios' => ['required', 'array', 'size:7'],
            'horarios.*.dia' => ['required', 'integer', 'between:0,6'],
            'horarios.*.cerrado' => ['sometimes', 'boolean'],
            'horarios.*.abre' => ['nullable', 'date_format:H:i'],
            'horarios.*.cierra' => ['nullable', 'date_format:H:i'],
        ];

        $messages = [
            'nombre.required' => 'El nombre de la sucursal es obligatorio.',
            'email.required' => 'El correo de la sucursal es obligatorio.',
            'email.email' => 'El correo de la sucursal debe ser válido.',
            'email.unique' => 'El correo de la sucursal ya está registrado.',
            'password.required' => 'La contraseña de la sucursal es obligatoria.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'zona.max' => 'La zona no puede exceder 255 caracteres.',
            'id_camara.required' => 'Selecciona la cámara a la que pertenece la sucursal.',
            'id_camara.exists' => 'La cámara seleccionada no es válida.',
            'horarios.required' => 'Debes definir los horarios para la sucursal.',
            'horarios.size' => 'Debes definir los horarios para los siete días.',
            'horarios.*.dia.required' => 'Cada horario debe incluir el día correspondiente.',
            'horarios.*.dia.between' => 'El día del horario debe estar entre lunes y domingo.',
            'horarios.*.abre.date_format' => 'El formato de apertura debe ser HH:mm.',
            'horarios.*.cierra.date_format' => 'El formato de cierre debe ser HH:mm.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($request) {
            $horarios = $request->input('horarios', []);

            foreach ($horarios as $dia => $horario) {
                $cerrado = filter_var(Arr::get($horario, 'cerrado'), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
                if (! $cerrado) {
                    $abre = Arr::get($horario, 'abre');
                    $cierra = Arr::get($horario, 'cierra');

                    if (! filled($abre) || ! filled($cierra)) {
                        $validator->errors()->add("horarios.$dia", 'Debes indicar la hora de apertura y cierre o marcar como cerrado.');
                    }

                    if (filled($abre) && filled($cierra) && $cierra <= $abre) {
                        $validator->errors()->add("horarios.$dia", 'La hora de cierre debe ser posterior a la de apertura.');
                    }
                }
            }
        });

        return $validator->validate();
    }

    protected function toBoolean($value, bool $default = false): bool
    {
        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value !== 0;
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return $default;
            }
        }

        $filtered = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return $filtered ?? $default;
    }
}
