@extends('layouts.app')

@section('pagename', isset($beneficio) ? 'Editar beneficio' : 'Nuevo beneficio')

@section('content')
<div class="container">
    <div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="{{ route('admin.aplicacion_negocios.sucursales', $negocio) }}" class="btn btn-outline-secondary btn-sm">← Volver al negocio</a>
        <span class="text-muted small">Edita los datos del beneficio.</span>
    </div>
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header">
            <h2 class="card-title mb-0">{{ isset($beneficio) ? 'Editar beneficio' : 'Nuevo beneficio' }}</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ isset($beneficio) ? route('admin.aplicacion_negocios.beneficios.update', [$negocio, $beneficio]) : route('admin.aplicacion_negocios.beneficios.store', $negocio) }}">
                @csrf
                @if(isset($beneficio))
                    @method('PUT')
                @endif
                <div class="mb-3">
                    <label for="beneficioTitulo" class="form-label">Título <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="beneficioTitulo" name="titulo" maxlength="255" required value="{{ old('titulo', $beneficio->titulo ?? '') }}">
                </div>
                <div class="mb-3">
                    <label for="beneficioDescripcion" class="form-label">Descripción</label>
                    <textarea class="form-control" id="beneficioDescripcion" name="descripcion" rows="2">{{ old('descripcion', $beneficio->descripcion ?? '') }}</textarea>
                </div>
                <div class="mb-3">
                    <label for="beneficioRestricciones" class="form-label">Restricciones</label>
                    <textarea class="form-control" id="beneficioRestricciones" name="restricciones" rows="2">{{ old('restricciones', $beneficio->restricciones ?? '') }}</textarea>
                </div>
                <div class="mb-3">
                    <label for="beneficioImagen" class="form-label">URL de imagen</label>
                    <input type="text" class="form-control" id="beneficioImagen" name="imagen_url" value="{{ old('imagen_url', $beneficio->imagen_url ?? '') }}">
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="beneficioActivo" name="activo" {{ old('activo', $beneficio->activo ?? 1) ? 'checked' : '' }}>
                    <label class="form-check-label" for="beneficioActivo">Activo</label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="beneficioAplicaTodas" name="aplica_a_todas" {{ old('aplica_a_todas', $beneficio->aplica_a_todas ?? 0) ? 'checked' : '' }}>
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
                                @php
                                    $selectedSucursales = collect(old('sucursales', isset($beneficio) ? $beneficio->sucursales->pluck('id')->toArray() : []));
                                @endphp
                                @foreach($sucursales as $sucursal)
                                    <li class="multi-select-option">
                                        <label class="d-flex align-items-center gap-2">
                                            <input type="checkbox" name="sucursales[]" value="{{ $sucursal->id }}" @checked($selectedSucursales->contains($sucursal->id))>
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
                        <input type="date" class="form-control" id="beneficioFechaInicio" name="fecha_inicio" value="{{ old('fecha_inicio', isset($beneficio) && $beneficio->fecha_inicio ? (is_object($beneficio->fecha_inicio) ? $beneficio->fecha_inicio->format('Y-m-d') : $beneficio->fecha_inicio) : '') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="beneficioFechaFin" class="form-label">Fecha fin</label>
                        <input type="date" class="form-control" id="beneficioFechaFin" name="fecha_fin" value="{{ old('fecha_fin', isset($beneficio) && $beneficio->fecha_fin ? (is_object($beneficio->fecha_fin) ? $beneficio->fecha_fin->format('Y-m-d') : $beneficio->fecha_fin) : '') }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="beneficioStockTotal" class="form-label">Stock total</label>
                        <input type="number" class="form-control" id="beneficioStockTotal" name="stock_total" min="0" value="{{ old('stock_total', $beneficio->stock_total ?? '') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="beneficioLimiteUsuario" class="form-label">Límite por usuario</label>
                        <input type="number" class="form-control" id="beneficioLimiteUsuario" name="limite_por_usuario" min="0" value="{{ old('limite_por_usuario', $beneficio->limite_por_usuario ?? '') }}">
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <a href="{{ route('admin.aplicacion_negocios.sucursales', $negocio) }}" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </section>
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
            if (!label || !countBadge || !tagContainer) {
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
@endsection
