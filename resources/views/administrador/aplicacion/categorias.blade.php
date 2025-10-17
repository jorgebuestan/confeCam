@extends('layouts.app')

@section('suppress_global_success', 'true')

@section('pagename', 'Categorías')

@section('content')
    <div class="container">
        <div class="col-lg-11 text-end my-4 d-flex justify-content-start">
            <a href="{{ route('dashboard') }}" id="backToDashboard" class="btn btn-outline-secondary btn-sm">← Volver al dashboard</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-5">
                <section class="card h-100">
                    <header class="card-header">
                        <h2 class="card-title">Nueva categoría</h2>
                    </header>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.aplicacion_categorias.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="name" class="form-label">Nombre <span class="text-danger">*</span></label>
                                <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="255" autocomplete="off">
                            </div>
                            <div class="mb-3">
                                <label for="icon" class="form-label">Icono <span class="text-danger">*</span></label>
                                <input type="text" id="icon" name="icon" class="form-control" value="{{ old('icon') }}" required maxlength="255" placeholder="Ej: home" autocomplete="off" list="expoIconNameSuggestions">
                                <datalist id="expoIconNameSuggestions"></datalist>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Vista previa</label>
                                <div class="border rounded d-flex flex-column align-items-center justify-content-center p-3 gap-2 min-h-[120px]">
                                    <span id="expoIconPreviewGlyph" class="expo-icon-preview d-none text-5xl leading-none" aria-hidden="true"></span>
                                    <span id="expoIconPreviewName" class="small text-muted d-none"></span>
                                    <span id="expoIconPreviewPlaceholder" class="text-muted text-center small">La vista previa aparecerá aquí cuando ingreses o selecciones un icono compatible.</span>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Explorar iconos Ionicons</label>
                                <div class="border rounded p-3 bg-light">
                                    <div class="row g-2 align-items-center mb-3">
                                        <div class="col-12">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text">Ionicons</span>
                                                <input type="text" id="expoIconSearch" class="form-control" placeholder="Buscar por nombre (ej: airplane, camera)">
                                            </div>
                                        </div>
                                    </div>
                                    <div id="expoIconGallerySummary" class="expo-icon-gallery-summary text-muted text-xs mb-2 d-none"></div>
                                    <div id="expoIconGallery" class="expo-icon-gallery d-flex flex-wrap gap-2 max-h-72 overflow-y-auto pr-1"></div>
                                    <div id="expoIconGalleryEmpty" class="text-center text-muted small py-3 d-none">No se encontraron iconos con el filtro actual.</div>
                                </div>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Guardar categoría</button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>

            <div class="col-lg-7">
                <section class="card h-100">
                    <header class="card-header d-flex gap-2 align-items-center">
                        <h2 class="card-title mb-0">Listado de categorías</h2>
                        <span class="badge bg-primary">{{ $totalCategorias }}</span>
                    </header>
                    <div class="card-body p-0">
                        <ul class="nav nav-tabs px-3 pt-3" id="categoriasTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="categorias-activas-tab" data-bs-toggle="tab" data-bs-target="#categorias-activas" type="button" role="tab" aria-controls="categorias-activas" aria-selected="true">
                                    Activas <span class="badge bg-success ms-1">{{ $activeCategorias->count() }}</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="categorias-inactivas-tab" data-bs-toggle="tab" data-bs-target="#categorias-inactivas" type="button" role="tab" aria-controls="categorias-inactivas" aria-selected="false">
                                    Inactivas <span class="badge bg-secondary ms-1">{{ $inactiveCategorias->count() }}</span>
                                </button>
                            </li>
                        </ul>
                        <div class="tab-content p-3" id="categoriasTabContent">
                            <div class="tab-pane fade show active" id="categorias-activas" role="tabpanel" aria-labelledby="categorias-activas-tab">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th scope="col" style="width: 60px">#</th>
                                                <th scope="col">Nombre</th>
                                                <th scope="col">Icono</th>
                                                <th scope="col" style="width: 140px">Estado</th>
                                                <th scope="col" style="width: 160px">Creada</th>
                                                <th scope="col" style="width: 180px">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($activeCategorias as $categoria)
                                                @php
                                                    $rawIcon = trim((string) $categoria->icon);
                                                    $ioniconName = '';

                                                    if ($rawIcon !== '') {
                                                        if (preg_match('/^ionicons:(.+)$/i', $rawIcon, $matches)) {
                                                            $ioniconName = trim($matches[1]);
                                                        } elseif (preg_match('/^[a-z0-9\-]+$/i', $rawIcon)) {
                                                            $ioniconName = $rawIcon;
                                                        }
                                                    }

                                                    $isIonicons = $ioniconName !== '';
                                                @endphp
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td class="fw-semibold">{{ $categoria->name }}</td>
                                                    <td>
                                                        @if ($isIonicons)
                                                            <span class="d-inline-flex align-items-center">
                                                                <span class="expo-icon-glyph text-2xl leading-none" data-expo-icon="{{ 'ionicons:' . $ioniconName }}" aria-hidden="true"></span>
                                                            </span>
                                                        @else
                                                            <span class="text-muted">Sin icono</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success">Activa</span>
                                                    </td>
                                                    <td>{{ $categoria->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                                    <td>
                                                        <form method="POST" action="{{ route('admin.aplicacion_categorias.estado', $categoria) }}" class="d-inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="is_active" value="0">
                                                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                                                Desactivar
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-4">Aún no existen categorías activas.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="categorias-inactivas" role="tabpanel" aria-labelledby="categorias-inactivas-tab">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th scope="col" style="width: 60px">#</th>
                                                <th scope="col">Nombre</th>
                                                <th scope="col">Icono</th>
                                                <th scope="col" style="width: 140px">Estado</th>
                                                <th scope="col" style="width: 160px">Creada</th>
                                                <th scope="col" style="width: 180px">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($inactiveCategorias as $categoria)
                                                @php
                                                    $rawIcon = trim((string) $categoria->icon);
                                                    $ioniconName = '';

                                                    if ($rawIcon !== '') {
                                                        if (preg_match('/^ionicons:(.+)$/i', $rawIcon, $matches)) {
                                                            $ioniconName = trim($matches[1]);
                                                        } elseif (preg_match('/^[a-z0-9\-]+$/i', $rawIcon)) {
                                                            $ioniconName = $rawIcon;
                                                        }
                                                    }

                                                    $isIonicons = $ioniconName !== '';
                                                @endphp
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td class="fw-semibold">{{ $categoria->name }}</td>
                                                    <td>
                                                        @if ($isIonicons)
                                                            <span class="d-inline-flex align-items-center">
                                                                <span class="expo-icon-glyph text-2xl leading-none" data-expo-icon="{{ 'ionicons:' . $ioniconName }}" aria-hidden="true"></span>
                                                            </span>
                                                        @else
                                                            <span class="text-muted">Sin icono</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-secondary">Inactiva</span>
                                                    </td>
                                                    <td>{{ $categoria->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                                    <td>
                                                        <form method="POST" action="{{ route('admin.aplicacion_categorias.estado', $categoria) }}" class="d-inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="is_active" value="1">
                                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                                Activar
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-4">No hay categorías inactivas.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const iconInput = document.getElementById('icon');
            const previewGlyph = document.getElementById('expoIconPreviewGlyph');
            const previewName = document.getElementById('expoIconPreviewName');
            const previewPlaceholder = document.getElementById('expoIconPreviewPlaceholder');
            const iconSearchInput = document.getElementById('expoIconSearch');
            const iconGallery = document.getElementById('expoIconGallery');
            const iconGalleryEmpty = document.getElementById('expoIconGalleryEmpty');
            const iconGallerySummary = document.getElementById('expoIconGallerySummary');
            const iconNameDatalist = document.getElementById('expoIconNameSuggestions');

            if (!iconInput || !previewGlyph || !previewPlaceholder) {
                return;
            }

            const ICON_PACKS = [
                {
                    slug: 'ionicons',
                    displayName: 'Ionicons',
                    fontFamily: 'ExpoIonicons',
                    fontUrl: 'https://unpkg.com/@expo/vector-icons@latest/build/vendor/react-native-vector-icons/Fonts/Ionicons.ttf',
                    glyphMapUrl: 'https://unpkg.com/@expo/vector-icons@latest/build/vendor/react-native-vector-icons/glyphmaps/Ionicons.json',
                    aliases: ['ionicon', 'ionicons', 'ion icons', 'ion-icons', 'ioniconsold'],
                    variations: null
                }
            ];

            const aliasMap = new Map();
            ICON_PACKS.forEach(pack => {
                const identifiers = new Set([pack.slug, pack.fontFamily, ...(pack.aliases || [])]);
                identifiers.forEach(id => aliasMap.set(normalizePackId(id), pack));
            });

            const glyphCache = new Map();
            const fontPromises = new Map();
            const glyphPromises = new Map();

            const MAX_RENDERED_ICONS = 200;
            const EXPO_OPTION_BASE_CLASSES = 'btn btn-light border expo-icon-option d-flex flex-col items-center justify-center gap-2 text-xl cursor-pointer w-28 min-h-[90px]';
            const EXPO_GLYPH_BASE_CLASSES = 'text-xs leading-none';

            function normalizePackId(value = '') {
                return value.toString().toLowerCase().replace(/[^a-z0-9]/g, '');
            }

            function resolvePack(value = '') {
                const normalized = normalizePackId(value);
                return aliasMap.get(normalized) || null;
            }

            function parseIconValue(rawValue = '') {
                const value = (rawValue || '').trim();

                if (!value) {
                    return {
                        pack: null,
                        iconName: '',
                        descriptor: '',
                        raw: value
                    };
                }

                let packCandidate = null;
                let iconName = '';

                if (value.includes(':')) {
                    const [packPart, iconPart] = value.split(':');
                    packCandidate = resolvePack(packPart);
                    iconName = (iconPart || '').trim();
                } else {
                    packCandidate = ICON_PACKS[0];
                    iconName = value;
                }

                if (!packCandidate || !iconName) {
                    return {
                        pack: packCandidate,
                        iconName: iconName || '',
                        descriptor: '',
                        raw: value
                    };
                }

                return {
                    pack: packCandidate,
                    iconName,
                    descriptor: `${packCandidate.slug}:${iconName}`,
                    raw: value
                };
            }

            function ensureFontLoaded(pack, variantKey = null) {
                const fontMeta = (() => {
                    if (variantKey && pack.variations) {
                        const normalizedVariant = normalizePackId(variantKey);
                        const variantMeta = Object.entries(pack.variations).find(([key]) => normalizePackId(key) === normalizedVariant);
                        if (variantMeta) {
                            const [, meta] = variantMeta;
                            return { key: `${pack.slug}:${normalizedVariant}`, fontFamily: meta.fontFamily, fontUrl: meta.fontUrl };
                        }
                    }
                    return { key: `${pack.slug}:base`, fontFamily: pack.fontFamily, fontUrl: pack.fontUrl };
                })();

                if (fontPromises.has(fontMeta.key)) {
                    return fontPromises.get(fontMeta.key);
                }

                const fontFace = new FontFace(fontMeta.fontFamily, `url(${fontMeta.fontUrl})`);
                const promise = fontFace.load().then(loadedFace => {
                    document.fonts.add(loadedFace);
                    return loadedFace;
                }).catch(error => {
                    console.error(`No se pudo cargar la fuente ${fontMeta.fontFamily} (${pack.displayName}):`, error);
                    throw error;
                });

                fontPromises.set(fontMeta.key, promise);
                return promise;
            }

            function preloadPackFonts(pack) {
                const promises = [ensureFontLoaded(pack)];
                if (pack.variations) {
                    Object.keys(pack.variations).forEach(variant => promises.push(ensureFontLoaded(pack, variant)));
                }
                return Promise.all(promises);
            }

            function loadGlyphMap(pack) {
                if (glyphCache.has(pack.slug)) {
                    return Promise.resolve(glyphCache.get(pack.slug));
                }

                if (glyphPromises.has(pack.slug)) {
                    return glyphPromises.get(pack.slug);
                }

                const promise = fetch(pack.glyphMapUrl)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`Respuesta no válida (${response.status})`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        glyphCache.set(pack.slug, data);
                        glyphPromises.delete(pack.slug);
                        return data;
                    })
                    .catch(error => {
                        glyphPromises.delete(pack.slug);
                        console.error(`No se pudo cargar el mapa de glifos para ${pack.displayName}:`, error);
                        throw error;
                    });

                glyphPromises.set(pack.slug, promise);
                return promise;
            }

            function codepointToChar(codepoint) {
                if (codepoint == null) {
                    return null;
                }

                let value = codepoint;

                if (Array.isArray(codepoint)) {
                    value = codepoint[0];
                }

                if (typeof value === 'string') {
                    const trimmed = value.trim();
                    const base = trimmed.startsWith('0x') ? 16 : 10;
                    const parsed = Number.parseInt(trimmed.replace(/^0x/i, ''), base);
                    value = Number.isFinite(parsed) ? parsed : NaN;
                }

                if (typeof value !== 'number' || !Number.isFinite(value)) {
                    return null;
                }

                return String.fromCodePoint(value);
            }

            function showPreview(char, pack, iconName) {
                if (!char) {
                    previewGlyph.classList.add('d-none');
                    previewName.classList.add('d-none');
                    previewPlaceholder.classList.remove('d-none');
                    return;
                }

                previewGlyph.style.fontFamily = pack.fontFamily;
                previewGlyph.textContent = char;
                previewGlyph.classList.remove('d-none');
                if (iconName) {
                    previewName.textContent = `${pack.displayName} · ${iconName}`;
                    previewName.classList.remove('d-none');
                } else {
                    previewName.classList.add('d-none');
                }
                previewPlaceholder.classList.add('d-none');
            }

            function clearPreview(message) {
                previewGlyph.classList.add('d-none');
                previewName.classList.add('d-none');
                previewGlyph.textContent = '';
                previewPlaceholder.textContent = message || 'La vista previa aparecerá aquí cuando ingreses o selecciones un icono compatible.';
                previewPlaceholder.classList.remove('d-none');
            }

            function resolveIconGlyph(pack, iconName, glyphMap) {
                const glyphEntry = glyphMap?.[iconName];
                if (glyphEntry == null) {
                    return null;
                }

                let variantKey = null;
                let rawCodepoint = glyphEntry;

                if (Array.isArray(glyphEntry)) {
                    rawCodepoint = glyphEntry[0];
                    if (glyphEntry.length > 1 && typeof glyphEntry[1] === 'string') {
                        variantKey = glyphEntry[1];
                    }
                } else if (typeof glyphEntry === 'object') {
                    const { code, fontFamily, font, style } = glyphEntry;
                    rawCodepoint = code ?? glyphEntry.codePoint ?? glyphEntry.glyph ?? glyphEntry.decimal;
                    variantKey = fontFamily || font || style || variantKey;
                }

                const char = codepointToChar(rawCodepoint);
                if (!char) {
                    return null;
                }

                let fontFamily = pack.fontFamily;
                if (variantKey && pack.variations) {
                    const normalizedVariant = normalizePackId(variantKey);
                    const variantMeta = Object.entries(pack.variations).find(([key]) => normalizePackId(key) === normalizedVariant);
                    if (variantMeta) {
                        fontFamily = variantMeta[1].fontFamily;
                        variantKey = variantMeta[0];
                    }
                }

                return { char, fontFamily, variantKey };
            }

            async function updatePreviewFromInput({ updateGalleryPack = true } = {}) {
                const parsed = parseIconValue(iconInput.value);

                if (!parsed.raw) {
                    clearPreview('La vista previa aparecerá aquí cuando ingreses un icono (ej. «home» o «ionicons:home»).');
                    if (updateGalleryPack) {
                        setSelectedPack({ ensureRendered: true });
                    }
                    return;
                }

                if (!parsed.pack) {
                    clearPreview('El valor debe comenzar con «ionicons» o sólo indicar el nombre del icono.');
                    return;
                }

                if (!parsed.iconName) {
                    clearPreview('Selecciona un icono dentro de Ionicons para mostrar la vista previa.');
                    if (updateGalleryPack) {
                        setSelectedPack({ ensureRendered: true });
                    }
                    return;
                }

                try {
                    await preloadPackFonts(parsed.pack);
                    const glyphMap = await loadGlyphMap(parsed.pack);
                    const glyph = resolveIconGlyph(parsed.pack, parsed.iconName, glyphMap);

                    if (!glyph) {
                        clearPreview('No se encontró el icono solicitado dentro del paquete. Usa el buscador para confirmar el nombre.');
                    } else {
                        await ensureFontLoaded(parsed.pack, glyph.variantKey ?? null);
                        showPreview(glyph.char, { ...parsed.pack, fontFamily: glyph.fontFamily }, parsed.iconName);
                    }

                    if (updateGalleryPack) {
                        setSelectedPack({ ensureRendered: true, highlightIcon: parsed.iconName });
                    }

                    populateNameSuggestions(parsed.pack, glyphMap);
                } catch (error) {
                    clearPreview('No se pudo mostrar la vista previa del icono. Verifica tu conexión e intenta nuevamente.');
                }
            }

            function populateNameSuggestions(pack, glyphMap) {
                if (!iconNameDatalist) {
                    return;
                }
                iconNameDatalist.innerHTML = '';
                Object.keys(glyphMap)
                    .sort((a, b) => a.localeCompare(b))
                    .forEach(iconName => {
                        const option = document.createElement('option');
                        option.value = iconName;
                        iconNameDatalist.appendChild(option);
                    });
            }

            function renderIconGallery(pack, glyphMap, { filter = '', highlightIcon = null } = {}) {
                if (!iconGallery) {
                    return;
                }

                const normalizedFilter = filter.trim().toLowerCase();
                const icons = Object.keys(glyphMap);
                const filteredIcons = normalizedFilter
                    ? icons.filter(name => name.toLowerCase().includes(normalizedFilter))
                    : icons;

                const totalMatches = filteredIcons.length;
                const iconsToRender = filteredIcons.slice(0, MAX_RENDERED_ICONS);
                iconGallery.innerHTML = '';

                iconsToRender.forEach(iconName => {
                    const glyph = resolveIconGlyph(pack, iconName, glyphMap);
                    const char = glyph?.char ?? '';
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = `${EXPO_OPTION_BASE_CLASSES} ${iconName === highlightIcon ? 'border-primary' : ''}`;
                    button.dataset.packSlug = pack.slug;
                    button.dataset.iconName = iconName;
                    button.title = `${pack.displayName}: ${iconName}`;

                    const glyphSpan = document.createElement('span');
                    glyphSpan.className = EXPO_GLYPH_BASE_CLASSES;
                    if (char) {
                        glyphSpan.style.fontFamily = glyph.fontFamily;
                        glyphSpan.textContent = char;
                    } else {
                        glyphSpan.classList.add('text-muted');
                        glyphSpan.textContent = '—';
                    }
                    button.appendChild(glyphSpan);

                    const labelSpan = document.createElement('span');
                    labelSpan.className = 'text-muted text-wrap text-center text-xs';
                    labelSpan.textContent = iconName;
                    button.appendChild(labelSpan);

                    iconGallery.appendChild(button);
                });

                if (iconGallerySummary) {
                    if (totalMatches > 0) {
                        iconGallerySummary.textContent = totalMatches > MAX_RENDERED_ICONS
                            ? `Mostrando ${iconsToRender.length} de ${totalMatches} iconos. Usa el buscador para afinar los resultados.`
                            : `Se encontraron ${totalMatches} iconos disponibles en ${pack.displayName}.`;
                        iconGallerySummary.classList.remove('d-none');
                    } else {
                        iconGallerySummary.classList.add('d-none');
                        iconGallerySummary.textContent = '';
                    }
                }

                if (iconGalleryEmpty) {
                    iconGalleryEmpty.classList.toggle('d-none', totalMatches > 0);
                }
            }

            function setSelectedPack({ ensureRendered = false, highlightIcon = null } = {}) {
                const pack = ICON_PACKS[0];
                preloadPackFonts(pack)
                    .then(() => loadGlyphMap(pack))
                    .then(glyphMap => {
                        if (ensureRendered) {
                            renderIconGallery(pack, glyphMap, { filter: iconSearchInput?.value || '', highlightIcon });
                        }
                        populateNameSuggestions(pack, glyphMap);
                    })
                    .catch(() => {
                        if (iconGallery) {
                            iconGallery.innerHTML = '';
                        }
                    });
            }

            function hydrateSavedIcons() {
                const iconElements = document.querySelectorAll('[data-expo-icon]');
                iconElements.forEach(async element => {
                    const parsed = parseIconValue(element.getAttribute('data-expo-icon'));
                    if (!parsed.pack || !parsed.iconName) {
                        return;
                    }
                    try {
                        await preloadPackFonts(parsed.pack);
                        const glyphMap = await loadGlyphMap(parsed.pack);
                        const glyph = resolveIconGlyph(parsed.pack, parsed.iconName, glyphMap);
                        if (glyph?.char) {
                            await ensureFontLoaded(parsed.pack, glyph.variantKey ?? null);
                            element.style.fontFamily = glyph.fontFamily;
                            element.textContent = glyph.char;
                            element.title = `${parsed.pack.displayName}: ${parsed.iconName}`;
                        }
                    } catch (error) {
                        console.warn('No se pudo renderizar el icono almacenado:', parsed.descriptor || parsed.raw, error);
                    }
                });
            }

            iconInput.addEventListener('input', () => {
                updatePreviewFromInput({ updateGalleryPack: true });
            });

            if (iconGallery) {
                iconGallery.addEventListener('click', event => {
                    const button = event.target.closest('.expo-icon-option');
                    if (!button) {
                        return;
                    }
                    const { iconName } = button.dataset;
                    if (!iconName) {
                        return;
                    }
                    iconInput.value = iconName;
                    iconInput.focus();
                    iconInput.dispatchEvent(new Event('input'));
                });
            }

            if (iconSearchInput) {
                iconSearchInput.addEventListener('input', () => {
                    const pack = ICON_PACKS[0];
                    loadGlyphMap(pack)
                        .then(glyphMap => {
                            renderIconGallery(pack, glyphMap, { filter: iconSearchInput.value });
                        })
                        .catch(() => {
                            iconGallery.innerHTML = '';
                            iconGalleryEmpty?.classList.remove('d-none');
                        });
                });
            }

            updatePreviewFromInput({ updateGalleryPack: true });
            hydrateSavedIcons();
        });
    </script>
@endsection
