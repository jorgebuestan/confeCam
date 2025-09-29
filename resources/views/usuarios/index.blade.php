@extends('layouts.app')

@section('pagename', 'Administrar Usuarios')

@section('content')
    @push('styles')
        <style>
            .swal2-container {
                z-index: 20000 !important;
            }

            /* por encima del modal de Bootstrap */
        </style>
    @endpush
    <div class="container">
        <h1 class="mb-3">Usuarios del Sistema</h1>

        <div class="d-flex justify-content-between align-items-end mb-4">
            {{-- Selector de Cámara (solo Superadmin o con permiso "Ver Todas") --}}
            @if (!empty($canSeeAll) && $canSeeAll)
                <form method="GET" action="{{ route('usuarios.index') }}" class="d-flex align-items-end gap-2">
                    <div>
                        <label for="camara_id" class="form-label mb-0">Cámara</label>
                        <select id="camara_id" name="camara_id" class="form-select" onchange="this.form.submit()"
                            style="min-width:260px;">
                            {{-- Placeholder (sin selección) --}}
                            <option value="-1" {{ request('camara_id', '-1') == '-1' ? 'selected' : '' }} disabled>
                                Seleccione una cámara
                            </option>

                            <option value="0" {{ request('camara_id') === '0' ? 'selected' : '' }}>Todas</option>

                            @foreach ($camaras as $c)
                                <option value="{{ $c->id }}"
                                    {{ request('camara_id') == (string) $c->id ? 'selected' : '' }}>
                                    {{ $c->razon_social }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <noscript><button class="btn btn-primary">Aplicar</button></noscript>
                </form>
            @else
                @if (isset($camara))
                    <span class="badge bg-info fs-6 px-3 py-2 rounded-pill">Cámara:
                        {{ $camara->razon_social ?? 'N/D' }}</span>
                @endif
            @endif
            {{-- Botón Crear (si tiene permiso) --}}

            @can('Administrar Usuarios - Usuarios - Crear')
                <button class="btn btn-primary" id="btn-create-user" data-bs-toggle="modal" data-bs-target="#createModal">
                    Crear Usuario
                </button>
            @endcan
        </div>

        <table id="usuarios-table" class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Username</th>
                    <th>Rol</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $usuario)
                    <tr>
                        <td>{{ $usuario->name }}</td>
                        <td>{{ $usuario->email }}</td>
                        <td>{{ $usuario->username }}</td>

                        <td>
                            @forelse(($usuario->display_roles ?? collect()) as $rol)
                                @php
                                    $color = match ($rol) {
                                        'Administrador' => 'primary',
                                        'Operador' => 'warning',
                                        'Consultor' => 'danger',
                                        default => 'secondary',
                                    };
                                @endphp
                                <span class="badge bg-{{ $color }}">{{ $rol }}</span>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </td>

                        <td>
                            <div class="d-flex justify-content-center gap-2">
                                @can('Administrar Usuarios - Usuarios - Editar')
                                    <button class="btn btn-outline-warning rounded-pill btn-sm" title="Editar Usuario" data-bs-toggle="modal"
                                        data-bs-target="#editModal" data-id="{{ $usuario->id }}"
                                        data-name="{{ $usuario->name }}" data-email="{{ $usuario->email }}"
                                        data-username="{{ $usuario->username }}"
                                        data-role="{{ $usuario->display_roles->first() ?? '' }}"
                                        data-is-self="{{ auth()->id() === $usuario->id ? '1' : '0' }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                @endcan

                                @can('Administrar Usuarios - Usuarios - Eliminar')
                                    <button class="btn btn-outline-danger rounded-pill btn-sm delete-user" data-id="{{ $usuario->id }}"
                                        title="Eliminar Usuario">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Modales -->
    @include('usuarios.create', [
        'roles' => $roles,
        'camaras' => $camaras,
        'camara' => $camara,
    ])
    @include('usuarios.edit')
@endsection

@push('scripts')
    @include('usuarios.scripts')
    <script>
        window.availableRoles = @json($roles);
    </script>
@endpush
