@php
    $emptyMessage = $emptyMessage ?? 'Aún no existen negocios registrados.';
@endphp

@if ($negocios->isEmpty())
    <p class="text-muted text-center mb-0">{{ $emptyMessage }}</p>
@else
    <div class="row g-3">
        @foreach ($negocios as $negocio)
            @php
                $contactLinks = collect($negocio->redes ?? [])->filter(fn ($valor) => filled($valor));
                $logoUrl = filled($negocio->logo_url) ? $negocio->logo_url : null;
                $coverUrl = $negocio->imagen_principal ?: $logoUrl;
                $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($negocio->nombre, 0, 1));
            @endphp
            <div class="col-12 col-md-6 col-xl-4">
                <article class="card h-100 shadow-sm negocio-card">
                    @if ($coverUrl)
                        <div class="negocio-cover ratio ratio-16x9 bg-light">
                            <img src="{{ $coverUrl }}" alt="Imagen de {{ $negocio->nombre }}" class="negocio-cover-img">
                        </div>
                    @endif

                    <div class="card-body pb-0">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="negocio-logo-wrapper {{ $logoUrl ? '' : 'negocio-logo-placeholder' }}">
                                @if ($logoUrl)
                                    <img src="{{ $logoUrl }}" alt="Logo de {{ $negocio->nombre }}" class="negocio-logo-img">
                                @else
                                    <span class="negocio-logo-initial">{{ $initial }}</span>
                                @endif
                            </div>
                            <div class="flex-grow-1">
                                <h3 class="h5 mb-1 negocio-title">{{ $negocio->nombre }}</h3>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    @if ($negocio->categoria)
                                        <span class="badge bg-light text-dark border">{{ $negocio->categoria->name }}</span>
                                    @endif
                                    <span class="badge bg-secondary-subtle text-dark">{{ $negocio->sucursales_count }} sucursal{{ $negocio->sucursales_count === 1 ? '' : 'es' }}</span>
                                </div>
                            </div>
                        </div>

                        @if ($negocio->descripcion)
                            <p class="text-muted small mb-3">{{ \Illuminate\Support\Str::limit($negocio->descripcion, 140) }}</p>
                        @endif

                        <dl class="row mb-0 small negocio-meta">
                            @if ($negocio->telefono_contacto)
                                <dt class="col-5 text-muted">Teléfono</dt>
                                <dd class="col-7 mb-1">{{ $negocio->telefono_contacto }}</dd>
                            @endif
                            <dt class="col-5 text-muted">Estado</dt>
                            <dd class="col-7 mb-1">
                                <span class="badge {{ $negocio->activo ? 'bg-success' : 'bg-secondary' }}">{{ $negocio->activo ? 'Activo' : 'Inactivo' }}</span>
                            </dd>
                            <dt class="col-5 text-muted">Creado</dt>
                            <dd class="col-7 mb-1">{{ optional($negocio->created_at)->format('d/m/Y') }}</dd>
                            <dt class="col-5 text-muted">Actualizado</dt>
                            <dd class="col-7">{{ optional($negocio->updated_at)->format('d/m/Y') }}</dd>
                        </dl>
                    </div>

                    <footer class="card-footer bg-white border-0 pt-3 mt-auto">
                        <div class="d-grid gap-2 negocio-footer-actions">
                            <a href="{{ route('admin.aplicacion_negocios.sucursales', $negocio) }}" class="btn btn-outline-secondary btn-sm">Gestionar sucursales</a>
                            <div class="d-flex flex-wrap gap-2 negocio-secondary-actions">
                                <a href="{{ route('admin.aplicacion_negocios.edit', $negocio) }}" class="btn btn-outline-primary btn-sm flex-grow-1">Editar negocio</a>
                                <form method="POST" action="{{ route('admin.aplicacion_negocios.estado', $negocio) }}" class="flex-grow-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="activo" value="{{ $negocio->activo ? 0 : 1 }}">
                                    <button type="submit" class="btn btn-sm w-100 {{ $negocio->activo ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        {{ $negocio->activo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        @if ($contactLinks->isNotEmpty())
                            <div class="d-flex flex-wrap gap-2 small mt-3">
                                @foreach ($contactLinks->take(4) as $nombre => $valor)
                                    @php
                                        $label = ucfirst(str_replace('_', ' ', $nombre));
                                        $isUrl = filter_var($valor, FILTER_VALIDATE_URL) !== false;
                                    @endphp
                                    @if ($isUrl)
                                        <a href="{{ $valor }}" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener noreferrer">{{ $label }}</a>
                                    @else
                                        <span class="badge bg-light text-dark border">{{ $label }}: {{ $valor }}</span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </footer>
                </article>
            </div>
        @endforeach
    </div>
@endif

@once
    <style>
        .negocio-card {
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .negocio-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 0.75rem 1.5rem rgba(15, 23, 42, 0.1);
        }

        .negocio-cover {
            border-top-left-radius: 0.5rem;
            border-top-right-radius: 0.5rem;
            overflow: hidden;
        }

        .negocio-cover-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .negocio-logo-wrapper {
            width: 60px;
            height: 60px;
            border-radius: 999px;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.08);
            display: grid;
            place-items: center;
            background-color: #fff;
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

        .negocio-title {
            line-height: 1.3;
        }

        .negocio-meta dt {
            font-weight: 500;
        }

        .negocio-footer-actions {
            width: 100%;
        }

        .negocio-secondary-actions {
            width: 100%;
        }

        .negocio-secondary-actions form {
            flex: 1 1 auto;
            display: flex;
        }

        .negocio-secondary-actions form button {
            height: 100%;
            width: 100%;
        }
    </style>
@endonce
