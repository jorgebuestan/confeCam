@extends('layouts.app')

@section('suppress_global_success', 'true')

@section('pagename', 'Sucursales')

@section('content')
    @php
        // La base de datos usa 0..6 y aquí 0 corresponde a Lunes y 6 a Domingo.
        // Esta convención (0 = Lunes) es la que requieren las tablas `sucursal_horarios`.
        $weekdayLabels = [
            0 => 'Lunes',
            1 => 'Martes',
            2 => 'Miércoles',
            3 => 'Jueves',
            4 => 'Viernes',
            5 => 'Sábado',
            6 => 'Domingo',
        ];

        $boolFilter = function ($value, $default = false) {
            if ($value === null) {
                return $default;
            }

            $filtered = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

            return $filtered ?? $default;
        };

        $rawHorarios = old('horarios', []);
        $normalizedHorarios = [];

        foreach ($weekdayLabels as $day => $label) {
            $dayData = $rawHorarios[$day] ?? [];

            $normalizedHorarios[$day] = [
                'dia' => $day,
                'cerrado' => $boolFilter($dayData['cerrado'] ?? null, false),
                'abre' => $dayData['abre'] ?? '',
                'cierra' => $dayData['cierra'] ?? '',
            ];
        }

        $camaras = $camaras ?? collect();
        $selectedCamaraId = old('id_camara');

        if ($selectedCamaraId === null) {
            $selectedCamaraId = optional($camaras->firstWhere('id', 1))->id ?? optional($camaras->first())->id;
        }

        $ciudades = $ciudades ?? collect();
        $formSucursal = [
            'nombre' => old('nombre'),
            'email' => old('email'),
            'ciudad' => old('ciudad'),
            'zona' => old('zona'),
            'id_camara' => $selectedCamaraId,
            'activo' => $boolFilter(old('activo'), true),
            'horarios' => $normalizedHorarios,
        ];

        $activeTab = $errors->any() ? 'crear' : 'listado';
    @endphp

    <div class="container">
        <div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <a href="{{ route('admin.aplicacion_negocios') }}" class="btn btn-outline-secondary btn-sm">← Volver a negocios</a>
            <span class="text-muted small">Gestiona aquí las sucursales del negocio seleccionado.</span>
        </div>

        <section class="negocio-overview card border-0 shadow-sm mb-4">
            <div class="row g-0 align-items-stretch">
                <div class="col-12 col-lg-5">
                    <div class="negocio-cover ratio ratio-16x9 bg-light">
                        <img src="{{ $negocio->imagen_principal ?? $negocio->logo_url }}" alt="Imagen de {{ $negocio->nombre }}" class="negocio-cover-img">
                    </div>
                </div>
                <div class="col-12 col-lg-7">
                    <div class="card-body h-100 d-flex flex-column justify-content-center">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="negocio-logo-wrapper {{ $negocio->logo_url ? '' : 'negocio-logo-placeholder' }}">
                                @if ($negocio->logo_url)
                                    <img src="{{ $negocio->logo_url }}" alt="Logo de {{ $negocio->nombre }}" class="negocio-logo-img">
                                @else
                                    <span class="negocio-logo-initial">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($negocio->nombre, 0, 1)) }}</span>
                                @endif
                            </div>
                            <div>
                                <h1 class="h4 mb-1">{{ $negocio->nombre }}</h1>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    @if ($negocio->categoria)
                                        <span class="badge bg-light text-dark border">{{ $negocio->categoria->name }}</span>
                                    @endif
                                    <span class="badge bg-primary-subtle text-primary">{{ $totalSucursales }} sucursal{{ $totalSucursales === 1 ? '' : 'es' }}</span>
                                    <span class="badge {{ $negocio->activo ? 'bg-success' : 'bg-secondary' }}">{{ $negocio->activo ? 'Activo' : 'Inactivo' }}</span>
                                </div>
                            </div>
                        </div>
                        @if ($negocio->descripcion)
                            <p class="text-muted small mb-3">{{ \Illuminate\Support\Str::limit($negocio->descripcion, 180) }}</p>
                        @endif
                        <dl class="row small mb-0 negocio-summary-meta">
                            @if ($negocio->telefono_contacto)
                                <dt class="col-sm-4 text-muted">Teléfono</dt>
                                <dd class="col-sm-8 mb-1">{{ $negocio->telefono_contacto }}</dd>
                            @endif
                            <dt class="col-sm-4 text-muted">Creado</dt>
                            <dd class="col-sm-8 mb-1">
                                {{-- Mostrar en zona horaria UTC-5 (America/Lima) para evitar desfases de día --}}
                                {{ optional($negocio->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}
                            </dd>
                            <dt class="col-sm-4 text-muted">Actualizado</dt>
                            <dd class="col-sm-8">
                                {{ optional($negocio->updated_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>
        </section>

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

        <ul class="nav nav-tabs" id="sucursalesTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link @if ($activeTab === 'listado') active @endif" id="listado-tab" data-bs-toggle="tab" data-bs-target="#sucursalesListado" type="button" role="tab" aria-controls="sucursalesListado" aria-selected="{{ $activeTab === 'listado' ? 'true' : 'false' }}">
                    Sucursales
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link @if ($activeTab === 'crear') active @endif" id="crear-tab" data-bs-toggle="tab" data-bs-target="#sucursalesCrear" type="button" role="tab" aria-controls="sucursalesCrear" aria-selected="{{ $activeTab === 'crear' ? 'true' : 'false' }}">
                    Registrar nueva sucursal
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link @if ($activeTab === 'beneficios') active @endif" id="beneficios-tab" data-bs-toggle="tab" data-bs-target="#beneficiosListado" type="button" role="tab" aria-controls="beneficiosListado" aria-selected="{{ $activeTab === 'beneficios' ? 'true' : 'false' }}">
                    Beneficios
                </button>
            </li>
        </ul>

        <div class="tab-content" id="sucursalesTabsContent">
            <div class="tab-pane fade @if ($activeTab === 'listado') show active @endif" id="sucursalesListado" role="tabpanel" aria-labelledby="listado-tab">
                <section class="card border-0 shadow-sm">
                    <header class="card-header d-flex align-items-center gap-2">
                        <h2 class="card-title mb-0">Sucursales registradas</h2>
                        <span class="badge bg-primary">{{ $totalSucursales }}</span>
                    </header>
                    <div class="card-body">
                        @if ($sucursales->isEmpty())
                            <div class="text-center text-muted py-5">
                                <p class="mb-1">Todavía no se han registrado sucursales para este negocio.</p>
                                <p class="small">Utiliza la pestaña "Registrar nueva sucursal" para agregar la primera.</p>
                            </div>
                        @else
                            @include('administrador.aplicacion.negocios.partials.cards-sucursales', [
                                'sucursales' => $sucursales,
                                'weekdayLabels' => $weekdayLabels,
                                'negocio' => $negocio,
                            ])
                        @endif
                    </div>
                </section>
            </div>

            <div class="tab-pane fade @if ($activeTab === 'beneficios') show active @endif" id="beneficiosListado" role="tabpanel" aria-labelledby="beneficios-tab">
                <section class="card border-0 shadow-sm">
                    <header class="card-header d-flex align-items-center justify-content-between">
                        <h2 class="card-title mb-0">Beneficios del negocio</h2>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalCrearBeneficio">
                            <i class="bi bi-plus-circle"></i> Nuevo beneficio
                        </button>
                    </header>
                    <div class="card-body">
                        {{-- Aquí se listarán los beneficios del negocio --}}
                        @if(isset($beneficios) && $beneficios->count())
                            <ul class="list-group list-group-flush">
                                @foreach($beneficios as $beneficio)
                                    <li class="list-group-item py-3 d-flex gap-3">
                                        <div class="mb-3 w-20 h-20 min-w-[40px] min-h-[40px] overflow-hidden rounded-lg bg-gray-100 flex items-center justify-center">
                                            <img src="{{ $beneficio->imagen_url }}" alt="{{ $beneficio->titulo }}" class="w-full h-full object-cover object-center block">
                                        </div>
                                        <div class="w-full">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <div class="d-flex align-items-center gap-2">
                                                    <strong class="me-2">{{ $beneficio->titulo }}</strong>
                                                    <span class="badge bg-{{ $beneficio->activo ? 'success' : 'secondary' }}">{{ $beneficio->activo ? 'Activo' : 'Inactivo' }}</span>
                                                    @if($beneficio->aplica_a_todas)
                                                        <span class="badge bg-primary">Todas las sucursales</span>
                                                    @else
                                                        <span class="badge bg-info text-dark">{{ $beneficio->sucursales->count() }} sucursal{{ $beneficio->sucursales->count() === 1 ? '' : 'es' }}</span>
                                                    @endif
                                                </div>
                                                <div class="gap-2 d-flex flex-column">
                                                    <span class="text-muted small">Creado: {{ optional($beneficio->created_at)->format('d/m/Y') }}</span>
                                                    <a href="{{ route('admin.aplicacion_negocios.beneficios.edit', [$negocio, $beneficio]) }}" class="btn btn-outline-primary btn-sm">Editar</a>
                                                </div>
                                            </div>
                                            <div class="small text-muted mb-1">{{ \Illuminate\Support\Str::limit($beneficio->descripcion, 80) }}</div>
                                            <div class="row g-2 small">
                                                <div class="col-auto">
                                                    <span class="fw-semibold">Inicio:</span> {{ $beneficio->fecha_inicio ? \Carbon\Carbon::parse($beneficio->fecha_inicio)->format('d/m/Y') : '-' }}
                                                </div>
                                                <div class="col-auto">
                                                    <span class="fw-semibold">Fin:</span> {{ $beneficio->fecha_fin ? \Carbon\Carbon::parse($beneficio->fecha_fin)->format('d/m/Y') : '-' }}
                                                </div>
                                                <div class="col-auto">
                                                    <span class="fw-semibold">Stock:</span> {{ $beneficio->stock_total ?? '—' }}
                                                </div>
                                                <div class="col-auto">
                                                    <span class="fw-semibold">Límite/usuario:</span> {{ $beneficio->limite_por_usuario ?? '—' }}
                                                </div>
                                            </div>
                                        </div>
                                        
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="text-center text-muted py-5">
                                <p class="mb-1">No hay beneficios registrados para este negocio.</p>
                                <p class="small">Haz clic en "Nuevo beneficio" para crear uno.</p>
                            </div>
                        @endif
                    </div>
                </section>

                <!-- Modal para crear beneficio (estructura básica, puedes personalizar) -->
                <div class="modal fade" id="modalCrearBeneficio" tabindex="-1" aria-labelledby="modalCrearBeneficioLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('admin.aplicacion_negocios.beneficios.store', $negocio) }}">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title" id="modalCrearBeneficioLabel">Nuevo beneficio</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="beneficioTitulo" class="form-label">Título <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="beneficioTitulo" name="titulo" maxlength="255" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="beneficioDescripcion" class="form-label">Descripción</label>
                                        <textarea class="form-control" id="beneficioDescripcion" name="descripcion" rows="2"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="beneficioRestricciones" class="form-label">Restricciones</label>
                                        <textarea class="form-control" id="beneficioRestricciones" name="restricciones" rows="2"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="beneficioImagen" class="form-label">URL de imagen</label>
                                        <input type="text" class="form-control" id="beneficioImagen" name="imagen_url">
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" value="1" id="beneficioActivo" name="activo" checked>
                                        <label class="form-check-label" for="beneficioActivo">Activo</label>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" value="1" id="beneficioAplicaTodas" name="aplica_a_todas">
                                        <label class="form-check-label" for="beneficioAplicaTodas">Aplica a todas las sucursales</label>
                                    </div>
                                    <div class="mb-3">
                                        <label for="beneficioSucursales" class="form-label">Sucursales específicas</label>
                                        <div class="multi-select-wrapper">
                                            <div class="multi-select-trigger form-control d-flex justify-content-between align-items-center" role="button" tabindex="0" aria-expanded="false">
                                                <div class="multi-select-tag-container flex-grow-1 d-flex flex-wrap gap-1 align-items-center overflow-hidden">
                                                    <span class="multi-select-label text-truncate">Selecciona sucursales</span>
                                                </div>
                                                <span class="multi-select-count badge bg-primary-subtle text-primary d-none"></span>
                                                <span class="multi-select-icon text-muted ms-2">&#x25BE;</span>
                                            </div>
                                            <div class="multi-select-dropdown shadow-sm border rounded-3 d-none">
                                                <div class="p-2 border-bottom">
                                                    <input type="text" class="form-control form-control-sm multi-select-search" placeholder="Buscar sucursal...">
                                                </div>
                                                <ul class="list-unstyled mb-0 multi-select-options">
                                                    @foreach($sucursales as $sucursal)
                                                        <li class="multi-select-option">
                                                            <label class="d-flex align-items-center gap-2">
                                                                <input type="checkbox" name="sucursales[]" value="{{ $sucursal->id }}">
                                                                <span>{{ $sucursal->nombre }}</span>
                                                            </label>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="form-text mt-2">Selecciona una o más sucursales. Se desactiva si el beneficio aplica a todas.</div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="beneficioFechaInicio" class="form-label">Fecha inicio</label>
                                            <input type="date" class="form-control" id="beneficioFechaInicio" name="fecha_inicio">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="beneficioFechaFin" class="form-label">Fecha fin</label>
                                            <input type="date" class="form-control" id="beneficioFechaFin" name="fecha_fin">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="beneficioStockTotal" class="form-label">Stock total</label>
                                            <input type="number" class="form-control" id="beneficioStockTotal" name="stock_total" min="0">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="beneficioLimiteUsuario" class="form-label">Límite por usuario</label>
                                            <input type="number" class="form-control" id="beneficioLimiteUsuario" name="limite_por_usuario" min="0">
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" class="btn btn-primary">Guardar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const aplicaTodas = document.getElementById('beneficioAplicaTodas');
            const multiSelectWrapper = document.querySelector('.multi-select-wrapper');
            const trigger = multiSelectWrapper?.querySelector('.multi-select-trigger');
            const dropdown = multiSelectWrapper?.querySelector('.multi-select-dropdown');
            const label = multiSelectWrapper?.querySelector('.multi-select-label');
            const countBadge = multiSelectWrapper?.querySelector('.multi-select-count');
            const searchInput = multiSelectWrapper?.querySelector('.multi-select-search');
            const checkboxes = multiSelectWrapper?.querySelectorAll('input[type="checkbox"][name="sucursales[]"]');
            const options = multiSelectWrapper?.querySelectorAll('.multi-select-option');
            const tagContainer = multiSelectWrapper?.querySelector('.multi-select-tag-container');

            function closeDropdown() {
                dropdown?.classList.add('d-none');
                trigger?.setAttribute('aria-expanded', 'false');
            }

            function openDropdown() {
                if (dropdown?.classList.contains('d-none')) {
                    dropdown.classList.remove('d-none');
                    trigger?.setAttribute('aria-expanded', 'true');
                    searchInput?.focus();
                } else {
                    closeDropdown();
                }
            }

            function updateLabel() {
                const selected = Array.from(checkboxes ?? []).filter(cb => cb.checked);
                if (! label || ! countBadge || ! tagContainer) {
                    return;
                }

                tagContainer.querySelectorAll('.multi-select-tag').forEach(tag => tag.remove());

                const fragment = document.createDocumentFragment();

                selected.slice(0, 3).forEach(cb => {
                    const text = cb.closest('label')?.querySelector('span')?.textContent ?? '';
                    if (!text) {
                        return;
                    }
                    const badge = document.createElement('span');
                    badge.className = 'badge bg-primary-subtle text-primary multi-select-tag';
                    badge.textContent = text;
                    fragment.appendChild(badge);
                });

                tagContainer.insertBefore(fragment, label);

                if (selected.length === 0) {
                    label.textContent = 'Selecciona sucursales';
                    countBadge.classList.add('d-none');
                    label.classList.remove('d-none');
                } else if (selected.length === 1) {
                    label.textContent = selected[0].closest('label')?.querySelector('span')?.textContent ?? '1 sucursal';
                    countBadge.classList.add('d-none');
                    label.classList.remove('d-none');
                } else {
                    label.textContent = `${selected.length} sucursales seleccionadas`;
                    countBadge.textContent = selected.length;
                    countBadge.classList.remove('d-none');
                    label.classList.add('d-none');
                }
            }

            function toggleFromCheckbox() {
                updateLabel();
            }

            function toggleAplicaTodas() {
                const disabled = aplicaTodas?.checked ?? false;
                trigger?.classList.toggle('disabled', disabled);
                if (disabled) {
                    closeDropdown();
                    checkboxes?.forEach(cb => {
                        cb.checked = false;
                        cb.disabled = true;
                    });
                } else {
                    checkboxes?.forEach(cb => {
                        cb.disabled = false;
                    });
                }
                updateLabel();
            }

            trigger?.addEventListener('click', () => {
                if (!aplicaTodas?.checked) {
                    openDropdown();
                }
            });

            trigger?.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    if (!aplicaTodas?.checked) {
                        openDropdown();
                    }
                }
            });

            document.addEventListener('click', event => {
                if (multiSelectWrapper && !multiSelectWrapper.contains(event.target)) {
                    closeDropdown();
                }
            });

            searchInput?.addEventListener('input', event => {
                const term = event.target.value.toLowerCase();
                options?.forEach(option => {
                    const text = option.textContent?.toLowerCase() ?? '';
                    option.classList.toggle('d-none', !text.includes(term));
                });
            });

            checkboxes?.forEach(cb => {
                cb.addEventListener('change', toggleFromCheckbox);
            });

            aplicaTodas?.addEventListener('change', toggleAplicaTodas);

            toggleAplicaTodas();
            updateLabel();
        });
    </script>
            </div>

            <div class="tab-pane fade @if ($activeTab === 'crear') show active @endif" id="sucursalesCrear" role="tabpanel" aria-labelledby="crear-tab">
                <section class="card border-0 shadow-sm">
                    <header class="card-header">
                        <h2 class="card-title mb-0">Registrar nueva sucursal</h2>
                        <p class="mb-0 text-muted small">Ingresa la información de acceso y define los horarios para cada día.</p>
                    </header>
                    <div class="card-body">
                        <form id="formularioSucursal" method="POST" action="{{ route('admin.aplicacion_negocios.sucursales.store', $negocio) }}">
                            @csrf
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="sucursalNombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                                    <input type="text" id="sucursalNombre" name="nombre" class="form-control" maxlength="255" value="{{ $formSucursal['nombre'] }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="sucursalEmail" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
                                    <input type="email" id="sucursalEmail" name="email" class="form-control" maxlength="255" value="{{ $formSucursal['email'] }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="sucursalPassword" class="form-label">Contraseña <span class="text-danger">*</span></label>
                                    <input type="password" id="sucursalPassword" name="password" class="form-control" minlength="8" maxlength="255" required autocomplete="new-password">
                                </div>
                                <div class="col-md-6">
                                    <label for="sucursalPasswordConfirm" class="form-label">Confirmar contraseña <span class="text-danger">*</span></label>
                                    <input type="password" id="sucursalPasswordConfirm" name="password_confirmation" class="form-control" minlength="8" maxlength="255" required autocomplete="new-password">
                                </div>
                                <div class="col-md-6">
                                    <label for="sucursalCiudad" class="form-label">Ciudad</label>
                                    <select id="sucursalCiudad" name="ciudad" class="form-select">
                                        <option value="">Selecciona una ciudad</option>
                                        @foreach ($ciudades as $ciudad)
                                            <option value="{{ $ciudad->nombre }}" @selected($formSucursal['ciudad'] === $ciudad->nombre)>{{ $ciudad->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="sucursalZona" class="form-label">Zona</label>
                                    <input type="text" id="sucursalZona" name="zona" class="form-control" maxlength="255" value="{{ $formSucursal['zona'] }}">
                                </div>
                                <div class="col-md-6">
                                    <label for="sucursalCamara" class="form-label">Cámara <span class="text-danger">*</span></label>
                                    <select id="sucursalCamara" name="id_camara" class="form-select" @disabled($camaras->isEmpty()) required>
                                        <option value="" disabled @selected(! $formSucursal['id_camara'])>Selecciona una cámara</option>
                                        @foreach ($camaras as $camara)
                                            <option value="{{ $camara->id }}" @selected((int) $formSucursal['id_camara'] === $camara->id)>{{ $camara->razon_social }}</option>
                                        @endforeach
                                    </select>
                                    @if ($camaras->isEmpty())
                                        <div class="form-text text-danger">No hay cámaras disponibles para seleccionar.</div>
                                    @endif
                                </div>
                                <div class="col-12">
                                    <input type="hidden" name="activo" value="0">
                                    <label class="toggle-control" for="sucursalActiva">
                                        <input class="toggle-checkbox" type="checkbox" id="sucursalActiva" name="activo" value="1" @checked($formSucursal['activo'])>
                                        <span class="toggle-track" aria-hidden="true"></span>
                                        <span class="toggle-label-text">Sucursal activa</span>
                                    </label>
                                </div>
                            </div>

                            <h3 class="h6 text-uppercase text-muted fw-semibold mb-3">Horarios de atención</h3>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0 table-borderless horario-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 25%">Día</th>
                                            <th style="width: 25%" class="text-center">Estado</th>
                                            <th style="width: 50%">Horario</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($weekdayLabels as $day => $label)
                                            @php
                                                $dayData = $formSucursal['horarios'][$day];
                                                $rowIdPrefix = 'horario_' . $day;
                                            @endphp
                                            <tr class="horario-row">
                                                <td class="fw-semibold">{{ $label }}</td>
                                                <td class="text-center">
                                                    <input type="hidden" name="horarios[{{ $day }}][dia]" value="{{ $day }}">
                                                    <input type="hidden" name="horarios[{{ $day }}][cerrado]" value="0">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input horario-cerrado" type="checkbox" id="{{ $rowIdPrefix }}_cerrado" name="horarios[{{ $day }}][cerrado]" value="1" @checked($dayData['cerrado'])>
                                                        <label class="form-check-label" for="{{ $rowIdPrefix }}_cerrado">Cerrado</label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <label class="small text-muted mb-0" for="{{ $rowIdPrefix }}_abre">Abre</label>
                                                            <input type="time" class="form-control form-control-sm" id="{{ $rowIdPrefix }}_abre" name="horarios[{{ $day }}][abre]" value="{{ $dayData['abre'] ? \Carbon\Carbon::parse($dayData['abre'])->format('H:i') : '' }}">
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <label class="small text-muted mb-0" for="{{ $rowIdPrefix }}_cierra">Cierra</label>
                                                            <input type="time" class="form-control form-control-sm" id="{{ $rowIdPrefix }}_cierra" name="horarios[{{ $day }}][cierra]" value="{{ $dayData['cierra'] ? \Carbon\Carbon::parse($dayData['cierra'])->format('H:i') : '' }}">
                                                        </div>
                                                    </div>
                                                    @error('horarios.' . $day . '.abre')
                                                        <div class="text-danger small">{{ $message }}</div>
                                                    @enderror
                                                    @error('horarios.' . $day . '.cierra')
                                                        <div class="text-danger small">{{ $message }}</div>
                                                    @enderror
                                                    @error('horarios.' . $day)
                                                        <div class="text-danger small">{{ $message }}</div>
                                                    @enderror
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary">Guardar sucursal</button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <style>
        .toggle-control {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            user-select: none;
            position: relative;
        }

        .toggle-checkbox {
            position: absolute;
            opacity: 0;
            width: 1px;
            height: 1px;
            margin: 0;
        }

        .toggle-track {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
            border-radius: 9999px;
            background-color: #ced4da;
            transition: background-color 0.2s ease;
            flex-shrink: 0;
        }

        .toggle-track::after {
            content: "";
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            border-radius: 9999px;
            background-color: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
            transition: transform 0.2s ease;
        }

        .toggle-checkbox:checked + .toggle-track {
            background-color: #0d6efd;
        }

        .toggle-checkbox:checked + .toggle-track::after {
            transform: translateX(20px);
        }

        .toggle-checkbox:focus-visible + .toggle-track {
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.35);
        }

        .toggle-label-text {
            font-size: 0.9rem;
            color: #212529;
        }
    </style>

    @once
        <style>
            .negocio-overview {
                overflow: hidden;
            }

            .negocio-cover-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .negocio-logo-wrapper {
                width: 64px;
                height: 64px;
                border-radius: 999px;
                border: 1px solid rgba(0, 0, 0, 0.08);
                display: grid;
                place-items: center;
                background-color: #ffffff;
                overflow: hidden;
            }

            .negocio-logo-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .negocio-logo-placeholder {
                background: linear-gradient(135deg, #f4f6fb 0%, #e5eaf5 100%);
                color: #4c566a;
                font-weight: 600;
                font-size: 1.5rem;
            }

            .negocio-logo-initial {
                line-height: 1;
            }

            .negocio-summary-meta dt {
                font-weight: 500;
            }

            .horario-table tbody tr + tr {
                border-top: 1px solid rgba(0, 0, 0, 0.05);
            }
        </style>
    @endonce

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleInputs = document.querySelectorAll('.horario-cerrado');

            const syncRow = checkbox => {
                if (!checkbox) {
                    return;
                }

                const row = checkbox.closest('.horario-row');
                if (!row) {
                    return;
                }

                const isClosed = checkbox.checked;
                row.querySelectorAll('input[type="time"]').forEach(input => {
                    input.disabled = isClosed;
                    if (isClosed) {
                        input.value = '';
                    }
                });
            };

            toggleInputs.forEach(checkbox => {
                syncRow(checkbox);
                checkbox.addEventListener('change', () => syncRow(checkbox));
            });
        });
    </script>
@endsection
