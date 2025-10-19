@extends('layouts.app')

@section('suppress_global_success', 'true')

@section('pagename', 'Banners')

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
                        <h2 class="card-title">Nuevo banner</h2>
                        <p class="mb-0 text-muted small">Recuerda: cada cámara puede tener máximo 3 banners.</p>
                    </header>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.aplicacion_banners.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="bannerTitulo" class="form-label">Título <span class="text-danger">*</span></label>
                                <input type="text" id="bannerTitulo" name="titulo" class="form-control" maxlength="255" value="{{ old('titulo') }}" required autocomplete="off">
                            </div>
                            <div class="mb-3">
                                <label for="bannerImagen" class="form-label">URL de imagen <span class="text-danger">*</span></label>
                                <input type="url" id="bannerImagen" name="imagen_url" class="form-control" maxlength="2048" value="{{ old('imagen_url') }}" required placeholder="https://">
                                <div class="form-text">Usa una imagen optimizada (formato JPG o PNG) alojada en un CDN confiable.</div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <label for="bannerOrden" class="form-label">Orden (1-3) <span class="text-danger">*</span></label>
                                    <input type="number" id="bannerOrden" name="orden" class="form-control" min="1" max="3" value="{{ old('orden', 1) }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="bannerCamara" class="form-label">Cámara <span class="text-danger">*</span></label>
                                    <select id="bannerCamara" name="camara_id" class="form-select" required>
                                        <option value="" disabled @selected(! old('camara_id', $selectedCamaraId))>Selecciona una cámara</option>
                                        @foreach ($camaras as $camara)
                                            <option value="{{ $camara->id }}" @selected(old('camara_id', $selectedCamaraId) == $camara->id)>{{ $camara->razon_social }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="mb-4">
                                <input type="hidden" name="is_active" value="0">
                                <label class="toggle-control" for="bannerActivo">
                                    <input class="toggle-checkbox" type="checkbox" id="bannerActivo" name="is_active" value="1" @checked(old('is_active', true))>
                                    <span class="toggle-track" aria-hidden="true"></span>
                                    <span class="toggle-label-text">Banner activo desde su creación</span>
                                </label>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Guardar banner</button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
            <div class="col-lg-7">
                <section class="card h-100">
                    <header class="card-header d-flex gap-3 align-items-center flex-wrap">
                        <h2 class="card-title mb-0">Listado de banners</h2>
                        <span class="badge bg-primary">{{ $activeBanners->count() }}</span>
                        <form method="GET" action="{{ route('admin.aplicacion_banners') }}" class="ms-auto d-flex align-items-center gap-2">
                            <label for="filterCamara" class="form-label mb-0">Filtrar por cámara</label>
                            <select id="filterCamara" name="camara_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                @foreach ($camaras as $camara)
                                    <option value="{{ $camara->id }}" @selected($selectedCamaraId === $camara->id)>{{ $camara->razon_social }}</option>
                                @endforeach
                            </select>
                        </form>
                    </header>
                    <div class="card-body p-0">
                        <div class="p-3">
                            @include('administrador.aplicacion.partials.tabla-banners', ['banners' => $activeBanners, 'vacuumMessage' => 'Aún no existen banners activos.'])
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    @include('administrador.aplicacion.partials.modal-editar-banner')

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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const editModal = document.getElementById('modalEditarBanner');
            if (!editModal) {
                return;
            }

            editModal.addEventListener('show.bs.modal', event => {
                const trigger = event.relatedTarget;
                if (!trigger) return;

                const form = editModal.querySelector('form');
                if (!form) return;

                form.action = trigger.getAttribute('data-action');

                editModal.querySelector('[name="titulo"]').value = trigger.getAttribute('data-titulo') || '';
                editModal.querySelector('[name="imagen_url"]').value = trigger.getAttribute('data-imagen-url') || '';
                editModal.querySelector('[name="orden"]').value = trigger.getAttribute('data-orden') || 0;

                const camaraSelect = editModal.querySelector('[name="camara_id"]');
                const camara = trigger.getAttribute('data-camara-id') || '';
                if (camaraSelect) {
                    camaraSelect.value = camara;
                }

                const activoCheckbox = editModal.querySelector('#editBannerActivo');
                if (activoCheckbox) {
                    activoCheckbox.checked = trigger.getAttribute('data-activo') === '1';
                }
            });
        });
    </script>
@endsection
