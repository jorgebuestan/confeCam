@extends('layouts.app')

@section('suppress_global_success', 'true')

@section('pagename', 'Editar negocio')

@section('content')
    <div class="container">
        <div class="col-lg-11 text-end my-4 d-flex justify-content-start">
            <a href="{{ route('admin.aplicacion_negocios') }}" class="btn btn-outline-secondary btn-sm">← Volver al listado</a>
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

        <section class="card">
            <header class="card-header">
                <h2 class="card-title mb-0">Editar {{ $negocio->nombre }}</h2>
                <p class="mb-0 text-muted small">Actualiza la información general y las redes sociales del negocio.</p>
            </header>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.aplicacion_negocios.update', $negocio) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="negocioNombre" class="form-label">Nombre del negocio <span class="text-danger">*</span></label>
                        <input type="text" id="negocioNombre" name="nombre" class="form-control" maxlength="255" value="{{ old('nombre', $negocio->nombre) }}" required autocomplete="off">
                    </div>

                    <div class="mb-3">
                        <label for="negocioCategoria" class="form-label">Categoría <span class="text-danger">*</span></label>
                        <select id="negocioCategoria" name="categoria_id" class="form-select" @disabled($categorias->isEmpty()) required>
                            <option value="" disabled @selected(! old('categoria_id', $negocio->categoria_id))>Selecciona una categoría</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}" @selected((int) old('categoria_id', $negocio->categoria_id) === $categoria->id)>{{ $categoria->name }}</option>
                            @endforeach
                        </select>
                        @if ($categorias->isEmpty())
                            <div class="form-text text-danger">Primero crea al menos una categoría para asignarla al negocio.</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="negocioDescripcion" class="form-label">Descripción</label>
                        <textarea id="negocioDescripcion" name="descripcion" class="form-control" rows="3">{{ old('descripcion', $negocio->descripcion) }}</textarea>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label for="negocioLogo" class="form-label">Logo (URL) <span class="text-danger">*</span></label>
                            <input type="url" id="negocioLogo" name="logo_url" class="form-control" maxlength="2048" value="{{ old('logo_url', $negocio->logo_url) }}" required placeholder="https://">
                        </div>
                        <div class="col-md-6">
                            <label for="negocioImagen" class="form-label">Imagen principal (URL)</label>
                            <input type="url" id="negocioImagen" name="imagen_principal" class="form-control" maxlength="2048" value="{{ old('imagen_principal', $negocio->imagen_principal) }}" placeholder="https://">
                        </div>
                    </div>

                    <div class="row g-2 mt-0">
                        <div class="col-md-6">
                            <label for="negocioTelefono" class="form-label">Teléfono de contacto</label>
                            <input type="text" id="negocioTelefono" name="telefono_contacto" class="form-control" maxlength="255" value="{{ old('telefono_contacto', $negocio->telefono_contacto) }}">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div>
                                <input type="hidden" name="activo" value="0">
                                <label class="toggle-control" for="negocioActivo">
                                    <input class="toggle-checkbox" type="checkbox" id="negocioActivo" name="activo" value="1" @checked(old('activo', $negocio->activo))>
                                    <span class="toggle-track" aria-hidden="true"></span>
                                    <span class="toggle-label-text">Negocio activo</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h3 class="h5">Redes sociales y enlaces</h3>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="negocioSitio" class="form-label">Sitio web</label>
                            <input type="url" id="negocioSitio" name="redes[sitio_web]" class="form-control" maxlength="2048" value="{{ old('redes.sitio_web', data_get($negocio->redes, 'sitio_web')) }}" placeholder="https://">
                        </div>
                        <div class="col-md-6">
                            <label for="negocioFacebook" class="form-label">Facebook</label>
                            <input type="url" id="negocioFacebook" name="redes[facebook]" class="form-control" maxlength="2048" value="{{ old('redes.facebook', data_get($negocio->redes, 'facebook')) }}" placeholder="https://facebook.com/">
                        </div>
                        <div class="col-md-6">
                            <label for="negocioInstagram" class="form-label">Instagram</label>
                            <input type="url" id="negocioInstagram" name="redes[instagram]" class="form-control" maxlength="2048" value="{{ old('redes.instagram', data_get($negocio->redes, 'instagram')) }}" placeholder="https://instagram.com/">
                        </div>
                        <div class="col-md-6">
                            <label for="negocioWhatsapp" class="form-label">WhatsApp</label>
                            <input type="text" id="negocioWhatsapp" name="redes[whatsapp]" class="form-control" maxlength="255" value="{{ old('redes.whatsapp', data_get($negocio->redes, 'whatsapp')) }}" placeholder="Ej. +593 999 999 999">
                        </div>
                    </div>

                    <p class="text-muted small mt-4">Los cambios se aplicarán inmediatamente al guardar.</p>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </section>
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
@endsection
