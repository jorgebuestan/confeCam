@extends('layouts.app')

@section('suppress_global_success', 'true')

@section('pagename', 'Noticias')

@push('styles')
    <style>
        .ambito-toggle .btn {
            min-width: 140px;
        }

        #editarNoticiaModal .modal-dialog {
            max-width: 760px;
            height: 110%;
            margin: 1rem auto;
        }

        #editarNoticiaModal .modal-content {
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #editarNoticiaModal .modal-body {
            flex: 1 1 auto;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        #editarNoticiaModal .modal-footer {
            flex-shrink: 0;
        }
    </style>
@endpush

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
                        <h2 class="card-title">Nueva noticia</h2>
                    </header>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.aplicacion_noticias.store') }}">
                            @csrf
                            @php
                                $publishedAtValue = old('published_at');
                                if ($publishedAtValue === null) {
                                    $publishedAtValue = now('America/Guayaquil')->format('Y-m-d\\TH:i');
                                }
                            @endphp
                            <div class="mb-3">
                                <label for="titulo" class="form-label">Título <span class="text-danger">*</span></label>
                                <input type="text" id="titulo" name="titulo" class="form-control" value="{{ old('titulo') }}" required maxlength="255" autocomplete="off">
                            </div>
                            <div class="mb-3">
                                <label for="contenido" class="form-label">Contenido</label>
                                <textarea id="contenido" name="contenido" rows="6" class="form-control" maxlength="16777215">{{ old('contenido') }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label for="imagen_url" class="form-label">URL de imagen</label>
                                <input type="text" id="imagen_url" name="imagen_url" class="form-control" value="{{ old('imagen_url') }}" maxlength="2048" placeholder="https://">
                            </div>
                            <div class="mb-3">
                                <label for="published_at" class="form-label">Fecha de publicación</label>
                                <input type="datetime-local" id="published_at" name="published_at" class="form-control" value="{{ $publishedAtValue }}">
                            </div>
                                <div class="mb-3">
                                    <label class="form-label d-block">Ámbito</label>
                                    <div class="btn-group ambito-toggle" role="group" aria-label="Ámbito de la noticia">
                                        <input type="radio" class="btn-check noticia-ambito-toggle" name="es_general" id="ambito-general" value="1" data-scope="create" @checked(old('es_general', '0') === '1')>
                                        <label class="btn btn-outline-primary" for="ambito-general">General</label>

                                        <input type="radio" class="btn-check noticia-ambito-toggle" name="es_general" id="ambito-especifico" value="0" data-scope="create" @checked(old('es_general', '0') === '0')>
                                        <label class="btn btn-outline-primary" for="ambito-especifico">Por cámara</label>
                                    </div>
                                    <div class="form-text">Elige «General» para mostrarla en todas las cámaras o «Por cámara» para asignarla manualmente.</div>
                                </div>
                                @php
                                    $esGeneralOld = old('es_general', '0') === '1';
                                    $defaultCamaraId = $camaras->contains('id', 1) ? 1 : $camaras->first()?->id;
                                    $camaraSeleccionadaId = collect(old('camara_ids', $esGeneralOld ? [] : [$defaultCamaraId]))
                                        ->filter()
                                        ->map(fn ($id) => (int) $id)
                                        ->first();
                                @endphp
                                <div class="mb-3">
                                    <label for="camara_ids" class="form-label">Cámaras asignadas</label>
                                    <select id="camara_ids" name="camara_ids[]" class="form-select" @disabled($esGeneralOld)>
                                        @foreach ($camaras as $camara)
                                            <option value="{{ $camara->id }}" @selected(($camaraSeleccionadaId ?? $defaultCamaraId) === $camara->id)>{{ $camara->razon_social }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-text mt-2">Selecciona una cámara únicamente cuando la noticia no sea general.</div>
                                </div>
                            <div class="mb-4">
                                <label for="estado" class="form-label">Estado inicial</label>
                                <select id="estado" name="estado" class="form-select">
                                    <option value="1" @selected(old('estado', '1') == '1')>Activa</option>
                                    <option value="0" @selected(old('estado') == '0')>Inactiva</option>
                                    <option value="2" @selected(old('estado') == '2')>Archivada</option>
                                </select>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Guardar noticia</button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>

            <div class="col-lg-7">
                <section class="card h-100">
                    <header class="card-header d-flex gap-2 align-items-center">
                        <h2 class="card-title mb-0">Listado de noticias</h2>
                        <span class="badge bg-primary">{{ $totalNoticias }}</span>
                    </header>
                    <div class="card-body p-0">
                        <ul class="nav nav-tabs px-3 pt-3" id="noticiasTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="noticias-activas-tab" data-bs-toggle="tab" data-bs-target="#noticias-activas" type="button" role="tab" aria-controls="noticias-activas" aria-selected="true">
                                    Activas <span class="badge bg-success ms-1">{{ $activeNoticias->count() }}</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="noticias-inactivas-tab" data-bs-toggle="tab" data-bs-target="#noticias-inactivas" type="button" role="tab" aria-controls="noticias-inactivas" aria-selected="false">
                                    Inactivas <span class="badge bg-secondary ms-1">{{ $inactiveNoticias->count() }}</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="noticias-archivadas-tab" data-bs-toggle="tab" data-bs-target="#noticias-archivadas" type="button" role="tab" aria-controls="noticias-archivadas" aria-selected="false">
                                    Archivadas <span class="badge bg-warning text-dark ms-1">{{ $archivedNoticias->count() }}</span>
                                </button>
                            </li>
                        </ul>
                        <div class="tab-content p-3" id="noticiasTabContent">
                            @php
                                $estadoConfig = [
                                    0 => ['label' => 'Inactiva', 'badge' => 'bg-secondary'],
                                    1 => ['label' => 'Activa', 'badge' => 'bg-success'],
                                    2 => ['label' => 'Archivada', 'badge' => 'bg-warning text-dark'],
                                ];
                            @endphp
                            <div class="tab-pane fade show active" id="noticias-activas" role="tabpanel" aria-labelledby="noticias-activas-tab">
                                @include('administrador.aplicacion.partials.tabla-noticias', [
                                    'noticias' => $activeNoticias,
                                    'estadoConfig' => $estadoConfig,
                                ])
                            </div>
                            <div class="tab-pane fade" id="noticias-inactivas" role="tabpanel" aria-labelledby="noticias-inactivas-tab">
                                @include('administrador.aplicacion.partials.tabla-noticias', [
                                    'noticias' => $inactiveNoticias,
                                    'estadoConfig' => $estadoConfig,
                                ])
                            </div>
                            <div class="tab-pane fade" id="noticias-archivadas" role="tabpanel" aria-labelledby="noticias-archivadas-tab">
                                @include('administrador.aplicacion.partials.tabla-noticias', [
                                    'noticias' => $archivedNoticias,
                                    'estadoConfig' => $estadoConfig,
                                ])
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editarNoticiaModal" tabindex="-1" aria-labelledby="editarNoticiaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editarNoticiaModalLabel">Editar noticia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="editarNoticiaForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editarTitulo" class="form-label">Título <span class="text-danger">*</span></label>
                            <input type="text" id="editarTitulo" name="titulo" class="form-control" maxlength="255" required>
                        </div>
                        <div class="mb-3">
                            <label for="editarContenido" class="form-label">Contenido</label>
                            <textarea id="editarContenido" name="contenido" rows="6" class="form-control"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editarImagenUrl" class="form-label">URL de imagen</label>
                            <input type="text" id="editarImagenUrl" name="imagen_url" class="form-control" maxlength="2048">
                        </div>
                        <div class="mb-3">
                            <label for="editarPublishedAt" class="form-label">Fecha de publicación</label>
                            <input type="datetime-local" id="editarPublishedAt" name="published_at" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label d-block">Ámbito</label>
                            <div class="btn-group ambito-toggle" role="group" aria-label="Ámbito de la noticia">
                                <input type="radio" class="btn-check noticia-ambito-toggle" name="es_general" id="editarAmbitoGeneral" value="1" data-scope="edit">
                                <label class="btn btn-outline-primary" for="editarAmbitoGeneral">General</label>

                                <input type="radio" class="btn-check noticia-ambito-toggle" name="es_general" id="editarAmbitoEspecifico" value="0" data-scope="edit">
                                <label class="btn btn-outline-primary" for="editarAmbitoEspecifico">Por cámara</label>
                            </div>
                        </div>
                        @php
                            $defaultEditCamaraId = $camaras->contains('id', 1) ? 1 : $camaras->first()?->id;
                        @endphp
                        <div class="mb-3">
                            <label for="editarCamaraIds" class="form-label">Cámaras asignadas</label>
                            <select id="editarCamaraIds" name="camara_ids[]" class="form-select" @if($defaultEditCamaraId) data-default-id="{{ $defaultEditCamaraId }}" @endif>
                                @foreach ($camaras as $camara)
                                    <option value="{{ $camara->id }}" @selected($camara->id === $defaultEditCamaraId)>{{ $camara->razon_social }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="editarEstado" class="form-label">Estado</label>
                            <select id="editarEstado" name="estado" class="form-select" required>
                                <option value="1">Activa</option>
                                <option value="0">Inactiva</option>
                                <option value="2">Archivada</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const camaraSelect = document.getElementById('camara_ids');
                const editarModal = document.getElementById('editarNoticiaModal');
                const editarForm = document.getElementById('editarNoticiaForm');
                const editarCamaraSelect = document.getElementById('editarCamaraIds');
                const editarAmbitoGeneral = document.getElementById('editarAmbitoGeneral');
                const editarAmbitoEspecifico = document.getElementById('editarAmbitoEspecifico');
                const editarSlugInput = document.getElementById('editarSlug');

                const createAmbitoRadios = document.querySelectorAll('.noticia-ambito-toggle[data-scope="create"]');
                const editAmbitoRadios = document.querySelectorAll('.noticia-ambito-toggle[data-scope="edit"]');

                const registerAmbitoToggle = (radios, select) => {
                    if (!radios.length) {
                        return () => {};
                    }

                    const updateState = () => {
                        const selected = Array.from(radios).find(radio => radio.checked);
                        const isGeneral = !selected || selected.value === '1';

                        if (select) {
                            if (isGeneral) {
                                select.value = '';
                            } else if (select.selectedIndex === -1 && select.options.length) {
                                select.selectedIndex = 0;
                            }

                            select.disabled = isGeneral;
                        }
                    };

                    radios.forEach(radio => radio.addEventListener('change', updateState));
                    updateState();

                    return updateState;
                };

                registerAmbitoToggle(createAmbitoRadios, camaraSelect);

                let updateEditAmbito = () => {};
                if (editarCamaraSelect) {
                    updateEditAmbito = registerAmbitoToggle(editAmbitoRadios, editarCamaraSelect);
                } else {
                    updateEditAmbito = registerAmbitoToggle(editAmbitoRadios, null);
                }

                if (editarModal) {
                    editarModal.addEventListener('show.bs.modal', event => {
                        const button = event.relatedTarget;
                        if (!button) {
                            return;
                        }

                        const payload = button.dataset.noticia ? JSON.parse(button.dataset.noticia) : null;
                        if (!payload) {
                            return;
                        }

                        editarForm.action = button.dataset.updateUrl;
                        editarForm.querySelector('input[name="_method"]').value = 'PUT';

                        document.getElementById('editarTitulo').value = payload.titulo || '';
                        if (editarSlugInput) {
                            editarSlugInput.value = payload.slug || '';
                        }
                        document.getElementById('editarContenido').value = payload.contenido || '';
                        document.getElementById('editarImagenUrl').value = payload.imagen_url || '';
                        document.getElementById('editarEstado').value = payload.estado ?? '1';

                        const publishedAtInput = document.getElementById('editarPublishedAt');
                        publishedAtInput.value = payload.published_at_formatted || '';

                        if (editarAmbitoGeneral && editarAmbitoEspecifico) {
                            if (payload.es_general) {
                                editarAmbitoGeneral.checked = true;
                            } else {
                                editarAmbitoEspecifico.checked = true;
                            }
                        }

                        if (editarCamaraSelect) {
                            const camaraIds = Array.isArray(payload.camara_ids)
                                ? payload.camara_ids.map(id => Number(id)).filter(Boolean)
                                : [];
                            let selectedCamaraId = payload.es_general ? '' : (camaraIds[0] ?? '');

                            if (!payload.es_general) {
                                if (selectedCamaraId === '' || Number.isNaN(Number(selectedCamaraId))) {
                                    const defaultId = editarCamaraSelect.dataset.defaultId;
                                    selectedCamaraId = defaultId ?? (editarCamaraSelect.options[0]?.value ?? '');
                                }
                                editarCamaraSelect.value = selectedCamaraId !== '' ? String(selectedCamaraId) : '';
                            } else {
                                editarCamaraSelect.value = '';
                            }
                        }

                        updateEditAmbito();
                    });
                }

                document.querySelectorAll('.btn-estado-noticia').forEach(form => {
                    form.addEventListener('submit', () => {
                        const submitButton = form.querySelector('button[type="submit"]');
                        if (submitButton) {
                            submitButton.setAttribute('disabled', 'disabled');
                        }
                    });
                });
            });
        </script>
    @endpush
@endsection
